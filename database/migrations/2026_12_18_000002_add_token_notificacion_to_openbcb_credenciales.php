<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('openbcb_credenciales')
            && ! Schema::hasColumn('openbcb_credenciales', 'token_notificacion')
        ) {
            Schema::table('openbcb_credenciales', function (Blueprint $table) {
                $table->text('token_notificacion')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Conserva el token de notificacion almacenado.
    }
};
