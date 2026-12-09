<?php
require_once __DIR__ . "/../Raporti 3/auth.php";

date_default_timezone_set("Europe/Belgrade");

$error = "";
$edit = null;

$canManage = in_array($role, ["profesor", "admin"], true);
$studentId = 0;
$myCourses = [];

/* IDENTIFIKIMI I STUDENTIT */

if ($role === "student") {

    $stmt = $conn->prepare(
        "SELECT student_id
         FROM students
         WHERE user_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $studentRow = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    $studentId = (int)($studentRow["student_id"] ?? 0);

}

/* LËNDËT QË MENAXHON PROFESORI */

elseif ($role === "profesor") {

    $stmt = $conn->prepare(
        "SELECT c.course_id, c.name, c.code
         FROM courses c
         INNER JOIN professors p
            ON p.professor_id = c.professor_id
         WHERE p.user_id = ?
         ORDER BY c.name"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $myCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

}

/* TË GJITHA LËNDËT PËR ADMINISTRATORIN */

elseif ($role === "admin") {

    $stmt = $conn->prepare(
        "SELECT course_id, name, code
         FROM courses
         ORDER BY name"
    );

    $stmt->execute();

    $myCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
}

$allowedIds = array_map(
    "intval",
    array_column($myCourses, "course_id")
);


/* VEPRIMET POST */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $action = $_POST["action"] ?? "";


    /* PARAQITJA E PROVIMIT */

    if ($action === "register" && $role === "student" && $studentId > 0) {

        $examId = (int)($_POST["exam_id"] ?? 0);

        $stmt = $conn->prepare(
            "SELECT ex.exam_id
             FROM exams ex

             INNER JOIN enrollments en
                ON en.course_id = ex.course_id

             WHERE ex.exam_id = ?
             AND en.student_id = ?
             AND ex.exam_date >= CURDATE()

             LIMIT 1"
        );

        $stmt->bind_param("ii", $examId, $studentId);
        $stmt->execute();

        $eligible = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if ($eligible) {

            $stmt = $conn->prepare(
                "INSERT INTO exam_registrations
                (exam_id, student_id, status, registered_at)

                VALUES (?, ?, 'registered', CURRENT_TIMESTAMP)

                ON DUPLICATE KEY UPDATE
                status = 'registered',
                registered_at = CURRENT_TIMESTAMP"
            );

            $stmt->bind_param("ii", $examId, $studentId);
            $stmt->execute();
            $stmt->close();

            header("Location: exams.php?status=registered");
            exit;

        }

        $error = "Nuk mund ta paraqitësh këtë provim. Kontrollo regjistrimin në lëndë dhe datën e provimit.";

    }


    /* ANULIMI I PARAQITJES */

    elseif ($action === "cancel_registration" && $role === "student") {

        $examId = (int)($_POST["exam_id"] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE exam_registrations er

             INNER JOIN exams ex
                ON ex.exam_id = er.exam_id

             SET er.status = 'cancelled'

             WHERE er.exam_id = ?
             AND er.student_id = ?
             AND ex.exam_date >= CURDATE()"
        );

        $stmt->bind_param("ii", $examId, $studentId);

        $stmt->execute();

        $changed = $stmt->affected_rows;

        $stmt->close();

        header(
            "Location: exams.php?status=" .
            ($changed > 0 ? "cancelled" : "unchanged")
        );

        exit;

    }


    /* SHTIMI DHE NDRYSHIMI I PROVIMIT */

    elseif ($action === "save_exam" && $canManage) {

        $examId = (int)($_POST["exam_id"] ?? 0);

        $courseId = (int)($_POST["course_id"] ?? 0);

        $examDate = trim($_POST["exam_date"] ?? "");

        $startTime = trim($_POST["start_time"] ?? "");

        $room = trim($_POST["room"] ?? "");

        $examType = trim($_POST["exam_type"] ?? "");

        $validDate = DateTime::createFromFormat(
            "!Y-m-d",
            $examDate
        );

        $validTime = preg_match(
            '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
            $startTime
        );


        if (!in_array($courseId, $allowedIds, true)) {

            $error = "Zgjedh një lëndë të vlefshme.";

        } elseif (
            !$validDate ||
            $validDate->format("Y-m-d") !== $examDate
        ) {

            $error = "Data e provimit nuk është e vlefshme.";

        } elseif (!$validTime) {

            $error = "Ora e provimit nuk është e vlefshme.";

        } elseif (
            strlen($room) > 50 ||
            strlen($examType) > 50
        ) {

            $error = "Salla ose lloji i provimit është shumë i gjatë.";

        } else {

            if ($examId > 0) {

                $check = $conn->prepare(
                    "SELECT course_id
                     FROM exams
                     WHERE exam_id = ?"
                );

                $check->bind_param("i", $examId);
                $check->execute();

                $oldExam = $check->get_result()->fetch_assoc();

                $check->close();

                if (
                    !$oldExam ||
                    !in_array(
                        (int)$oldExam["course_id"],
                        $allowedIds,
                        true
                    )
                ) {

                    $error = "Nuk keni autorizim për ta ndryshuar këtë provim.";

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE exams

                         SET course_id = ?,
                             exam_date = ?,
                             start_time = ?,
                             room = NULLIF(?, ''),
                             exam_type = NULLIF(?, '')

                         WHERE exam_id = ?"
                    );

                    $stmt->bind_param(
                        "issssi",
                        $courseId,
                        $examDate,
                        $startTime,
                        $room,
                        $examType,
                        $examId
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: exams.php?status=updated");
                    exit;

                }

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO exams
                    (course_id, exam_date, start_time, room, exam_type)

                    VALUES (?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))"
                );

                $stmt->bind_param(
                    "issss",
                    $courseId,
                    $examDate,
                    $startTime,
                    $room,
                    $examType
                );

                $stmt->execute();
                $stmt->close();

                header("Location: exams.php?status=saved");
                exit;

            }
        }

        $edit = [
            "exam_id" => $examId,
            "course_id" => $courseId,
            "exam_date" => $examDate,
            "start_time" => $startTime,
            "room" => $room,
            "exam_type" => $examType
        ];

    }


    /* FSHIRJA E PROVIMIT */

    elseif ($action === "delete_exam" && $canManage) {

        $examId = (int)($_POST["exam_id"] ?? 0);

        $check = $conn->prepare(
            "SELECT course_id
             FROM exams
             WHERE exam_id = ?"
        );

        $check->bind_param("i", $examId);
        $check->execute();

        $examRow = $check->get_result()->fetch_assoc();

        $check->close();

        if (
            $examRow &&
            in_array((int)$examRow["course_id"], $allowedIds, true)
        ) {

            $stmt = $conn->prepare(
                "DELETE FROM exams
                 WHERE exam_id = ?"
            );

            $stmt->bind_param("i", $examId);
            $stmt->execute();
            $stmt->close();

            header("Location: exams.php?status=deleted");
            exit;

        }

        $error = "Nuk keni autorizim për ta fshirë këtë provim.";

    }

    else {

        http_response_code(403);
        exit("Nuk keni autorizim për këtë veprim.");

    }
}


