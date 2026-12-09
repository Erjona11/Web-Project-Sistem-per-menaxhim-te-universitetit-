
<?php
require_once "auth.php";
$error = "";
$message = "";
$edit = null;

if ($role === "profesor") {
    $stmt = $conn->prepare("SELECT c.course_id, c.name FROM courses c INNER JOIN professors p ON c.professor_id = p.professor_id WHERE p.user_id = ?");
    $stmt->bind_param("i", $userId);
} elseif ($role === "admin") {
    $stmt = $conn->prepare("SELECT course_id, name FROM courses");
} else {
    $stmt = null;
}

$myCourses = [];
if ($stmt) {
    $stmt->execute();
    $myCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$allowedIds = array_map("intval", array_column($myCourses, "course_id"));
$canManage = in_array($role, ["profesor", "admin"], true);

if ($_SERVER["REQUEST_METHOD"] === "POST" && $canManage) {
    verifyCsrf();
    $action = $_POST["action"] ?? "";
    $id = (int)($_POST["id"] ?? 0);
    $courseId = (int)($_POST["course_id"] ?? 0);
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $deadline = $_POST["deadline"] ?? "";

    if ($action === "save") {
        if ($title === "" || !in_array($courseId, $allowedIds, true)) {
            $error = "Ploteso titullin dhe zgjedh lenden.";
        } elseif ($deadline !== "" && !DateTime::createFromFormat("!Y-m-d", $deadline)) {
            $error = "Data nuk eshte e vlefshme.";
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE assignments SET title = ?, description = ?, deadline = NULLIF(?, '') WHERE assignment_id = ? AND course_id = ?");
            $stmt->bind_param("sssii", $title, $description, $deadline, $id, $courseId);
            $stmt->execute();
            $message = $stmt->affected_rows > 0 ? "Detyra u perditesua." : "Nuk u ndryshua asnje detyre.";
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO assignments (course_id, title, description, deadline) VALUES (?, ?, ?, NULLIF(?, ''))");
            $stmt->bind_param("isss", $courseId, $title, $description, $deadline);
            $stmt->execute();
            $stmt->close();
            $message = "Detyra u shtua.";
        }
    } elseif ($action === "delete") {
        if ($id > 0 && in_array($courseId, $allowedIds, true)) {
            $stmt = $conn->prepare("DELETE FROM assignments WHERE assignment_id = ? AND course_id = ?");
            $stmt->bind_param("ii", $id, $courseId);
            $stmt->execute();
            $message = $stmt->affected_rows > 0 ? "Detyra u fshi." : "Detyra nuk u gjet.";
            $stmt->close();
        } else {
            $error = "Nuk keni autorizim.";
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    http_response_code(403);
    exit("Nuk keni autorizim.");
}

if ($canManage && isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = $conn->prepare("SELECT * FROM assignments WHERE assignment_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row && in_array((int)$row["course_id"], $allowedIds, true)) {
        $edit = $row;
    }
    $stmt->close();
}

if ($role === "student") {
    $sql = "SELECT a.*, c.name AS course_name FROM assignments a INNER JOIN courses c ON a.course_id = c.course_id INNER JOIN enrollments e ON e.course_id = c.course_id INNER JOIN students s ON s.student_id = e.student_id WHERE s.user_id = ? ORDER BY a.deadline";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
} elseif ($role === "profesor") {
    $sql = "SELECT a.*, c.name AS course_name FROM assignments a INNER JOIN courses c ON a.course_id = c.course_id INNER JOIN professors p ON p.professor_id = c.professor_id WHERE p.user_id = ? ORDER BY a.deadline";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
} else {
    $stmt = $conn->prepare("SELECT a.*, c.name AS course_name FROM assignments a INNER JOIN courses c ON a.course_id = c.course_id ORDER BY a.deadline");
}

if ($role !== "admin") {
    $stmt->execute();
} else {
    $stmt->execute();
}
$assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
date_default_timezone_set("Europe/Belgrade");

$totalAssignments = count($assignments);
$activeAssignments = 0;
$expiredAssignments = 0;
$noDeadline = 0;
$assignmentCourses = [];

foreach ($assignments as &$assignment) {
    $deadline = $assignment["deadline"];

    if (empty($deadline)) {
        $assignment["status"] = "none";
        $noDeadline++;
    } elseif (strtotime($deadline) < time()) {
        $assignment["status"] = "expired";
        $expiredAssignments++;
    } else {
        $assignment["status"] = "active";
        $activeAssignments++;
    }

    $assignmentCourses[$assignment["course_id"]] = $assignment["course_name"];
}

unset($assignment);
asort($assignmentCourses);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detyrat - Student Hub</title>
<link rel="stylesheet" href="../Raporti%202/css/courses.css?v=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="../Raporti%202/css/assignments.css?v=20">
<link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
</head>

<body>

<aside class="sidebar">

    <div class="sidebar-logo">
        <div class="brand-symbol">U</div>
        <div>
            <h2>Student Hub</h2>
            <p>Portali i Studentëve</p>
        </div>
    </div>

    <nav class="sidebar-menu">

        <a href="dashboard.php" class="menu-link">
            <i class="fa-solid fa-house"></i>
            <span>Ballina</span>
        </a>

        <a href="courses.php" class="menu-link">
            <i class="fa-solid fa-book-open"></i>
            <span>Lëndët</span>
        </a>

        <a href="assignments.php" class="menu-link active">
            <i class="fa-solid fa-clipboard-list"></i>
            <span>Detyrat</span>
        </a>

        <a href="grades.php" class="menu-link">
            <i class="fa-solid fa-chart-column"></i>
            <span>Notat</span>
        </a>

        <a href="messages.php" class="menu-link">
            <i class="fa-solid fa-comment-dots"></i>
            <span>Mesazhet</span>
        </a>

    </nav>

    <div class="sidebar-image"></div>

</aside>

<main class="main-panel">

    <div class="topbar">

        <div class="breadcrumb">
            <a href="dashboard.php">Ballina</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Detyrat</span>
        </div>

        <a href="dashboard.php" class="logout-btn">
            <i class="fa-solid fa-arrow-left"></i>
            Kthehu
        </a>

    </div>

    <section class="assignments-heading">

        <div class="heading-content">

            <span class="heading-label">
                STUDENT HUB / AKADEMIA
            </span>

            <h1><?= $canManage ? "Menaxhimi i detyrave" : "Detyrat e mia" ?></h1>

            <p>
                Organizo detyrat akademike, kontrollo afatet
                dhe qëndro i informuar për aktivitetet e lëndëve.
            </p>

        </div>

        <div class="assignment-art">
            <i class="fa-solid fa-clipboard-check"></i>
        </div>

    </section>

    <section class="assignment-stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>
            <div>
                <p>Gjithsej detyra</p>
                <h2><?= $totalAssignments ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div>
                <p>Afate aktive</p>
                <h2><?= $activeAssignments ?></h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-regular fa-calendar-xmark"></i>
            </div>
            <div>
                <p>Afate të kaluara</p>
                <h2><?= $expiredAssignments ?></h2>
            </div>
        </div>

    </section>

    <?php if ($error): ?>
        <div class="assignment-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="assignment-success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($canManage): ?>

        <section class="assignment-management">

            <h2><?= $edit ? "Ndrysho detyrën" : "Shto detyrë të re" ?></h2>

            <form method="POST" class="assignment-form">

                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($edit["assignment_id"] ?? 0) ?>">

                <div class="form-group">
                    <label>Titulli i detyrës</label>
                    <input type="text"
                           name="title"
                           value="<?= e($edit["title"] ?? "") ?>"
                           placeholder="Shkruaj titullin"
                           required>
                </div>

                <div class="form-group">
                    <label>Lënda</label>

                    <select name="course_id" required>

                        <option value="">Zgjedh lëndën</option>

                        <?php foreach ($myCourses as $course): ?>

                            <option
                                value="<?= (int)$course["course_id"] ?>"
                                <?= (int)($edit["course_id"] ?? 0) === (int)$course["course_id"] ? "selected" : "" ?>>

                                <?= e($course["name"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group full-width">
                    <label>Përshkrimi</label>
                    <textarea name="description"
                              placeholder="Shkruaj përshkrimin e detyrës"><?= e($edit["description"] ?? "") ?></textarea>
                </div>

                <div class="form-group">
                    <label>Afati i dorëzimit</label>
                    <input type="date"
                           name="deadline"
                           value="<?= e(substr($edit["deadline"] ?? "", 0, 10)) ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="save-assignment">
                        <i class="fa-solid fa-check"></i>
                        Ruaj detyrën
                    </button>

                    <?php if ($edit): ?>
                        <a href="assignments.php">Anulo</a>
                    <?php endif; ?>
                </div>

            </form>

        </section>

    <?php endif; ?>

    <section class="assignments-section">

        <div class="section-heading">

            <div>
                <h2>Detyrat akademike</h2>
                <p>Menaxho dhe kontrollo detyrat sipas lëndëve.</p>
            </div>

            <div class="course-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search"
                       id="assignmentSearch"
                       placeholder="Kërko një detyrë...">
            </div>

        </div>

        <div class="assignment-filters">

            <div class="status-tabs">

                <button class="filter-btn active" data-status="all">
                    Të gjitha
                    <span><?= $totalAssignments ?></span>
                </button>

                <button class="filter-btn" data-status="active">
                    Aktive
                    <span><?= $activeAssignments ?></span>
                </button>

                <button class="filter-btn" data-status="expired">
                    Afati i kaluar
                    <span><?= $expiredAssignments ?></span>
                </button>

                <button class="filter-btn" data-status="none">
                    Pa afat
                    <span><?= $noDeadline ?></span>
                </button>

            </div>

            <select id="courseFilter">

                <option value="all">Të gjitha lëndët</option>

                <?php foreach ($assignmentCourses as $id => $name): ?>

                    <option value="<?= (int)$id ?>">
                        <?= e($name) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="results-heading">
            <h3>Lista e detyrave</h3>
            <span id="resultCount"><?= $totalAssignments ?> detyra</span>
        </div>

        <div class="assignments-grid">

            <?php foreach ($assignments as $assignment): ?>

                <article class="assignment-card"
                         data-status="<?= e($assignment["status"]) ?>"
                         data-course="<?= (int)$assignment["course_id"] ?>"
                         data-search="<?= e($assignment["title"] . " " . $assignment["course_name"]) ?>">

                    <div class="assignment-card-top">

                        <div class="assignment-icon">
                            <i class="fa-solid fa-file-lines"></i>
                        </div>

                        <span class="assignment-status <?= e($assignment["status"]) ?>">

                            <?php if ($assignment["status"] === "active"): ?>
                                Afat aktiv
                            <?php elseif ($assignment["status"] === "expired"): ?>
                                Afati i kaluar
                            <?php else: ?>
                                Pa afat
                            <?php endif; ?>

                        </span>

                    </div>

                    <h3><?= e($assignment["title"]) ?></h3>

                    <p class="assignment-course">
                        <i class="fa-solid fa-book-open"></i>
                        <?= e($assignment["course_name"]) ?>
                    </p>

                    <div class="assignment-deadline">

                        <i class="fa-regular fa-calendar"></i>

                        <div>
                            <span>Afati i dorëzimit</span>

                            <strong>
                                <?= !empty($assignment["deadline"])
                                    ? date("d.m.Y", strtotime($assignment["deadline"]))
                                    : "Nuk është përcaktuar" ?>
                            </strong>
                        </div>

                    </div>

                    <details class="assignment-details">

                        <summary>
                            Shiko detajet
                            <i class="fa-solid fa-chevron-down"></i>
                        </summary>

                        <div class="assignment-description">

                            <h4>Përshkrimi i detyrës</h4>

                            <p>
                                <?= !empty($assignment["description"])
                                    ? nl2br(e($assignment["description"]))
                                    : "Nuk ka përshkrim për këtë detyrë." ?>
                            </p>

                        </div>

                    </details>

                    <?php if ($canManage): ?>

                        <div class="assignment-actions">

                            <a href="assignments.php?edit=<?= (int)$assignment["assignment_id"] ?>">
                                <i class="fa-solid fa-pen"></i>
                                Ndrysho
                            </a>

                            <form method="POST">

                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$assignment["assignment_id"] ?>">
                                <input type="hidden" name="course_id" value="<?= (int)$assignment["course_id"] ?>">

                                <button type="submit"
                                        onclick="return confirm('A dëshiron ta fshish detyrën?')">

                                    <i class="fa-solid fa-trash"></i>
                                    Fshi

                                </button>

                            </form>

                        </div>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

        <div class="assignments-empty" id="emptyAssignments" hidden>

            <i class="fa-solid fa-clipboard-list"></i>
            <h3>Nuk u gjet asnjë detyrë</h3>
            <p>Nuk ka detyra që përputhen me kërkimin tënd.</p>

        </div>

    </section>

</main>

<script>

const searchInput = document.getElementById("assignmentSearch");
const courseFilter = document.getElementById("courseFilter");
const filterButtons = document.querySelectorAll(".filter-btn");
const cards = document.querySelectorAll(".assignment-card");
const resultCount = document.getElementById("resultCount");
const emptyAssignments = document.getElementById("emptyAssignments");

let selectedStatus = "all";

function filterAssignments() {

    const search = searchInput.value.toLowerCase().trim();
    const course = courseFilter.value;

    let visible = 0;

    cards.forEach(card => {

        const matchesSearch = card.dataset.search.toLowerCase().includes(search);

        const matchesStatus =
            selectedStatus === "all" ||
            card.dataset.status === selectedStatus;

        const matchesCourse =
            course === "all" ||
            card.dataset.course === course;

        const show = matchesSearch && matchesStatus && matchesCourse;

        card.hidden = !show;

        if (show) {
            visible++;
        }

    });

    resultCount.textContent = visible + " detyra";
    emptyAssignments.hidden = visible !== 0;

}

filterButtons.forEach(button => {

    button.addEventListener("click", () => {

        filterButtons.forEach(btn => btn.classList.remove("active"));

        button.classList.add("active");

        selectedStatus = button.dataset.status;

        filterAssignments();

    });

});

searchInput.addEventListener("input", filterAssignments);
courseFilter.addEventListener("change", filterAssignments);

filterAssignments();

</script>

</body>
</html>