<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Mengembalikan instance koneksi PDO tunggal (singleton).
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        die('Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database "' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '" sudah di-import.');
    }

    return $pdo;
}
