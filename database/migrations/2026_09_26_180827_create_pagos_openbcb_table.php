<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pagos_openbcb', function (Blueprint $table) {
            $table->id();

            // Pago local que originó el QR.
            $table->foreignId('id_pago')->constrained('pagos');

            // Código que OpenBCB devuelve al generar el QR.
            $table->string('codigo_qr', 100)->nullable()->unique();

            // Datos del QR necesarios para mostrarlo y validar el pago recibido.
            $table->decimal('importe', 15, 2);
            $table->string('cod_moneda', 3);
            $table->string('cuenta_destino', 100);
            $table->dateTime('fecha_vencimiento')->nullable();
            // Estado propio del QR dentro del flujo de pagos OpenBCB.
            $table->string('estado', 20)->default('VIGENTE');
            $table->text('glosa')->nullable();
            $table->boolean('unico_uso')->default(true);
            $table->json('datos_solicitud')->nullable();

            // Ruta local donde se guarda la imagen del QR.
            $table->string('imagen_qr_path', 255)->nullable();

            // Auditoria de usuario sobre altas, cambios y bajas.
            $table->foreignId('id_usuario_registro')->nullable()->constrained('users');
            $table->foreignId('id_usuario_modificacion')->nullable()->constrained('users');
            $table->foreignId('id_usuario_eliminacion')->nullable()->constrained('users');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos_openbcb');
    }
};
