<?php

$databaseConfig = require dirname(__DIR__) . DIRECTORY_SEPARATOR
    . 'config' . DIRECTORY_SEPARATOR . 'database.php';

return new PDO(
    'mysql:host=' . $databaseConfig['host']
        . ';dbname=' . $databaseConfig['database']
        . ';charset=utf8mb4',
    $databaseConfig['username'],
    $databaseConfig['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
