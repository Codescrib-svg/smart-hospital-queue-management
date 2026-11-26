
<?php

/*
|--------------------------------------------------------------------------
| Smart Hospital Database Configuration
|--------------------------------------------------------------------------
*/

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'smart_hospital_db';
const DB_USER = 'root';
const DB_PASS = ''; // Change if your MySQL root account has a password.

function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME
         . ';charset=utf8mb4';

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $connection = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        $options
    );

    return $connection;
}
