<?php
session_start();
include "config.php";

$id = (int)$_GET["id"];

$result = $conn->query("SELECT * FROM tasks WHERE id=$id AND type='theory'");
$theory = $result->fetch_assoc();

if (!$theory) {
    header("Location: main.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Теория - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=2">
</head>
<body>
    <div class="custom-cursor"></div>
    <div class="app-header">
        Русский язык
    </div>

    <div class="theory-container">
        <h2><?= htmlspecialchars($theory['title']) ?></h2>
        
        <div class="theory-content">
            <?= $theory['content'] ?>
        </div>

        <a href="main.php" class="theory-back">← Назад</a>
    </div>

    <script src="js/cursor.js"></script>
</body>
</html>
