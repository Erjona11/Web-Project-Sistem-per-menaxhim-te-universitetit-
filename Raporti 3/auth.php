
<?php
// Fillon sesioni nëse nuk është aktiv.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lidhja me databazën.
require_once __DIR__ . "/db.php";

// Kontrollon nëse përdoruesi është kyçur.
if (!isset($_SESSION["user_id"])) {
    header("Location: ../Raporti%202/login.php");
    exit;
}

// Merr ID-në e përdoruesit.
$userId = (int) $_SESSION["user_id"];

// Kontrollon përdoruesin dhe rolin në databazë.
$stmt = $conn->prepare(
    "SELECT user_id, role FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Nëse përdoruesi nuk ekziston, ndërpritet sesioni.
if (!$user) {
    header("Location: logout.php");
    exit;
}

// Ruajmë rolin aktual.
$role = $user["role"];
$_SESSION["role"] = $role;

// Funksion për kontrollimin e roleve.
function requireRole($allowedRoles) {
    global $role;

    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        exit("403 - Nuk keni autorizim për këtë veprim.");
    }
}

// Funksion për shfaqjen e sigurt të tekstit.
function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}
function csrfToken(): string {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function verifyCsrf(): void {
    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        http_response_code(403);
        exit("Kërkesë e paautorizuar.");
    }
}
