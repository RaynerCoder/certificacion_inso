<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el tratamiento o título abreviado de la persona natural.
     * La comprobación evita errores si la columna ya se creó manualmente.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('naturals', 'titulo_abreviado')) {
            Schema::table('naturals', function (Blueprint $table) {
                $table->string('titulo_abreviado', 30)
                    ->nullable()
                    ->after('nombres');
            });
        }
    }

    /**
     * Quita la columna al revertir esta migración, si existe.
     */
    public function down(): void
    {
        if (Schema::hasColumn('naturals', 'titulo_abreviado')) {
            Schema::table('naturals', function (Blueprint $table) {
                $table->dropColumn('titulo_abreviado');
            });
        }
    }
};
