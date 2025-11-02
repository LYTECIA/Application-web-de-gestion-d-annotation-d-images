<?php
$host = 'localhost';
$db   = 'projetweb2';
$user = 'lytecialynda';
$pass = 'lytn0210110605'; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    exit('Erreur : ' . $e->getMessage());
}
?>
