<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],
         'ftp_decora' => [
            'driver'   => 'ftp',
            'host'     => env('FTP_DECORA_HOST'),
            'username' => env('FTP_DECORA_USERNAME'),
            'password' => env('FTP_DECORA_PASSWORD'),
            'port' => (int) env('FTP_DECORA_PORT', 21),
            'root'     => env('FTP_DECORA_ROOT', '/'),
            'passive'  => env('FTP_DECORA_PASSIVE', true),
            'ssl'      => env('FTP_DECORA_SSL', false),
            'timeout'  => 30,
        ],
	'sftp_decora' => [
            'driver'   => 'sftp',
            'host'     => env('SFTP_DECORA_HOST'),
            'username' => env('SFTP_DECORA_USERNAME'),
            'password' => env('SFTP_DECORA_PASSWORD'),
            'port' => (int) env('SFTP_DECORA_PORT', 22),
            'root'     => env('SFTP_DECORA_ROOT', '/'),
            'passive'  => env('SFTP_DECORA_PASSIVE', true),
            'ssl'      => env('SFTP_DECORA_SSL', false),
            'timeout'  => 30,
        ],


    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
