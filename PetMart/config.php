<?php
declare(strict_types=1);

/* XAMPP defaults are provided for local setup; production should set environment variables. */
$dbHost = getenv('PETMART_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('PETMART_DB_NAME') ?: 'petmart_palembang';
$dbUser = getenv('PETMART_DB_USER') ?: 'root';
$dbPass = getenv('PETMART_DB_PASS') ?: '';

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        global $dbHost, $dbName, $dbUser, $dbPass;
        $pdo = new PDO('mysql:host='.$dbHost.';dbname='.$dbName.';charset=utf8mb4', $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
