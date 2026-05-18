<?php
session_start();

if (isset($_GET['answer']) && isset($_GET['index'])) {
    if (!isset($_SESSION['questions'], $_SESSION['current_question'], $_SESSION['total_questions'])) {
        exit();
    }

    $total = (int)$_SESSION['total_questions'];
    $quiz_ends_at = (int)($_SESSION['quiz_ends_at'] ?? 0);

    if ($quiz_ends_at > 0 && time() >= $quiz_ends_at) {
        $_SESSION['quiz_timed_out'] = true;
        $_SESSION['incorrect'] = max((int)$_SESSION['incorrect'], $total - (int)$_SESSION['correct']);
        $_SESSION['current_question'] = $total;
        exit();
    }

    $answer = (int)$_GET['answer'];
    $index = (int)$_GET['index'];

    if ($index !== (int)$_SESSION['current_question'] || $index < 0 || $index >= $total) {
        exit();
    }
    
    $questions = $_SESSION['questions'];
    $correct_answer = $questions[$index]['correct'];
    
    if ($answer == $correct_answer) {
        $_SESSION['correct']++;
    } else {
        $_SESSION['incorrect']++;
    }
    
    $_SESSION['current_question']++;
}
?>
