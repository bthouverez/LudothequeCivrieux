<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup folder
    |--------------------------------------------------------------------------
    |
    | Where the copies of the SQLite database are written. By default it is on
    | the same disk as the app, which does not protect against a dead disk or a
    | stolen PC: on the real installation, point BACKUP_PATH at a USB key or a
    | synced folder (e.g. BACKUP_PATH="E:\Sauvegardes\Ludotheque").
    |
    */

    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    /*
    |--------------------------------------------------------------------------
    | Daily safety net
    |--------------------------------------------------------------------------
    |
    | When true, the first login of the day makes a backup if there is none yet
    | for that day (so it holds the state the previous session left behind).
    | Turn it off on the demo server with BACKUP_AUTOMATIC=false.
    |
    */

    'automatic' => (bool) env('BACKUP_AUTOMATIC', true),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | The newest `keep_recent` backups are all kept. The older ones are thinned
    | out to the newest of each month, for `keep_monthly` months.
    |
    */

    'keep_recent' => 30,

    'keep_monthly' => 12,

];
