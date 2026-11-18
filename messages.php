
<?php
require_once "auth.php";
requireRole(["student", "profesor"]);

$sql = "
    SELECT u.user_id,
           CONCAT(s.first_name, ' ', s.last_name) AS name,
           'student' AS contact_role
    FROM users u
    JOIN students s ON s.user_id = u.user_id
    WHERE u.role = 'student'
    AND u.user_id <> ?

    UNION ALL

    SELECT u.user_id,
           CONCAT(p.first_name, ' ', p.last_name) AS name,
           'profesor' AS contact_role
    FROM users u
    JOIN professors p ON p.user_id = u.user_id
    WHERE u.role = 'profesor'
    AND u.user_id <> ?

    ORDER BY name
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$receiverId = (int)($_GET["user"] ?? 0);
$allowedIds = array_map("intval", array_column($contacts, "user_id"));

if (!in_array($receiverId, $allowedIds, true)) {
    $receiverId = 0;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $receiverId = (int)($_POST["receiver_id"] ?? 0);
    $message = trim($_POST["message"] ?? "");

    if (!in_array($receiverId, $allowedIds, true)) {
        http_response_code(403);
        exit("Nuk keni autorizim për këtë veprim.");
    }

    if ($message === "" || mb_strlen($message) > 2000) {
        $error = "Mesazhi duhet të ketë nga 1 deri në 2000 karaktere.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO messages (sender_id, receiver_id, message)
             VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iis", $userId, $receiverId, $message);
        $stmt->execute();
        $stmt->close();

        header("Location: messages.php?user=" . $receiverId);
        exit;
    }
}

$messages = [];

if ($receiverId > 0) {
    $stmt = $conn->prepare(
        "SELECT sender_id, message, created_at
         FROM messages
         WHERE (sender_id = ? AND receiver_id = ?)
            OR (sender_id = ? AND receiver_id = ?)
         ORDER BY created_at, message_id"
    );
    $stmt->bind_param("iiii", $userId, $receiverId, $receiverId, $userId);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare(
        "UPDATE messages SET is_read = 1
         WHERE sender_id = ? AND receiver_id = ?"
    );
    $stmt->bind_param("ii", $receiverId, $userId);
    $stmt->execute();
    $stmt->close();
}

$selectedContact = null;

foreach ($contacts as $contact) {
    if ((int)$contact["user_id"] === $receiverId) {
        $selectedContact = $contact;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesazhet - Student Hub</title>
    <link rel="stylesheet" href="css/messages.css?v=4">
</head>
<body>

<div class="messenger-shell">

    <nav class="rail">
        <a class="rail-logo" href="dashboard.php">SH</a>
        <a class="rail-link" href="dashboard.php" title="Ballina">⌂</a>
        <a class="rail-link active" href="messages.php" title="Mesazhet">▤</a>
        <a class="rail-link" href="dashboard.php" title="Paneli">◫</a>
        <span class="rail-spacer"></span>
        <a class="rail-link" href="dashboard.php" title="Kthehu">↩</a>
    </nav>

    <aside class="contacts-panel">

        <div class="contacts-top">
            <h2>Mesazhet</h2>
            <span class="count"><?= count($contacts) ?></span>
        </div>

        <div class="search-wrap">
            <span>⌕</span>
            <input
                id="contactSearch"
                type="search"
                placeholder="Kërko kontakte..."
            >
        </div>

        <div class="list-heading">Bisedat</div>

        <div class="contact-list" id="contactList">

            <?php foreach ($contacts as $contact): ?>

                <a
                    class="contact <?= $receiverId === (int)$contact['user_id'] ? 'selected' : '' ?>"
                    href="messages.php?user=<?= (int)$contact['user_id'] ?>"
                    data-name="<?= e(mb_strtolower($contact['name'])) ?>"
                >

                    <span class="avatar">
                        <?= e(mb_strtoupper(mb_substr($contact['name'], 0, 1))) ?>
                    </span>

                    <span class="contact-info">
                        <strong><?= e($contact['name']) ?></strong>

                        <small>
                            <?= $contact['contact_role'] === 'profesor' ? 'Profesor' : 'Student' ?>
                        </small>
                    </span>

                    <span class="contact-arrow">›</span>

                </a>

            <?php endforeach; ?>

            <?php if (!$contacts): ?>
                <p class="no-contacts">
                    Nuk ka kontakte.
                </p>
            <?php endif; ?>

            <p id="noSearchResults" class="no-contacts" hidden>
                Nuk u gjet asnjë kontakt.
            </p>

        </div>

        <div class="contacts-bottom">
            Student Hub · Mesazhet
        </div>

    </aside>

    <main class="conversation">

        <?php if ($receiverId > 0 && $selectedContact): ?>

            <div class="conversation-header">

                <span class="avatar header-avatar">
                    <?= e(mb_strtoupper(mb_substr($selectedContact['name'], 0, 1))) ?>
                </span>

                <div class="header-person">
                    <strong>
                        <?= e($selectedContact['name']) ?>
                    </strong>

                    <small>
                        <?= $selectedContact['contact_role'] === 'profesor' ? 'Profesor' : 'Student' ?>
                    </small>
                </div>

                <a class="header-back" href="dashboard.php">↗</a>

            </div>

            <div class="chat-messages" id="chatMessages">

                <?php if (!$messages): ?>
                    <div class="conversation-start">
                        Nuk ka ende mesazhe. Fillo bisedën!
                    </div>
                <?php endif; ?>

                <?php foreach ($messages as $item): ?>

                    <div class="message-row <?= (int)$item['sender_id'] === $userId ? 'outgoing' : 'incoming' ?>">

                        <div class="chat-bubble <?= (int)$item['sender_id'] === $userId ? 'mine' : 'theirs' ?>">
                            <p><?= nl2br(e($item['message'])) ?></p>
                        </div>

                        <small class="message-time">
                            <?= e(date('d.m.Y H:i', strtotime($item['created_at']))) ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($error): ?>
                <p class="form-error">
                    <?= e($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="chat-form">

                <input
                    type="hidden"
                    name="receiver_id"
                    value="<?= $receiverId ?>"
                >

                <input
                    type="text"
                    name="message"
                    maxlength="2000"
                    placeholder="Shkruaj mesazhin..."
                    required
                    autocomplete="off"
                >

                <button type="submit">
                    Dërgo <span>➤</span>
                </button>

            </form>

        <?php else: ?>

            <div class="empty-conversation">
                <div class="empty-icon">✉</div>
                <h2>Mirë se erdhe te Mesazhet</h2>
                <p>Zgjedh një kontakt nga lista për të filluar bisedën.</p>
            </div>

        <?php endif; ?>

    </main>

</div>

<script>
const search = document.getElementById("contactSearch");
const contacts = [...document.querySelectorAll(".contact")];

search.addEventListener("input", () => {
    const term = search.value.trim().toLocaleLowerCase();
    let visible = 0;

    contacts.forEach(contact => {
        const match = contact.dataset.name
            .toLocaleLowerCase()
            .includes(term);

        contact.hidden = !match;

        if (match) {
            visible++;
        }
    });

    document.getElementById("noSearchResults").hidden =
        visible !== 0 || contacts.length === 0;
});

const chat = document.getElementById("chatMessages");

if (chat) {
    chat.scrollTop = chat.scrollHeight;
}
</script>

</body>
</html>
