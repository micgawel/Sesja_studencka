<?php
$host = 'localhost';
$port = '5432';
$dbname = 'sesja_egzaminacyjna';
$user = 'postgres';
$pass = 'student'; 

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Błąd połączenia z bazą PostgreSQL: " . $e->getMessage());
}
?>