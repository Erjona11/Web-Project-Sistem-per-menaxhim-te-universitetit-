<?php
require_once __DIR__ . "/../Raporti 3/auth.php";

$menu = [
    ["Ballina", "fa-house", "../Raporti%203/dashboard.php"],
    ["Lëndët", "fa-book-open", "../Raporti%203/courses.php"],
    ["Orari", "fa-calendar-days", "schedule.php"],
    ["Provimet", "fa-graduation-cap", "exams.php"],
    ["Detyrat", "fa-clipboard-list", "../Raporti%203/assignments.php"],
    ["Notat", "fa-chart-column", "../Raporti%203/grades.php"],
    ["Materialet", "fa-folder-open", "materials.php"],
    ["Aktivitetet", "fa-calendar-check", "activities.php"],
    ["Mesazhet", "fa-comment-dots", "../Raporti%203/messages.php"],
    ["Universiteti", "fa-building-columns", "universiteti.php"]
];

if ($role === "admin") {
    $menu = [
        ["Ballina", "fa-house", "../Raporti%203/dashboard.php"],
        ["Përdoruesit", "fa-users", "../Raporti%203/users.php"],
        ["Departamentet", "fa-building", "../Raporti%203/departments.php"],
        ["Lëndët", "fa-book-open", "../Raporti%203/courses.php"],
        ["Orari", "fa-calendar-days", "schedule.php"],
        ["Provimet", "fa-graduation-cap", "exams.php"],
        ["Universiteti", "fa-building-columns", "universiteti.php"]
    ];
}

$places = [
    [
        "title" => "Biblioteka",
        "category" => "Studim",
        "icon" => "fa-book",
        "image" => "biblioteka.jpg",
        "alt" => "Biblioteka universitare",
        "text" => "Një hapësirë e qetë ku studentët mund të lexojnë, mësojnë dhe përgatiten për provime.",
    ],
    [
        "title" => "Klasat",
        "category" => "Mësim",
        "icon" => "fa-chalkboard",
        "image" => "klasat.jpg",
        "alt" => "Klasat e universitetit",
        "text" => "Hapësirat ku zhvillohen ligjëratat dhe aktivitetet mësimore të studentëve."
    ],
    [
        "title" => "Kabinetet e profesorëve",
        "category" => "Konsultime",
        "icon" => "fa-door-open",
        "image" => "kabinetet.jpg",
        "alt" => "Kabinetet e profesorëve",
        "text" => "Hapësirat ku studentët mund të takohen me profesorët dhe të marrin konsultime."
    ],
    [
        "title" => "Laboratorët",
        "category" => "Praktikë",
        "icon" => "fa-computer",
        "image" => "laboratoret.jpg",
        "alt" => "Laboratorët e universitetit",
        "text" => "Hapësira të pajisura për punë praktike, ushtrime dhe projekte akademike."
    ],
    [
        "title" => "Fakultetet",
        "category" => "Fakultete",
        "icon" => "fa-building",
        "image" => "fakultetet.jpg",
        "alt" => "Fakultetet e universitetit",
        "text" => "Njihuni me fakultetet dhe fushat e ndryshme të studimit që ofron universiteti."
    ],
    [
        "title" => "Hapësirat për studim",
        "category" => "Studentë",
        "icon" => "fa-users",
        "image" => "hapesira-studimi.jpg",
        "alt" => "Hapësirë për studim",
        "text" => "Vende ku studentët mund të pushojnë, bashkëpunojnë dhe mësojnë së bashku."
    ],
    [
        "title" => "Oborri i universitetit",
        "category" => "Ambient",
        "icon" => "fa-tree",
        "image" => "oborri.jpg",
        "alt" => "Oborri i universitetit",
        "text" => "Hapësira të jashtme ku studentët mund të pushojnë dhe të kalojnë kohën mes ligjëratave.",
    ],
    [
    "title" => "Hyrja kryesore",
    "category" => "Ambient",
    "icon" => "fa-door-open",
    "image" => "hyrja.jpg",
    "alt" => "Hyrja kryesore e universitetit",
    "text" => "Hyrja kryesore e universitetit dhe pika kryesore e qasjes për studentët dhe vizitorët."
],
[
    "title" => "Salla e takimeve",
    "category" => "Takime",
    "icon" => "fa-users",
    "image" => "takimet.jpg",
    "alt" => "Salla e takimeve",
    "text" => "Hapësirë për takime, prezantime dhe aktivitete të ndryshme universitare."
]
    
];
?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Universiteti - Student Hub</title>

    <link rel="stylesheet"
          href="../Raporti%202/css/courses.css?v=2">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet"
          href="css/universiteti.css?v=1">

    <link rel="stylesheet"
          href="../Raporti%202/css/header-standard.css?v=1">

