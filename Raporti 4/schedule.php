<?php
require_once __DIR__ . "/../Raporti 3/auth.php";

$days = [
    "Monday" => "E Hënë",
    "Tuesday" => "E Martë",
    "Wednesday" => "E Mërkurë",
    "Thursday" => "E Enjte",
    "Friday" => "E Premte"
];

$error = "";
$edit = null;

$canManage = in_array($role, ["profesor", "admin"], true);

/* Merr lëndët që mund të menaxhohen */
$myCourses = [];

if ($role === "profesor") {

    $stmt = $conn->prepare(
        "SELECT c.course_id, c.name, c.code
         FROM courses c
         INNER JOIN professors p
            ON c.professor_id = p.professor_id
         WHERE p.user_id = ?
         ORDER BY c.name"
    );

    $stmt->bind_param("i", $userId);

} elseif ($role === "admin") {

    $stmt = $conn->prepare(
        "SELECT course_id, name, code
         FROM courses
         ORDER BY name"
    );

} else {
    $stmt = null;
}

if ($stmt) {
    $stmt->execute();
    $myCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$allowedIds = array_map(
    "intval",
    array_column($myCourses, "course_id")
);

/* Ruajtja dhe fshirja */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$canManage) {
        http_response_code(403);
        exit("Nuk keni autorizim.");
    }

    verifyCsrf();

    $action = $_POST["action"] ?? "";
    $id = (int)($_POST["schedule_id"] ?? 0);

    if ($action === "save") {

        $courseId = (int)($_POST["course_id"] ?? 0);
        $day = $_POST["day_of_week"] ?? "";
        $startTime = $_POST["start_time"] ?? "";
        $endTime = $_POST["end_time"] ?? "";
        $room = trim($_POST["room"] ?? "");

        $validTime = function ($time) {
            return preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
                $time
            );
        };

        if (!in_array($courseId, $allowedIds, true)) {
            $error = "Zgjedh një lëndë të vlefshme.";

        } elseif (!isset($days[$day])) {
            $error = "Zgjedh një ditë të vlefshme.";

        } elseif (
            !$validTime($startTime) ||
            !$validTime($endTime)
        ) {
            $error = "Kontrollo orën e fillimit dhe përfundimit.";

        } elseif ($startTime >= $endTime) {
            $error = "Ora e përfundimit duhet të jetë pas orës së fillimit.";

        } elseif (strlen($room) > 50) {
            $error = "Emri i sallës është shumë i gjatë.";

        } else {

            if ($id > 0) {

                $check = $conn->prepare(
                    "SELECT course_id
                     FROM schedule
                     WHERE schedule_id = ?"
                );

                $check->bind_param("i", $id);
                $check->execute();

                $existing = $check->get_result()->fetch_assoc();
                $check->close();

                if (
                    !$existing ||
                    !in_array(
                        (int)$existing["course_id"],
                        $allowedIds,
                        true
                    )
                ) {
                    $error = "Nuk keni autorizim për ndryshimin e këtij orari.";

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE schedule
                         SET course_id = ?,
                             day_of_week = ?,
                             start_time = ?,
                             end_time = ?,
                             room = NULLIF(?, '')
                         WHERE schedule_id = ?"
                    );

                    $stmt->bind_param(
                        "issssi",
                        $courseId,
                        $day,
                        $startTime,
                        $endTime,
                        $room,
                        $id
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: schedule.php?status=updated");
                    exit;
                }

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO schedule
                    (course_id, day_of_week, start_time, end_time, room)
                    VALUES (?, ?, ?, ?, NULLIF(?, ''))"
                );

                $stmt->bind_param(
                    "issss",
                    $courseId,
                    $day,
                    $startTime,
                    $endTime,
                    $room
                );

                $stmt->execute();
                $stmt->close();

                header("Location: schedule.php?status=saved");
                exit;
            }
        }

        $edit = [
            "schedule_id" => $id,
            "course_id" => $courseId,
            "day_of_week" => $day,
            "start_time" => $startTime,
            "end_time" => $endTime,
            "room" => $room
        ];

    } elseif ($action === "delete") {

        $courseId = (int)($_POST["course_id"] ?? 0);

        $check = $conn->prepare(
            "SELECT course_id
             FROM schedule
             WHERE schedule_id = ?"
        );

        $check->bind_param("i", $id);
        $check->execute();

        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if (
            $existing &&
            in_array((int)$existing["course_id"], $allowedIds, true) &&
            $id > 0
        ) {

            $stmt = $conn->prepare(
                "DELETE FROM schedule
                 WHERE schedule_id = ?"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            header("Location: schedule.php?status=deleted");
            exit;

        } else {
            $error = "Nuk keni autorizim për këtë veprim.";
        }
    }
}

