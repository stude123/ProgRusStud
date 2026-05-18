<?php

function ensureXpColumn($conn) {
    $column_check = $conn->query("SHOW COLUMNS FROM students LIKE 'xp'");
    if ($column_check && $column_check->num_rows == 0) {
        $conn->query("ALTER TABLE students ADD xp INT NOT NULL DEFAULT 0");
    }
}

function xpForGrade($grade) {
    switch ((int)$grade) {
        case 5:
            return 10;
        case 4:
            return 8;
        case 3:
            return 5;
        default:
            return 0;
    }
}

function getMaxXp($conn) {
    $result = $conn->query("SELECT COUNT(*) AS quiz_count FROM tasks WHERE type='quiz'");
    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int)($row["quiz_count"] ?? 0) * 10;
}

function syncStudentXp($conn, $student_id) {
    ensureXpColumn($conn);

    $student_id = (int)$student_id;
    $xp = 0;

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(
            CASE grade
                WHEN 5 THEN 10
                WHEN 4 THEN 8
                WHEN 3 THEN 5
                ELSE 0
            END
        ), 0) AS xp
        FROM results
        WHERE student_id=? AND grade IS NOT NULL
    ");

    if ($stmt) {
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $row = $result->fetch_assoc();
            $xp = (int)($row["xp"] ?? 0);
        }
        $stmt->close();
    }

    $update = $conn->prepare("UPDATE students SET xp=? WHERE id=?");
    if ($update) {
        $update->bind_param("ii", $xp, $student_id);
        $update->execute();
        $update->close();
    }

    return $xp;
}

function syncAllStudentsXp($conn) {
    ensureXpColumn($conn);

    $students = $conn->query("SELECT id FROM students");
    if (!$students) {
        return;
    }

    while ($student = $students->fetch_assoc()) {
        syncStudentXp($conn, (int)$student["id"]);
    }
}

?>
