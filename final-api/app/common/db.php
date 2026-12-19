<?php
declare(strict_types=1);

function db(): PDO
{
    // Reuse one connection per request instead of opening one for every query.
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $dsn = getenv('NO1_DB_DSN');
    $username = getenv('NO1_DB_USER');
    $password = getenv('NO1_DB_PASS');
    if ($dsn === false || $dsn === '') {
        $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4';
        $username = 'root';
        $password = '';
    }

    $connection = new PDO($dsn, (string) $username, (string) $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    return $connection;
}
