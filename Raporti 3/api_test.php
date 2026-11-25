
<?php
require_once "auth.php";
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testimi i API - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/style.css">
    <link rel="stylesheet" href="../Raporti%202/css/dashboard.css">
</head>
<body>
<header>
    <nav class="navbar" style="display: flex !important; justify-content: flex-end !important;">
        <a href="dashboard.php" class="login-btn" style="margin-left: auto !important;">
            Kthehu
        </a>
    </nav>
</header>

    <main class="dashboard">
        <h1>Testimi i API</h1>
        <p>Lendet e marra nga databaza permes API:</p>

        <div class="dashboard-grid" id="coursesList"></div>
    </main>
<script>
    const list = document.getElementById("coursesList");

    async function loadCourses() {

        // Loading State
        list.textContent = "Duke ngarkuar lëndët...";

        try {
            const response = await fetch("api_courses.php");

            if (!response.ok) {
                throw new Error("Gabim gjatë kërkesës në API.");
            }

            const data = await response.json();

            if (!data.success || !Array.isArray(data.courses)) {
                throw new Error("Përgjigjja e API-së nuk është valide.");
            }

            list.innerHTML = "";

            // Empty State
            if (data.courses.length === 0) {
                list.textContent = "Nuk ka lëndë të regjistruara.";
                return;
            }

            // Success State
            data.courses.forEach(course => {

                const card = document.createElement("div");
                card.className = "dashboard-card";

                const title = document.createElement("h3");
                title.textContent = course.name;

                const code = document.createElement("p");
                code.textContent = "Kodi: " + course.code;

                const credits = document.createElement("p");
                credits.textContent = "ECTS: " + course.credits;

                const semester = document.createElement("p");
                semester.textContent = "Semestri: " + course.semester;

                card.append(title, code, credits, semester);
                list.appendChild(card);
            });

        } catch (error) {

            // Error State
            console.error("Gabim në API:", error);

            list.textContent =
                "Lëndët nuk u ngarkuan. Ju lutemi provoni përsëri.";
        }
    }

    loadCourses();
</script>
</body>
</html>
