<?php
session_start();
include "config.php";
require_once "xp.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "teacher") {
    header("Location: index.php");
    exit();
}

$clear_edit_form = false;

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
ensureXpColumn($conn);

function buildQuizQuestions($conn) {
    $questions = [];
    $num_questions = (int)$_POST["num_questions"];

    for ($i = 1; $i <= $num_questions; $i++) {
        if (isset($_POST["question_text_$i"])) {
            $question_text = $conn->real_escape_string($_POST["question_text_$i"]);
            $options = [];
            for ($j = 1; $j <= 4; $j++) {
                if (isset($_POST["option_{$i}_{$j}"])) {
                    $options[] = $conn->real_escape_string($_POST["option_{$i}_{$j}"]);
                }
            }
            $correct = (int)$_POST["correct_$i"] - 1;

            $questions[] = [
                "text" => $question_text,
                "options" => $options,
                "correct" => $correct
            ];
        }
    }

    return $questions;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete_material"])) {
    $delete_id = (int)$_POST["delete_id"];
    $conn->query("DELETE FROM results WHERE task_id IN (SELECT id FROM tasks WHERE id=$delete_id AND created_by=999)");
    $conn->query("DELETE FROM tasks WHERE id=$delete_id AND created_by=999");
    syncAllStudentsXp($conn);
    $success = "Материал удален";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["create_theory"]) && !isset($_POST["update_theory"])) {
    $title = $conn->real_escape_string($_POST["theory_title"]);
    // Добавьте эту строку - не экранируем HTML, но сохраняем как есть
    $content = $_POST["theory_content"]; // Убираем real_escape_string
    
    // Используем prepared statement для безопасности
    $stmt = $conn->prepare("INSERT INTO tasks (title, type, content, created_by) VALUES (?, 'theory', ?, 999)");
    $stmt->bind_param("ss", $title, $content);
    
    if ($stmt->execute()) {
        $success = "Теоретический материал создан";
    } else {
        $error = "Ошибка: " . $conn->error;
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["create_quiz"]) && !isset($_POST["update_quiz"])) {
    $title = $conn->real_escape_string($_POST["quiz_title"]);
    $timer_minutes = max(0, (int)($_POST["timer_minutes"] ?? 0));
    $max_attempts = max(0, (int)($_POST["max_attempts"] ?? 0));
    $questions = buildQuizQuestions($conn);
    $content = json_encode($questions, JSON_UNESCAPED_UNICODE);
    $created_by = 999;
    
    if (json_last_error() === JSON_ERROR_NONE) {
        $sql = "INSERT INTO tasks (title, type, content, created_by, timer_minutes, max_attempts) VALUES ('$title', 'quiz', '$content', $created_by, $timer_minutes, $max_attempts)";
        if ($conn->query($sql)) {
            $success = "Тест создан";
        } else {
            $error = "Ошибка БД: " . $conn->error;
        }
    } else {
        $error = "Ошибка JSON: " . json_last_error_msg();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_theory"])) {
    $edit_id = (int)$_POST["edit_id"];
    $title = $conn->real_escape_string($_POST["theory_title"]);
    $content = $_POST["theory_content"]; // Убираем real_escape_string
    
    $stmt = $conn->prepare("UPDATE tasks SET title=?, content=? WHERE id=? AND type='theory' AND created_by=999");
    $stmt->bind_param("ssi", $title, $content, $edit_id);
    
    if ($stmt->execute()) {
        $success = "Теоретический материал обновлён";
        $clear_edit_form = true;
    } else {
        $error = "Ошибка: " . $conn->error;
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_quiz"])) {
    $edit_id = (int)$_POST["edit_id"];
    $title = $conn->real_escape_string($_POST["quiz_title"]);
    $timer_minutes = max(0, (int)($_POST["timer_minutes"] ?? 0));
    $max_attempts = max(0, (int)($_POST["max_attempts"] ?? 0));
    $questions = buildQuizQuestions($conn);
    $content = json_encode($questions, JSON_UNESCAPED_UNICODE);

    if (json_last_error() === JSON_ERROR_NONE) {
        if ($conn->query("UPDATE tasks SET title='$title', content='$content', timer_minutes=$timer_minutes, max_attempts=$max_attempts WHERE id=$edit_id AND type='quiz' AND created_by=999")) {
            $success = "Тесты изменены";
            $clear_edit_form = true;
        } else {
            $error = "DB error: " . $conn->error;
        }
    } else {
        $error = "JSON error: " . json_last_error_msg();
    }
}

$edit_material = null;
$edit_questions = [];
if (!$clear_edit_form && isset($_GET["edit_id"])) {
    $edit_id = (int)$_GET["edit_id"];
    $edit_result = $conn->query("SELECT * FROM tasks WHERE id=$edit_id AND created_by=999");
    if ($edit_result && $edit_result->num_rows > 0) {
        $edit_material = $edit_result->fetch_assoc();
        if ($edit_material["type"] == "quiz") {
            $edit_questions = json_decode($edit_material["content"], true);
            if (!is_array($edit_questions)) {
                $edit_questions = [];
            }
        }
    }
}

$my_materials = $conn->query("SELECT * FROM tasks WHERE created_by = 999 ORDER BY id DESC");
$all_materials = $conn->query("SELECT t.*, s.fio FROM tasks t LEFT JOIN students s ON t.created_by = s.id ORDER BY t.id DESC");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель преподавателя - Русский язык</title>
    <link rel="stylesheet" href="css/style.css?v=6">
    <style>
        .image-upload {
            margin-top: 10px;
            padding: 10px;
            background: #f5f7fa;
            border-radius: 10px;
        }
        
        .image-preview {
            margin-top: 10px;
            max-width: 100%;
            max-height: 200px;
            display: none;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 10px;
        }
        
        .insert-image-btn {
            background: #6c757d;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .insert-image-btn:hover {
            background: #5a6268;
        }
        
        .editor-toolbar {
            margin-bottom: 10px;
            padding: 5px;
            background: #f5f7fa;
            border-radius: 10px;
        }
        
        .editor-toolbar button {
            background: white;
            border: 1px solid #e0e5ec;
            padding: 5px 10px;
            margin-right: 5px;
            cursor: pointer;
            border-radius: 5px;
        }
        
        .editor-toolbar button:hover {
            background: #0d47a1;
            color: white;
        }

        .rich-editor {
            width: 100%;
            min-height: 280px;
            padding: 10px;
            border: 2px solid #e0e5ec;
            border-radius: 10px;
            background: white;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
            overflow-y: auto;
        }

        .rich-editor:focus {
            border-color: #0d47a1;
        }

        .rich-editor:empty::before {
            content: attr(data-placeholder);
            color: #888;
        }
    </style>
</head>
<body>
    <div class="app-header">
        Русский язык - Панель преподавателя
        <div class="logout-btn-wrapper">
            <a href="logout.php" class="logout-btn" data-logout-confirm>Выйти</a>
        </div>
    </div>
    
    <div class="teacher-panel">
        <div class="nav-links">
            <a href="teacher.php">Просмотр результатов</a>
            <a href="main.php">На главную</a>
        </div>
        
        <?php if(isset($success)): ?>
            <div class="success-msg">+ <?= $success ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="error-msg">! <?= $error ?></div>
        <?php endif; ?>
        
        <div class="panel-section">
            <h2>Создать теоретический материал</h2>
            <form method="POST" id="theoryForm">
                <?php if($edit_material && $edit_material["type"] == "theory"): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_material['id'] ?>">
                    <input type="hidden" name="update_theory" value="1">
                <?php endif; ?>
                <div class="form-group">
                    <label>Название темы</label>
                    <input type="text" name="theory_title" required placeholder="Например: Имя существительное">
                </div>
                <div class="form-group">
                    <label>Содержание</label>
                    <div class="editor-toolbar">
                        <button type="button" onclick="insertTag('bold')">B</button>
                        <button type="button" onclick="insertTag('italic')">I</button>
                        <button type="button" onclick="insertTag('underline')">U</button>
                        <button type="button" onclick="insertImage()">Вставить картинку</button>
                    </div>
                    <input type="hidden" name="theory_content" id="theoryContent" required>
                    <div id="theoryEditor" class="rich-editor" contenteditable="true" data-placeholder="Введите теоретический материал..."></div>
                    <div class="image-upload" style="display:none;" id="imageUpload">
                        <input type="file" id="imageFile" accept="image/*">
                        <button type="button" onclick="uploadImage()" class="insert-image-btn">Загрузить и вставить</button>
                        <div id="imagePreview" class="image-preview"></div>
                    </div>
                </div>
                <button type="submit" name="create_theory" class="btn-primary">Создать материал</button>
            </form>
        </div>
        
        <div class="panel-section">
            <h2>Создать тест</h2>
            <form method="POST" id="quizForm">
                <?php if($edit_material && $edit_material["type"] == "quiz"): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_material['id'] ?>">
                    <input type="hidden" name="update_quiz" value="1">
                <?php endif; ?>
                <div class="form-group">
                    <label>Название теста</label>
                    <input type="text" name="quiz_title" required placeholder="Например: Тест по теме 1">
                </div>

                <div class="form-group">
                    <label>Лимит времени (минуты)</label>
                    <input type="number" name="timer_minutes" min="0" max="300" value="0" required>
                    <small>Оставьте 0, чтобы запустить тест без таймера.</small>
                </div>

                <div class="form-group">
                    <label>Лимит попыток</label>
                    <input type="number" name="max_attempts" min="0" max="100" value="0" required>
                    <small>Оставьте 0, чтобы не ограничивать количество попыток.</small>
                </div>
                
                <div class="form-group">
                    <label>Количество вопросов</label>
                    <input type="number" id="numQuestions" name="num_questions" min="1" max="100" value="3" required>
                    <button type="button" onclick="generateQuestions()" class="add-question">Сгенерировать вопросы</button>
                </div>
                
                <div id="questionsContainer"></div>
                
                <button type="submit" name="create_quiz" class="btn-primary">Создать тест</button>
            </form>
        </div>
        
        <div class="panel-section">
            <h2>Мои материалы</h2>
            <div class="materials-list">
                <?php if($my_materials && $my_materials->num_rows > 0): ?>
                    <?php while($row = $my_materials->fetch_assoc()): ?>
                        <div class="material-item">
                            <div class="material-info">
                                <h4><?= htmlspecialchars($row['title']) ?></h4>
                                <p>Тип: <?= $row['type'] == 'theory' ? 'Теория' : 'Викторина' ?><?php if($row['type'] == 'quiz' && (int)$row['timer_minutes'] > 0): ?> | Таймер: <?= (int)$row['timer_minutes'] ?> мин.<?php endif; ?><?php if($row['type'] == 'quiz' && (int)($row['max_attempts'] ?? 0) > 0): ?> | Попыток: <?= (int)$row['max_attempts'] ?><?php endif; ?> | Создан: <?= $row['created_at'] ?></p>
                            </div>
                            <div>
                            <a href="teacher_panel.php?edit_id=<?= $row['id'] ?>" class="edit-btn">Изменить</a>
                            <form class="forgot-pass" method="POST" style="margin:0" onsubmit="return confirm('Удалить этот материал?');">
                                <input type="hidden" name="delete_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="delete_material" class="delete-btn">Удалить</button>
                                </div>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #666;">У вас пока нет созданных материалов</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="panel-section">
            <h2>Все материалы</h2>
            <div class="materials-list">
                <?php if($all_materials && $all_materials->num_rows > 0): ?>
                    <?php while($row = $all_materials->fetch_assoc()): ?>
                        <div class="material-item">
                            <div class="material-info">
                                <h4><?= htmlspecialchars($row['title']) ?></h4>
                                <p>Тип: <?= $row['type'] == 'theory' ? 'Теория' : 'Викторина' ?><?php if($row['type'] == 'quiz' && (int)$row['timer_minutes'] > 0): ?> | Таймер: <?= (int)$row['timer_minutes'] ?> мин.<?php endif; ?><?php if($row['type'] == 'quiz' && (int)($row['max_attempts'] ?? 0) > 0): ?> | Попыток: <?= (int)$row['max_attempts'] ?><?php endif; ?> | Автор: <?= $row['fio'] ? htmlspecialchars($row['fio']) : 'Система' ?> | Создан: <?= $row['created_at'] ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #666;">Материалов пока нет</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include "logout_confirm.php"; ?>

    <script>
        function generateQuestions() {
            let num = document.getElementById('numQuestions').value;
            let container = document.getElementById('questionsContainer');
            container.innerHTML = '';
            
            for (let i = 1; i <= num; i++) {
                container.innerHTML += `
                    <div class="question-block">
                        <h4>Вопрос ${i}</h4>
                        <div class="form-group">
                            <label>Текст вопроса</label>
                            <input type="text" name="question_text_${i}" required placeholder="Введите вопрос">
                        </div>
                        <div class="form-group">
                            <label>Вариант 1</label>
                            <input type="text" name="option_${i}_1" required placeholder="Вариант ответа">
                        </div>
                        <div class="form-group">
                            <label>Вариант 2</label>
                            <input type="text" name="option_${i}_2" required placeholder="Вариант ответа">
                        </div>
                        <div class="form-group">
                            <label>Вариант 3</label>
                            <input type="text" name="option_${i}_3" required placeholder="Вариант ответа">
                        </div>
                        <div class="form-group">
                            <label>Вариант 4</label>
                            <input type="text" name="option_${i}_4" required placeholder="Вариант ответа">
                        </div>
                        <div class="form-group">
                            <label>Правильный ответ (номер варианта)</label>
                            <select name="correct_${i}" required>
                                <option value="1">Вариант 1</option>
                                <option value="2">Вариант 2</option>
                                <option value="3">Вариант 3</option>
                                <option value="4">Вариант 4</option>
                            </select>
                        </div>
                    </div>
                `;
            }
        }
        
        function insertTag(tag) {
            let editor = document.getElementById('theoryEditor');
            editor.focus();
            document.execCommand(tag, false, null);
            syncTheoryContent();
        }

        function syncTheoryContent() {
            let content = document.getElementById('theoryEditor').innerHTML;
            // Сохраняем HTML как есть, включая переносы строк и пробелы
            document.getElementById('theoryContent').value = content;
        }

        // Добавьте обработчик для сохранения пробелов и переносов при вставке текста
        document.getElementById('theoryEditor').addEventListener('paste', function(e) {
            e.preventDefault();
            let text = (e.originalEvent || e).clipboardData.getData('text/plain');
            // Сохраняем форматирование текста
            document.execCommand('insertHTML', false, text.replace(/\n/g, '<br>'));
        });

        document.getElementById('theoryEditor').addEventListener('input', syncTheoryContent);
        
        function insertImage() {
            let uploadDiv = document.getElementById('imageUpload');
            if (uploadDiv.style.display === 'none') {
                uploadDiv.style.display = 'block';
            } else {
                uploadDiv.style.display = 'none';
                document.getElementById('imageFile').value = '';
                document.getElementById('imagePreview').style.display = 'none';
            }
        }
        
        function uploadImage() {
            let fileInput = document.getElementById('imageFile');
            let file = fileInput.files[0];
            
            if (!file) {
                alert('Выберите файл');
                return;
            }
            
            if (!file.type.match('image.*')) {
                alert('Выберите изображение');
                return;
            }

            let formData = new FormData();
            formData.append('image', file);

            fetch('upload_theory_image.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    throw new Error(data.message || 'Ошибка загрузки');
                }

                let imgTag = '<img src="' + data.url + '" alt="Изображение" style="max-width:100%; text-align: center; height:auto; margin:10px 0;">';
                let editor = document.getElementById('theoryEditor');
                editor.focus();
                document.execCommand('insertHTML', false, imgTag);
                document.getElementById('imageUpload').style.display = 'none';
                document.getElementById('imageFile').value = '';
                document.getElementById('imagePreview').style.display = 'none';
                syncTheoryContent();
            })
            .catch(error => {
                alert(error.message || 'Не удалось загрузить изображение');
            });
        }
        
        const editMaterial = <?= json_encode($edit_material, JSON_UNESCAPED_UNICODE) ?: 'null' ?>;
        const editQuestions = <?= json_encode($edit_questions, JSON_UNESCAPED_UNICODE) ?: '[]' ?>;

        if (editMaterial && editMaterial.type === 'theory') {
            document.querySelector('[name="theory_title"]').value = editMaterial.title || '';
            document.getElementById('theoryEditor').innerHTML = editMaterial.content || '';
            syncTheoryContent();
            document.querySelector('#theoryForm .btn-primary').textContent = 'Сохранить изменения';
            document.getElementById('theoryForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        if (editMaterial && editMaterial.type === 'quiz') {
            document.querySelector('[name="quiz_title"]').value = editMaterial.title || '';
            document.querySelector('[name="timer_minutes"]').value = editMaterial.timer_minutes || 0;
            document.querySelector('[name="max_attempts"]').value = editMaterial.max_attempts || 0;
            document.getElementById('numQuestions').value = editQuestions.length || 1;
            document.querySelector('#quizForm .btn-primary').textContent = 'Сохранить изменения';
            document.getElementById('quizForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        generateQuestions();

        if (editMaterial && editMaterial.type === 'quiz') {
            editQuestions.forEach((question, index) => {
                const questionNumber = index + 1;
                const options = Array.isArray(question.options) ? question.options : [];
                document.querySelector(`[name="question_text_${questionNumber}"]`).value = question.text || '';
                for (let optionNumber = 1; optionNumber <= 4; optionNumber++) {
                    document.querySelector(`[name="option_${questionNumber}_${optionNumber}"]`).value = options[optionNumber - 1] || '';
                }
                document.querySelector(`[name="correct_${questionNumber}"]`).value = String(Number(question.correct) + 1);
            });
        }
    </script>
</body>
</html>
