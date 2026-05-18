<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Binary Paths
    |--------------------------------------------------------------------------
    |
    | Absolute paths to required system binaries. Leave as the binary name
    | (e.g. "mysqldump") to resolve from the system $PATH. Set an absolute
    | path to use a specific installation.
    |
    */

    'mysqldump_binary' => env('DB_SYNC_MYSQLDUMP_BINARY', 'mysqldump'),

    'mysql_binary' => env('DB_SYNC_MYSQL_BINARY', 'mysql'),

    'gzip_binary' => env('DB_SYNC_GZIP_BINARY', 'gzip'),

    /*
    |--------------------------------------------------------------------------
    | Backup Directory
    |--------------------------------------------------------------------------
    |
    | The default directory where backup files will be stored.
    |
    */

    'backup_directory' => env('DB_SYNC_BACKUP_DIR', storage_path('db-sync')),

    /*
    |--------------------------------------------------------------------------
    | Timeout
    |--------------------------------------------------------------------------
    |
    | The maximum execution time in seconds for database operations.
    | Set to 0 for no timeout.
    |
    */

    'timeout' => env('DB_SYNC_TIMEOUT', 0),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Configure how the package logs its operations.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Default connection parameters for export/import operations.
    | These can be overridden at runtime via DatabaseConfig DTO.
    |
    */

    'connection' => [
        'host' => env('DB_SYNC_HOST', '127.0.0.1'),
        'port' => env('DB_SYNC_PORT', 3306),
        'username' => env('DB_SYNC_USERNAME', 'root'),
        'password' => env('DB_SYNC_PASSWORD', null),
        'database' => env('DB_SYNC_DATABASE', ''),
        'unix_socket' => env('DB_SYNC_UNIX_SOCKET', null),
        'charset' => env('DB_SYNC_CHARSET', 'utf8mb4'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Defaults
    |--------------------------------------------------------------------------
    |
    | Default options for mysqldump operations.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Compression Defaults
    |--------------------------------------------------------------------------
    |
    | Default compression engine and level for backup operations.
    |
    */

    'compression' => [
        'engine' => env('DB_SYNC_COMPRESSION_ENGINE', 'gzip'),
        'level' => (int) env('DB_SYNC_COMPRESSION_LEVEL', 6),
        'gzip_binary' => env('DB_SYNC_GZIP_BINARY', 'gzip'),
    ],

    'export' => [
        'single_transaction' => env('DB_SYNC_SINGLE_TRANSACTION', true),
        'quick' => env('DB_SYNC_QUICK', true),
        'no_tablespaces' => env('DB_SYNC_NO_TABLESPACES', true),
        'add_drop_table' => env('DB_SYNC_ADD_DROP_TABLE', false),
        'hex_blob' => env('DB_SYNC_HEX_BLOB', true),
        'extended_insert' => env('DB_SYNC_EXTENDED_INSERT', true),
        'include_routines' => env('DB_SYNC_INCLUDE_ROUTINES', false),
        'include_events' => env('DB_SYNC_INCLUDE_EVENTS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Configure how the package logs its operations.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Import Defaults
    |--------------------------------------------------------------------------
    |
    | Default options for MySQL import operations, including AWS RDS SSL/TLS
    | configuration, IAM authentication, and packet size settings.
    |
    */

    'import' => [
        'ssl_ca' => env('DB_SYNC_SSL_CA'),
        'ssl_cert' => env('DB_SYNC_SSL_CERT'),
        'ssl_key' => env('DB_SYNC_SSL_KEY'),
        'ssl_verify_server_cert' => env('DB_SYNC_SSL_VERIFY_SERVER_CERT', true),
        'enable_cleartext_plugin' => env('DB_SYNC_ENABLE_CLEARTEXT_PLUGIN', false),
        'max_allowed_packet' => env('DB_SYNC_MAX_ALLOWED_PACKET'),
    ],

    'logging' => [
        'enabled' => env('DB_SYNC_LOGGING_ENABLED', true),
        'channel' => env('DB_SYNC_LOG_CHANNEL', 'stack'),
        'level' => env('DB_SYNC_LOG_LEVEL', 'debug'),
    ],

];
