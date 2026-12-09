<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Hub | Universiteti Ukshin Hoti</title>
    <link rel="stylesheet" href="css/style.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

<header>
    <nav class="navbar">

        <a href="index.php" class="logo">
            <span class="logo-student">STUDENT</span>
            <span class="logo-symbol">
                <span class="logo-h">H</span>
                <span class="logo-u">U</span>
                <span class="logo-b">B</span>
            </span>
        </a>

        <ul class="nav-links">
            <li><a href="index.php" class="active">Ballina</a></li>
            <li><a href="#about">Rreth nesh</a></li>
            <li><a href="#features">Shërbimet</a></li>
            <li><a href="#announcements">Njoftimet</a></li>
            <li><a href="#contact">Kontakti</a></li>
        </ul>

        <a href="login.php" class="login-btn">Kyqu</a>

    </nav>
</header>

<section class="hero">

    <div class="hero-slideshow">

        <div class="hero-image active"
             style="background-image: url('images/foto1.jpeg');">
        </div>

        <div class="hero-image"
             style="background-image: url('images/foto2.png');">
        </div>

        <div class="hero-image"
             style="background-image: url('images/foto3.png');">
        </div>

    </div>

    <div class="hero-content">

        <p class="welcome">MIRË SE VINI NË</p>

        <h1>Student <span>Hub</span></h1>

        <p class="hero-text">
            Platforma juaj akademike për menaxhimin e orarit,
            lëndëve, detyrave, notave, provimeve dhe aktiviteteve
            universitare.
        </p>

        <div class="hero-line"></div>

        <div class="hero-buttons">
            <a href="login.php" class="primary-btn">
                Hyr në platformë <span>→</span>
            </a>

            <a href="#about" class="secondary-btn">
                Më shumë
            </a>
        </div>

    </div>

    <button class="slide-arrow prev" type="button"
            aria-label="Fotografia e mëparshme">
        &#10094;
    </button>

    <button class="slide-arrow next" type="button"
            aria-label="Fotografia e ardhshme">
        &#10095;
    </button>

    <div class="video-dots">
        <button class="dot active" type="button"
                data-slide="0" aria-label="Foto 1"></button>

        <button class="dot" type="button"
                data-slide="1" aria-label="Foto 2"></button>

        <button class="dot" type="button"
                data-slide="2" aria-label="Foto 3"></button>
    </div>

    <div class="hero-wave">
        <svg viewBox="0 0 1440 160"
             preserveAspectRatio="none"
             aria-hidden="true">

            <path fill="#68436f" opacity="0.65"
                  d="M0,0 C250,160 400,150 650,85 S1100,155 1440,25 L1440,160 L0,160 Z">
            </path>

            <path fill="#a47bb4" opacity="0.8"
                  d="M0,50 C250,160 400,165 650,110 S1100,170 1440,65 L1440,160 L0,160 Z">
            </path>

            <path fill="#ffffff"
                  d="M0,100 C250,160 450,120 720,140 S1150,165 1440,100 L1440,160 L0,160 Z">
            </path>

        </svg>
    </div>

</section>

<section id="about" class="about-section">

    <div class="about-banner">
        <p>NJIHUNI ME PLATFORMËN</p>
        <h2>Rreth Nesh</h2>
    </div>

    <div class="about-main">

        <div class="about-top">

            <div class="about-text">

                <span class="about-small-title">
                    MIRË SE VINI NË STUDENT HUB
                </span>

                <h2>Një platformë për çdo student</h2>

                <p>
                    Student Hub është një platformë akademike e krijuar
                    për t'ua lehtësuar studentëve menaxhimin e
                    aktiviteteve të tyre universitare.
                </p>

                <p>
                    Përmes kësaj platforme, studentët mund të
                    kontrollojnë orarin, lëndët, detyrat, notat,
                    provimet, njoftimet dhe materialet mësimore
                    në një vend të vetëm.
                </p>

                <a href="#features" class="about-button">
                    Shiko Shërbimet →
                </a>

            </div>

            <div class="about-photo">
                <img src="images/foto1.jpeg"
                     alt="Studentët e universitetit">
            </div>

        </div>

        <div class="about-bottom">

            <div class="about-activities">

                <span class="about-small-title">
                    PLATFORMA JONË
                </span>

                <h2>Aktivitetet dhe mundësitë që ofrojmë</h2>

                <p>
                    Student Hub ndihmon studentët të organizojnë
                    më lehtë aktivitetet akademike dhe të kenë
                    qasje të shpejtë në informacionet e nevojshme.
                </p>

                <p>
                    Platforma mundëson menaxhimin e orarit,
                    ndjekjen e detyrave, kontrollimin e notave
                    dhe informimin për provimet dhe njoftimet.
                </p>

            </div>

            <div class="about-progress">

                <div class="progress-item">
                    <div class="progress-info">
                        <span>Menaxhimi i orarit</span>
                        <span>90%</span>
                    </div>
                    <div class="progress-bar">
                        <div style="width:90%"></div>
                    </div>
                </div>

                <div class="progress-item">
                    <div class="progress-info">
                        <span>Detyrat dhe materialet</span>
                        <span>85%</span>
                    </div>
                    <div class="progress-bar">
                        <div style="width:85%"></div>
                    </div>
                </div>

                <div class="progress-item">
                    <div class="progress-info">
                        <span>Notat dhe provimet</span>
                        <span>95%</span>
                    </div>
                    <div class="progress-bar">
                        <div style="width:95%"></div>
                    </div>
                </div>

                <div class="progress-item">
                    <div class="progress-info">
                        <span>Njoftimet akademike</span>
                        <span>80%</span>
                    </div>
                    <div class="progress-bar">
                        <div style="width:80%"></div>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <div class="about-stats">

        <div class="stat-box">
            <h3>01</h3>
            <p>Platformë akademike</p>
        </div>

        <div class="stat-box">
            <h3>03</h3>
            <p>Role përdoruesish</p>
        </div>

        <div class="stat-box">
            <h3>06+</h3>
            <p>Shërbime për studentët</p>
        </div>

        <div class="stat-box">
            <h3>24/7</h3>
            <p>Qasje në platformë</p>
        </div>

    </div>

