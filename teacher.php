<?php
session_start();
include "config.php";
require_once "xp.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "teacher") {
    header("Location: index.php");
    exit();
}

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
syncAllStudentsXp($conn);

/*function generateStudentPassword() {
    $letters = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";
    $digits = "0123456789";
    $chars = [
        $letters[random_int(0, strlen($letters) - 1)],
        $letters[random_int(0, strlen($letters) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $digits[random_int(0, strlen($digits) - 1)]
    ];

    shuffle($chars);
    return implode("", $chars);
}

function ensureStudentPasswordColumn($conn) {
    $column_check = $conn->query("SHOW COLUMNS FROM students LIKE 'password'");
    if ($column_check && $column_check->num_rows == 0) {
        $conn->query("ALTER TABLE students ADD password VARCHAR(100)");
    }
}

function ensureAllStudentsHavePasswords($conn) {
    $students_without_passwords = $conn->query("SELECT id FROM students WHERE password IS NULL OR password=''");
    if (!$students_without_passwords) {
        return;
    }

    while ($student = $students_without_passwords->fetch_assoc()) {
        $password = generateStudentPassword();
        $stmt = $conn->prepare("UPDATE students SET password=? WHERE id=?");
        $stmt->bind_param("si", $password, $student["id"]);
        $stmt->execute();
    }
}

ensureStudentPasswordColumn($conn);
ensureAllStudentsHavePasswords($conn);*/

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["set_password"])) {
    $student_id = $_POST["student_id"];
    $new_password = trim($_POST["new_password"]);
    
    if (!empty($new_password)) {
        $stmt = $conn->prepare("UPDATE students SET password=? WHERE id=?");
        $stmt->bind_param("si", $new_password, $student_id);
        if ($stmt->execute()) {
            $success = "Пароль для студента обновлён";
        } else {
            $error = "Ошибка обновления пароля";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["clear_students"])) {
    $conn->begin_transaction();

    try {
        $conn->query("DELETE FROM results");
        $conn->query("DELETE FROM students");
        $conn->commit();
        $success = "Студенты удалены";
    } catch (Throwable $e) {
        $conn->rollback();
        $error = "Ошибка очистки студентов: " . $e->getMessage();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["clear_tasks"])) {
    $conn->begin_transaction();

    try {
        $conn->query("DELETE FROM results");
        $conn->query("DELETE FROM tasks");
        syncAllStudentsXp($conn);
        $conn->commit();
        $success = "Задания удалены";
    } catch (Throwable $e) {
        $conn->rollback();
        $error = "Ошибка очистки заданий: " . $e->getMessage();
    }
}

$sql = "
SELECT students.fio, students.grp, students.xp, tasks.title, results.grade, results.attempts_used, tasks.max_attempts
FROM results
JOIN students ON results.student_id = students.id
JOIN tasks ON results.task_id = tasks.id
ORDER BY students.grp, students.fio, tasks.title
";

$result = $conn->query($sql);
$students = $conn->query("SELECT fio, grp, password FROM students ORDER BY grp, fio");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель преподавателя - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=6">
</head>
<body>
    <div class="custom-cursor"></div>
    <div class="app-header">
        Русский язык - Панель преподавателя
        <div class="logout-btn-wrapper">
            <a href="logout.php" class="logout-btn" data-logout-confirm>Выйти</a>
        </div>
    </div>

    <div class="teacher-container">
        <div class="teacher-actions">
            <button type="button" class="btn-primary" onclick="openStudentPasswords()">Пароли студентов</button>
            <a href="teacher_panel.php" class="teacher-action-link">Управление материалами</a>
            <form method="post" class="inline-form" onsubmit="return confirm('Вы действительно хотите удалить всех студентов? Это действие необратимо.');">
                <button type="submit" name="clear_students" class="delete-btn">Очистить студентов</button>
            </form>
            <form method="post" class="inline-form" onsubmit="return confirm('Вы действительно хотите удалить все задания? Это действие необратимо.');">
                <button type="submit" name="clear_tasks" class="delete-btn">Очистить задания</button>
            </form>
        </div>

        <?php if(isset($success)): ?>
            <div class="success-msg"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <table class="teacher-table">
            <tr>
                <th>ФИО</th>
                <th>Группа</th>
                <th>XP</th>
                <th>Задание</th>
                <th>Оценка</th>
                <th>Попытки</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row["fio"]) ?></td>
                <td><?= htmlspecialchars($row["grp"]) ?></td>
                <td><?= (int)$row["xp"] ?></td>
                <td><?= htmlspecialchars($row["title"]) ?></td>
                <td><?= htmlspecialchars($row["grade"]) ?></td>
                <td>
                    <?php if((int)($row["max_attempts"] ?? 0) > 0): ?>
                        <?= (int)($row["attempts_used"] ?? 0) ?> / <?= (int)$row["max_attempts"] ?>
                    <?php else: ?>
                        <?= (int)($row["attempts_used"] ?? 0) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div id="student-passwords-modal" class="modal-overlay" onclick="closeStudentPasswords(event)">
        <div class="modal-window" role="dialog" aria-modal="true" aria-labelledby="student-passwords-title">
            <div class="modal-header">
                <h2 id="student-passwords-title">Пароли студентов</h2>
                <button type="button" class="modal-close" onclick="closeStudentPasswords()">×</button>
            </div>

            <table class="teacher-table compact-table">
                <tr>
                    <th>ФИО</th>
                    <th>Группа</th>
                    <th>Пароль</th>
                </tr>

                <?php while($student = $students->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($student["fio"]) ?></td>
                    <td><?= htmlspecialchars($student["grp"]) ?></td>
                    <td><strong><?= htmlspecialchars($student["password"]) ?></strong></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>

    <?php include "logout_confirm.php"; ?>

    <script>
    function openStudentPasswords() {
        document.getElementById("student-passwords-modal").classList.add("is-open");
    }

    function closeStudentPasswords(event) {
        if (event && event.target.id !== "student-passwords-modal") {
            return;
        }

        document.getElementById("student-passwords-modal").classList.remove("is-open");
    }
    </script>
    <script src="js/cursor.js"></script>
</body>
</html>
