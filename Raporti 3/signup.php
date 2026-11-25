
<?php
session_start();
require_once "db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Shkruaj një email valid.";
    } elseif (strlen($password) < 8) {
        $error = "Fjalëkalimi duhet të ketë të paktën 8 karaktere.";
    } elseif (!str_ends_with($email, "@studenthub.test")) {
        $error = "Ky formular përdoret vetëm për llogaritë testuese.";
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, password
             FROM users
             WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = "Kjo llogari testuese nuk ekziston.";
        } elseif ($user["password"] !== "!") {
            $error = "Kjo llogari është aktivizuar. Përdor Sign In.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $userId = (int)$user["user_id"];

            $stmt = $conn->prepare(
                "UPDATE users
                 SET password = ?
                 WHERE user_id = ?
                 AND password = '!'"
            );
            $stmt->bind_param("si", $hash, $userId);
            $stmt->execute();
            $updated = $stmt->affected_rows;
            $stmt->close();

            if ($updated === 1) {
                header("Location: ../Raporti%202/login.php?registered=1");
                exit;
            }

            $error = "Llogaria është aktivizuar tashmë.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Regjistrohu - Student Hub</title>
    <link rel="stylesheet" href="../Raporti%202/css/signup.css?v=4">
</head>
<body>

<main class="signup-container">

    <section class="signup-art">
        <a href="../Raporti%202/login.php" class="art-back">&#8592;</a>
        <img src="../Raporti%202/images/login-ilustration.png" alt="Student Hub">
    </section>

    <section class="signup-box">

        <h1>Student <span>Hub</span></h1>
        <p class="signup-kicker">PORTALI I STUDENTËVE</p>

        <h2>Krijo llogarinë tënde</h2>
        <p class="signup-description">
            Aktivizo llogarinë tënde testuese.
        </p>

        <?php if ($error): ?>
            <div class="signup-error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Shkruaj emailin"
                autocomplete="email"
                required
            >

            <label for="password">Krijo fjalëkalimin</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Të paktën 8 karaktere"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="submit-btn">
                Krijo llogarinë
            </button>

        </form>

        <p class="signin-text">
            Ke tashmë llogari?
            <a href="../Raporti%202/login.php">Sign In</a>
        </p>

        <a href="../Raporti%202/index.php" class="back-link"></a>
            Kthehu në ballinë
        </a>

    </section>

</main>

</body>
</html>
