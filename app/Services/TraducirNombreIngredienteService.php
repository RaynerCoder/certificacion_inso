<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Traduce nombres de ingredientes del español al inglés para permitir búsquedas en catálogos químicos.
 * La fórmula nunca se traduce: se consulta y verifica por separado en PubChem.
 */
class TraducirNombreIngredienteService
{
    private const CACHE_DIAS = 30;
    private const MAXIMO_BYTES_CONSULTA = 500;

    /**
     * Traduce un nombre con MyMemory y conserva el resultado para reducir llamadas repetidas.
     * Devuelve null si la traducción no aporta un término distinto al original.
     */
    public function traducirAlIngles(string $nombre): ?string
    {
        $nombre = trim($nombre);

        if ($nombre === '' || strlen($nombre) > self::MAXIMO_BYTES_CONSULTA) {
            return null;
        }

        $claveCache = 'ingrediente-nombre-en:'.hash('sha256', mb_strtolower($nombre));

        return Cache::remember($claveCache, now()->addDays(self::CACHE_DIAS), function () use ($nombre) {
            return $this->consultarTraduccion($nombre);
        });
    }

    /** Realiza la consulta HTTP y devuelve solo texto plano utilizable como nombre de búsqueda. */
    private function consultarTraduccion(string $nombre): ?string
    {
        $parametros = [
            'q' => $nombre,
            'langpair' => 'es|en',
            'mt' => 1,
        ];

        $correoContacto = trim((string) config('services.ingredient_translation.contact_email', ''));
        if ($correoContacto !== '') {
            $parametros['de'] = $correoContacto;
        }

        try {
            $respuesta = Http::acceptJson()
                ->connectTimeout(4)
                ->timeout(8)
                ->get((string) config('services.ingredient_translation.url'), $parametros);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('No fue posible conectar con el servicio de traducción.', previous: $exception);
        }

        if ($respuesta->failed()) {
            throw new RuntimeException('El servicio de traducción respondió con HTTP '.$respuesta->status().'.');
        }

        $datos = $respuesta->json();
        if ((int) data_get($datos, 'responseStatus', 0) !== 200) {
            throw new RuntimeException('El servicio de traducción no pudo procesar el nombre del ingrediente.');
        }

        $textoTraducido = html_entity_decode(
            strip_tags((string) data_get($datos, 'responseData.translatedText', '')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
        $textoTraducido = trim((string) preg_replace('/\s+/u', ' ', $textoTraducido));

        if ($textoTraducido === '' || mb_strtolower($textoTraducido) === mb_strtolower($nombre)) {
            return null;
        }

        return $textoTraducido;
    }
}
