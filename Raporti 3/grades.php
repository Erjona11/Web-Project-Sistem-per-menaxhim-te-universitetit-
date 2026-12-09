
<?php
require_once "auth.php";

$error = "";
$message = "";
$students = [];
$courses = [];
$grades = [];
$canManage = in_array($role, ["profesor", "admin"], true);

if ($role === "profesor") {
    $stmt = $conn->prepare(
        "SELECT c.course_id, c.name
         FROM courses c
         INNER JOIN professors p
         ON c.professor_id = p.professor_id
         WHERE p.user_id = ?"
    );
    $stmt->bind_param("i", $userId);
} elseif ($role === "admin") {
    $stmt = $conn->prepare(
        "SELECT course_id, name FROM courses"
    );
} else {
    $stmt = null;
}

if ($stmt) {
    $stmt->execute();
    $courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$allowedIds = array_map("intval", array_column($courses, "course_id"));

if ($canManage) {
    $sql = "SELECT s.student_id, s.first_name, s.last_name, e.course_id
            FROM students s
            INNER JOIN enrollments e
            ON s.student_id = e.student_id";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$canManage) {
        http_response_code(403);
        exit("Nuk keni autorizim.");
    }

    verifyCsrf();

    $studentId = (int)($_POST["student_id"] ?? 0);
    $courseId = (int)($_POST["course_id"] ?? 0);
    $grade = $_POST["grade"] ?? "";

    $validStudent = false;

    foreach ($students as $student) {
        if (
            (int)$student["student_id"] === $studentId &&
            (int)$student["course_id"] === $courseId
        ) {
            $validStudent = true;
            break;
        }
    }

    if (!$validStudent || !in_array($courseId, $allowedIds, true)) {

        $error = "Studenti ose lënda nuk është e vlefshme.";

    } elseif (
        !is_string($grade) ||
        !in_array($grade, ["5", "6", "7", "8", "9", "10"], true)
    ) {

        $error = "Nota duhet të jetë nga 5 deri në 10.";

    } else {

        $grade = (float)$grade;

        $stmt = $conn->prepare(
            "SELECT grade_id FROM grades
             WHERE student_id = ? AND course_id = ?"
        );

        $stmt->bind_param("ii", $studentId, $courseId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $stmt = $conn->prepare(
                "UPDATE grades
                 SET grade = ?, exam_date = CURDATE()
                 WHERE grade_id = ?"
            );

            $stmt->bind_param("di", $grade, $existing["grade_id"]);

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO grades
                 (student_id, course_id, grade, exam_date)
                 VALUES (?, ?, ?, CURDATE())"
            );

            $stmt->bind_param("iid", $studentId, $courseId, $grade);
        }

        $stmt->execute();
        $stmt->close();

        $message = "Nota u ruajt me sukses.";
    }
}

if ($role === "student") {

    $sql = "SELECT c.name AS course_name, c.credits, c.semester, g.grade, g.exam_date
            FROM grades g
            INNER JOIN courses c ON g.course_id = c.course_id
            INNER JOIN students s ON g.student_id = s.student_id
            WHERE s.user_id = ?
            ORDER BY c.name";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);

} elseif ($role === "profesor") {

    $sql = "SELECT s.first_name, s.last_name,
                   c.name AS course_name, g.grade, g.exam_date
            FROM grades g
            INNER JOIN students s ON g.student_id = s.student_id
            INNER JOIN courses c ON g.course_id = c.course_id
            INNER JOIN professors p ON c.professor_id = p.professor_id
            WHERE p.user_id = ?
            ORDER BY c.name";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);

} else {

    $stmt = $conn->prepare(
        "SELECT s.first_name, s.last_name,
                c.name AS course_name, g.grade, g.exam_date
         FROM grades g
         INNER JOIN students s ON g.student_id = s.student_id
         INNER JOIN courses c ON g.course_id = c.course_id
         ORDER BY c.name"
    );
}

$stmt->execute();
$grades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$totalGrades = count($grades);
$passedGrades = 0;
$earnedCredits = 0;
$gradeSum = 0;

$distribution = [
    5 => 0,
    6 => 0,
    7 => 0,
    8 => 0,
    9 => 0,
    10 => 0
];

