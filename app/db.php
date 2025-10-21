<?php
// app/db.php — единая точка подключения PDO
function pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = '127.0.0.1';
        $port = 3306;
        $db   = 'php_perevertaylo';
        $user = 'root';
        $pass = '';
        $dsn  = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
        $pdo  = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
