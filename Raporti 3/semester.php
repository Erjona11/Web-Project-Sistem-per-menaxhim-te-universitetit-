<?php
require_once "auth.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

date_default_timezone_set("Europe/Belgrade");

if ($role !== "student") {
    http_response_code(403);
    exit("Kjo faqe është vetëm për studentët.");
}

function pdfText(string $text): string
{
    $converted = @iconv("UTF-8", "windows-1252//TRANSLIT", $text);
    return $converted === false ? $text : $converted;
}

$error = "";

$stmt = $conn->prepare(
    "SELECT student_id, first_name, last_name, student_number, semester
     FROM students
     WHERE user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    exit("Studenti nuk u gjet.");
}

$studentId = (int)$student["student_id"];

$result = $conn->query(
    "SELECT semester_number AS n FROM semesters
     UNION
     SELECT DISTINCT semester AS n FROM courses WHERE semester IS NOT NULL
     ORDER BY n"
);
$semesters = array_map("intval", array_column($result->fetch_all(MYSQLI_ASSOC), "n"));

$selected = (int)($_GET["semester"] ?? $_POST["semester"] ?? 0);

if (!in_array($selected, $semesters, true)) {
    $own = (int)($student["semester"] ?? 0);
    $selected = in_array($own, $semesters, true) ? $own : ($semesters[0] ?? 0);
}

$courses = [];

if ($selected > 0) {
    $stmt = $conn->prepare(
        "SELECT c.course_id, c.name, c.code, c.credits,
                CONCAT(p.first_name, ' ', p.last_name) AS professor_name
         FROM courses c
         LEFT JOIN professors p ON c.professor_id = p.professor_id
         WHERE c.semester = ?
         ORDER BY c.name"
    );
    $stmt->bind_param("i", $selected);
    $stmt->execute();
    $courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$stmt = $conn->prepare(
    "SELECT course_id FROM semester_registrations WHERE student_id = ?"
);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$registeredIds = array_map(
    "intval",
    array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), "course_id")
);
$stmt->close();