foreach ($grades as $item) {
    $gradeValue = (int)$item["grade"];

    if ($gradeValue >= 6) {
        $passedGrades++;
        $earnedCredits += (int)($item["credits"] ?? 0);
        $gradeSum += $gradeValue;
    }

    if (isset($distribution[$gradeValue])) {
        $distribution[$gradeValue]++;
    }
}

$average = $passedGrades > 0
    ? number_format($gradeSum / $passedGrades, 2)
    : "0.00";
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notat - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css?v=11">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/grades.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
</head>

<body>
<?php if ($role === "student"): ?>

<div class="grades-layout">

    <aside class="grades-sidebar">

        <div class="grades-brand">
            <div class="grades-logo">U</div>
            <div>
                <h2>Student Hub</h2>
                <p>Portali i Studentëve</p>
            </div>
        </div>

        <nav class="grades-navigation">

            <a href="dashboard.php">
                <i class="fa-solid fa-house"></i>
                Ballina
            </a>

            <a href="courses.php">
                <i class="fa-solid fa-book-open"></i>
                Lëndët
            </a>

            <a href="assignments.php">
                <i class="fa-solid fa-clipboard-list"></i>
                Detyrat
            </a>

            <a href="grades.php" class="active">
                <i class="fa-solid fa-chart-column"></i>
                Notat
            </a>

            <a href="messages.php">
                <i class="fa-solid fa-comment-dots"></i>
                Mesazhet
            </a>

        </nav>

    </aside>

    <main class="grades-main">

        <div class="grades-topbar">

            <div>
                <a href="dashboard.php">Ballina</a>
                <i class="fa-solid fa-angle-right"></i>
                <strong>Notat</strong>
            </div>

            <a href="dashboard.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

        </div>

        <section class="grades-banner">

            <div>
                <span>STUDENT HUB / AKADEMIA</span>
                <h1>Notat e mia</h1>
                <p>Kontrollo rezultatet dhe ndiq progresin tënd akademik.</p>
            </div>

            <div class="grades-banner-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>

        </section>

        <section class="grades-stats">

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <div>
                    <p>Mesatarja</p>
                    <h2><?= e($average) ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
                <div>
                    <p>Provime të vlerësuara</p>
                    <h2><?= $totalGrades ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <p>Provime të kaluara</p>
                    <h2><?= $passedGrades ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <p>Kredi të fituara</p>
                    <h2><?= $earnedCredits ?> ECTS</h2>
                </div>
            </div>

        </section>

        <section class="grades-content">

            <div class="grades-panel">

                <div class="grades-panel-heading">

                    <div>
                        <h2>Rezultatet akademike</h2>
                        <p>Lista e notave të regjistruara.</p>
                    </div>

                    <div class="grades-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search"
                               id="gradeSearch"
                               placeholder="Kërko një lëndë..."
                               aria-label="Kërko një lëndë">
                    </div>

                </div>

                <div class="grades-table-wrapper">

                    <table class="grades-table">

                        <thead>
                            <tr>
                                <th>Lënda</th>
                                <th>Semestri</th>
                                <th>ECTS</th>
                                <th>Nota</th>
                                <th>Data</th>
                                <th>Statusi</th>
                            </tr>
                        </thead>

                        <tbody id="gradesTableBody">

                            <?php foreach ($grades as $item): ?>

                                <tr>

                                    <td>
                                        <div class="grades-course">
                                            <i class="fa-solid fa-book"></i>
                                            <?= e($item["course_name"]) ?>
                                        </div>
                                    </td>

                                    <td><?= e($item["semester"]) ?></td>

                                    <td><?= e($item["credits"]) ?></td>

                                    <td>
                                        <span class="grade-number">
                                            <?= (int)$item["grade"] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= !empty($item["exam_date"])
                                            ? date("d.m.Y", strtotime($item["exam_date"]))
                                            : "-" ?>
                                    </td>

                                    <td>
                                        <?php if ($item["grade"] >= 6): ?>

                                            <span class="grade-passed">
                                                Kaluar
                                            </span>

                                        <?php else: ?>

                                            <span class="grade-failed">
                                                Pakaluar
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <?php if (empty($grades)): ?>

                    <div class="grades-empty">
                        <i class="fa-solid fa-file-circle-exclamation"></i>
                        <p>Nuk ka nota të regjistruara.</p>
                    </div>

                <?php endif; ?>

                <p id="gradesNoResults" hidden>
                    Nuk u gjet asnjë lëndë.
                </p>

            </div>

            <div class="grades-panel grades-chart-panel">

                <h2>Shpërndarja e notave</h2>
                <p>Pasqyra e rezultateve akademike.</p>

                <div class="grades-chart">

                    <?php foreach ($distribution as $number => $count): ?>

                        <div class="grades-chart-row">

                            <span><?= $number ?></span>

                            <div class="grades-chart-track">

                                <div class="grades-chart-fill"
                                     style="width: <?= $totalGrades > 0
                                         ? ($count / $totalGrades) * 100
                                         : 0 ?>%">
                                </div>

                            </div>

                            <strong><?= $count ?></strong>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="grades-average">

                    <div class="grades-average-circle">
                        <?= e($average) ?>
                    </div>

                    <div>
                        <h3>Mesatarja akademike</h3>
                        <p>Nga nota maksimale 10.</p>
                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

