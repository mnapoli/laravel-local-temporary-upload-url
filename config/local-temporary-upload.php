<?php declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Enable/Disable
    |--------------------------------------------------------------------------
    |
    | Enable or disable the local temporary upload URL feature.
    |
    */
    'enabled' => env('LOCAL_TEMPORARY_UPLOAD_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Route Path
    |--------------------------------------------------------------------------
    |
    | The path where the upload endpoint will be registered.
    |
    */
    'route_path' => '_local-storage/upload',

    /*
    |--------------------------------------------------------------------------
    | Route Name
    |--------------------------------------------------------------------------
    |
    | The name of the upload route.
    |
    */
    'route_name' => 'local-storage.upload',

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware applied to the upload route.
    |
    */
    'middleware' => ['signed'],

    /*
    |--------------------------------------------------------------------------
    | Disks
    |--------------------------------------------------------------------------
    |
    | The disks to extend with temporaryUploadUrl() support.
    |
    */
    'disks' => ['local'],

];
