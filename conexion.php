<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "helppet";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset para evitar problemas con UUIDs
$conn->set_charset("utf8mb4");
?>