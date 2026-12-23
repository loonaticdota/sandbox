<?php

$config = [
    'init'            => 1,
    'status'          => 'development',
    'url'             => 'https://localhost/sandbox',
    'basepath'        => dirname(__DIR__),
    'default_request' => 'home',
    'secret_key'      => 'thisisourhardworkbruhdontstealsmh',
    'db'              => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_DATABASE') ?: 'emtqnew_dev',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
        'charset'  => 'utf8mb4',
    ],
];