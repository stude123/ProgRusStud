<?php

session_start();
include "config.php";
require_once "xp.php";

$is_teacher = isset($_SESSION["role"]) && $_SESSION["role"] === "teacher";
$user = $_SESSION["user_id"] ?? null;

if (!$is_teacher && !$user) {
    header("Location: index.php");
    exit();
}

// Проверяем существование таблицы tasks
$table_check = $conn->query("SHOW TABLES LIKE 'tasks'");
if ($table_check->num_rows == 0) {
    // Если таблицы нет, выводим сообщение
    echo "<div style='text-align: center; padding: 50px;'>Ошибка: таблица tasks не найдена. Выполните SQL запрос для создания структуры БД.</div>";
    exit();
}

$timer_column_check = $conn->query("SHOW COLUMNS FROM tasks LIKE 'timer_minutes'");
if ($timer_column_check && $timer_column_check->num_rows == 0) {
    $conn->query("ALTER TABLE tasks ADD timer_minutes INT NOT NULL DEFAULT 0");
}

$attempts_task_column_check = $conn->query("SHOW COLUMNS FROM tasks LIKE 'max_attempts'");
if ($attempts_task_column_check && $attempts_task_column_check->num_rows == 0) {
    $conn->query("ALTER TABLE tasks ADD max_attempts INT NOT NULL DEFAULT 0");
}

$attempts_result_column_check = $conn->query("SHOW COLUMNS FROM results LIKE 'attempts_used'");
if ($attempts_result_column_check && $attempts_result_column_check->num_rows == 0) {
    $conn->query("ALTER TABLE results ADD attempts_used INT NOT NULL DEFAULT 0");
    $conn->query("UPDATE results SET attempts_used=1 WHERE grade IS NOT NULL");
}

ensureXpColumn($conn);

// Получаем все задания (теорию и практику)
$theory_tasks = $conn->query("SELECT * FROM tasks WHERE type='theory' ORDER BY id");
$quiz_tasks = $conn->query("SELECT * FROM tasks WHERE type='quiz' ORDER BY id");

// Получаем оценки студента
$grades = [];
$attempts = [];
$student_xp = 0;
$max_xp = getMaxXp($conn);
$xp_percent = 0;

if (!$is_teacher && $user) {
    $student_xp = syncStudentXp($conn, (int)$user);
    $xp_percent = $max_xp > 0 ? min(100, round(($student_xp / $max_xp) * 100)) : 0;
    $res = $conn->query("SELECT * FROM results WHERE student_id=" . (int)$user);

    while($row = $res->fetch_assoc()) {
        $grades[$row["task_id"]] = $row["grade"];
        $attempts[$row["task_id"]] = (int)($row["attempts_used"] ?? 0);
    }
}

function getGradeClass($grade) {
    if ($grade <= 2) {
        return "grade-bad";
    }

    if ($grade == 3) {
        return "grade-medium";
    }

    return "grade-good";
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Русский язык - Главная</title>
    <link rel="stylesheet" href="css/style.css?v=6">
</head>
<body>
    <div class="custom-cursor"></div>
    <div class="app-header">
        Русский язык
        <div class="logout-btn-wrapper">
            <a href="logout.php" class="logout-btn" data-logout-confirm>Выйти</a>
        </div>
    </div>

    <div class="container">
        <?php if($is_teacher): ?>
            <div class="teacher-return">
                <a href="teacher_panel.php" >Вернуться на панель преподавателя</a>
            </div>
        <?php else: ?>
            <div class="xp-panel">
                <div class="xp-panel-header">
                    <span>Опыт</span>
                    <strong><?= $student_xp ?> / <?= $max_xp ?> XP</strong>
                </div>
                <div class="xp-progress" aria-label="Прогресс опыта">
                    <div class="xp-progress-fill" style="width: <?= $xp_percent ?>%;"></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="section">
            <h3>Теория</h3>
            <div class="cards">
                <?php if($theory_tasks && $theory_tasks->num_rows > 0): ?>
                    <?php while($theory = $theory_tasks->fetch_assoc()): ?>
                        <div class="card" onclick="location.href='theory.php?id=<?= $theory['id'] ?>'">
                            <?= htmlspecialchars($theory['title']) ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card" style="cursor: default;">Теория временно отсутствует</div>
                <?php endif; ?>
            </div>
        </div>
        

        <div class="section">
            <h3>Практика</h3>
            <div class="cards">
                <?php if($quiz_tasks && $quiz_tasks->num_rows > 0): ?>
                    <?php while($quiz = $quiz_tasks->fetch_assoc()): ?>
                        <div class="card" onclick="location.href='quiz.php?task=<?= $quiz['id'] ?>'">
                            <?= htmlspecialchars($quiz['title']) ?>
                            <?php if((int)($quiz['timer_minutes'] ?? 0) > 0): ?>
                                <div class="card-meta">Таймер: <?= (int)$quiz['timer_minutes'] ?> мин.</div>
                            <?php endif; ?>
                            <?php if((int)($quiz['max_attempts'] ?? 0) > 0): ?>
                                <div class="card-meta">Попытки: <?= (int)($attempts[$quiz['id']] ?? 0) ?> / <?= (int)$quiz['max_attempts'] ?></div>
                            <?php endif; ?>
                            <?php if(isset($grades[$quiz['id']])): ?>
                                <div class="grade <?= getGradeClass($grades[$quiz['id']]) ?>"><?= $grades[$quiz['id']] ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card" style="cursor: default;">Практика временно отсутствует</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include "logout_confirm.php"; ?>
    <script src="js/cursor.js"></script>
</body>
</html>