<script>
const gradeSearch = document.getElementById("gradeSearch");
const gradeRows = document.querySelectorAll("#gradesTableBody tr");
const noResults = document.getElementById("gradesNoResults");

gradeSearch.addEventListener("input", function () {
    const value = this.value.toLowerCase().trim();
    let visible = 0;

    gradeRows.forEach(row => {
        const match = row.cells[0].textContent.toLowerCase().includes(value);

        row.hidden = !match;

        if (match) {
            visible++;
        }
    });

    noResults.hidden = visible > 0 || value === "";
});
</script>

<?php else: ?>

<div class="dashboard-container">

    <a href="dashboard.php" class="logout-btn">
        Kthehu
    </a>

    <h1>Menaxhimi i notave</h1>

    <?php if ($error): ?>
        <p class="error-message"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($message): ?>
        <p class="success-message"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION["csrf_token"] ?? "") ?>">

        <label for="course_id">Lënda</label>

        <select name="course_id" id="course_id" required>
            <option value="">Zgjidh lëndën</option>

            <?php foreach ($courses as $course): ?>
                <option value="<?= $course["course_id"] ?>">
                    <?= e($course["name"]) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label for="student_id">Studenti</label>

        <select name="student_id" id="student_id" required>
            <option value="">Zgjidh studentin</option>

            <?php foreach ($students as $student): ?>
                <option
                    value="<?= $student["student_id"] ?>"
                    data-course="<?= $student["course_id"] ?>">
                    <?= e($student["first_name"] . " " . $student["last_name"]) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label for="grade">Nota</label>

        <select name="grade" id="grade" required>

            <option value="">Zgjidh notën</option>

            <?php for ($i = 5; $i <= 10; $i++): ?>
                <option value="<?= $i ?>">
                    <?= $i ?>
                </option>
            <?php endfor; ?>

        </select>

        <button type="submit" class="submit-btn">
            Ruaj notën
        </button>

    </form>

    <h2>Notat e regjistruara</h2>

    <div class="dashboard-grid">

        <?php foreach ($grades as $item): ?>

            <div class="dashboard-card">

                <h3><?= e($item["course_name"]) ?></h3>

                <p>
                    Studenti:
                    <?= e($item["first_name"] . " " . $item["last_name"]) ?>
                </p>

                <p>Nota: <?= e($item["grade"]) ?></p>

                <p>Data: <?= e($item["exam_date"]) ?></p>

            </div>

        <?php endforeach; ?>

        <?php if (empty($grades)): ?>
            <p>Nuk ka nota të regjistruara.</p>
        <?php endif; ?>

    </div>

</div>

<script>
const courseSelect = document.getElementById("course_id");
const studentSelect = document.getElementById("student_id");
const studentOptions = Array.from(studentSelect.options);

function filterStudents() {
    const courseId = courseSelect.value;

    studentSelect.innerHTML = "";

    studentOptions.forEach(option => {
        if (option.value === "" || option.dataset.course === courseId) {
            studentSelect.appendChild(option.cloneNode(true));
        }
    });

    studentSelect.value = "";
}

courseSelect.addEventListener("change", filterStudents);

filterStudents();
</script>

<?php endif; ?>

</body>
</html>