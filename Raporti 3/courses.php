
<?php
require_once "auth.php";

$courses = [];

if ($role === "student") {

    $sql = "SELECT c.course_id, c.name, c.code, c.credits, c.semester
            FROM courses c
            INNER JOIN enrollments e ON c.course_id = e.course_id
            INNER JOIN students s ON e.student_id = s.student_id
            WHERE s.user_id = ?
            ORDER BY c.semester, c.name";

} elseif ($role === "profesor") {

    $sql = "SELECT c.course_id, c.name, c.code, c.credits, c.semester
            FROM courses c
            INNER JOIN professors p ON c.professor_id = p.professor_id
            WHERE p.user_id = ?
            ORDER BY c.semester, c.name";

} elseif ($role === "admin") {

    $sql = "SELECT course_id, name, code, credits, semester
            FROM courses
            ORDER BY semester, name";

} else {

    http_response_code(403);
    exit("Nuk keni autorizim.");
}

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    exit("Gabim gjatë marrjes së lëndëve.");
}

if ($role !== "admin") {
    $stmt->bind_param("i", $userId);
}

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lëndët - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css">
    <style>

        .semester-panel {
            margin: 18px 0;
            padding: 18px;
            border: 1px solid #f1c9e2;
            border-radius: 12px;
        }

        .semester-panel summary {
            cursor: pointer;
            font-weight: 700;
            color: #b91678;
        }

        .semester-panel .dashboard-grid {
            margin-top: 16px;
        }

        .semester-panel > p {
            margin-top: 12px;
        }

    </style>

</head>

<body>

<header>

    <nav class="navbar" style="display:flex; justify-content:flex-end;">

        <a href="dashboard.php" class="login-btn">
            Kthehu
        </a>

    </nav>

</header>

<main class="dashboard">

    <h1>Lëndët e mia</h1>

    <p>Lista e lëndëve të regjistruara në sistem.</p>

    <?php for ($semester = 1; $semester <= 6; $semester++): ?>

        <?php

        $semesterCourses = array_filter(
            $courses,
            fn($course) => (int)$course["semester"] === $semester
        );

        ?>

        <details class="semester-panel"
                 <?= $semester === 5 ? "open" : "" ?>>

            <summary>

                Semestri <?= $semester ?>

                · <?= count($semesterCourses) ?> lëndë

            </summary>

            <?php if (!$semesterCourses): ?>

                <p>
                    Nuk ka lëndë të regjistruara për këtë semestër.
                </p>

            <?php else: ?>

                <div class="dashboard-grid">

                    <?php foreach ($semesterCourses as $course): ?>

                        <div class="dashboard-card">

                            <h3><?= e($course["name"]) ?></h3>

                            <p>Kodi: <?= e($course["code"]) ?></p>

                            <p>ECTS: <?= e($course["credits"]) ?></p>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </details>

    <?php endfor; ?>

</main>

</body>
</html>
