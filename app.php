<?php
session_start();

$pdo = null;

foreach (['MySQL-8.0', '127.0.0.1', 'localhost'] as $host) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=korochki;charset=utf8mb4", 'root', '', [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        break;
    } catch (PDOException $e) {
        $pdo = null;
    }
}

$db = $pdo;

function go($p) {
    header("Location: ?page=$p");
    exit;
}

function flash($text = null) {
    if ($text !== null) {
        $_SESSION['flash'] = $text;
        return;
    }

    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
?>