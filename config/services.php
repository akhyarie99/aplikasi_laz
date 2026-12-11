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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'midtrans' => [
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
    ],

    'moota' => [
        'secret_token' => env('MOOTA_SECRET_TOKEN'),
        'api_key' => env('MOOTA_API_KEY'),
    ],

    'waresponder' => [
        'base_url' => env('WARESPONDER_BASE_URL', env('WA_RESPONDER_BASE_URL', 'https://crm.waresponder.com/api/v1')),
        'api_key' => env('WARESPONDER_API_KEY', env('WA_RESPONDER_TOKEN')),
        'report_group_jid' => env('WARESPONDER_REPORT_GROUP_JID'),
    ],

    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:info@lazalazharcilacap.org'),
    ],

    'prayer_voice' => [
        'enabled' => (bool) env('PRAYER_VOICE_PERSONALIZED', true),
        'tts_voice' => env('PRAYER_VOICE_TTS_NAME', 'id-ID-ArdiNeural'),
        'tts_rate' => env('PRAYER_VOICE_TTS_RATE', '-4%'),
        'python_bin' => env('PRAYER_VOICE_PYTHON_BIN'),
        'ffmpeg_bin' => env('PRAYER_VOICE_FFMPEG_BIN'),
    ],

];
