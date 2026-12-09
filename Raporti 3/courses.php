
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
$totalCourses = count($courses);
$totalCredits = array_sum(array_column($courses, "credits"));

$semesterCounts = array_fill(1, 6, 0);

foreach ($courses as $course) {
    $semester = (int)$course["semester"];

    if (isset($semesterCounts[$semester])) {
        $semesterCounts[$semester]++;
    }
}

$pageTitle = $role === "student" ? "Lëndët e mia" : "Lëndët";

$menu = [
    ["dashboard.php", "fa-house", "Ballina"],
    ["courses.php", "fa-book-open", "Lëndët"],
    ["assignments.php", "fa-clipboard-list", "Detyrat"],
    ["grades.php", "fa-chart-column", "Notat"]
];

if ($role !== "admin") {
    $menu[] = ["messages.php", "fa-comment-dots", "Mesazhet"];
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lëndët - Student Hub</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/courses.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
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
            <a href="<?= e($item[0]) ?>"
               title="<?= e($item[2]) ?>"
               aria-label="<?= e($item[2]) ?>"
               class="menu-link <?= $item[0] === 'courses.php' ? 'active' : '' ?>">

                <i class="fa-solid <?= e($item[1]) ?>"></i>
                <span><?= e($item[2]) ?></span>
            </a>
        <?php endforeach; ?>

    </nav>

    <div class="sidebar-image"></div>

</aside>

<main class="main-panel">

    <div class="topbar">

        <div class="breadcrumb">
            <a href="dashboard.php">Ballina</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Lëndët</span>
        </div>

       <a href="dashboard.php" class="logout-btn">
    <i class="fa-solid fa-arrow-left"></i>
    Kthehu
</a>

    </div>

    <section class="courses-heading">

        <div class="heading-content">
            <span class="heading-label">STUDENT HUB / AKADEMIA</span>

            <h1><?= e($pageTitle) ?></h1>

            <p>
                Shfleto lëndët, organizo semestrat dhe
                kontrollo informacionet akademike.
            </p>
        </div>

        <div class="heading-art">
            <i class="fa-solid fa-graduation-cap"></i>
            <i class="fa-solid fa-book-open"></i>
        </div>

    </section>

    <section class="course-stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-book-open"></i>
            </div>
            <div>
                <p>Lëndë të regjistruara</p>
                <h2><?= $totalCourses ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <p>Kredi të regjistruara</p>
                <h2><?= $totalCredits ?> ECTS</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <p>Semestra me lëndë</p>
                <h2><?= count(array_filter($semesterCounts)) ?> / 6</h2>
            </div>
        </div>

    </section>

    <section class="courses-section">

        <div class="section-heading">

            <div>
                <h2>Lëndët akademike</h2>
                <p>Zgjidh semestrin për të shfaqur lëndët.</p>
            </div>

            <div class="course-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="search"
                       id="courseSearch"
                       aria-label="Kërko lëndë"
                       placeholder="Kërko një lëndë...">
            </div>

        </div>

        <div class="semester-tabs">

            <button type="button"
                    class="semester-btn active"
                    data-semester="all"
                    aria-pressed="true">
                Të gjitha
                <span><?= $totalCourses ?></span>
            </button>

            <?php for ($semester = 1; $semester <= 6; $semester++): ?>

                <button type="button"
                        class="semester-btn"
                        data-semester="<?= $semester ?>"
                        aria-pressed="false">

                    Semestri <?= $semester ?>

                    <span><?= $semesterCounts[$semester] ?></span>

                </button>

            <?php endfor; ?>

        </div>

        <div class="results-heading">

            <h3 id="semesterTitle">Të gjitha lëndët</h3>

            <span id="resultCount" aria-live="polite">
                <?= $totalCourses ?> lëndë
            </span>

        </div>

        <div class="courses-grid" id="coursesGrid">

            <?php foreach ($courses as $course): ?>

                <article class="course-card"
                         data-semester="<?= (int)$course['semester'] ?>"
                         data-name="<?= e($course['name']) ?>"
                         data-code="<?= e($course['code']) ?>">

                    <div class="course-card-top">

                        <div class="course-icon">
                            <i class="fa-solid fa-book-open"></i>
                        </div>

                        <span class="course-code">
                            <?= e($course["code"]) ?>
                        </span>

                    </div>

                    <h3><?= e($course["name"]) ?></h3>

                    <p class="course-category">
                        Lëndë akademike
                    </p>

                    <div class="course-information">

                        <span>
                            <i class="fa-solid fa-layer-group"></i>
                            Semestri <?= e($course["semester"]) ?>
                        </span>

                        <span>
                            <i class="fa-solid fa-award"></i>
                            <?= e($course["credits"]) ?> ECTS
                        </span>

                    </div>

                    <details class="course-details">

                        <summary>
                            Detajet e lëndës
                            <i class="fa-solid fa-chevron-down"></i>
                        </summary>

                        <div class="details-content">
                            <p>Kodi: <?= e($course["code"]) ?></p>
                            <p>Semestri: <?= e($course["semester"]) ?></p>
                            <p>Kreditë: <?= e($course["credits"]) ?> ECTS</p>
                        </div>

                    </details>

                </article>

            <?php endforeach; ?>

        </div>

        <div class="courses-empty" id="emptyState" hidden>
            <i class="fa-solid fa-book-open"></i>
            <h3>Nuk u gjet asnjë lëndë</h3>
            <p>Provo një kërkim tjetër ose zgjidh një semestër tjetër.</p>
        </div>

    </section>

</main>

<script>

const semesterButtons = document.querySelectorAll(".semester-btn");
const courseCards = document.querySelectorAll(".course-card");
const courseSearch = document.getElementById("courseSearch");
const semesterTitle = document.getElementById("semesterTitle");
const resultCount = document.getElementById("resultCount");
const emptyState = document.getElementById("emptyState");

let selectedSemester = "all";

function filterCourses() {

    const search = courseSearch.value.toLowerCase().trim();
    let visibleCourses = 0;

    courseCards.forEach(card => {

        const semester = card.dataset.semester;
        const name = card.dataset.name.toLowerCase();
        const code = card.dataset.code.toLowerCase();

        const matchesSemester =
            selectedSemester === "all" ||
            semester === selectedSemester;

        const matchesSearch =
            name.includes(search) ||
            code.includes(search);

        const visible = matchesSemester && matchesSearch;

        card.hidden = !visible;

        if (visible) {
            visibleCourses++;
        }

    });

    semesterTitle.textContent =
        selectedSemester === "all"
            ? "Të gjitha lëndët"
            : "Semestri " + selectedSemester;

    resultCount.textContent = visibleCourses + " lëndë";

    emptyState.hidden = visibleCourses !== 0;

}

semesterButtons.forEach(button => {

    button.addEventListener("click", () => {

        semesterButtons.forEach(item => {
            item.classList.remove("active");
            item.setAttribute("aria-pressed", "false");
        });

        button.classList.add("active");
        button.setAttribute("aria-pressed", "true");

        selectedSemester = button.dataset.semester;

        filterCourses();

    });

});

courseSearch.addEventListener("input", filterCourses);

filterCourses();

</script>

</body>
</html>