/* Marrja e të dhënave për ndryshim */
if (
    $canManage &&
    isset($_GET["edit"]) &&
    $_SERVER["REQUEST_METHOD"] !== "POST"
) {

    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT *
         FROM schedule
         WHERE schedule_id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        $row &&
        in_array((int)$row["course_id"], $allowedIds, true)
    ) {
        $edit = $row;
    }
}

/* Marrja e orarit sipas rolit */
if ($role === "student") {

    $sql = "
        SELECT DISTINCT
            sc.schedule_id,
            sc.course_id,
            sc.day_of_week,
            sc.start_time,
            sc.end_time,
            sc.room,
            c.name AS course_name,
            c.code,
            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name

        FROM schedule sc

        INNER JOIN courses c
            ON sc.course_id = c.course_id

        INNER JOIN enrollments en
            ON en.course_id = c.course_id

        INNER JOIN students s
            ON s.student_id = en.student_id

        LEFT JOIN professors p
            ON p.professor_id = c.professor_id

        WHERE s.user_id = ?

        ORDER BY FIELD(
            sc.day_of_week,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday'
        ), sc.start_time
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);

} elseif ($role === "profesor") {

    $sql = "
        SELECT
            sc.*,
            c.name AS course_name,
            c.code,
            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name

        FROM schedule sc

        INNER JOIN courses c
            ON sc.course_id = c.course_id

        INNER JOIN professors p
            ON c.professor_id = p.professor_id

        WHERE p.user_id = ?

        ORDER BY FIELD(
            sc.day_of_week,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday'
        ), sc.start_time
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);

} else {

    $sql = "
        SELECT
            sc.*,
            c.name AS course_name,
            c.code,
            CONCAT(p.first_name, ' ', p.last_name)
                AS professor_name

        FROM schedule sc

        INNER JOIN courses c
            ON sc.course_id = c.course_id

        LEFT JOIN professors p
            ON c.professor_id = p.professor_id

        ORDER BY FIELD(
            sc.day_of_week,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday'
        ), sc.start_time
    ";

    $stmt = $conn->prepare($sql);
}

$stmt->execute();

$schedules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Organizimi sipas ditëve */
$scheduleByDay = [];

foreach ($days as $dayKey => $dayLabel) {
    $scheduleByDay[$dayKey] = [];
}

foreach ($schedules as $item) {

    if (isset($scheduleByDay[$item["day_of_week"]])) {
        $scheduleByDay[$item["day_of_week"]][] = $item;
    }
}

$totalSchedules = count($schedules);
$activeDays = 0;

foreach ($scheduleByDay as $items) {
    if (!empty($items)) {
        $activeDays++;
    }
}

$statusMessages = [
    "saved" => "Orari u shtua me sukses.",
    "updated" => "Orari u përditësua me sukses.",
    "deleted" => "Orari u fshi me sukses."
];

$status = $_GET["status"] ?? "";
$success = $statusMessages[$status] ?? "";

?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Orari - Student Hub</title>

    <link rel="stylesheet"
          href="../Raporti%202/css/courses.css?v=2">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet"
          href="css/schedule.css?v=1">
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

        <a href="../Raporti%203/dashboard.php" class="menu-link">
            <i class="fa-solid fa-house"></i>
            <span>Ballina</span>
        </a>

        <a href="../Raporti%203/courses.php" class="menu-link">
            <i class="fa-solid fa-book-open"></i>
            <span>Lëndët</span>
        </a>

        <a href="schedule.php" class="menu-link active">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Orari</span>
        </a>

        <a href="../Raporti%203/assignments.php" class="menu-link">
            <i class="fa-solid fa-clipboard-list"></i>
            <span>Detyrat</span>
        </a>

        <a href="../Raporti%203/grades.php" class="menu-link">
            <i class="fa-solid fa-chart-column"></i>
            <span>Notat</span>
        </a>

        <a href="../Raporti%203/messages.php" class="menu-link">
            <i class="fa-solid fa-comment-dots"></i>
            <span>Mesazhet</span>
        </a>

    </nav>

    <div class="sidebar-image"></div>