/* MARRJA E PROVIMIT PËR NDRYSHIM */

if (
    $canManage &&
    isset($_GET["edit"]) &&
    $_SERVER["REQUEST_METHOD"] !== "POST"
) {

    $examId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT *
         FROM exams
         WHERE exam_id = ?"
    );

    $stmt->bind_param("i", $examId);
    $stmt->execute();

    $examRow = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        $examRow &&
        in_array((int)$examRow["course_id"], $allowedIds, true)
    ) {
        $edit = $examRow;
    }
}


/* MARRJA E PROVIMEVE SIPAS ROLIT */

if ($role === "student") {

    $sql = "
        SELECT DISTINCT
            ex.*,
            c.name AS course_name,
            c.code,

            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name,

            er.status AS registration_status

        FROM exams ex

        INNER JOIN courses c
            ON c.course_id = ex.course_id

        INNER JOIN enrollments en
            ON en.course_id = c.course_id

        LEFT JOIN professors p
            ON p.professor_id = c.professor_id

        LEFT JOIN exam_registrations er
            ON er.exam_id = ex.exam_id
            AND er.student_id = ?

        WHERE en.student_id = ?

        ORDER BY ex.exam_date, ex.start_time
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $studentId,
        $studentId
    );

} elseif ($role === "profesor") {

    $sql = "
        SELECT
            ex.*,
            c.name AS course_name,
            c.code,

            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name,

            NULL AS registration_status

        FROM exams ex

        INNER JOIN courses c
            ON c.course_id = ex.course_id

        INNER JOIN professors p
            ON p.professor_id = c.professor_id

        WHERE p.user_id = ?

        ORDER BY ex.exam_date, ex.start_time
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $userId);

} else {

    $sql = "
        SELECT
            ex.*,
            c.name AS course_name,
            c.code,

            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name,

            NULL AS registration_status

        FROM exams ex

        INNER JOIN courses c
            ON c.course_id = ex.course_id

        LEFT JOIN professors p
            ON p.professor_id = c.professor_id

        ORDER BY ex.exam_date, ex.start_time
    ";

    $stmt = $conn->prepare($sql);
}

