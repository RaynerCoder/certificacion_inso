<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'super_admin' => [
        'initial_password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    // Traducción general de nombres de ingredientes antes de buscarlos en PubChem.
    'ingredient_translation' => [
        'url' => env('INGREDIENT_TRANSLATION_URL', 'https://api.mymemory.translated.net/get'),
        'contact_email' => env('INGREDIENT_TRANSLATION_EMAIL'),
    ],

    /*
    --------------------------------------------------------------------------
    OpenBCB
    --------------------------------------------------------------------------
    Datos utilizados para conectar el Sistema Certificador INSO con el ambiente de pruebas de OpenBCB.
    */

    'openbcb' => [
        // Lee la conexión y credenciales desde .env.
        'base_url' => env('OPENBCB_BASE_URL'),
        'entity_id' => env('OPENBCB_ENTITY_ID'),
        'key_id' => env('OPENBCB_KEY_ID'),
        'shared_secret' => env('OPENBCB_SHARED_SECRET'),
        'access_token' => env('OPENBCB_ACCESS_TOKEN'),

        // Rutas del API para consultar la entidad, crear o actualizar cuentas y operar QR.
        'endpoints' => [
            'entidad' => env('OPENBCB_ENTIDAD_ENDPOINT'),
            'cuenta_crear' => env('OPENBCB_CUENTA_CREAR_ENDPOINT'),
            'cuenta_actualizar' => env('OPENBCB_CUENTA_ACTUALIZAR_ENDPOINT'),
            'qr_crear' => env('OPENBCB_QR_CREAR_ENDPOINT'),
            'qr_consultar' => env('OPENBCB_QR_CONSULTAR_ENDPOINT'),
        ],

        // Datos institucionales que se envían al generar el QR.
        'qr' => [
            'titular_destinatario' => env('OPENBCB_QR_TITULAR_DESTINATARIO'),
            'ci_nit_destinatario' => env('OPENBCB_QR_CI_NIT_DESTINATARIO'),
            'eif' => env('OPENBCB_QR_EIF'),
            'cta_destino' => env('OPENBCB_QR_CTA_DESTINO'),
            'cod_moneda' => env('OPENBCB_QR_COD_MONEDA', 'BOB'),
            'codigo_servicio' => env('OPENBCB_QR_CODIGO_SERVICIO', '0'),
        ],

        'notification' => [
            'token' => env('OPENBCB_NOTIFICACION_TOKEN'),
            // Permite omitir temporalmente el Bearer entrante sin quitar la validación del pago con OpenBCB.
            'require_token' => env('OPENBCB_NOTIFICACION_REQUIERE_TOKEN', true),
        ],
    ],


];
