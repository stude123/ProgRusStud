CREATE DATABASE learning_app;
USE learning_app;

-- студенты
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fio VARCHAR(255),
    grp VARCHAR(50),
    password VARCHAR(100),
    xp INT NOT NULL DEFAULT 0
);

-- задания
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    type ENUM('theory', 'quiz') NOT NULL,
    content LONGTEXT,
    created_by INT DEFAULT 999,
    timer_minutes INT NOT NULL DEFAULT 0,
    max_attempts INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- результаты
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    task_id INT,
    correct INT,
    incorrect INT,
    grade INT,
    attempts_used INT NOT NULL DEFAULT 0,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (task_id) REFERENCES tasks(id)
);