$fpdfPath = __DIR__ . "/fpdf/fpdf.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $postedIds = array_map("intval", (array)($_POST["courses"] ?? []));

    $chosen = array_values(array_filter(
        $courses,
        fn($course) =>
            in_array((int)$course["course_id"], $postedIds, true) &&
            !in_array((int)$course["course_id"], $registeredIds, true)
    ));

    if (empty($chosen)) {

        $error = "Zgjidh të paktën një lëndë që nuk është paraqitur ende.";

    } elseif (!is_file($fpdfPath)) {

        $error = "Libraria FPDF nuk u gjet. Vendose te folderi Raporti 3/fpdf/.";

    } else {

        try {

            $conn->begin_transaction();

            $regStmt = $conn->prepare(
                "INSERT IGNORE INTO semester_registrations (student_id, course_id, registered_at)
                 VALUES (?, ?, NOW())"
            );

            $enrStmt = $conn->prepare(
                "INSERT INTO enrollments (student_id, course_id, enrollment_date)
                 VALUES (?, ?, CURDATE())
                 ON DUPLICATE KEY UPDATE enrollment_date = CURDATE()"
            );

            foreach ($chosen as $course) {
                $courseId = (int)$course["course_id"];

                $regStmt->bind_param("ii", $studentId, $courseId);
                $regStmt->execute();

                $enrStmt->bind_param("ii", $studentId, $courseId);
                $enrStmt->execute();
            }

            $regStmt->close();
            $enrStmt->close();
            $conn->commit();

        } catch (mysqli_sql_exception $ex) {

            $conn->rollback();
            $chosen = [];
            $error = "Ndodhi një gabim gjatë ruajtjes. Provo përsëri.";
        }

        if (!empty($chosen)) {

            require_once $fpdfPath;

            $submittedAt = date("d.m.Y H:i");
            $studentName = $student["first_name"] . " " . $student["last_name"];
            $totalCredits = array_sum(array_map(fn($c) => (int)$c["credits"], $chosen));

            $pdf = new FPDF("P", "mm", "A4");
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetAutoPageBreak(true, 20);
            $pdf->AddPage();

            $pdf->SetFillColor(146, 83, 190);
            $pdf->Rect(0, 0, 210, 30, "F");
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetXY(15, 8);
            $pdf->SetFont("Helvetica", "B", 20);
            $pdf->Cell(0, 8, pdfText("Student Hub"), 0, 1);
            $pdf->SetX(15);
            $pdf->SetFont("Helvetica", "", 10);
            $pdf->Cell(0, 6, pdfText("Universiteti Publik \"Ukshin Hoti\""), 0, 1);

            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetY(40);
            $pdf->SetFont("Helvetica", "B", 16);
            $pdf->Cell(0, 10, pdfText("Konfirmim i paraqitjes së semestrit"), 0, 1);
            $pdf->Ln(4);

            $info = [
                "Studenti:" => $studentName,
                "Nr. i studentit:" => $student["student_number"],
                "Semestri:" => (string)$selected,
                "Data e paraqitjes:" => $submittedAt,
            ];

            foreach ($info as $label => $value) {
                $pdf->SetFont("Helvetica", "B", 11);
                $pdf->Cell(48, 7, pdfText($label), 0, 0);
                $pdf->SetFont("Helvetica", "", 11);
                $pdf->Cell(0, 7, pdfText((string)$value), 0, 1);
            }

            $pdf->Ln(8);

            $pdf->SetFillColor(146, 83, 190);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont("Helvetica", "B", 10);
            $pdf->Cell(12, 9, "Nr.", 1, 0, "C", true);
            $pdf->Cell(66, 9, pdfText("Lënda"), 1, 0, "L", true);
            $pdf->Cell(26, 9, "Kodi", 1, 0, "L", true);
            $pdf->Cell(16, 9, "ECTS", 1, 0, "C", true);
            $pdf->Cell(60, 9, "Profesori", 1, 1, "L", true);

            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetFont("Helvetica", "", 10);

            foreach ($chosen as $index => $course) {
                $professor = !empty($course["professor_name"]) ? $course["professor_name"] : "-";

                $pdf->Cell(12, 9, (string)($index + 1), 1, 0, "C");
                $pdf->Cell(66, 9, pdfText(mb_strimwidth($course["name"], 0, 34, "...")), 1, 0, "L");
                $pdf->Cell(26, 9, pdfText(mb_strimwidth($course["code"], 0, 12, "...")), 1, 0, "L");
                $pdf->Cell(16, 9, (string)(int)$course["credits"], 1, 0, "C");
                $pdf->Cell(60, 9, pdfText(mb_strimwidth($professor, 0, 30, "...")), 1, 1, "L");
            }

            $pdf->Ln(6);
            $pdf->SetFont("Helvetica", "B", 11);
            $pdf->Cell(0, 7, pdfText("Gjithsej ECTS: " . $totalCredits), 0, 1);

            $pdf->Ln(10);
            $pdf->SetFont("Helvetica", "", 9);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell(0, 6, pdfText("Ky dokument është gjeneruar automatikisht nga Student Hub më " . $submittedAt . "."), 0, 1);

            if (ob_get_length()) {
                ob_end_clean();
            }

            $pdf->Output("D", "paraqitja-semestri-" . $selected . ".pdf");
            exit;
        }
    }
}

$registeredInSemester = 0;

