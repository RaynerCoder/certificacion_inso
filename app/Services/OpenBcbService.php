<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenBcbService
{
    protected string $baseUrl;
    protected ?string $entityId;
    protected ?string $keyId;
    protected ?string $sharedSecret;
    protected ?string $accessToken;

    // Lee la direccion y las credenciales de OpenBCB desde services.php.
    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.openbcb.base_url'),'/');
        $this->entityId = config('services.openbcb.entity_id');
        $this->keyId = config('services.openbcb.key_id');
        $this->sharedSecret = config('services.openbcb.shared_secret');
        $this->accessToken = config('services.openbcb.access_token');

        if ($this->baseUrl === '') {
            throw new RuntimeException(
                'Falta OPENBCB_BASE_URL en el archivo .env.'
            );
        }
    }

    // Verifica que OpenBCB acepte solicitudes GET y POST firmadas.
    public function verificarConexionFirmada(): array
    {
        $respuestaGet = $this->enviarGetFirmadoOpenBcb('');
        $respuestaPost = $this->enviarPostFirmadoOpenBcb('', '');

        foreach (['GET' => $respuestaGet, 'POST' => $respuestaPost,] as $metodo => $respuesta)
        {
            if (! data_get($respuesta, 'finalizado', false))
            {
                throw new RuntimeException("OpenBCB no confirmo la solicitud {$metodo} firmada.");
            }
        }

        return [
            'GET' => $respuestaGet,
            'POST' => $respuestaPost,
        ];
    }

    // Verifica que esten configurados el ID, el key ID, el secreto y el token.
    private function validarCredencialesOpenBcb(): void
    {
        $credencialesFaltantes = [];

        if (! $this->entityId) {
            $credencialesFaltantes[] = 'OPENBCB_ENTITY_ID';
        }

        if (! $this->keyId) {
            $credencialesFaltantes[] = 'OPENBCB_KEY_ID';
        }

        if (! $this->sharedSecret) {
            $credencialesFaltantes[] = 'OPENBCB_SHARED_SECRET';
        }

        if (! $this->accessToken) {
            $credencialesFaltantes[] = 'OPENBCB_ACCESS_TOKEN';
        }

        if ($credencialesFaltantes !== []) {
            throw new RuntimeException(
                'Faltan variables OpenBCB en el .env: ' .
                implode(', ', $credencialesFaltantes)
            );
        }
    }

    // Genera la fecha GMT que OpenBCB solicita en la cabecera X-Date.
    private function generarFechaCabeceraOpenBcb(): string
    {
        return gmdate('D, d M Y H:i:s') . ' GMT';
    }

    // Combina la direccion base con la ruta del endpoint solicitado.
    private function construirUrlOpenBcb(string $endpoint): string
    {
        return $this->baseUrl . '/' . ltrim($endpoint, '/');
    }

    // Obtiene la ruta que se firma cuando la solicitud usa el metodo GET.
    private function obtenerRutaGetParaFirma(string $url): string
    {
        $ruta = parse_url($url, PHP_URL_PATH) ?: '/';
        $parametros = parse_url($url, PHP_URL_QUERY);
        return $parametros ? $ruta . '?' . $parametros : $ruta;
    }

    // Calcula el digest SHA-512 y lo codifica en Base64.
    private function calcularDigestSha512(string $entrada): string
    {
        $hashBinario = hash('sha512', $entrada, true);
        return 'SHA-512=' . base64_encode($hashBinario);
    }

    // Calcula la firma HMAC-SHA256 usando el shared secret.
    private function calcularFirmaHmacSha256(string $signingString): string
    {
        $firmaBinaria = hash_hmac(
            'sha256',
            $signingString,
            (string) $this->sharedSecret,
            true
        );

        return base64_encode($firmaBinaria);
    }

    // Crea las cabeceras firmadas que OpenBCB necesita para validar la solicitud.
    private function generarCabecerasFirmadasOpenBcb(string $metodo, string $url, string $bodyJson = ''): array
    {
        $this->validarCredencialesOpenBcb();

        $metodo = strtoupper($metodo);
        $fecha = $this->generarFechaCabeceraOpenBcb();

        if (in_array($metodo, ['POST', 'PUT', 'PATCH'], true)) {
            $contenidoParaDigest = $bodyJson;
        }
        else {
            $contenidoParaDigest = $this->obtenerRutaGetParaFirma($url);
        }

        $digest = $this->calcularDigestSha512($contenidoParaDigest);

        // OpenBCB espera estos campos en este orden y sin salto de linea final.
        $contenidoParaFirma =
            'x-date: ' . $fecha . "\n" .
            'x-digest: ' . $digest . "\n" .
            'x-entity-id: ' . $this->entityId;

        $firma = $this->calcularFirmaHmacSha256($contenidoParaFirma);

        $valorFirma =
            'keyid="' . $this->keyId . '", ' .
            'algorithm="HmacSHA256", ' .
            'headers="X-Date X-Digest X-Entity-Id", ' .
            'signature="' . $firma . '"';

        return [
            'X-Entity-Id' => $this->entityId,
            'X-Date' => $fecha,
            'X-Digest' => $digest,
            'X-Signature' => $valorFirma,
        ];
    }

    // Prepara las solicitudes HTTP con JSON, token y tiempos de espera.
    private function crearClienteHttpOpenBcb()
    {
        $this->validarCredencialesOpenBcb();

        return Http::acceptJson()
            ->asJson()
            ->withToken($this->accessToken)
            ->connectTimeout(config('services.openbcb.connect_timeout', 10))
            ->timeout(config('services.openbcb.timeout', 30));
    }

    // Envia una solicitud GET firmada y devuelve la respuesta de OpenBCB.
    private function enviarGetFirmadoOpenBcb(string $endpoint): array
    {
        $url = $this->construirUrlOpenBcb($endpoint);
        $headers = $this->generarCabecerasFirmadasOpenBcb('GET', $url);

        $response = $this->crearClienteHttpOpenBcb()
            ->withHeaders($headers)
            ->get($url);

        if ($response->failed()) {
            Log::warning('OpenBCB respondio con error en una solicitud GET.', [
                'status' => $response->status(),
                'body' => $this->ocultarDatosSensiblesEnLog($response->json() ?? []),
            ]);

            throw new RuntimeException(
                'OpenBCB respondio con HTTP ' .
                $response->status() .
                ' - ' .
                $response->body()
            );
        }

        return $response->json() ?? [];
    }

    // Envia una solicitud POST firmada con el mismo JSON que se firmo.
    private function enviarPostFirmadoOpenBcb(
        string $endpoint,
        array|string $datos
    ): array {
        $url = $this->construirUrlOpenBcb($endpoint);

        if (is_string($datos)) {
            $bodyJson = $datos;
        } else {
            $bodyJson = json_encode(
                $datos,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        if ($bodyJson === false) {
            throw new RuntimeException(
                'No se pudo convertir la solicitud a formato JSON.'
            );
        }

        $headers = $this->generarCabecerasFirmadasOpenBcb(
            'POST',
            $url,
            $bodyJson
        );

        $response = $this->crearClienteHttpOpenBcb()
            ->withHeaders($headers)
            ->withBody($bodyJson, 'application/json')
            ->post($url);

        if ($response->failed()) {
            $respuestaError = $response->json();
            $respuestaError = is_array($respuestaError)
                ? $respuestaError
                : [];

            Log::warning('OpenBCB respondio con error en una solicitud POST.', [
                'status' => $response->status(),
                'body' => $this->ocultarDatosSensiblesEnLog($respuestaError),
            ]);

            return [
                'finalizado' => false,
                'mensaje' => data_get(
                    $respuestaError,
                    'mensaje',
                    'OpenBCB respondio con HTTP ' . $response->status()
                ),
                'errores' => data_get($respuestaError, 'errores', []),
            ];
        }

        return $response->json() ?? [];
    }

    // Consulta en OpenBCB los datos de una entidad por su ID.
    public function obtenerEntidad(?string $idEntidad = null): array
    {
        $idEntidad = $idEntidad ?: $this->entityId;
        $endpoint = config('services.openbcb.endpoints.entidad');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_ENTIDAD_ENDPOINT en el archivo .env.'
            );
        }

        $endpoint = str_replace(
            '{idEntidad}',
            rawurlencode((string) $idEntidad),
            $endpoint
        );

        return $this->enviarGetFirmadoOpenBcb($endpoint);
    }

    // Envia a OpenBCB los datos actualizados de la entidad propia.
    public function actualizarEntidad(array $datos): array
    {
        if (! $this->entityId) {
            throw new RuntimeException(
                'Falta OPENBCB_ENTITY_ID en el archivo .env.'
            );
        }

        $endpoint = config('services.openbcb.endpoints.entidad');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_ENTIDAD_ENDPOINT en el archivo .env.'
            );
        }

        $endpoint = str_replace(
            '{idEntidad}',
            rawurlencode((string) $this->entityId),
            $endpoint
        );

        return $this->enviarPutFirmadoOpenBcb($endpoint, $datos);
    }

    // Envia a OpenBCB los datos necesarios para generar un QR.
    public function generarQrServicio(array $datos): array
    {
        $endpoint = config('services.openbcb.endpoints.qr_crear');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_QR_CREAR_ENDPOINT en el archivo .env.'
            );
        }

        return $this->enviarPostFirmadoOpenBcb($endpoint, $datos);
    }

    // Consulta el estado de un QR y obtiene las ordenes pagadas asociadas.
    public function consultarEstadoQrServicio(string $idQr): array
    {
        $endpoint = config('services.openbcb.endpoints.qr_consultar');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_QR_CONSULTAR_ENDPOINT en el archivo .env.'
            );
        }

        $endpoint = str_replace(
            '{idQR}',
            rawurlencode($idQr),
            $endpoint
        );

        return $this->enviarGetFirmadoOpenBcb($endpoint);
    }

    // Oculta credenciales y firmas antes de guardar respuestas en los logs.
    private function ocultarDatosSensiblesEnLog(array $data): array
    {
        $camposSensibles = [
            'access_token',
            'accessToken',
            'token',
            'shared_secret',
            'sharedSecret',
            'secret',
            'authorization',
            'Authorization',
            'X-Signature',
        ];

        foreach ($camposSensibles as $campo) {
            if (array_key_exists($campo, $data)) {
                $data[$campo] = '[OCULTO]';
            }
        }

        return $data;
    }

    // Envia una solicitud PUT firmada y devuelve la respuesta de OpenBCB.
    private function enviarPutFirmadoOpenBcb(string $endpoint, array $datos): array
    {
        $url = $this->construirUrlOpenBcb($endpoint);

        $bodyJson = json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($bodyJson === false) {
            throw new RuntimeException(
                'No se pudo convertir la solicitud a formato JSON.'
            );
        }

        $headers = $this->generarCabecerasFirmadasOpenBcb(
            'PUT',
            $url,
            $bodyJson
        );

        $response = $this->crearClienteHttpOpenBcb()
            ->withHeaders($headers)
            ->withBody($bodyJson, 'application/json')
            ->put($url);

        if ($response->failed()) {
            throw new RuntimeException(
                'OpenBCB respondio con HTTP ' .
                $response->status() .
                ' - ' .
                $response->body()
            );
        }

        return $response->json() ?? [];
    }

    // Actualiza en OpenBCB la cuenta identificada por su CTA.
    public function actualizarCuenta(string $cta, array $datos): array
    {
        $endpoint = config('services.openbcb.endpoints.cuenta_actualizar');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_CUENTA_ACTUALIZAR_ENDPOINT en el archivo .env.'
            );
        }

        $endpoint = str_replace(
            '{cta}',
            rawurlencode($cta),
            $endpoint
        );

        return $this->enviarPutFirmadoOpenBcb($endpoint, $datos);
    }

    // Crea una cuenta nueva para la entidad autenticada en OpenBCB.
    public function crearCuenta(array $datos): array
    {
        $endpoint = config('services.openbcb.endpoints.cuenta_crear');

        if (! $endpoint) {
            throw new RuntimeException(
                'Falta OPENBCB_CUENTA_CREAR_ENDPOINT en el archivo .env.'
            );
        }

        return $this->enviarPostFirmadoOpenBcb($endpoint, $datos);
    }
}
