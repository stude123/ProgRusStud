<?php
session_start();
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["teacher_pass"])) {
        if ($_POST["teacher_pass"] === "teacherhiik") {
            $_SESSION["role"] = "teacher";
            unset($_SESSION["user_id"]);
            unset($_SESSION["fio"]);
            header("Location: teacher.php");
            exit();
        }

        $teacher_error = "Неверный пароль";
    } else {
        $fio = trim($_POST["fio"]);
        $grp = trim($_POST["grp"]);
        $password = trim($_POST["password"]);

        $stmt = $conn->prepare("SELECT * FROM students WHERE fio=? AND grp=?");
        $stmt->bind_param("ss", $fio, $grp);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if ($password !== $user["password"]) {
                $student_error = "Неверный пароль студента";
            } else {
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["fio"] = $user["fio"];
                $_SESSION["role"] = "student";

                header("Location: main.php");
                exit();
            }
        }  else {
            // Студент не найден - регистрируем нового с его паролем
            $insert_stmt = $conn->prepare("INSERT INTO students (fio, grp, password) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $fio, $grp, $password);
            
            if ($insert_stmt->execute()) {
                // Получаем ID нового студента
                $new_id = $conn->insert_id;
                
                // Автоматически входим в систему
                $_SESSION["user_id"] = $new_id;
                $_SESSION["fio"] = $fio;
                $_SESSION["role"] = "student";
                
                header("Location: main.php");
                exit();
            } else {
                $student_error = "Ошибка регистрации. Попробуйте еще раз.";
            }
    }
}
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=4">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-right">
                <div  style="text-align: center;"><h2>Русский язык</h2><sup>для студентов</sup></div>
                <h3>Вход</h3>
                <?php if(isset($student_success)): ?>
                    <div class="success-msg"><?= htmlspecialchars($student_success) ?></div>
                <?php endif; ?>
                <?php if(isset($student_error)): ?>
                    <div class="error-msg"><?= htmlspecialchars($student_error) ?></div>
                <?php endif; ?>
                <form method="post" class="login-form">
                    <input type="text" name="fio" placeholder="ФИО" required>
                    <input type="text" name="grp" placeholder="Группа" required>
                    <input type="password" name="password" placeholder="Пароль" required>
                    <p class="forgot-pass" onclick="showMessForgon()">
                        Забыл пароль
                    </p>
                   
                    <button type="submit">Войти</button>
                </form>
                <p class="teacher-link" onclick="showTeacherLogin()">
                    Я преподаватель
                </p>
            </div>
        </div>
    </div>
    <script>
    function showTeacherLogin() {

        document
            .getElementById("teacherPopup")
            .classList.add("active");
    }

    function closeTeacherLogin() {

        document
            .getElementById("teacherPopup")
            .classList.remove("active");
    }

    function checkTeacher() {

        let pass = document.getElementById("teacher-pass").value;

        let form = document.createElement("form");

        form.method = "post";
        form.style.display = "none";

        let input = document.createElement("input");

        input.type = "hidden";
        input.name = "teacher_pass";
        input.value = pass;

        form.appendChild(input);

        document.body.appendChild(form);

        form.submit();
    }

    document
        .getElementById("teacherPopup")
        .addEventListener("click", (e) => {

            if (e.target.id === "teacherPopup") {
                closeTeacherLogin();
            }
    });

    function showMessForgon() {

    document
        .getElementById("forgotPopup")
        .classList.add("active");
    }

    function closePopup() {

        document
            .getElementById("forgotPopup")
            .classList.remove("active");
    }
    </script>
    <div class="custom-popup" id="forgotPopup">
            <div class="popup-box">
                <p>Уточните пароль у преподавателя.</p>
                <button onclick="closePopup()">
                                Понятно
                </button>
        </div>
    </div>
    <!-- Popup -->
    <div class="teacher-popup" id="teacherPopup">
        <div class="teacher-popup-box">
            <h3>Вход для преподавателя</h3>
            <input
            type="password"
            id="teacher-pass"
            placeholder="Введите пароль"
            >
            <div class="teacher-popup-buttons">
                <button onclick="checkTeacher()">
                Войти
                </button>
                <button
                class="close-btn"
                onclick="closeTeacherLogin()"
                >
                    Отмена
                </button>
            </div>
        </div>
    </div>
</body>
</html>