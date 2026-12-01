
<?php

$host = $_ENV['DB_HOST'] ?? 'localhost';
$dbname = $_ENV['DB_NAME'] ?? 'inv';
$username = $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASS'] ?? '';

$conn = new mysqli(
    $host,
    $username,
    $password,
    $dbname
);

if ($conn->connect_error) {
    error_log('Database connection error: ' . $conn->connect_error);
    throw new RuntimeException('Database connection failed.');
}

$conn->set_charset('utf8mb4');

return $conn;
