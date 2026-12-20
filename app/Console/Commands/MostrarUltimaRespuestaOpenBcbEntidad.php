<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MostrarUltimaRespuestaOpenBcbEntidad extends Command
{
    protected $signature = 'bcb:ultima-respuesta-entidad {idEntidad?}';

    protected $description = 'Descifra y muestra el último respaldo de respuesta del PUT de entidad';

    public function handle(): int
    {
        $idEntidad = (string) ($this->argument('idEntidad') ?: config('services.openbcb.entity_id'));

        if ($idEntidad === '') {
            $this->error('Indica el ID de entidad o configura OPENBCB_ENTITY_ID.');

            return self::FAILURE;
        }

        $idEntidadSeguro = preg_replace('/[^A-Za-z0-9_-]/', '_', $idEntidad) ?: 'entidad';
        $directorio = 'openbcb/respuestas-entidad/'.$idEntidadSeguro;
        $disco = Storage::disk('local');
        $archivos = array_values(array_filter(
            $disco->files($directorio),
            fn (string $archivo): bool => str_ends_with($archivo, '.json.enc')
        ));

        if ($archivos === []) {
            $this->error("No hay respuestas archivadas en storage/app/private/{$directorio}.");

            return self::FAILURE;
        }

        usort($archivos, fn (string $a, string $b): int => $disco->lastModified($b) <=> $disco->lastModified($a));
        $ultimo = $archivos[0];

        if (! $this->confirm("Se mostrará el JSON de OpenBCB, que puede contener credenciales. Archivo: storage/app/private/{$ultimo}. ¿Continuar?", false)) {
            $this->comment('Operación cancelada.');

            return self::SUCCESS;
        }

        $this->newLine();
        try {
            $contenido = Crypt::decryptString($disco->get($ultimo));
        } catch (Throwable) {
            $this->error('No se pudo leer la copia cifrada. Verifica que APP_KEY sea la misma con la que se guardó.');

            return self::FAILURE;
        }

        $this->line($contenido);
        $this->newLine();

        return self::SUCCESS;
    }
}
