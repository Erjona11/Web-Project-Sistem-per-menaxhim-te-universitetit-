
<?php
require_once "auth.php";
requireRole(["student", "profesor"]);

// Marrja e kontakteve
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

$allowedIds = array_map(
    "intval",
    array_column($contacts, "user_id")
);

if (!in_array($receiverId, $allowedIds, true)) {
    $receiverId = 0;
}

$error = "";

// Dërgimi i mesazhit
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $receiverId = (int)($_POST["receiver_id"] ?? 0);

    $rawMessage = $_POST["message"] ?? "";
    $message = is_string($rawMessage) ? trim($rawMessage) : "";

    if (!in_array($receiverId, $allowedIds, true)) {
        http_response_code(403);
        exit("Nuk keni autorizim për këtë veprim.");
    }

    if ($message === "" || mb_strlen($message) > 2000) {

        $error = "Mesazhi duhet të ketë nga 1 deri në 2000 karaktere.";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO messages
            (sender_id, receiver_id, message, is_read)
            VALUES (?, ?, ?, 0)
        ");

        $stmt->bind_param(
            "iis",
            $userId,
            $receiverId,
            $message
        );

        $stmt->execute();
        $stmt->close();

        header("Location: messages.php?user=" . $receiverId);
        exit;
    }
}

$messages = [];

