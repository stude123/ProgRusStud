<?php
session_start();
include "config.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? null) !== "student") {
    header("Location: index.php");
    exit();
}

function ensureTimerColumn($conn) {
    $column_check = $conn->query("SHOW COLUMNS FROM tasks LIKE 'timer_minutes'");
    if ($column_check && $column_check->num_rows == 0) {
        $conn->query("ALTER TABLE tasks ADD timer_minutes INT NOT NULL DEFAULT 0");
    }
}

ensureTimerColumn($conn);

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

$task_id = isset($_GET['task']) ? (int)$_GET['task'] : 1;

$task_result = $conn->query("SELECT * FROM tasks WHERE id=$task_id AND type='quiz'");
$task = $task_result->fetch_assoc();

if (!$task) {
    header("Location: main.php");
    exit();
}

$user = (int)$_SESSION["user_id"];
$max_attempts = (int)($task["max_attempts"] ?? 0);
$attempts_used = 0;

$attempt_result = $conn->query("SELECT attempts_used FROM results WHERE student_id=$user AND task_id=$task_id");
if ($attempt_result && $attempt_result->num_rows > 0) {
    $attempt_row = $attempt_result->fetch_assoc();
    $attempts_used = (int)($attempt_row["attempts_used"] ?? 0);
}

if ($max_attempts > 0 && $attempts_used >= $max_attempts) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Лимит попыток - Русский язык</title>
        <link rel="stylesheet" href="css/style.css?v=2">
    </head>
    <body>
        <div class="app-header">
            Русский язык
        </div>

        <div class="result-card grade-bad">
            <h2>Попытки закончились</h2>
            <div class="timeout-msg">Вы уже использовали все попытки для этого теста: <?= $attempts_used ?> из <?= $max_attempts ?>.</div>
            <a href="main.php" class="back-btn">Главный экран</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$questions = json_decode($task['content'], true);
if (is_array($questions)) {
    shuffle($questions);
}

$_SESSION['current_task'] = $task_id;
$_SESSION['correct'] = 0;
$_SESSION['incorrect'] = 0;
$_SESSION['current_question'] = 0;
$_SESSION['questions'] = $questions;
$_SESSION['total_questions'] = count($questions);
$_SESSION['timer_minutes'] = (int)($task['timer_minutes'] ?? 0);
$_SESSION['quiz_started_at'] = time();
$_SESSION['quiz_ends_at'] = $_SESSION['timer_minutes'] > 0 ? time() + ($_SESSION['timer_minutes'] * 60) : 0;
$_SESSION['quiz_timed_out'] = false;
$_SESSION['attempt_saved'] = false;

header("Location: quiz_question.php");
?>
