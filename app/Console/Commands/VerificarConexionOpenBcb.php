<?php

namespace App\Console\Commands;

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

            foreach ($respuestas as $metodo => $respuesta) {
                $mensaje = data_get($respuesta, 'mensaje', 'Respuesta recibida');
                $this->info("{$metodo}: {$mensaje}");
            }

            $this->info('La conexion firmada con OpenBCB funciona.');

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error('No se pudo verificar la conexion con OpenBCB.');
            $this->line($error->getMessage());

            return self::FAILURE;
        }
    }
}
