<?php
// config/db.php

$host = 'localhost';
$db   = 'kisan_setu';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // If the database does not exist, we try connecting to MySQL server to create it during setup
     if ($e->getCode() == 1049) {
         // database unknown, setup.php will handle this
     } else {
         throw new \PDOException($e->getMessage(), (int)$e->getCode());
     }
}
?>
