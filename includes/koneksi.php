
<?php

require_once __DIR__ . '/env.php';

$host = $_ENV['SUPABASE_DB_HOST'];
$port = $_ENV['SUPABASE_DB_PORT'];
$dbname = $_ENV['SUPABASE_DB_NAME'];
$user = $_ENV['SUPABASE_DB_USER'];
$password = $_ENV['SUPABASE_DB_PASSWORD'];

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    throw $e;
}
