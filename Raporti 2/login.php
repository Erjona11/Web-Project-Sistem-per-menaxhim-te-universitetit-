<?php
session_start();
require_once __DIR__ . "/../Raporti 3/db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../Raporti%203/dashboard.php");
    exit;
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT user_id, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["role"] = $user["role"];
        header("Location: ../Raporti%203/dashboard.php");
        exit;
    }

    $error = "Emaili ose fjalëkalimi është gabim.";
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hyr - Student Hub</title>
    <link rel="stylesheet" href="css/login.css?v=2">
</head>
<body class="login-page">
    <main class="login-container">
        <section class="login-art" aria-label="Ilustrim akademik">
            <a class="art-back" href="index.php" aria-label="Kthehu në ballinë">&#8592;</a>
            <img src="images/login-ilustration.png" alt="Kompjuter, kapelë diplomimi dhe studentë">
            <div class="art-caption">Gjithçka për studimet, në një vend.</div>
        </section>
        <section class="login-box">
            <h1>Student <span>Hub</span></h1>
            <p class="login-kicker">PORTALI I STUDENTËVE</p>
            <h2>Mirë se erdhe!</h2>
            <p class="login-description">Hyr në llogarinë tënde akademike</p>

            <?php if ($error): ?>
                <div class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="Shkruaj emailin" autocomplete="username" required>

                <label for="password">Fjalëkalimi</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" placeholder="Shkruaj fjalëkalimin" autocomplete="current-password" required>
                    <button class="toggle-password" type="button" aria-label="Shfaq fjalëkalimin" aria-pressed="false">Shfaq</button>
                </div>
                <button class="submit-btn" type="submit">Hyr në platformë</button>
</form>

<p class="signup-link">
    Nuk ke llogari?
    <a href="../Raporti%203/signup.php">Sign Up</a>
</p>

<a href="index.php" class="back-link">Kthehu në ballinë</a>
            </section>
    </main>
    <script>
        const toggle = document.querySelector('.toggle-password');
        const passwordInput = document.getElementById('password');
        toggle.addEventListener('click', () => {
            const showing = passwordInput.type === 'password';
            passwordInput.type = showing ? 'text' : 'password';
            toggle.textContent = showing ? 'Fshih' : 'Shfaq';
            toggle.setAttribute('aria-pressed', String(showing));
            toggle.setAttribute('aria-label', showing ? 'Fshih fjalëkalimin' : 'Shfaq fjalëkalimin');
        });
    </script>
</body>
</html>
