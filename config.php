<?php
// Cấu hình kết nối CSDL - sửa lại cho đúng với máy của bạn
const DB_HOST = 'localhost';
const DB_NAME = 'nongsan';
const DB_USER = 'root';
const DB_PASS = '';

const SITE_NAME = 'Nông Sản Sạch';
const SHIP_FEE = 25000;          // phí giao hàng
const FREE_SHIP_FROM = 300000;   // miễn phí giao hàng từ mức này

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
