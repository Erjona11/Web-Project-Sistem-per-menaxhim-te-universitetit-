<?php
require_once "auth.php";

if ($role !== "admin") {
    http_response_code(403);
    exit("Nuk keni autorizim.");
}

$error = "";
$message = "";

if (isset($_SESSION["flash"])) {
    $message = $_SESSION["flash"];
    unset($_SESSION["flash"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $action = $_POST["action"] ?? "";
    $deptId = (int)($_POST["department_id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $ok = false;
    $errno = 0;
    $success = "";

    try {

        if ($action === "add" || $action === "update") {

            if ($name === "" || mb_strlen($name) > 100) {
                $error = "Emri i departamentit është i detyrueshëm (maksimumi 100 shkronja).";

            } elseif ($action === "add") {

                $stmt = $conn->prepare(
                    "INSERT INTO departments (name, description) VALUES (?, ?)"
                );
                $stmt->bind_param("ss", $name, $description);
                $ok = $stmt->execute();
                $errno = $stmt->errno;
                $stmt->close();
                $success = "Departamenti u shtua me sukses.";

            } else {

                if ($deptId <= 0) {
                    $error = "Departamenti nuk është i vlefshëm.";
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE departments SET name = ?, description = ?
                         WHERE department_id = ?"
                    );
                    $stmt->bind_param("ssi", $name, $description, $deptId);
                    $ok = $stmt->execute();
                    $errno = $stmt->errno;
                    $stmt->close();
                    $success = "Departamenti u përditësua me sukses.";
                }
            }

        } elseif ($action === "delete") {

            if ($deptId <= 0) {
                $error = "Departamenti nuk është i vlefshëm.";
            } else {
                $stmt = $conn->prepare(
                    "DELETE FROM departments WHERE department_id = ?"
                );
                $stmt->bind_param("i", $deptId);
                $ok = $stmt->execute();
                $errno = $stmt->errno;
                $stmt->close();
                $success = "Departamenti u fshi me sukses.";
            }
        }

    } catch (mysqli_sql_exception $ex) {
        $ok = false;
        $errno = (int)$ex->getCode();
    }

    if ($ok) {
        $_SESSION["flash"] = $success;
        header("Location: departments.php");
        exit;
    }

    if ($error === "" && $action !== "") {
        if ($errno === 1451) {
            $error = "Ky departament nuk mund të fshihet sepse ka lëndë ose profesorë të lidhur me të.";
        } else {
            $error = "Ndodhi një gabim. Provo përsëri.";
        }
    }
}

$editing = null;

if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT department_id, name, description
         FROM departments WHERE department_id = ?"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$stmt = $conn->prepare(
    "SELECT department_id, name, description
     FROM departments
     ORDER BY name"
);
$stmt->execute();
$departments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$totalDepartments = count($departments);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departamentet - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css?v=11">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/grades.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
    <style>
        .dept-full {
            grid-column: 1 / -1;
        }
        .dept-form label {
            display: block;
            font-weight: 600;
            margin: 14px 0 6px;
            color: #1e293b;
        }
        .dept-form input,
        .dept-form textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .dept-form input:focus,
        .dept-form textarea:focus {
            outline: none;
            border-color: #632c77;
        }
        .dept-form textarea {
            min-height: 90px;
            resize: vertical;
        }
        .dept-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }
        .dept-btn {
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
        .dept-btn-primary {
            background: #632c77;
            color: #ffffff;
        }
        .dept-btn-primary:hover {
            background: #632c77;
        }
        .dept-btn-light {
            background: #f1f5f9;
            color: #1e293b;
        }
        .dept-btn-light:hover {
            background: #e2e8f0;
        }
        .dept-btn-danger {
            background: #fee2e2;
            color: #b91c1c;
        }
        .dept-btn-danger:hover {
            background: #fecaca;
        }
        .dept-row-actions {
            display: flex;
            gap: 8px;
        }
        .dept-row-actions form {
            margin: 0;
        }
        .dept-message {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 15px;
        }
        .dept-message-success {
            background: #dcfce7;
            color: #15803d;
        }
        .dept-message-error {
            background: #fee2e2;
            color: #b91c1c;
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

            <a href="departments.php" class="active">
                <i class="fa-solid fa-building"></i>
                Departamentet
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
                <strong>Departamentet</strong>
            </div>

            <a href="dashboard.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

        </div>

        <section class="grades-banner">

            <div>
                <span>STUDENT HUB / ADMINISTRIMI</span>
                <h1>Departamentet</h1>
                <p>Shto, ndrysho ose fshi departamentet e universitetit.</p>
            </div>

            <div class="grades-banner-icon">
                <i class="fa-solid fa-building"></i>
            </div>

        </section>

        <section class="grades-stats">

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-building"></i>
                </div>
                <div>
                    <p>Gjithsej departamente</p>
                    <h2><?= $totalDepartments ?></h2>
                </div>
            </div>

        </section>

        <section class="grades-content">

            <div class="grades-panel dept-full">

                <?php if ($error): ?>
                    <div class="dept-message dept-message-error">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($message): ?>
                    <div class="dept-message dept-message-success">
                        <?= e($message) ?>
                    </div>
                <?php endif; ?>

                <div class="grades-panel-heading">
                    <div>
                        <h2><?= $editing ? "Ndrysho departamentin" : "Shto departament të ri" ?></h2>
                        <p>
                            <?= $editing
                                ? "Ndrysho të dhënat dhe ruaji."
                                : "Plotëso emrin dhe përshkrimin." ?>
                        </p>
                    </div>
                </div>

                <form method="POST" class="dept-form">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"] ?? "") ?>">

                    <input type="hidden" name="action"
                           value="<?= $editing ? "update" : "add" ?>">

                    <?php if ($editing): ?>
                        <input type="hidden" name="department_id"
                               value="<?= (int)$editing["department_id"] ?>">
                    <?php endif; ?>

                    <label for="name">Emri i departamentit</label>
                    <input type="text" name="name" id="name" maxlength="100" required
                           value="<?= $editing ? e($editing["name"]) : "" ?>">

                    <label for="description">Përshkrimi</label>
                    <textarea name="description" id="description"><?= $editing ? e($editing["description"] ?? "") : "" ?></textarea>

                    <div class="dept-actions">

                        <button type="submit" class="dept-btn dept-btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <?= $editing ? "Ruaj ndryshimet" : "Shto departamentin" ?>
                        </button>

                        <?php if ($editing): ?>
                            <a href="departments.php" class="dept-btn dept-btn-light">
                                Anulo
                            </a>
                        <?php endif; ?>

                    </div>

                </form>

            </div>

            <div class="grades-panel dept-full">

                <div class="grades-panel-heading">

                    <div>
                        <h2>Departamentet e regjistruara</h2>
                        <p>Lista e të gjitha departamenteve.</p>
                    </div>

                    <div class="grades-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search"
                               id="deptSearch"
                               placeholder="Kërko një departament..."
                               aria-label="Kërko një departament">
                    </div>

                </div>

                <div class="grades-table-wrapper">

                    <table class="grades-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Emri</th>
                                <th>Përshkrimi</th>
                                <th>Veprime</th>
                            </tr>
                        </thead>

                        <tbody id="deptTableBody">

                            <?php foreach ($departments as $item): ?>

                                <tr>

                                    <td><?= (int)$item["department_id"] ?></td>

                                    <td>
                                        <div class="grades-course">
                                            <i class="fa-solid fa-building"></i>
                                            <?= e($item["name"]) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= !empty($item["description"])
                                            ? e($item["description"])
                                            : "-" ?>
                                    </td>

                                    <td>
                                        <div class="dept-row-actions">

                                            <a class="dept-btn dept-btn-light"
                                               href="departments.php?edit=<?= (int)$item["department_id"] ?>">
                                                <i class="fa-solid fa-pen"></i>
                                                Ndrysho
                                            </a>

                                            <form method="POST"
                                                  onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë departament?');">

                                                <input type="hidden" name="csrf_token"
                                                       value="<?= e($_SESSION["csrf_token"] ?? "") ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="department_id"
                                                       value="<?= (int)$item["department_id"] ?>">

                                                <button type="submit" class="dept-btn dept-btn-danger">
                                                    <i class="fa-solid fa-trash"></i>
                                                    Fshi
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <?php if (empty($departments)): ?>

                    <div class="grades-empty">
                        <i class="fa-solid fa-file-circle-exclamation"></i>
                        <p>Nuk ka departamente të regjistruara.</p>
                    </div>

                <?php endif; ?>

                <p id="deptNoResults" hidden>
                    Nuk u gjet asnjë departament.
                </p>

            </div>

        </section>

    </main>

</div>

<script>
const deptSearch = document.getElementById("deptSearch");
const deptRows = document.querySelectorAll("#deptTableBody tr");
const deptNoResults = document.getElementById("deptNoResults");

deptSearch.addEventListener("input", function () {
    const value = this.value.toLowerCase().trim();
    let visible = 0;

    deptRows.forEach(row => {
        const text = (row.cells[1].textContent + " " + row.cells[2].textContent).toLowerCase();
        const match = text.includes(value);
        row.hidden = !match;
        if (match) visible++;
    });

    deptNoResults.hidden = visible > 0 || value === "";
});
</script>

</body>
</html>