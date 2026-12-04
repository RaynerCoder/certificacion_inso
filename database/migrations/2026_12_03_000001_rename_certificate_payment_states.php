<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reemplaza los nombres de pago anteriores por los estados del flujo acordado.
     */
    public function up(): void
    {
        if (! Schema::hasTable('certificados')) {
            return;
        }

        DB::table('certificados')
            ->where('estado', 'PENDIENTE_PAGO')
            ->update(['estado' => 'POR_PAGAR']);

        DB::table('certificados')
            ->where('estado', 'PAGO_CONFIRMADO')
            ->update(['estado' => 'PAGADO']);
    }

    /**
     * Permite revertir la normalización sin alterar los demás estados.
     */
    public function down(): void
    {
        if (! Schema::hasTable('certificados')) {
            return;
        }

        DB::table('certificados')
            ->where('estado', 'POR_PAGAR')
            ->update(['estado' => 'PENDIENTE_PAGO']);

        DB::table('certificados')
            ->where('estado', 'PAGADO')
            ->update(['estado' => 'PAGO_CONFIRMADO']);
    }
};
