<?php
session_start();

if (!isset($_SESSION['questions']) || !isset($_SESSION['current_question'])) {
    header("Location: main.php");
    exit();
}

$questions = $_SESSION['questions'];
$current_index = $_SESSION['current_question'];
$total = $_SESSION['total_questions'];
$timer_minutes = (int)($_SESSION['timer_minutes'] ?? 0);
$quiz_ends_at = (int)($_SESSION['quiz_ends_at'] ?? 0);
$remaining_seconds = $quiz_ends_at > 0 ? max(0, $quiz_ends_at - time()) : 0;

if ($quiz_ends_at > 0 && $remaining_seconds <= 0) {
    $_SESSION['quiz_timed_out'] = true;
    $_SESSION['incorrect'] = max((int)$_SESSION['incorrect'], $total - (int)$_SESSION['correct']);
    $_SESSION['current_question'] = $total;
    header("Location: result.php?task=" . $_SESSION['current_task'] . "&timeout=1");
    exit();
}

if ($current_index >= $total) {
    header("Location: result.php?task=" . $_SESSION['current_task']);
    exit();
}

$question = $questions[$current_index];
$question_num = $current_index + 1;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Тест - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=2">
    <script>
        let taskId = <?= $_SESSION['current_task'] ?>;
        let currentIndex = <?= $current_index ?>;
        let remainingSeconds = <?= $remaining_seconds ?>;
        
        async function answer(num) {
            await fetch("quiz_check.php?answer=" + num + "&index=" + currentIndex);
            window.location = "quiz_question.php";
        }

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const rest = seconds % 60;
            return String(minutes).padStart(2, '0') + ':' + String(rest).padStart(2, '0');
        }

        function startTimer() {
            const timer = document.getElementById('quizTimer');
            if (!timer || remainingSeconds <= 0) {
                return;
            }

            timer.textContent = formatTime(remainingSeconds);
            const interval = setInterval(() => {
                remainingSeconds--;
                timer.textContent = formatTime(Math.max(remainingSeconds, 0));

                if (remainingSeconds <= 0) {
                    clearInterval(interval);
                    window.location = "result.php?task=" + taskId + "&timeout=1";
                }
            }, 1000);
        }

        document.addEventListener('DOMContentLoaded', startTimer);
    </script>
</head>
<body>
    <div class="custom-cursor"></div>
    <div class="app-header">
        Русский язык
    </div>

    <div class="quiz-container">
        <div class="quiz-header">
            <h2>Вопрос <?= $question_num ?>/<?= $total ?></h2>
            <?php if($timer_minutes > 0): ?>
                <div class="quiz-timer">
                    Осталось: <span id="quizTimer"><?= sprintf("%02d:%02d", floor($remaining_seconds / 60), $remaining_seconds % 60) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div id="question"><?= htmlspecialchars($question['text']) ?></div>

        <div class="quiz-buttons">
            <?php foreach($question['options'] as $idx => $option): ?>
                <button class="quiz-btn" onclick="answer(<?= $idx ?>)">
                    <?= htmlspecialchars($option) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <script src="js/cursor.js"></script>
</body>
</html>