$stmt->execute();

$exams = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


/* STATISTIKAT */

$totalExams = count($exams);

$upcomingExams = 0;

$registeredExams = 0;

foreach ($exams as $exam) {

    if ($exam["exam_date"] >= date("Y-m-d")) {
        $upcomingExams++;
    }

    if (($exam["registration_status"] ?? "") === "registered") {
        $registeredExams++;
    }
}


$statusMessages = [
    "saved" => "Provimi u shtua me sukses.",
    "updated" => "Provimi u përditësua me sukses.",
    "deleted" => "Provimi u fshi me sukses.",
    "registered" => "Provimi u paraqit me sukses.",
    "cancelled" => "Paraqitja e provimit u anulua.",
    "unchanged" => "Nuk u bë asnjë ndryshim në paraqitje."
];

$success = $statusMessages[$_GET["status"] ?? ""] ?? "";

$examTypes = [
    "Provimi parcial",
    "Provimi final",
    "Afati i janarit",
    "Afati i qershorit",
    "Afati i shtatorit",
    "Tjetër"
];

$materialsReady = is_file(__DIR__ . "/materials.php");
$activitiesReady = is_file(__DIR__ . "/activities.php");

?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Provimet - Student Hub</title>

    <link rel="stylesheet"
          href="../Raporti%202/css/courses.css?v=2">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet"
          href="css/exams.css?v=1">
          <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">

</head>

<body>


<!-- SIDEBAR -->

<aside class="sidebar">

    <a href="../Raporti 3/dashboard.php" class="sidebar-logo">

        <div class="brand-symbol">U</div>

        <div>
            <h2>Student Hub</h2>
            <p>Portali i Studentëve</p>
        </div>

    </a>


    <nav class="sidebar-menu">

        <a href="../Raporti 3/dashboard.php" class="menu-link">
            <i class="fa-solid fa-house"></i>
            <span>Ballina</span>
        </a>

        <a href="../Raporti 3/courses.php" class="menu-link">
            <i class="fa-solid fa-book-open"></i>
            <span>Lëndët</span>
        </a>

        <a href="schedule.php" class="menu-link">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Orari</span>
        </a>

        <a href="exams.php" class="menu-link active">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Provimet</span>
        </a>

        <a href="../Raporti 3/assignments.php" class="menu-link">
            <i class="fa-solid fa-clipboard-list"></i>
            <span>Detyrat</span>
        </a>

        <a href="../Raporti 3/grades.php" class="menu-link">
            <i class="fa-solid fa-chart-column"></i>
            <span>Notat</span>
        </a>

        <a href="<?= $materialsReady ? 'materials.php' : '#' ?>"
           class="menu-link <?= !$materialsReady ? 'unavailable' : '' ?>"
           <?= !$materialsReady ? 'aria-disabled="true" title="Së shpejti"' : '' ?>>

            <i class="fa-solid fa-folder-open"></i>
            <span>Materialet</span>

        </a>

        <a href="<?= $activitiesReady ? 'activities.php' : '#' ?>"
           class="menu-link <?= !$activitiesReady ? 'unavailable' : '' ?>"
           <?= !$activitiesReady ? 'aria-disabled="true" title="Së shpejti"' : '' ?>>

            <i class="fa-solid fa-calendar-check"></i>
            <span>Aktivitetet</span>

        </a>

        <a href="../Raporti 3/messages.php" class="menu-link">
            <i class="fa-solid fa-comment-dots"></i>
            <span>Mesazhet</span>
        </a>

    </nav>

    <div class="sidebar-image"></div>