</head>

<body>


<!-- SIDEBAR -->

<aside class="sidebar">

    <a href="../Raporti%203/dashboard.php" class="sidebar-logo">

        <div class="brand-symbol">U</div>

        <div>
            <h2>Student Hub</h2>
            <p>Portali i Studentëve</p>
        </div>

    </a>

    <nav class="sidebar-menu">

        <?php foreach ($menu as $item): ?>

            <?php
            $file = __DIR__ . "/" . rawurldecode($item[2]);
            $available = is_file($file);
            ?>

            <a href="<?= $available ? e($item[2]) : '#' ?>"
               class="menu-link <?= $item[0] === 'Universiteti' ? 'active' : '' ?> <?= !$available ? 'unavailable' : '' ?>"
               <?= !$available ? 'aria-disabled="true" title="Së shpejti"' : '' ?>>

                <i class="fa-solid <?= e($item[1]) ?>"></i>
                <span><?= e($item[0]) ?></span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-image"></div>

</aside>


<!-- MAIN PANEL -->

<main class="main-panel">

    <div class="topbar">

        <div class="breadcrumb">

            <a href="../Raporti%203/dashboard.php">Ballina</a>

            <i class="fa-solid fa-chevron-right"></i>

            <span>Universiteti</span>

        </div>

        <a href="../Raporti%203/dashboard.php" class="logout-btn">

            <i class="fa-solid fa-arrow-left"></i>
            Kthehu

        </a>

    </div>


    <!-- HEADING -->

    <section class="courses-heading university-heading">

        <div class="heading-content">

            <span class="heading-label">
                STUDENT HUB / UNIVERSITETI
            </span>

            <h1>Zbulo universitetin</h1>

            <p>
                Njihu me hapësirat, fakultetet dhe ambientet ku
                zhvillohet jeta akademike e studentëve.
            </p>

        </div>

        <div class="heading-art">
            <i class="fa-solid fa-building-columns"></i>
        </div>

    </section>


    <!-- HAPËSIRAT -->

    <section class="uni-section">

        <div class="uni-section-top">

            <div>
                <span class="uni-label">HAPËSIRAT TONA</span>
                <h2>Njihu me universitetin</h2>
            </div>

            <div class="uni-search">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="search"
                       id="uniSearch"
                       placeholder="Kërko hapësira..."
                       aria-label="Kërko hapësira">

            </div>

        </div>


        <div class="uni-grid" id="uniGrid">

            <?php foreach ($places as $place): ?>

                <?php $hasImage = is_file(__DIR__ . "/images/" . $place["image"]); ?>

                <article class="uni-card <?= !empty($place["wide"]) ? 'wide' : '' ?>">

                    <div class="uni-card-image">

                        <?php if ($hasImage): ?>

    <img src="images/<?= e($place["image"]) ?>?v=<?= filemtime(__DIR__ . "/images/" . $place["image"]) ?>"
         alt="<?= e($place["alt"]) ?>"
         loading="lazy">

<?php else: ?>

                            <div class="uni-card-placeholder">
                                <i class="fa-solid <?= e($place["icon"]) ?>"></i>
                            </div>

                        <?php endif; ?>

                        <span class="uni-card-icon">
                            <i class="fa-solid <?= e($place["icon"]) ?>"></i>
                        </span>

                    </div>

                    <div class="uni-card-body">

                        <span class="uni-card-category">
                            <?= e($place["category"]) ?>
                        </span>

                        <h3><?= e($place["title"]) ?></h3>

                        <p><?= e($place["text"]) ?></p>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>


        <div class="uni-empty" id="uniEmpty" hidden>

            <i class="fa-regular fa-face-frown"></i>

            <p>Nuk u gjet asnjë hapësirë me këtë kërkim.</p>

        </div>

    </section>

</main>


<script>
const uniSearch = document.getElementById("uniSearch");
const uniEmpty = document.getElementById("uniEmpty");
const uniCards = document.querySelectorAll(".uni-card");

uniSearch.addEventListener("input", function () {
    const value = this.value.toLowerCase().trim();
    let visible = 0;

    uniCards.forEach(function (card) {
        const match = card.textContent.toLowerCase().includes(value);

        card.hidden = !match;

        if (match) {
            visible++;
        }
    });

    uniEmpty.hidden = visible > 0;
});
</script>

</body>
</html>