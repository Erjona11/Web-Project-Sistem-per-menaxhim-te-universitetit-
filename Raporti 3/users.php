<?php
require_once "auth.php";

if ($role !== "admin") {
    http_response_code(403);
    exit("Nuk keni autorizim.");
}

$stmt = $conn->prepare(
    "SELECT user_id, email, role, created_at
     FROM users
     ORDER BY user_id"
);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$counts = ["student" => 0, "profesor" => 0, "admin" => 0];

foreach ($users as $item) {
    if (isset($counts[$item["role"]])) {
        $counts[$item["role"]]++;
    }
}

$totalUsers = count($users);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Përdoruesit - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css?v=11">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../Raporti%202/css/grades.css?v=2">
    <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
    <style>
        .users-full {
            grid-column: 1 / -1;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .role-admin    { background: #fde4f3; color: #632c77 }
        .role-profesor { background: #e0f2fe; color: #0369a1; }
        .role-student  { background: #dcfce7; color: #15803d; }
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

            <a href="users.php" class="active">
                <i class="fa-solid fa-users"></i>
                Përdoruesit
            </a>

            <a href="departments.php">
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
                <strong>Përdoruesit</strong>
            </div>

            <a href="dashboard.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>

        </div>

        <section class="grades-banner">

            <div>
                <span>STUDENT HUB / ADMINISTRIMI</span>
                <h1>Përdoruesit</h1>
                <p>Shiko të gjitha llogaritë dhe rolet e tyre në sistem.</p>
            </div>

            <div class="grades-banner-icon">
                <i class="fa-solid fa-users"></i>
            </div>

        </section>

        <section class="grades-stats">

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p>Gjithsej përdorues</p>
                    <h2><?= $totalUsers ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div>
                    <p>Studentë</p>
                    <h2><?= $counts["student"] ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div>
                    <p>Profesorë</p>
                    <h2><?= $counts["profesor"] ?></h2>
                </div>
            </div>

            <div class="grades-stat">
                <div class="grades-stat-icon">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <div>
                    <p>Administratorë</p>
                    <h2><?= $counts["admin"] ?></h2>
                </div>
            </div>

        </section>

        <section class="grades-content">

            <div class="grades-panel users-full">

                <div class="grades-panel-heading">

                    <div>
                        <h2>Lista e përdoruesve</h2>
                        <p>Të gjitha llogaritë e regjistruara.</p>
                    </div>

                    <div class="grades-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search"
                               id="usersSearch"
                               placeholder="Kërko sipas email-it ose rolit..."
                               aria-label="Kërko përdorues">
                    </div>

                </div>

                <div class="grades-table-wrapper">

                    <table class="grades-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Email</th>
                                <th>Roli</th>
                                <th>Krijuar më</th>
                            </tr>
                        </thead>

                        <tbody id="usersTableBody">

                            <?php foreach ($users as $item): ?>

                                <tr>

                                    <td><?= (int)$item["user_id"] ?></td>

                                    <td>
                                        <div class="grades-course">
                                            <i class="fa-solid fa-envelope"></i>
                                            <?= e($item["email"]) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="role-badge role-<?= e($item["role"]) ?>">
                                            <?= e($item["role"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= !empty($item["created_at"])
                                            ? date("d.m.Y H:i", strtotime($item["created_at"]))
                                            : "-" ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <?php if (empty($users)): ?>

                    <div class="grades-empty">
                        <i class="fa-solid fa-file-circle-exclamation"></i>
                        <p>Nuk ka përdorues të regjistruar.</p>
                    </div>

                <?php endif; ?>

                <p id="usersNoResults" hidden>
                    Nuk u gjet asnjë përdorues.
                </p>

            </div>

        </section>

    </main>

</div>

<script>
const usersSearch = document.getElementById("usersSearch");
const userRows = document.querySelectorAll("#usersTableBody tr");
const usersNoResults = document.getElementById("usersNoResults");

usersSearch.addEventListener("input", function () {
    const value = this.value.toLowerCase().trim();
    let visible = 0;

    userRows.forEach(row => {
        const text = (row.cells[1].textContent + " " + row.cells[2].textContent).toLowerCase();
        const match = text.includes(value);

        row.hidden = !match;

        if (match) {
            visible++;
        }
    });

    usersNoResults.hidden = visible > 0 || value === "";
});
</script>

</body>
</html>