foreach ($courses as $course) {
    if (in_array((int)$course["course_id"], $registeredIds, true)) {
        $registeredInSemester++;
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paraqitja e semestrit - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css?v=11">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/grades.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
    <style>
        .reg-full {
            grid-column: 1 / -1;
        }
        .reg-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        .reg-tab {
            padding: 10px 18px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            color: #1e293b;
            font-weight: 600;
            text-decoration: none;
        }
        .reg-tab:hover {
            border-color: #9253be;
        }
        .reg-tab.active {
            background: #9253be;
            border-color: #9253be;
            color: #ffffff;
        }
        .reg-check {
            width: 18px;
            height: 18px;
            accent-color: #9253be;
            cursor: pointer;
        }
        .reg-check:disabled {
            cursor: not-allowed;
            opacity: 0.4;
        }
        .reg-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #dcfce7;
            color: #15803d;
        }
        .reg-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .reg-submit {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 26px;
            border: none;
            border-radius: 12px;
            background: #9253be;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }
        .reg-submit:hover {
            background: #7a3fa6;
        }
        .reg-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .reg-message-error {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            background: #fee2e2;
            color: #b91c1c;
        }
        .reg-note {
            color: #64748b;
            margin: 0 0 14px;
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

            <a href="grades.php">
                <i class="fa-solid fa-chart-column"></i>
                Notat
            </a>

            <a href="messages.php">
                <i class="fa-solid fa-comment-dots"></i>
                Mesazhet
            </a>

            <a href="semester.php" class="active">
                <i class="fa-solid fa-layer-group"></i>
                Semestri
            </a>

        </nav>

    </aside>

    <main class="grades-main">

        <div class="grades-topbar">

            <div>
                <a href="dashboard.php">Ballina</a>
                <i class="fa-solid fa-angle-right"></i>
                <strong>Paraqitja e semestrit</strong>
            </div>

            <a href="dashboard.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

        </div>

        <section class="grades-banner">

            <div>
                <span>STUDENT HUB / AKADEMIA</span>
                <h1>Paraqitja e semestrit</h1>
                <p>Zgjidh semestrin dhe lëndët që dëshiron t'i paraqesësh. Pas paraqitjes shkarkohet PDF.</p>
            </div>

            <div class="grades-banner-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>

        </section>

        <section class="grades-content">

            <div class="grades-panel reg-full">

                <?php if ($error): ?>
                    <div class="reg-message-error"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if (empty($semesters)): ?>

                    <div class="grades-empty">
                        <i class="fa-solid fa-file-circle-exclamation"></i>
                        <p>Nuk ka semestra të regjistruara ende.</p>
                    </div>

                <?php else: ?>

                    <div class="reg-tabs">
                        <?php foreach ($semesters as $number): ?>
                            <a href="semester.php?semester=<?= $number ?>"
                               class="reg-tab <?= $number === $selected ? "active" : "" ?>">
                                Semestri <?= $number ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="grades-panel-heading">
                        <div>
                            <h2>Lëndët e semestrit <?= $selected ?></h2>
                            <p>Shëno lëndët që dëshiron t'i paraqesësh.</p>
                        </div>
                    </div>

                    <?php if (empty($courses)): ?>

                        <div class="grades-empty">
                            <i class="fa-solid fa-file-circle-exclamation"></i>
                            <p>Nuk ka lëndë në këtë semestër ende.</p>
                        </div>

                    <?php else: ?>

                        <?php if ($registeredInSemester === count($courses)): ?>
                            <p class="reg-note">Të gjitha lëndët e këtij semestri janë paraqitur tashmë.</p>
                        <?php endif; ?>

                        <form method="POST" id="registerForm">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                            <input type="hidden" name="semester" value="<?= $selected ?>">

                            <div class="grades-table-wrapper">

                                <table class="grades-table">

                                    <thead>
                                        <tr>
                                            <th>
                                                <input type="checkbox" class="reg-check"
                                                       id="selectAll" aria-label="Zgjidh të gjitha">
                                            </th>
                                            <th>Lënda</th>
                                            <th>Kodi</th>
                                            <th>ECTS</th>
                                            <th>Profesori</th>
                                            <th>Statusi</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($courses as $course): ?>

                                            <?php $isRegistered = in_array((int)$course["course_id"], $registeredIds, true); ?>

                                            <tr>

                                                <td>
                                                    <input type="checkbox" class="reg-check course-check"
                                                           name="courses[]"
                                                           value="<?= (int)$course["course_id"] ?>"
                                                           aria-label="Zgjidh <?= e($course["name"]) ?>"
                                                           <?= $isRegistered ? "disabled" : "" ?>>
                                                </td>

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
                                                    <?php if ($isRegistered): ?>
                                                        <span class="reg-badge">Paraqitur</span>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                            <div class="reg-actions">
                                <button type="submit" class="reg-submit" id="submitBtn" disabled>
                                    <i class="fa-solid fa-file-pdf"></i>
                                    Paraqit
                                </button>
                            </div>

                        </form>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

<script>
const checks = document.querySelectorAll(".course-check:not(:disabled)");
const selectAll = document.getElementById("selectAll");
const submitBtn = document.getElementById("submitBtn");

function updateButton() {
    if (!submitBtn) return;
    submitBtn.disabled = !Array.from(checks).some(c => c.checked);
}

checks.forEach(c => c.addEventListener("change", updateButton));

if (selectAll) {
    if (checks.length === 0) {
        selectAll.disabled = true;
    }

    selectAll.addEventListener("change", function () {
        checks.forEach(c => c.checked = this.checked);
        updateButton();
    });
}
</script>

</body>
</html>