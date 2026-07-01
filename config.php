<?php
/**
 * ========================================================
 * GRAND IMPERIAL HOTEL - DATABASE CONNECTION CONFIG
 * Target Platform: PHP 7.4 - PHP 8.x + PDO Extension
 * ========================================================
 */

// Konfigurasi Database Utama
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP biasanya kosong
define('DB_NAME', 'hotel_imperial');

// Set Header JSON Response untuk Seluruh API yang memuat file ini
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE, PUT");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Inisialisasi koneksi dengan driver PDO MySQL (lebih aman dari SQL Injection)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lempar Exception saat error query terjadi
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Kembalikan data dalam bentuk array asosiatif
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Matikan emulasi untuk memaksa native prepared statements
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // Kembalikan kode error 500 jika koneksi database gagal
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Koneksi database gagal dilakukan!",
        "error" => $e->getMessage()
    ]);
    exit();
}
