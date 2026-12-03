<?php
declare(strict_types=1);

function database(): PDO
{
    $dsn = getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=sistema_chamados;charset=utf8mb4';
    return new PDO($dsn, getenv('DB_USER') ?: 'chamados', (string) getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