</section>
<section class="features" id="features">

    <div class="services-heading">

        <span class="services-label">
            <i class="fa-solid fa-layer-group"></i>
            SHËRBIMET AKADEMIKE
        </span>

        <h2>Shërbimet e Student Hub</h2>

        <p>
            Gjithçka që të nevojitet për një përvojë akademike
            më të organizuar, në një vend të vetëm.
        </p>

    </div>

    <div class="feature-container">

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-calendar-days"></i>
            </div>

            <div class="service-content">

                <h3>Orari</h3>

                <p>
                    Shiko orarin personal të ligjëratave,
                    ditën, orën dhe sallën.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr në Orar
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-book"></i>
            </div>

            <div class="service-content">

                <h3>Lëndët</h3>

                <p>
                    Menaxho lëndët e regjistruara dhe
                    informacionet për secilën lëndë.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr te Lëndët
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>

            <div class="service-content">

                <h3>Detyrat</h3>

                <p>
                    Mbaj shënim detyrat, afatet
                    dhe dorëzimet.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr te Detyrat
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-chart-column"></i>
            </div>

            <div class="service-content">

                <h3>Notat</h3>

                <p>
                    Kontrollo rezultatet dhe
                    progresin akademik.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr te Notat
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-folder-open"></i>
            </div>

            <div class="service-content">

                <h3>Materialet</h3>

                <p>
                    Gjej materialet përgatitore, ligjëratat,
                    ushtrimet dhe dokumentet relevante.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr te Materialet
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <div class="feature-card">

            <div class="service-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>

            <div class="service-content">

                <h3>Provimet</h3>

                <p>
                    Shiko datat, oraret dhe sallat
                    e provimeve të ardhshme.
                </p>

                <a href="login.php" class="service-btn">
                    Hyr te Provimet
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

    </div>

</section>

<section class="announcements" id="announcements">

    <div class="section-title">
        <p>NJOFTIMET</p>
        <h2>Njoftimet e fundit</h2>
    </div>

    <div class="announcement-container">

        <div class="announcement-card">
            <span class="date">28 Tetor 2026</span>
            <h3>Fillimi i afatit të provimeve</h3>
            <p>
                Informacionet rreth afatit të provimeve
                do të publikohen në platformë.
            </p>
        </div>

        <div class="announcement-card">
            <span class="date">25 Tetor 2026</span>
            <h3>Orari i ri</h3>
            <p>
                Është publikuar orari i ri për studentët.
            </p>
        </div>

        <div class="announcement-card">
            <span class="date">20 Tetor 2026</span>
            <h3>Konsultimet me profesorët</h3>
            <p>
                Kontrolloni oraret e konsultimeve me profesorët.
            </p>
        </div>

    </div>

</section>
<footer id="contact">

    <div class="footer-content">

        <div class="footer-column">

            <div class="footer-brand">
                <span class="footer-brand-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </span>
                <h3>Student Hub<span>.</span></h3>
            </div>

            <p>
                Një platformë akademike e krijuar për
                studentët e Universitetit "Ukshin Hoti" – Prizren.
            </p>

            <div class="footer-socials">
                <span><i class="fa-brands fa-facebook-f"></i></span>
                <span><i class="fa-brands fa-instagram"></i></span>
                <span><i class="fa-brands fa-linkedin-in"></i></span>
                <span><i class="fa-brands fa-youtube"></i></span>
                <span><i class="fa-brands fa-tiktok"></i></span>
            </div>

        </div>

        <div class="footer-column">

            <h3>Lidhje të Shpejta</h3>

            <ul class="footer-links">
                <li><a href="index.php">Ballina</a></li>
                <li><a href="#about">Rreth Nesh</a></li>
                <li><a href="#features">Shërbimet</a></li>
                <li><a href="#announcements">Njoftimet</a></li>
                <li><a href="#contact">Kontakti</a></li>
            </ul>

        </div>

        <div class="footer-column">

            <h3>Kontakti</h3>

            <div class="footer-contact">

                <p>
                    <i class="fa-regular fa-envelope"></i>
                    <span>info@studenthub.com</span>
                </p>

                <p>
                    <i class="fa-solid fa-phone"></i>
                    <span>+383 29 000 000</span>
                </p>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    <span>Prizren, Kosovë</span>
                </p>

            </div>

        </div>

        <div class="footer-column">

            <h3>Qëndro i Informuar</h3>
            <form class="footer-newsletter">

                <input type="email"
                name="email"
                placeholder="Shkruaj email-in tënd"
                aria-label="Email-i"
                required>
            <button type="submit" aria-label="Abonohu">
        <i class="fa-regular fa-paper-plane"></i>
    </button>

</form>
        </div>

    </div>

    <div class="copyright">
        © 2026 Student Hub. Të gjitha të drejtat e rezervuara.
    </div>

</footer>

<script src="js/script.js?v=21"></script>

</body>
</html>