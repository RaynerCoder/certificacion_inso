<?php

namespace App\Console\Commands;

use App\Models\OpenbcbCredencial;
use Illuminate\Console\Command;
use Throwable;

class MostrarCredencialesOpenBcb extends Command
{
    protected $signature = 'bcb:mostrar-credenciales';

    protected $description = 'Muestra las credenciales OpenBCB más recientes guardadas para la entidad';

    public function handle(): int
    {
        $idEntidad = config('services.openbcb.entity_id');

        if (blank($idEntidad)) {
            $this->error('No esta configurado OPENBCB_ENTITY_ID.');
            return self::FAILURE;
        }

        $credencial = OpenbcbCredencial::query()
            ->where('id_entidad', (string) $idEntidad)
            ->orderByDesc('ultima_actualizacion')
            ->orderByDesc('id')
            ->first();

        if (!$credencial) {
            $this->error('No hay credenciales actualizadas guardadas para esta entidad.');
            return self::FAILURE;
        }

        if (!$this->confirm('Se mostraran secretos en esta consola. Deseas continuar?', false)) {
            $this->comment('Operacion cancelada.');
            return self::SUCCESS;
        }

        try {
            $valores = [
                'OPENBCB_ENTITY_ID' => (string) $credencial->id_entidad,
                'OPENBCB_ACCESS_TOKEN' => (string) $credencial->token_credencial,
                'OPENBCB_KEY_ID' => (string) $credencial->key_id,
                'OPENBCB_SHARED_SECRET' => (string) $credencial->shared_secret,
            ];
        } catch (Throwable) {
            $this->error('No se pudieron descifrar las credenciales. Verifica que APP_KEY sea la misma con la que se cifraron.');
            return self::FAILURE;
        }

        $this->newLine();
        $this->warn('Copia estos valores al .env y no compartas ni guardes esta salida en archivos o registros.');
        $this->newLine();

        foreach ($valores as $nombre => $valor) {
            $valorSeguro = str_replace(['\\', '"'], ['\\\\', '\\"'], $valor);
            $this->line($nombre . '="' . $valorSeguro . '"');
        }

        $this->newLine();
        $this->comment('Despues de actualizar .env, ejecuta: php artisan config:clear');

        return self::SUCCESS;
    }
}