// Marrja e mesazheve të bisedës
if ($receiverId > 0) {

    $stmt = $conn->prepare("
        SELECT message_id, sender_id, message, created_at
        FROM messages
        WHERE (sender_id = ? AND receiver_id = ?)
           OR (sender_id = ? AND receiver_id = ?)
        ORDER BY created_at, message_id
    ");

    $stmt->bind_param(
        "iiii",
        $userId,
        $receiverId,
        $receiverId,
        $userId
    );

    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Shënimi i mesazheve të shfaqura si të lexuara
    if (!empty($messages)) {

        $lastId = max(array_column($messages, "message_id"));

        $stmt = $conn->prepare("
            UPDATE messages
            SET is_read = 1
            WHERE sender_id = ?
            AND receiver_id = ?
            AND is_read = 0
            AND message_id <= ?
        ");

        $stmt->bind_param(
            "iii",
            $receiverId,
            $userId,
            $lastId
        );

        $stmt->execute();
        $stmt->close();
    }
}

// Numërimi i mesazheve të palexuara
$stmt = $conn->prepare("
    SELECT sender_id, COUNT(*) AS unread_count
    FROM messages
    WHERE receiver_id = ?
    AND is_read = 0
    GROUP BY sender_id
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$unreadMessages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$unreadCounts = [];

foreach ($unreadMessages as $item) {

    $unreadCounts[(int)$item["sender_id"]] =
        (int)$item["unread_count"];
}

// Marrja e mesazhit të fundit për secilin kontakt
$stmt = $conn->prepare("
    SELECT
        CASE
            WHEN sender_id = ? THEN receiver_id
            ELSE sender_id
        END AS contact_id,
        MAX(message_id) AS last_message_id
    FROM messages
    WHERE sender_id = ? OR receiver_id = ?
    GROUP BY contact_id
");

$stmt->bind_param(
    "iii",
    $userId,
    $userId,
    $userId
);

$stmt->execute();

$lastMessages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$lastMessageIds = [];

foreach ($lastMessages as $item) {

    $lastMessageIds[(int)$item["contact_id"]] =
        (int)$item["last_message_id"];
}

// Shtimi i informacioneve te kontaktet
foreach ($contacts as &$contact) {

    $contactId = (int)$contact["user_id"];

    $contact["unread_count"] =
        $unreadCounts[$contactId] ?? 0;

    $contact["last_message_id"] =
        $lastMessageIds[$contactId] ?? 0;
}

unset($contact);

// Renditja e kontakteve sipas mesazhit të fundit
usort($contacts, function ($a, $b) {

    $result = $b["last_message_id"] <=>
              $a["last_message_id"];

    if ($result !== 0) {
        return $result;
    }

    return strcasecmp($a["name"], $b["name"]);
});

// Numri total i mesazheve të palexuara
$totalUnread = array_sum(
    array_column($contacts, "unread_count")
);

// Kontakti i zgjedhur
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Mesazhet - Student Hub</title>

    <link rel="stylesheet" href="../Raporti%202/css/messages.css?v=30">
</head>

<body>

<div class="messenger-shell">

    <nav class="rail">

        <a class="rail-logo" href="dashboard.php">SH</a>

        <a class="rail-link"
           href="dashboard.php"
           title="Ballina">⌂</a>

        <a class="rail-link active"
           href="messages.php"
           title="Mesazhet">▤</a>

        <a class="rail-link"
           href="dashboard.php"
           title="Paneli">◫</a>

        <span class="rail-spacer"></span>

        <a class="rail-link"
           href="dashboard.php"
           title="Kthehu">↩</a>

    </nav>

    <aside class="contacts-panel">

        <div class="contacts-top">

            <h2>Mesazhet</h2>

            <span class="count"
                  id="totalUnread"
                  title="Mesazhet e palexuara"
                  <?= $totalUnread === 0 ? "hidden" : "" ?>>

                <?= $totalUnread ?>

            </span>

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
                    class="contact
                    <?= $receiverId === (int)$contact['user_id']
                        ? 'selected' : '' ?>
                    <?= $contact['unread_count'] > 0
                        ? 'has-unread' : '' ?>"

                    href="messages.php?user=<?= (int)$contact['user_id'] ?>"

                    data-name="<?= e(mb_strtolower($contact['name'])) ?>"
                >

                    <span class="avatar">

                        <?= e(mb_strtoupper(
                            mb_substr($contact['name'], 0, 1)
                        )) ?>

                    </span>

                    <span class="contact-info
                        <?= $contact['unread_count'] > 0
                            ? 'unread-contact' : '' ?>">

                        <strong>
                            <?= e($contact['name']) ?>
                        </strong>

                        <small>

                            <?= $contact['contact_role'] === 'profesor'
                                ? 'Profesor' : 'Student' ?>

                        </small>

                    </span>

                    <?php if ($contact["unread_count"] > 0): ?>

                        <span class="unread-badge"
                              title="Mesazhe të palexuara">

                            <?= $contact["unread_count"] ?>

                        </span>

                    <?php else: ?>

                        <span class="contact-arrow">›</span>

                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

            <?php if (!$contacts): ?>

                <p class="no-contacts">
                    Nuk ka kontakte.
                </p>

            <?php endif; ?>

            <p id="noSearchResults"
               class="no-contacts"
               hidden>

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

                    <?= e(mb_strtoupper(
                        mb_substr($selectedContact['name'], 0, 1)
                    )) ?>

                </span>

                <div class="header-person">

                    <strong>
                        <?= e($selectedContact['name']) ?>
                    </strong>

                    <small>

                        <?= $selectedContact['contact_role'] === 'profesor'
                            ? 'Profesor' : 'Student' ?>

                    </small>

                </div>

                <a class="header-back"
                   href="dashboard.php">↗</a>

            </div>

            <div class="chat-messages" id="chatMessages">

                <?php if (!$messages): ?>

                    <div class="conversation-start">

                        Nuk ka ende mesazhe. Fillo bisedën!

                    </div>

                <?php endif; ?>

                <?php foreach ($messages as $item): ?>

                    <div class="message-row
                        <?= (int)$item['sender_id'] === (int)$userId
                            ? 'outgoing' : 'incoming' ?>">

                        <div class="chat-bubble
                            <?= (int)$item['sender_id'] === (int)$userId
                                ? 'mine' : 'theirs' ?>">

                            <p>
                                <?= nl2br(e($item['message'])) ?>
                            </p>

                        </div>

                        <small class="message-time">

                            <?= e(date(
                                'd.m.Y H:i',
                                strtotime($item['created_at'])
                            )) ?>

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
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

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

                <p>
                    Zgjedh një kontakt nga lista
                    për të filluar bisedën.
                </p>

            </div>

        <?php endif; ?>

    </main>

</div>

<script>

const search = document.getElementById("contactSearch");

// Kërkimi i kontakteve
function filterContacts() {

    const contacts = [
        ...document.querySelectorAll(".contact")
    ];

    const term = search.value
        .trim()
        .toLocaleLowerCase();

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
}

search.addEventListener("input", filterContacts);

// Shfaqja e mesazhit të fundit në bisedë
const chat = document.getElementById("chatMessages");

if (chat) {
    chat.scrollTop = chat.scrollHeight;
}

// Rifreskimi automatik çdo 5 sekonda
let refreshing = false;

async function refreshMessages() {

    if (refreshing || document.hidden) {
        return;
    }

    refreshing = true;

    try {

        const response = await fetch(window.location.href, {
            cache: "no-store"
        });

        if (!response.ok) {
            return;
        }

        const html = await response.text();

        const parser = new DOMParser();

        const doc = parser.parseFromString(
            html,
            "text/html"
        );

        // Përditësimi i listës së kontakteve
        const newList =
            doc.getElementById("contactList");

        const currentList =
            document.getElementById("contactList");

        if (newList && currentList) {

            const scrollPosition =
                currentList.scrollTop;

            currentList.innerHTML =
                newList.innerHTML;

            filterContacts();

            currentList.scrollTop =
                scrollPosition;
        }

        // Përditësimi i numrit total të mesazheve
        const newTotal =
            doc.getElementById("totalUnread");

        const currentTotal =
            document.getElementById("totalUnread");

        if (newTotal && currentTotal) {

            currentTotal.textContent =
                newTotal.textContent;

            currentTotal.hidden =
                newTotal.hidden;
        }

        // Përditësimi i bisedës së hapur
        const newChat =
            doc.getElementById("chatMessages");

        const currentChat =
            document.getElementById("chatMessages");

        if (
            newChat &&
            currentChat &&
            newChat.innerHTML !== currentChat.innerHTML
        ) {

            const oldScroll = currentChat.scrollTop;

            const nearBottom =
                currentChat.scrollHeight -
                currentChat.scrollTop -
                currentChat.clientHeight < 80;

            currentChat.innerHTML =
                newChat.innerHTML;

            if (nearBottom) {

                currentChat.scrollTop =
                    currentChat.scrollHeight;

            } else {

                currentChat.scrollTop =
                    oldScroll;
            }
        }

    } catch (error) {

        console.error(
            "Gabim gjatë përditësimit të mesazheve:",
            error
        );

    } finally {

        refreshing = false;
    }
}

setInterval(refreshMessages, 5000);

document.addEventListener("visibilitychange", () => {

    if (!document.hidden) {
        refreshMessages();
    }
});

</script>

</body>
</html>