</aside>


<main class="main-panel">

    <div class="topbar">

        <div class="breadcrumb">

            <a href="../Raporti%203/dashboard.php">Ballina</a>

            <i class="fa-solid fa-chevron-right"></i>

            <span>Orari</span>

        </div>

        <a href="../Raporti%203/logout.php" class="logout-btn">

           <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

    </div>


    <section class="courses-heading schedule-heading">

        <div class="heading-content">

            <span class="heading-label">
                STUDENT HUB / AKADEMIA
            </span>

            <h1>
                <?= $role === "student" ? "Orari im" : "Menaxhimi i orarit" ?>
            </h1>

            <p>
                Kontrollo orarin javor të ligjëratave dhe informatat
                për lëndët, oraret dhe sallat universitare.
            </p>

        </div>

        <div class="heading-art">
            <i class="fa-solid fa-calendar-week"></i>
        </div>

    </section>


    <?php if ($success): ?>

        <div class="schedule-message success">
            <i class="fa-solid fa-circle-check"></i>
            <?= e($success) ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="schedule-message error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <section class="schedule-stats">

        <div class="schedule-stat">

            <div class="schedule-stat-icon">
                <i class="fa-solid fa-calendar-check"></i>
            </div>

            <div>
                <p>Gjithsej termine</p>
                <h2><?= $totalSchedules ?></h2>
            </div>

        </div>


        <div class="schedule-stat">

            <div class="schedule-stat-icon">
                <i class="fa-solid fa-calendar-day"></i>
            </div>

            <div>
                <p>Ditë me ligjërata</p>
                <h2><?= $activeDays ?></h2>
            </div>

        </div>


        <div class="schedule-stat">

            <div class="schedule-stat-icon">
                <i class="fa-solid fa-book-open"></i>
            </div>

            <div>
                <p>Lëndët e disponueshme</p>
                <h2><?= count($role === "student" ? [] : $myCourses) ?></h2>
            </div>

        </div>

    </section>


    <?php if ($canManage): ?>

        <section class="schedule-form-panel">

            <div class="schedule-section-heading">

                <div>
                    <span class="heading-label">MENAXHIMI</span>

                    <h2>
                        <?= $edit ? "Ndrysho orarin" : "Shto orar të ri" ?>
                    </h2>

                    <p>Plotëso të dhënat e ligjëratës.</p>
                </div>

                <i class="fa-solid fa-calendar-plus"></i>

            </div>


            <form method="POST" class="schedule-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="save">

                <input type="hidden"
                       name="schedule_id"
                       value="<?= e($edit["schedule_id"] ?? 0) ?>">


                <div class="schedule-form-grid">

                    <div class="schedule-field">

                        <label>Lënda</label>

                        <select name="course_id" required>

                            <option value="">Zgjedh lëndën</option>

                            <?php foreach ($myCourses as $course): ?>

                                <option
                                    value="<?= e($course["course_id"]) ?>"
                                    <?= (int)($edit["course_id"] ?? 0) === (int)$course["course_id"] ? "selected" : "" ?>
                                >
                                    <?= e($course["name"]) ?>
                                    (<?= e($course["code"]) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="schedule-field">

                        <label>Dita</label>

                        <select name="day_of_week" required>

                            <option value="">Zgjedh ditën</option>

                            <?php foreach ($days as $key => $label): ?>

                                <option
                                    value="<?= e($key) ?>"
                                    <?= ($edit["day_of_week"] ?? "") === $key ? "selected" : "" ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="schedule-field">

                        <label>Ora e fillimit</label>

                        <input
                            type="time"
                            name="start_time"
                            value="<?= e($edit["start_time"] ?? "") ?>"
                            required
                        >

                    </div>


                    <div class="schedule-field">

                        <label>Ora e përfundimit</label>

                        <input
                            type="time"
                            name="end_time"
                            value="<?= e($edit["end_time"] ?? "") ?>"
                            required
                        >

                    </div>


                    <div class="schedule-field">

                        <label>Salla</label>

                        <input
                            type="text"
                            name="room"
                            maxlength="50"
                            placeholder="P.sh. A101"
                            value="<?= e($edit["room"] ?? "") ?>"
                        >

                    </div>

                </div>


                <div class="schedule-form-actions">

                    <button type="submit" class="schedule-save-btn">

                        <i class="fa-solid fa-floppy-disk"></i>

                        <?= $edit ? "Ruaj ndryshimet" : "Shto orarin" ?>

                    </button>

                    <?php if ($edit): ?>

                        <a href="schedule.php" class="schedule-cancel-btn">
                            Anulo
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

    <?php endif; ?>


    <section class="schedule-list-section">

        <div class="schedule-section-heading">

            <div>

                <span class="heading-label">
                    PLANIFIKIMI JAVOR
                </span>

                <h2>Orari javor i ligjëratave</h2>

                <p>
                    Orari i organizuar sipas ditëve të javës.
                </p>

            </div>

            <i class="fa-solid fa-clock"></i>

        </div>


        <?php if (empty($schedules)): ?>

            <div class="schedule-empty">

                <i class="fa-regular fa-calendar-xmark"></i>

                <h3>Nuk ka orare të regjistruara</h3>

                <p>
                    Kur të regjistrohen oraret e ligjëratave,
                    ato do të shfaqen automatikisht këtu.
                </p>

            </div>

        <?php else: ?>


            <div class="schedule-days-grid">

                <?php foreach ($days as $dayKey => $dayLabel): ?>

                    <div class="schedule-day-card">

                        <div class="schedule-day-heading">

                            <div>
                                <h3><?= e($dayLabel) ?></h3>

                                <span>
                                    <?= count($scheduleByDay[$dayKey]) ?>
                                    termine
                                </span>
                            </div>

                            <i class="fa-regular fa-calendar"></i>

                        </div>


                        <?php if (empty($scheduleByDay[$dayKey])): ?>

                            <div class="schedule-day-empty">
                                Nuk ka ligjërata
                            </div>

                        <?php else: ?>

                            <?php foreach ($scheduleByDay[$dayKey] as $item): ?>

                                <div class="schedule-entry">

                                    <div class="schedule-entry-time">

                                        <i class="fa-regular fa-clock"></i>

                                        <?= e(substr($item["start_time"], 0, 5)) ?>

                                        –

                                        <?= e(substr($item["end_time"], 0, 5)) ?>

                                    </div>


                                    <h4>
                                        <?= e($item["course_name"]) ?>
                                    </h4>


                                    <p>
                                        <i class="fa-solid fa-hashtag"></i>
                                        <?= e($item["code"]) ?>
                                    </p>


                                    <?php if (!empty($item["professor_name"])): ?>

                                        <p>
                                            <i class="fa-solid fa-user-tie"></i>
                                            <?= e($item["professor_name"]) ?>
                                        </p>

                                    <?php endif; ?>


                                    <p>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= e($item["room"] ?: "Salla nuk është caktuar") ?>
                                    </p>


                                    <?php if ($canManage): ?>

                                        <div class="schedule-entry-actions">

                                            <a href="schedule.php?edit=<?= (int)$item["schedule_id"] ?>">
                                                <i class="fa-solid fa-pen"></i>
                                                Ndrysho
                                            </a>


                                            <form method="POST">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= e(csrfToken()) ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="delete">

                                                <input type="hidden"
                                                       name="schedule_id"
                                                       value="<?= (int)$item["schedule_id"] ?>">

                                                <input type="hidden"
                                                       name="course_id"
                                                       value="<?= (int)$item["course_id"] ?>">

                                                <button
                                                    type="submit"
                                                    onclick="return confirm('A dëshiron ta fshish këtë orar?')"
                                                >
                                                    <i class="fa-solid fa-trash"></i>
                                                    Fshi
                                                </button>

                                            </form>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>