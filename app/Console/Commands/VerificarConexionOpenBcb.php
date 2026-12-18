<?php

namespace App\Console\Commands;

use App\Exceptions\OpenBcbHttpException;
use App\Services\OpenBcbService;
use Illuminate\Console\Command;
use Throwable;

class VerificarConexionOpenBcb extends Command
{
    protected $signature = 'bcb:verificar-conexion-firmada';

    protected $description = 'Verifica la conexion autenticada por firma con OpenBCB';

    // Ejecuta la verificacion y muestra el resultado sin imprimir credenciales.
    public function handle(OpenBcbService $openBcbService): int
    {
        try {
            $respuestas = $openBcbService->verificarConexionFirmada();
            $todasAceptadas = true;

            foreach ($respuestas as $metodo => $respuesta) {
                $mensaje = data_get($respuesta, 'mensaje');

                if (data_get($respuesta, 'finalizado', false)) {
                    $this->info("{$metodo}: {$mensaje}");
                    continue;
                }

                $todasAceptadas = false;
                $this->error("{$metodo}: " . ($mensaje ?? 'finalizado: false'));
            }

            if (! $todasAceptadas) {
                return self::FAILURE;
            }

            $this->info('La conexion firmada con OpenBCB funciona.');

            return self::SUCCESS;
        } catch (OpenBcbHttpException $error) {
            $this->error("OpenBCB respondió HTTP {$error->httpStatus}.");

            if (is_string($error->respuestaOpenBcb)) {
                $this->line($error->respuestaOpenBcb);
            } else {
                $this->line(json_encode(
                    $error->respuestaOpenBcb,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ) ?: '');
            }

            return self::FAILURE;
        } catch (Throwable $error) {
            $this->error('No se pudo verificar la conexion con OpenBCB.');
            $this->line($error->getMessage());

            return self::FAILURE;
        }
    }
}
