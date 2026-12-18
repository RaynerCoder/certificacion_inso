<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Omite la creacion si la tabla ya existe en una base configurada manualmente.
        if (Schema::hasTable('openbcb_credenciales')) {
            return;
        }

        Schema::create('openbcb_credenciales', function (Blueprint $table) {
            $table->id();
            $table->string('id_entidad', 50)->unique();
            $table->text('token_credencial');
            $table->text('token_notificacion')->nullable();
            $table->text('key_id');
            $table->text('shared_secret');
            $table->text('motivo_actualizacion');
            $table->foreignId('actualizado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('ultima_actualizacion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Conserva la tabla porque puede contener credenciales vigentes.
    }
};
