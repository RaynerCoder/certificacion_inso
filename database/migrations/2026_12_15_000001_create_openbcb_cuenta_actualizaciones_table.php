<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('openbcb_cuenta_actualizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('id_entidad', 50);
            $table->string('cta', 100);
            $table->text('motivo');
            $table->foreignId('actualizado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('fecha_actualizacion')->useCurrent();
            $table->timestamps();

            $table->index(['id_entidad', 'cta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('openbcb_cuenta_actualizaciones');
    }
};
