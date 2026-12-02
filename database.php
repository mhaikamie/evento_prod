<?php
function db(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('EVENTO_DB_HOST') ?: '127.0.0.1';
    $port = getenv('EVENTO_DB_PORT') ?: '3306';
    $name = getenv('EVENTO_DB_NAME') ?: 'evento_app';
    $user = getenv('EVENTO_DB_USER');
    $password = getenv('EVENTO_DB_PASSWORD');

    if ($user === false) {
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
            throw new RuntimeException('Set EVENTO_DB_USER and, if required, EVENTO_DB_PASSWORD before using Evento.');
        }
        $user = 'root';
        $password = $password === false ? '' : $password;
    } elseif ($user === '') {
        throw new RuntimeException('Set EVENTO_DB_USER and, if required, EVENTO_DB_PASSWORD before using Evento.');
    }

    $connection = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $connection;
}
