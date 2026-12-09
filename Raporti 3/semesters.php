<?php
require_once "auth.php";

if ($role !== "admin") {
    http_response_code(403);
    exit("Nuk keni autorizim.");
}

function hubFetchAll(mysqli $conn, string $sql): array
{
    $result = $conn->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function hubRun(mysqli $conn, string $sql, string $types, array $params): array
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();
    $errno = $stmt->errno;
    $stmt->close();
    return [$ok, $errno];
}

$error = "";
$message = "";

if (isset($_SESSION["flash"])) {
    $message = $_SESSION["flash"];
    unset($_SESSION["flash"]);
}

$professors = hubFetchAll(
    $conn,
    "SELECT professor_id, first_name, last_name
     FROM professors ORDER BY first_name, last_name"
);
$departments = hubFetchAll(
    $conn,
    "SELECT department_id, name FROM departments ORDER BY name"
);
$semesterRows = hubFetchAll(
    $conn,
    "SELECT semester_number, name FROM semesters ORDER BY semester_number"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $action = $_POST["action"] ?? "";
    $success = "";
    $ok = false;
    $errno = 0;

    $semesterNumbers = array_map("intval", array_column($semesterRows, "semester_number"));
    $professorIds = array_map("intval", array_column($professors, "professor_id"));
    $departmentIds = array_map("intval", array_column($departments, "department_id"));

    try {

        if ($action === "add_semester") {

            $number = (int)($_POST["semester_number"] ?? 0);
            $name = trim($_POST["name"] ?? "");

            if ($number < 1 || $number > 12) {
                $error = "Numri i semestrit duhet të jetë nga 1 deri në 12.";
            } elseif ($name === "" || mb_strlen($name) > 50) {
                $error = "Emri i semestrit është i detyrueshëm (maksimumi 50 shkronja).";
            } elseif (in_array($number, $semesterNumbers, true)) {
                $error = "Ky semestër ekziston tashmë.";
            } else {
                [$ok, $errno] = hubRun(
                    $conn,
                    "INSERT INTO semesters (semester_number, name) VALUES (?, ?)",
                    "is",
                    [$number, $name]
                );
                $success = "Semestri u shtua me sukses.";
            }

        } elseif ($action === "delete_semester") {

            $number = (int)($_POST["semester_number"] ?? 0);

            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM courses WHERE semester = ?");
            $stmt->bind_param("i", $number);
            $stmt->execute();
            $total = (int)$stmt->get_result()->fetch_assoc()["total"];
            $stmt->close();

            if ($total > 0) {
                $error = "Fshi fillimisht lëndët e këtij semestri, pastaj fshije semestrin.";
            } else {
                [$ok, $errno] = hubRun(
                    $conn,
                    "DELETE FROM semesters WHERE semester_number = ?",
                    "i",
                    [$number]
                );
                $success = "Semestri u fshi me sukses.";
            }

        } elseif ($action === "add_course") {

            $number = (int)($_POST["semester_number"] ?? 0);
            $courseName = trim($_POST["name"] ?? "");
            $code = trim($_POST["code"] ?? "");
            $credits = (int)($_POST["credits"] ?? 0);
            $professorId = (int)($_POST["professor_id"] ?? 0);
            $departmentId = (int)($_POST["department_id"] ?? 0);

            if (!in_array($number, $semesterNumbers, true)) {
                $error = "Zgjidh një semestër të vlefshëm.";
            } elseif ($courseName === "" || mb_strlen($courseName) > 100) {
                $error = "Emri i lëndës është i detyrueshëm (maksimumi 100 shkronja).";
            } elseif ($code === "" || mb_strlen($code) > 30) {
                $error = "Kodi i lëndës është i detyrueshëm (maksimumi 30 shkronja).";
            } elseif ($credits < 1 || $credits > 30) {
                $error = "ECTS duhet të jetë nga 1 deri në 30.";
            } elseif ($professorId !== 0 && !in_array($professorId, $professorIds, true)) {
                $error = "Profesori nuk është i vlefshëm.";
            } elseif ($departmentId !== 0 && !in_array($departmentId, $departmentIds, true)) {
                $error = "Departamenti nuk është i vlefshëm.";
            } else {
                $professorParam = $professorId ?: null;
                $departmentParam = $departmentId ?: null;

                [$ok, $errno] = hubRun(
                    $conn,
                    "INSERT INTO courses (department_id, professor_id, name, code, credits, semester)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    "iissii",
                    [$departmentParam, $professorParam, $courseName, $code, $credits, $number]
                );
                $success = "Lënda u shtua me sukses.";
            }

        } elseif ($action === "delete_course") {

            $courseId = (int)($_POST["course_id"] ?? 0);

            if ($courseId <= 0) {
                $error = "Lënda nuk është e vlefshme.";
            } else {
                [$ok, $errno] = hubRun(
                    $conn,
                    "DELETE FROM courses WHERE course_id = ?",
                    "i",
                    [$courseId]
                );
                $success = "Lënda u fshi me sukses.";
            }
        }

    } catch (mysqli_sql_exception $ex) {
        $ok = false;
        $errno = (int)$ex->getCode();
    }

    if ($ok) {
        $_SESSION["flash"] = $success;
        header("Location: semesters.php");
        exit;
    }

    if ($error === "" && $action !== "") {
        if ($errno === 1062) {
            $error = "Ky kod lënde ekziston tashmë. Përdor një kod tjetër.";
        } elseif ($errno === 1451) {
            $error = "Kjo lëndë nuk mund të fshihet sepse ka regjistrime, nota ose të dhëna të tjera të lidhura me të.";
        } else {
            $error = "Ndodhi një gabim. Provo përsëri.";
        }
    }
}

