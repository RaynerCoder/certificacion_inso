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
        Schema::create('pagos_openbcb_ordenes', function (Blueprint $table) {
            $table->id();

            // OpenBCB envía estos datos:

            // QR al que pertenece la orden informada por OpenBCB.
            $table->foreignId('id_pagos_openbcb')->constrained('pagos_openbcb');
            $table->unique(
                'id_pagos_openbcb',
                'pagos_openbcb_ordenes_id_pagos_openbcb_unique'
            );

            // Código externo de la orden. No es una clave foránea.
            $table->string('codigo_orden_destinatario', 100)->unique();

            // Moneda utilizada en el pago. Normalmente será BOB.
            $table->string('cod_moneda', 3);

            // Monto pagado informado por OpenBCB.
            $table->decimal('importe', 15, 2);

            // La notificación puede no traer la fecha; se completa al consultar el QR.
            $table->dateTime('fecha_operacion')->nullable();

            // Datos del originante, usando la terminología del contrato OpenBCB.
            $table->string('ci_nit_originante', 30)->nullable();

            // Nombre del titular que realizó el pago.
            $table->string('nombre_originante', 255)->nullable();

            // Cuenta bancaria desde donde salió el dinero.
            $table->string('cuenta_origen', 100)->nullable();

            // Código de la entidad financiera desde donde salió el dinero.
            $table->string('eif_origen', 50)->nullable();

            // Estado de la orden informado por OpenBCB.
            $table->string('estado', 50);

            // Código EIF recibido mediante la notificación de OpenBCB.
            $table->string('eif', 50)->nullable();

            // Tipo de notificación. La documentación muestra T1 como ejemplo.
            $table->string('tipo_notificacion', 20)->nullable();

            // Información adicional recibida en metaData.
            $table->json('metadata')->nullable();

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
        Schema::dropIfExists('pagos_openbcb_ordenes');
    }
};
