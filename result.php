<?php
session_start();
include "config.php";
require_once "xp.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? null) !== "student") {
    header("Location: index.php");
    exit();
}

$task_id = isset($_GET['task']) ? (int)$_GET['task'] : 1;

function ensureAttemptsColumns($conn) {
    $task_column_check = $conn->query("SHOW COLUMNS FROM tasks LIKE 'max_attempts'");
    if ($task_column_check && $task_column_check->num_rows == 0) {
        $conn->query("ALTER TABLE tasks ADD max_attempts INT NOT NULL DEFAULT 0");
    }

    $result_column_check = $conn->query("SHOW COLUMNS FROM results LIKE 'attempts_used'");
    if ($result_column_check && $result_column_check->num_rows == 0) {
        $conn->query("ALTER TABLE results ADD attempts_used INT NOT NULL DEFAULT 0");
        $conn->query("UPDATE results SET attempts_used=1 WHERE grade IS NOT NULL");
    }
}

ensureAttemptsColumns($conn);
ensureXpColumn($conn);

if (isset($_GET["type"])) {
    if ($_GET["type"] == "correct") {
        $_SESSION["correct"] = (int)($_SESSION["correct"] ?? 0) + 1;
    } else {
        $_SESSION["incorrect"] = (int)($_SESSION["incorrect"] ?? 0) + 1;
    }
    exit();
}

$correct = (int)($_SESSION["correct"] ?? 0);
$incorrect = (int)($_SESSION["incorrect"] ?? 0);
$total_questions = (int)($_SESSION["total_questions"] ?? 0);
$quiz_ends_at = (int)($_SESSION["quiz_ends_at"] ?? 0);
$is_timeout = isset($_GET["timeout"]) || ($quiz_ends_at > 0 && time() >= $quiz_ends_at);

if ($is_timeout && $total_questions > 0) {
    $_SESSION["quiz_timed_out"] = true;
    $incorrect = max($incorrect, $total_questions - $correct);
    $_SESSION["incorrect"] = $incorrect;
    $_SESSION["current_question"] = $total_questions;
}

$total = $total_questions > 0 ? $total_questions : $correct + $incorrect;
if ($total > 0) {
    $percent = ($correct / $total) * 100;

    if ($percent >= 90) {
        $grade = 5;
    } elseif ($percent >= 70) {
        $grade = 4;
    } elseif ($percent >= 50) {
        $grade = 3;
    } else {
        $grade = 2;
    }
} else {
    $grade = 2;
}

$grade_class = "grade-good";
if ($grade <= 2) {
    $grade_class = "grade-bad";
} elseif ($grade == 3) {
    $grade_class = "grade-medium";
}

$user = (int)$_SESSION["user_id"];
$max_attempts = 0;
$attempts_used = 0;
$attempt_limit_reached = false;
$attempt_saved = (bool)($_SESSION["attempt_saved"] ?? false);
$grade_xp = xpForGrade($grade);
$student_xp = 0;
$max_xp = getMaxXp($conn);

$task_result = $conn->query("SELECT max_attempts FROM tasks WHERE id=$task_id AND type='quiz'");
if ($task_result && $task_result->num_rows > 0) {
    $task = $task_result->fetch_assoc();
    $max_attempts = (int)($task["max_attempts"] ?? 0);
}

$check = $conn->query("SELECT id, attempts_used FROM results WHERE student_id=$user AND task_id=$task_id");

$result_id = 0;
if ($check && $check->num_rows > 0) {
    $existing_result = $check->fetch_assoc();
    $result_id = (int)$existing_result["id"];
    $attempts_used = (int)($existing_result["attempts_used"] ?? 0);
}

if (!$attempt_saved && $max_attempts > 0 && $attempts_used >= $max_attempts) {
    $attempt_limit_reached = true;
} elseif ($result_id > 0) {
    $new_attempts_used = $attempt_saved ? $attempts_used : $attempts_used + 1;
    $conn->query("UPDATE results SET correct=$correct, incorrect=$incorrect, grade=$grade, attempts_used=$new_attempts_used WHERE id=$result_id");
    $attempts_used = $new_attempts_used;
    $student_xp = syncStudentXp($conn, $user);
} else {
    $new_attempts_used = $attempt_saved ? 0 : 1;
    $conn->query("INSERT INTO results (student_id, task_id, correct, incorrect, grade, attempts_used) VALUES ($user, $task_id, $correct, $incorrect, $grade, $new_attempts_used)");
    $attempts_used = $new_attempts_used;
    $student_xp = syncStudentXp($conn, $user);
}

if ($attempt_limit_reached) {
    $grade_xp = 0;
    $student_xp = syncStudentXp($conn, $user);
}

if (!$attempt_limit_reached) {
    $_SESSION["attempt_saved"] = true;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=5">
</head>
<body>
    <div class="app-header">
        Русский язык
    </div>

    <div class="result-card <?= $grade_class ?>">
        <?php if($attempt_limit_reached): ?>
            <div class="timeout-msg">Лимит попыток для этого теста уже исчерпан. Результат не сохранён.</div>
        <?php endif; ?>
        <?php if($max_attempts > 0): ?>
            <div class="timeout-msg">Попытки: <?= min($attempts_used, $max_attempts) ?> из <?= $max_attempts ?>.</div>
        <?php endif; ?>
        <h2>Результат</h2>
        <?php if($is_timeout): ?>
            <div class="timeout-msg">Время теста истекло. Неотвеченные вопросы засчитаны как ошибки.</div>
        <?php endif; ?>
        
        <div class="result-stats">
            <div>
                <div class="stat-value"><?= $correct ?></div>
                <div class="stat-label">Правильно</div>
            </div>
            <div>
                <div class="stat-value"><?= $incorrect ?></div>
                <div class="stat-label">Неправильно</div>
            </div>
        </div>

        <div class="result-grade">
            Оценка: <?= $grade ?>
        </div>

        <div class="result-xp">
            <span>XP за оценку: <?= $grade_xp ?></span>
            <span>Всего XP: <?= $student_xp ?> / <?= $max_xp ?></span>
        </div>

        <a href="main.php" class="back-btn">Главный экран</a>
    </div>
</body>
</html>
