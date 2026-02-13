<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'vision_lt');
define('DB_USER', 'root');
define('DB_PASS', '');

function get_db_connection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // For this demo, if DB is not available, we can return null or handle gracefully
        // In a real app, you'd show an error page.
        return null;
    }
}
