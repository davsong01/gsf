<?php

return [

    'record_book_cron_token' => env('RECORD_BOOK_CRON_TOKEN'),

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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stakeholder_master_password' => env('STAKEHOLDER_MASTER_PASSWORD'),
    'blog_schedule_token' => env('BLOG_SCHEDULE_TOKEN'),

    'conference_volunteers' => [
        'whatsapp_invite_url' => env(
            'CONFERENCE_VOLUNTEERS_WHATSAPP_URL',
            'https://chat.whatsapp.com/DYDH6dYFZup8blANXvpZOM?s=cl&p=i&iam=2',
        ),
    ],

    'facebook' => [
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v26.0'),
    ],

];
