<?php
require_once "auth.php";

date_default_timezone_set("Europe/Belgrade");

function dashboardQuery($sql, $types = "", ...$params) {
    global $conn;

    $stmt = $conn->prepare($sql);

    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

$name = "Administrator";
$studentId = 0;
$professorId = 0;

if ($role === "student") {
    $person = dashboardQuery(
        "SELECT student_id, first_name FROM students WHERE user_id = ?",
        "i", $userId
    )[0] ?? [];

    $name = $person["first_name"] ?? "Student";
    $studentId = (int) ($person["student_id"] ?? 0);

} elseif ($role === "profesor") {
    $person = dashboardQuery(
        "SELECT professor_id, first_name FROM professors WHERE user_id = ?",
        "i", $userId
    )[0] ?? [];

    $name = $person["first_name"] ?? "Profesor";
    $professorId = (int) ($person["professor_id"] ?? 0);
}

$days = [
    "Monday" => "E hënë",
    "Tuesday" => "E martë",
    "Wednesday" => "E mërkurë",
    "Thursday" => "E enjte",
    "Friday" => "E premte",
    "Saturday" => "E shtunë",
    "Sunday" => "E diel"
];

$months = [
    1 => "Janar", 2 => "Shkurt", 3 => "Mars",
    4 => "Prill", 5 => "Maj", 6 => "Qershor",
    7 => "Korrik", 8 => "Gusht", 9 => "Shtator",
    10 => "Tetor", 11 => "Nëntor", 12 => "Dhjetor"
];

$today = date("l");
$dateText = date("j") . " " . $months[(int) date("n")] . " " . date("Y");

$announcement = dashboardQuery(
    "SELECT title, content FROM announcements
     ORDER BY created_at DESC LIMIT 1"
)[0] ?? null;

$unread = dashboardQuery(
    "SELECT COUNT(*) AS total FROM messages
     WHERE receiver_id = ? AND is_read = 0",
    "i", $userId
)[0]["total"] ?? 0;

$schedule = [];
$assignments = [];
$totalCourses = 0;
$passed = 0;
$credits = 0;
$totalCredits = 0;
$average = null;
$progress = 0;

if ($role === "student") {

    $results = dashboardQuery(
        "SELECT c.course_id, c.credits, g.grade
         FROM courses c
         INNER JOIN enrollments en ON en.course_id = c.course_id
         LEFT JOIN grades g ON g.grade_id = (
             SELECT g2.grade_id FROM grades g2
             WHERE g2.student_id = en.student_id
             AND g2.course_id = c.course_id
             ORDER BY g2.exam_date DESC, g2.grade_id DESC
             LIMIT 1
         )
         WHERE en.student_id = ?",
        "i", $studentId
    );

    $totalCourses = count($results);
    $validGrades = [];

    foreach ($results as $result) {
        $totalCredits += (int) $result["credits"];

        if ($result["grade"] >= 6 && $result["grade"] <= 10) {
            $passed++;
            $credits += (int) $result["credits"];
            $validGrades[] = (float) $result["grade"];
        }
    }

    if (count($validGrades) > 0) {
        $average = array_sum($validGrades) / count($validGrades);
    }

    if ($totalCourses > 0) {
        $progress = round($passed / $totalCourses * 100);
    }

    $schedule = dashboardQuery(
        "SELECT c.name, s.start_time, s.end_time, s.room
         FROM schedule s
         INNER JOIN courses c ON c.course_id = s.course_id
         INNER JOIN enrollments en ON en.course_id = c.course_id
         WHERE en.student_id = ? AND s.day_of_week = ?
         ORDER BY s.start_time LIMIT 3",
        "is", $studentId, $today
    );

    $assignments = dashboardQuery(
        "SELECT a.title, a.deadline, c.name
         FROM assignments a
         INNER JOIN courses c ON c.course_id = a.course_id
         INNER JOIN enrollments en ON en.course_id = c.course_id
         WHERE en.student_id = ?
         ORDER BY a.created_at DESC LIMIT 3",
        "i", $studentId
    );

} elseif ($role === "profesor") {

    $schedule = dashboardQuery(
        "SELECT c.name, s.start_time, s.end_time, s.room
         FROM schedule s
         INNER JOIN courses c ON c.course_id = s.course_id
         WHERE c.professor_id = ? AND s.day_of_week = ?
         ORDER BY s.start_time LIMIT 3",
        "is", $professorId, $today
    );

    $assignments = dashboardQuery(
        "SELECT a.title, a.deadline, c.name
         FROM assignments a
         INNER JOIN courses c ON c.course_id = a.course_id
         WHERE c.professor_id = ?
         ORDER BY a.created_at DESC LIMIT 3",
        "i", $professorId
    );

    $totalCourses = dashboardQuery(
        "SELECT COUNT(*) AS total FROM courses
         WHERE professor_id = ?",
        "i", $professorId
    )[0]["total"];

} else {

    $totalCourses = dashboardQuery(
        "SELECT COUNT(*) AS total FROM courses"
    )[0]["total"];
}

$menu = [
    ["Ballina", "fa-house", "dashboard.php"],
    ["Lëndët", "fa-book-open", "courses.php"],
    ["Orari", "fa-calendar-days", "../Raporti%204/schedule.php"],
    ["Detyrat", "fa-clipboard-list", "assignments.php"],
    ["Notat", "fa-chart-column", "grades.php"],
    ["Provimet", "fa-graduation-cap", "../Raporti%204/exams.php"],
    ["Materialet", "fa-folder-open", "../Raporti%204/materials.php"],
    ["Mesazhet", "fa-comment-dots", "messages.php"],
    ["Universiteti", "fa-building-columns", "../Raporti 4/universiteti.php"]
];

if ($role === "admin") {
    $menu = [
        ["Ballina", "fa-house", "dashboard.php"],
        ["Përdoruesit", "fa-users", "users.php"],
        ["Departamentet", "fa-building", "departments.php"],
        ["Semestrat", "fa-layer-group", "semesters.php"],
        ["Lëndët", "fa-book-open", "courses.php"],
        ["Orari", "fa-calendar-days", "../Raporti%204/schedule.php"],
        ["Provimet", "fa-graduation-cap", "../Raporti%204/exams.php"]
    ];
}
if ($role === "student") {
    $menu[] = ["Semestri", "fa-layer-group", "semester.php"];
}

$quickLinks = [
    ["Lëndët e mia", "Shiko lëndët e regjistruara", "fa-book-open", "courses.php"],
    ["Notat", "Shiko rezultatet akademike", "fa-chart-column", "grades.php"],
    ["Provimet", "Kontrollo datat e provimeve", "fa-graduation-cap", "../Raporti 4/exams.php"],
    ["Materialet", "Shiko dhe shkarko materialet", "fa-folder-open", "../Raporti 4/materials.php"],
];

if ($role === "profesor") {
    $quickLinks = [
        ["Lëndët", "Lëndët që ligjëron", "fa-book-open", "courses.php"],
        ["Notat", "Menaxho notat", "fa-chart-column", "grades.php"],
        ["Detyrat", "Menaxho detyrat", "fa-clipboard-list", "assignments.php"],
        ["Mesazhet", "Komunikimi akademik", "fa-comment-dots", "messages.php"]
    ];
}

if ($role === "admin") {
    $quickLinks = [
        ["Lëndët", "Lëndët universitare", "fa-book-open", "courses.php"],
        ["Përdoruesit", "Menaxho llogaritë", "fa-users", "users.php"],
        ["Departamentet", "Menaxho departamentet", "fa-building", "departments.php"]
    ];
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Paneli - Student Hub</title>

    <link rel="stylesheet" href="../Raporti%202/css/dashboard-home.css?v=1">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

<aside class="sidebar">

    <a href="dashboard.php" class="sidebar-logo">
        <div class="brand-symbol">U</div>

        <div>
            <h2>Student Hub</h2>
            <p>Portali i Studentëve</p>
        </div>
    </a>

    <nav class="sidebar-menu">

        <?php foreach ($menu as $item): ?>

           <?php
    $filePath = rawurldecode($item[2]);
    $available = is_file(__DIR__ . "/" . $filePath);
?>

            <a href="<?= $available ? e($item[2]) : '#' ?>"
               class="menu-link <?= $item[2] === 'dashboard.php' ? 'active' : '' ?> <?= !$available ? 'unavailable' : '' ?>"
               <?= !$available ? 'aria-disabled="true" title="Së shpejti"' : '' ?>>

                <i class="fa-solid <?= e($item[1]) ?>"></i>

                <span><?= e($item[0]) ?></span>

                <?php if ($item[2] === "messages.php" && $unread > 0): ?>
                    <span class="message-count"><?= e($unread) ?></span>
                <?php endif; ?>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-image"></div>

</aside>

<main class="main-panel">

    <header class="topbar">

        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>

            <input type="search"
                   id="dashboardSearch"
                   placeholder="Kërko shërbime..."
                   aria-label="Kërko shërbime">
        </div>

        <div class="topbar-actions">

            <a href="#notifications" class="notification-btn" aria-label="Njoftimet">
                <i class="fa-regular fa-bell"></i>
            </a>

            <a href="logout.php" class="logout-btn">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Dil
            </a>

        </div>

    </header>

    <section class="welcome-section">

        <div>
            <h1>Mirë se vjen, <?= e($name) ?>!</h1>
            <p>Këtu ke një përmbledhje të aktiviteteve tua akademike.</p>
        </div>

        <div class="date-box">
            <i class="fa-regular fa-calendar-days"></i>

            <div>
                <strong><?= e($days[$today]) ?></strong>
                <span><?= e($dateText) ?></span>
            </div>
        </div>

    </section>

    <div class="dashboard-grid">

        <section class="panel announcement-panel" id="notifications">

            <div class="announcement-label">
                <i class="fa-solid fa-bullhorn"></i>
                Njoftim i rëndësishëm
            </div>

            <div class="announcement-body">

                <div class="announcement-text">

                    <?php if ($announcement): ?>

                        <h3><?= e($announcement["title"]) ?></h3>

                        <details>
                            <summary>Shiko detajet</summary>
                            <p><?= e($announcement["content"]) ?></p>
                        </details>

                    <?php else: ?>

                        <h3>Nuk ka njoftime të reja.</h3>
                        <p>Njoftimet akademike do të shfaqen këtu.</p>

                    <?php endif; ?>

                </div>

                <div class="announcement-art">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <i class="fa-solid fa-book"></i>
                    <i class="fa-solid fa-book"></i>
                </div>

            </div>

        </section>

        <section class="panel schedule-panel">

            <h2 class="panel-title">
                <i class="fa-regular fa-calendar-days"></i>
                Orari i sotëm
            </h2>

            <?php if (empty($schedule)): ?>

                <div class="empty-state">
                    <i class="fa-regular fa-calendar"></i>
                    <p>Nuk ka ligjërata të regjistruara për sot.</p>
                </div>

            <?php else: ?>

                <?php foreach ($schedule as $lesson): ?>

                    <div class="schedule-row">

                        <span class="lesson-time">
                            <?= e(substr($lesson["start_time"], 0, 5)) ?>
                            –
                            <?= e(substr($lesson["end_time"], 0, 5)) ?>
                        </span>

                        <div>
                            <strong><?= e($lesson["name"]) ?></strong>
                            <small><?= e($lesson["room"] ?? "") ?></small>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <section class="panel progress-panel">

            <h2 class="panel-title">
                <i class="fa-solid fa-chart-column"></i>
                <?= $role === "student" ? "Progresi akademik" : "Përmbledhje akademike" ?>
            </h2>

            <?php if ($role === "student"): ?>

                <div class="progress-content">

                    <div class="progress-circle"
                         style="--progress: <?= (int) $progress ?>%">

                        <div class="progress-inner">
                            <?= e($progress) ?>%
                        </div>

                    </div>

                    <div class="progress-details">

                        <div>
                            <span>Mesatarja:</span>
                            <strong><?= $average !== null ? number_format($average, 2) : "—" ?></strong>
                        </div>

                        <div>
                            <span>Lëndë të kaluara:</span>
                            <strong><?= e($passed) ?> / <?= e($totalCourses) ?></strong>
                        </div>

                        <div>
                            <span>Kredi të fituara:</span>
                            <strong><?= e($credits) ?> / <?= e($totalCredits) ?></strong>
                        </div>

                    </div>

                </div>

            <?php else: ?>

                <div class="summary-count">
                    <strong><?= e($totalCourses) ?></strong>
                    <p>Lëndë akademike</p>
                </div>

            <?php endif; ?>

        </section>

        <section class="panel assignments-panel">

            <div class="panel-heading">

                <h2 class="panel-title">
                    <i class="fa-solid fa-clipboard-list"></i>
                    Detyrat e fundit
                </h2>

                <?php if ($role !== "admin"): ?>
                    <a href="assignments.php" class="view-all">
                        Shiko të gjitha →
                    </a>
                <?php endif; ?>

            </div>

            <?php if (empty($assignments)): ?>

                <div class="empty-state">
                    <i class="fa-regular fa-clipboard"></i>
                    <p>Nuk ka detyra për t'u shfaqur.</p>
                </div>

            <?php else: ?>

                <?php foreach ($assignments as $assignment): ?>

                    <div class="assignment-row">

                        <i class="fa-regular fa-square"></i>

                        <div class="assignment-name">
                            <strong><?= e($assignment["title"]) ?></strong>
                            <small><?= e($assignment["name"]) ?></small>
                        </div>

                        <span class="assignment-date">
                            <?= $assignment["deadline"] ? e(date("d.m", strtotime($assignment["deadline"]))) : "Pa afat" ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </div>

    <section class="quick-links">

        <?php foreach ($quickLinks as $item): ?>

            <?php $available = is_file(__DIR__ . "/" . $item[3]); ?>

            <a href="<?= $available ? e($item[3]) : '#' ?>"
               class="quick-card <?= !$available ? 'unavailable' : '' ?>"
               <?= !$available ? 'aria-disabled="true" title="Së shpejti"' : '' ?>>

                <i class="fa-solid <?= e($item[2]) ?>"></i>

                <div>
                    <h3><?= e($item[0]) ?></h3>
                    <p><?= e($item[1]) ?></p>
                </div>

                <i class="fa-solid fa-chevron-right quick-arrow"></i>

            </a>

        <?php endforeach; ?>

    </section>

</main>

<script>
    const search = document.getElementById("dashboardSearch");

    search.addEventListener("input", function () {
        const value = this.value.toLowerCase().trim();

        document.querySelectorAll(".menu-link, .quick-card").forEach(function (item) {
            item.hidden = !item.textContent.toLowerCase().includes(value);
        });
    });

    document.querySelectorAll(".unavailable").forEach(function (item) {
        item.addEventListener("click", function (event) {
            event.preventDefault();
            alert("Ky shërbim do të jetë i disponueshëm së shpejti.");
        });
    });
</script>

</body>
</html>