$courses = hubFetchAll(
    $conn,
    "SELECT c.course_id, c.name, c.code, c.credits, c.semester,
            CONCAT(p.first_name, ' ', p.last_name) AS professor_name
     FROM courses c
     LEFT JOIN professors p ON c.professor_id = p.professor_id
     ORDER BY c.semester, c.name"
);

$groups = [];

foreach ($semesterRows as $row) {
    $groups[(int)$row["semester_number"]] = [
        "name" => $row["name"],
        "courses" => []
    ];
}

foreach ($courses as $course) {
    $key = $course["semester"] === null ? 0 : (int)$course["semester"];

    if (!isset($groups[$key])) {
        $groups[$key] = [
            "name" => $key === 0 ? "Pa semestër" : "Semestri " . $key,
            "courses" => []
        ];
    }

    $groups[$key]["courses"][] = $course;
}

ksort($groups);

$totalSemesters = count($semesterRows);
$totalCourses = count($courses);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semestrat - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css?v=11">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/grades.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
    <style>
        .sem-full {
            grid-column: 1 / -1;
        }
        .sem-form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }
        .sem-form label {
            display: block;
            font-weight: 600;
            margin: 0 0 6px;
            color: #1e293b;
        }
        .sem-form input,
        .sem-form select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
            background: #ffffff;
        }
        .sem-form input:focus,
        .sem-form select:focus {
            outline: none;
            border-color: #9253be;
        }
        .sem-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }
        .sem-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            text-decoration: none;
        }
        .sem-btn-primary { background: #9253be; color: #ffffff; }
        .sem-btn-primary:hover { background: #9253be; }
        .sem-btn-danger { background: #fee2e2; color: #b91c1c; }
        .sem-btn-danger:hover { background: #fecaca; }
        .sem-message {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 15px;
        }
        .sem-message-success { background: #dcfce7; color: #15803d; }
        .sem-message-error { background: #fee2e2; color: #b91c1c; }
        .sem-row-form { margin: 0; }
        .sem-empty {
            color: #64748b;
            padding: 12px 0;
            margin: 0;
        }
    </style>
</head>

<body>

<div class="grades-layout">

    <aside class="grades-sidebar">

        <div class="grades-brand">
            <div class="grades-logo">U</div>
            <div>
                <h2>Student Hub</h2>
                <p>Paneli i Administratorit</p>
            </div>
        </div>

        <nav class="grades-navigation">

            <a href="dashboard.php">
                <i class="fa-solid fa-house"></i>
                Ballina
            </a>

            <a href="users.php">
                <i class="fa-solid fa-users"></i>
                Përdoruesit
            </a>

            <a href="departments.php">
                <i class="fa-solid fa-building"></i>
                Departamentet
            </a>

            <a href="semesters.php" class="active">
                <i class="fa-solid fa-layer-group"></i>
                Semestrat
            </a>

            <a href="courses.php">
                <i class="fa-solid fa-book-open"></i>
                Lëndët
            </a>

            <a href="../Raporti%204/schedule.php">
                <i class="fa-solid fa-calendar-days"></i>
                Orari
            </a>

            <a href="../Raporti%204/exams.php">
                <i class="fa-solid fa-graduation-cap"></i>
                Provimet
            </a>

        </nav>

    </aside>

    <main class="grades-main">

        <div class="grades-topbar">

            <div>
                <a href="dashboard.php">Ballina</a>
                <i class="fa-solid fa-angle-right"></i>
                <strong>Semestrat</strong>
            </div>

            <a href="dashboard.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

        </div>

        <section class="grades-banner">

            <div>
                <span>STUDENT HUB / ADMINISTRIMI</span>
                <h1>Semestrat dhe lëndët</h1>
                <p>Shto semestra dhe lëndët e secilit semestër.</p>
            </div>

            <div class="grades-banner-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>

        </section>

        <section class="grades-stats">

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <p>Semestra</p>
                    <h2><?= $totalSemesters ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div>
                    <p>Lëndë gjithsej</p>
                    <h2><?= $totalCourses ?></h2>
                </div>
            </div>

        </section>

        <section class="grades-content">

            <?php if ($error || $message): ?>
                <div class="grades-panel sem-full">

                    <?php if ($error): ?>
                        <div class="sem-message sem-message-error"><?= e($error) ?></div>
                    <?php endif; ?>

                    <?php if ($message): ?>
                        <div class="sem-message sem-message-success"><?= e($message) ?></div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <div class="grades-panel sem-full">

                <div class="grades-panel-heading">
                    <div>
                        <h2>Shto semestër</h2>
                        <p>Numri dhe emri i semestrit.</p>
                    </div>
                </div>

                <form method="POST" class="sem-form">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                    <input type="hidden" name="action" value="add_semester">

                    <div class="sem-form-grid">

                        <div>
                            <label for="sem_number">Numri i semestrit</label>
                            <input type="number" name="semester_number" id="sem_number"
                                   min="1" max="12" required>
                        </div>

                        <div>
                            <label for="sem_name">Emri</label>
                            <input type="text" name="name" id="sem_name"
                                   maxlength="50" placeholder="p.sh. Semestri 1" required>
                        </div>

                    </div>

                    <div class="sem-actions">
                        <button type="submit" class="sem-btn sem-btn-primary">
                            <i class="fa-solid fa-plus"></i>
                            Shto semestrin
                        </button>
                    </div>

                </form>

            </div>

            <div class="grades-panel sem-full">

                <div class="grades-panel-heading">
                    <div>
                        <h2>Shto lëndë</h2>
                        <p>Lënda shtohet te semestri që zgjedh.</p>
                    </div>
                </div>

                <form method="POST" class="sem-form">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                    <input type="hidden" name="action" value="add_course">

                    <div class="sem-form-grid">

                        <div>
                            <label for="c_semester">Semestri</label>
                            <select name="semester_number" id="c_semester" required>
                                <option value="">Zgjidh semestrin</option>
                                <?php foreach ($semesterRows as $row): ?>
                                    <option value="<?= (int)$row["semester_number"] ?>">
                                        <?= e($row["name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="c_name">Emri i lëndës</label>
                            <input type="text" name="name" id="c_name" maxlength="100" required>
                        </div>

                        <div>
                            <label for="c_code">Kodi</label>
                            <input type="text" name="code" id="c_code" maxlength="30" required>
                        </div>

                        <div>
                            <label for="c_credits">ECTS</label>
                            <input type="number" name="credits" id="c_credits"
                                   min="1" max="30" required>
                        </div>

                        <div>
                            <label for="c_professor">Profesori</label>
                            <select name="professor_id" id="c_professor">
                                <option value="0">Pa profesor</option>
                                <?php foreach ($professors as $professor): ?>
                                    <option value="<?= (int)$professor["professor_id"] ?>">
                                        <?= e($professor["first_name"] . " " . $professor["last_name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="c_department">Departamenti</label>
                            <select name="department_id" id="c_department">
                                <option value="0">Pa departament</option>
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?= (int)$department["department_id"] ?>">
                                        <?= e($department["name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>

                    <div class="sem-actions">
                        <button type="submit" class="sem-btn sem-btn-primary">
                            <i class="fa-solid fa-plus"></i>
                            Shto lëndën
                        </button>
                    </div>

                </form>

            </div>

            <?php foreach ($groups as $number => $group): ?>

                <div class="grades-panel sem-full">

                    <div class="grades-panel-heading">

                        <div>
                            <h2><?= e($group["name"]) ?></h2>
                            <p><?= count($group["courses"]) ?> lëndë</p>
                        </div>

                        <?php if ($number > 0 && empty($group["courses"])): ?>
                            <form method="POST" class="sem-row-form"
                                  onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë semestër?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                                <input type="hidden" name="action" value="delete_semester">
                                <input type="hidden" name="semester_number" value="<?= (int)$number ?>">

                                <button type="submit" class="sem-btn sem-btn-danger">
                                    <i class="fa-solid fa-trash"></i>
                                    Fshi semestrin
                                </button>

                            </form>
                        <?php endif; ?>

                    </div>

                    <?php if (empty($group["courses"])): ?>

                        <p class="sem-empty">Nuk ka lëndë në këtë semestër.</p>

                    <?php else: ?>

                        <div class="grades-table-wrapper">

                            <table class="grades-table">

                                <thead>
                                    <tr>
                                        <th>Lënda</th>
                                        <th>Kodi</th>
                                        <th>ECTS</th>
                                        <th>Profesori</th>
                                        <th>Veprime</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($group["courses"] as $course): ?>

                                        <tr>

                                            <td>
                                                <div class="grades-course">
                                                    <i class="fa-solid fa-book"></i>
                                                    <?= e($course["name"]) ?>
                                                </div>
                                            </td>

                                            <td><?= e($course["code"]) ?></td>

                                            <td><?= (int)$course["credits"] ?></td>

                                            <td><?= !empty($course["professor_name"]) ? e($course["professor_name"]) : "-" ?></td>

                                            <td>
                                                <form method="POST" class="sem-row-form"
                                                      onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë lëndë?');">

                                                    <input type="hidden" name="csrf_token"
                                                           value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                                                    <input type="hidden" name="action" value="delete_course">
                                                    <input type="hidden" name="course_id"
                                                           value="<?= (int)$course["course_id"] ?>">

                                                    <button type="submit" class="sem-btn sem-btn-danger">
                                                        <i class="fa-solid fa-trash"></i>
                                                        Fshi
                                                    </button>

                                                </form>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </section>

    </main>

</div>

</body>
</html>