</aside>


<!-- MAIN PANEL -->

<main class="main-panel">


    <header class="topbar">

        <div class="breadcrumb">

            <a href="../Raporti 3/dashboard.php">Ballina</a>

            <i class="fa-solid fa-chevron-right"></i>

            <span>Provimet</span>

        </div>

               <a href="../Raporti 3/dashboard.php" class="logout-btn">

            <i class="fa-solid fa-arrow-left"></i>
            Kthehu

        </a>

    </header>


    <!-- HEADER -->

    <section class="courses-heading exams-heading">

        <div class="heading-content">

            <span class="heading-label">
                STUDENT HUB / AKADEMIA
            </span>

            <h1>
                <?= $role === "student"
                    ? "Provimet e mia"
                    : "Menaxhimi i provimeve" ?>
            </h1>

            <p>
                Gjej datat e provimeve, kontrollo sallat dhe
                paraqitu në provimet e lëndëve ku je i regjistruar.
            </p>

        </div>

        <div class="heading-art">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>

    </section>


    <?php if ($success): ?>

        <div class="exam-message success">

            <i class="fa-solid fa-circle-check"></i>

            <?= e($success) ?>

        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="exam-message error">

            <i class="fa-solid fa-circle-exclamation"></i>

            <?= e($error) ?>

        </div>

    <?php endif; ?>


    <!-- STATISTIKAT -->

    <section class="exam-stats">

        <div class="exam-stat">

            <div class="exam-stat-icon">
                <i class="fa-solid fa-file-circle-check"></i>
            </div>

            <div>
                <p>Gjithsej provime</p>
                <h2><?= $totalExams ?></h2>
            </div>

        </div>


        <div class="exam-stat">

            <div class="exam-stat-icon">
                <i class="fa-regular fa-calendar"></i>
            </div>

            <div>
                <p>Provime në vijim</p>
                <h2><?= $upcomingExams ?></h2>
            </div>

        </div>


        <div class="exam-stat">

            <div class="exam-stat-icon">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>

            <div>

                <p>
                    <?= $role === "student"
                        ? "Provime të paraqitura"
                        : "Lëndë që menaxhohen" ?>
                </p>

                <h2>
                    <?= $role === "student"
                        ? $registeredExams
                        : count($myCourses) ?>
                </h2>

            </div>

        </div>

    </section>


    <!-- FORMULARI PËR PROFESORIN DHE ADMININ -->

    <?php if ($canManage): ?>

        <section class="exam-form-panel">

            <div class="exam-section-heading">

                <div>

                    <span class="heading-label">
                        MENAXHIMI
                    </span>

                    <h2>
                        <?= $edit
                            ? "Ndrysho provimin"
                            : "Shto provim të ri" ?>
                    </h2>

                    <p>
                        Plotëso informacionet e provimit për lëndën përkatëse.
                    </p>

                </div>

                <i class="fa-solid fa-calendar-plus"></i>

            </div>


            <form method="POST" class="exam-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="save_exam">

                <input type="hidden"
                       name="exam_id"
                       value="<?= e($edit["exam_id"] ?? 0) ?>">


                <div class="exam-form-grid">

                    <div class="exam-field">

                        <label for="exam-course">Lënda</label>

                        <select id="exam-course"
                                name="course_id"
                                required>

                            <option value="">
                                Zgjedh lëndën
                            </option>

                            <?php foreach ($myCourses as $course): ?>

                                <option
                                    value="<?= (int)$course["course_id"] ?>"
                                    <?= (int)($edit["course_id"] ?? 0) === (int)$course["course_id"]
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= e($course["name"]) ?>
                                    (<?= e($course["code"]) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="exam-field">

                        <label for="exam-type">
                            Lloji i provimit
                        </label>

                        <select id="exam-type" name="exam_type">

                            <option value="">
                                Zgjedh llojin
                            </option>

                            <?php foreach ($examTypes as $type): ?>

                                <option
                                    value="<?= e($type) ?>"
                                    <?= ($edit["exam_type"] ?? "") === $type
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= e($type) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="exam-field">

                        <label for="exam-date">Data</label>

                        <input
                            id="exam-date"
                            type="date"
                            name="exam_date"
                            value="<?= e($edit["exam_date"] ?? "") ?>"
                            required
                        >

                    </div>


                    <div class="exam-field">

                        <label for="exam-time">Ora</label>

                        <input
                            id="exam-time"
                            type="time"
                            name="start_time"
                            value="<?= e(isset($edit["start_time"])
                                ? substr($edit["start_time"], 0, 5)
                                : "") ?>"
                            required
                        >

                    </div>


                    <div class="exam-field">

                        <label for="exam-room">Salla</label>

                        <input
                            id="exam-room"
                            type="text"
                            name="room"
                            maxlength="50"
                            placeholder="P.sh. A101"
                            value="<?= e($edit["room"] ?? "") ?>"
                        >

                    </div>

                </div>


                <div class="exam-form-actions">

                    <button type="submit" class="exam-save-btn">

                        <i class="fa-solid fa-floppy-disk"></i>

                        <?= $edit
                            ? "Ruaj ndryshimet"
                            : "Shto provimin" ?>

                    </button>


                    <?php if ($edit): ?>

                        <a href="exams.php" class="exam-cancel-btn">
                            Anulo
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

    <?php endif; ?>


    <!-- LISTA E PROVIMEVE -->

    <section class="exam-list-section">

        <div class="exam-section-heading">

            <div>

                <span class="heading-label">
                    KALENDARI AKADEMIK
                </span>

                <h2>
                    <?= $role === "student"
                        ? "Lista e provimeve të mia"
                        : "Provimet e regjistruara" ?>
                </h2>

                <p>
                    Provimet renditen sipas datës dhe orës.
                </p>

            </div>

            <i class="fa-solid fa-calendar-days"></i>

        </div>


        <?php if (empty($exams)): ?>

            <div class="exam-empty">

                <i class="fa-regular fa-calendar-xmark"></i>

                <h3>Nuk ka provime të regjistruara</h3>

                <p>

                    <?php if ($canManage): ?>

                        Shto provimin e parë duke përdorur formularin më sipër.

                    <?php else: ?>

                        Provimet për lëndët ku je i regjistruar do të shfaqen këtu.

                    <?php endif; ?>

                </p>

            </div>


        <?php else: ?>


            <div class="exam-cards">

                <?php foreach ($exams as $exam): ?>

                    <?php

                    $isPast = $exam["exam_date"] < date("Y-m-d");

                    $registration = $exam["registration_status"] ?? "";

                    ?>

                    <article class="exam-card">

                        <div class="exam-card-date">

                            <span>
                                <?= e(date("d", strtotime($exam["exam_date"]))) ?>
                            </span>

                            <strong>
                                <?= e(date("M", strtotime($exam["exam_date"]))) ?>
                            </strong>

                            <small>
                                <?= e(date("Y", strtotime($exam["exam_date"]))) ?>
                            </small>

                        </div>


                        <div class="exam-card-content">

                            <div class="exam-card-top">

                                <span class="exam-type-label">
                                    <?= e($exam["exam_type"] ?: "Provimi") ?>
                                </span>

                                <span class="exam-state <?= $isPast ? "past" : "upcoming" ?>">

                                    <?= $isPast ? "I kaluar" : "Në vijim" ?>

                                </span>

                            </div>


                            <h3>
                                <?= e($exam["course_name"]) ?>
                            </h3>

                            <p class="exam-course-code">
                                <?= e($exam["code"]) ?>
                            </p>


                            <div class="exam-meta">

                                <span>
                                    <i class="fa-regular fa-clock"></i>
                                    <?= e(substr($exam["start_time"], 0, 5)) ?>
                                </span>

                                <span>
                                    <i class="fa-solid fa-location-dot"></i>
                                    <?= e($exam["room"] ?: "Salla nuk është caktuar") ?>
                                </span>

                                <?php if (!empty($exam["professor_name"])): ?>

                                    <span>
                                        <i class="fa-solid fa-user-tie"></i>
                                        <?= e($exam["professor_name"]) ?>
                                    </span>

                                <?php endif; ?>

                            </div>


                            <!-- STUDENTI -->

                            <?php if ($role === "student"): ?>

                                <div class="exam-card-action">


                                    <?php if ($registration === "registered"): ?>

                                        <span class="registration-status registered">

                                            <i class="fa-solid fa-circle-check"></i>

                                            I paraqitur

                                        </span>


                                        <?php if (!$isPast): ?>

                                            <form method="POST">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= e(csrfToken()) ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="cancel_registration">

                                                <input type="hidden"
                                                       name="exam_id"
                                                       value="<?= (int)$exam["exam_id"] ?>">

                                                <button class="exam-link-button cancel"
                                                        type="submit"
                                                        onclick="return confirm('A dëshiron ta anulosh paraqitjen?')">

                                                    Anulo paraqitjen

                                                </button>

                                            </form>

                                        <?php endif; ?>


                                    <?php elseif ($registration === "cancelled"): ?>

                                        <span class="registration-status cancelled">

                                            <i class="fa-solid fa-circle-minus"></i>

                                            Paraqitja e anuluar

                                        </span>


                                        <?php if (!$isPast): ?>

                                            <form method="POST">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= e(csrfToken()) ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="register">

                                                <input type="hidden"
                                                       name="exam_id"
                                                       value="<?= (int)$exam["exam_id"] ?>">

                                                <button class="exam-register-btn"
                                                        type="submit">

                                                    Paraqitu përsëri

                                                </button>

                                            </form>

                                        <?php endif; ?>


                                    <?php elseif (!$isPast): ?>

                                        <form method="POST">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e(csrfToken()) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="register">

                                            <input type="hidden"
                                                   name="exam_id"
                                                   value="<?= (int)$exam["exam_id"] ?>">

                                            <button class="exam-register-btn"
                                                    type="submit">

                                                <i class="fa-solid fa-clipboard-check"></i>

                                                Paraqit provimin

                                            </button>

                                        </form>


                                    <?php else: ?>

                                        <span class="registration-status past">
                                            Afati i paraqitjes ka kaluar
                                        </span>

                                    <?php endif; ?>

                                </div>


                            <!-- PROFESORI DHE ADMINISTRATORI -->

                            <?php elseif ($canManage): ?>

                                <div class="exam-card-action exam-manage-actions">

                                    <a href="exams.php?edit=<?= (int)$exam["exam_id"] ?>">

                                        <i class="fa-solid fa-pen"></i>

                                        Ndrysho

                                    </a>


                                    <form method="POST">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrfToken()) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete_exam">

                                        <input type="hidden"
                                               name="exam_id"
                                               value="<?= (int)$exam["exam_id"] ?>">

                                        <button type="submit"
                                                onclick="return confirm('A dëshiron ta fshish këtë provim?')">

                                            <i class="fa-solid fa-trash"></i>

                                            Fshi

                                        </button>

                                    </form>

                                </div>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>