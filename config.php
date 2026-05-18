<?php
$conn = new mysqli("localhost", "root", "", "learning_app");

if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>