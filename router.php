<?php
// Use with PHP's built-in server:  php -S localhost:8000 router.php
// Blocks direct browser access to stored data and PHP helper files.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#^/(data|includes|database)/#', $path)) { http_response_code(403); echo 'Forbidden'; return true; }
return false;
