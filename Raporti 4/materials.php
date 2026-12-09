<?php
require_once __DIR__ . '/../Raporti 3/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$role = $_SESSION['role'] ?? $role ?? '';
$userId = $_SESSION['user_id'] ?? $userId ?? 0;

$roleLabel = match ($role) {
    'student' => 'Student',
    'profesor' => 'Profesor',
    'admin' => 'Administrator',
    default => ucfirst($role ?: 'Përdorues')
};

$studentId = null;
$professorId = null;
$roleHasCourseProfile = true;
$flash = null;
$flashType = 'success';

$uploadDir = __DIR__ . '/uploads/materials';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!is_writable($uploadDir)) {
    $flash = 'Dosja e materialeve nuk është e shkrueshme.';
    $flashType = 'error';
}

function materialsFileIcon(string $path): string
{
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    return match ($extension) {
        'pdf' => 'fa-file-pdf',
        'doc', 'docx' => 'fa-file-word',
        'ppt', 'pptx' => 'fa-file-powerpoint',
        'jpg', 'jpeg', 'png', 'webp' => 'fa-file-image',
        default => 'fa-file'
    };
}

function materialsFileClass(string $path): string
{
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    return match ($extension) {
        'pdf' => 'pdf',
        'doc', 'docx' => 'word',
        'ppt', 'pptx' => 'powerpoint',
        'jpg', 'jpeg', 'png', 'webp' => 'image',
        default => ''
    };
}

function materialsFormatSize(int $bytes): string
{
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
}

function materialsUploadFile(array $file, string $uploadDir): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Ngarkimi i skedarit dështoi.');
    }

    if (($file['size'] ?? 0) > 15 * 1024 * 1024) {
        throw new Exception('Skedari nuk mund të jetë më i madh se 15 MB.');
    }

    $allowed = [
        'pdf' => ['application/pdf'],
        'doc' => [
            'application/msword',
            'application/octet-stream'
        ],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream'
        ],
        'ppt' => [
            'application/vnd.ms-powerpoint',
            'application/octet-stream'
        ],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream'
        ],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp']
    ];

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!isset($allowed[$extension])) {
        throw new Exception('Ky format skedari nuk lejohet.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if (
        !in_array($mime, $allowed[$extension], true) &&
        !in_array($extension, ['doc', 'docx', 'ppt', 'pptx'], true)
    ) {
        throw new Exception('Tipi i skedarit nuk është i lejuar.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Skedari nuk mund të ruhet.');
    }

    return 'uploads/materials/' . $filename;
}

function materialsDeleteFile(string $relativePath, string $uploadDir): void
{
    $filename = basename($relativePath);
    $file = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (is_file($file)) {
        unlink($file);
    }
}

if ($role === 'student') {
    $stmt = $conn->prepare("
        SELECT
            s.student_id,
            s.first_name,
            s.last_name
        FROM students s
        WHERE s.user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($student) {
        $studentId = (int)$student['student_id'];
    } else {
        $roleHasCourseProfile = false;
    }
}

if ($role === 'profesor') {
    $stmt = $conn->prepare("
        SELECT
            p.professor_id,
            p.first_name,
            p.last_name
        FROM professors p
        WHERE p.user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $professor = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($professor) {
        $professorId = (int)$professor['professor_id'];
    } else {
        $roleHasCourseProfile = false;
    }
}

if (isset($_GET['download'])) {
    $downloadId = (int)$_GET['download'];

    $downloadMaterial = null;
    $downloadType = '';

    $stmt = $conn->prepare("
        SELECT
            m.material_id,
            m.title,
            m.file_path,
            c.course_id,
            c.professor_id
        FROM materials m
        INNER JOIN courses c
            ON c.course_id = m.course_id
        WHERE m.material_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $downloadId);
    $stmt->execute();
    $downloadMaterial = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($downloadMaterial) {
        $downloadType = 'official';
    } else {
        $stmt = $conn->prepare("
            SELECT
                sm.submission_id,
                sm.title,
                sm.file_path,
                sm.course_id,
                sm.student_id,
                sm.status,
                c.professor_id
            FROM student_material_submissions sm
            INNER JOIN courses c
                ON c.course_id = sm.course_id
            WHERE sm.submission_id = ?
            LIMIT 1
        ");

        $stmt->bind_param('i', $downloadId);
        $stmt->execute();
        $downloadMaterial = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($downloadMaterial) {
            $downloadType = 'student';
        }
    }

    if (!$downloadMaterial) {
        http_response_code(404);
        exit('Materiali nuk u gjet.');
    }

    $allowedDownload = false;

    if ($role === 'admin') {
        $allowedDownload = true;
    }

    if ($role === 'profesor' && $professorId) {
        if (
            (int)$downloadMaterial['professor_id'] ===
            (int)$professorId
        ) {
            $allowedDownload = true;
        }
    }

    if ($role === 'student' && $studentId) {

        if ($downloadType === 'official') {

            $stmt = $conn->prepare("
                SELECT 1
                FROM enrollments
                WHERE student_id = ?
                AND course_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'ii',
                $studentId,
                $downloadMaterial['course_id']
            );

            $stmt->execute();

            $allowedDownload =
                (bool)$stmt->get_result()->fetch_assoc();

            $stmt->close();

        } elseif (
            (int)$downloadMaterial['student_id'] ===
            (int)$studentId
        ) {

            $allowedDownload = true;

        } else {

            $stmt = $conn->prepare("
                SELECT 1
                FROM enrollments
                WHERE student_id = ?
                AND course_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'ii',
                $studentId,
                $downloadMaterial['course_id']
            );

            $stmt->execute();

            $allowedDownload =
                (bool)$stmt->get_result()->fetch_assoc();

            $stmt->close();
        }
    }

    if (!$allowedDownload) {
        http_response_code(403);
        exit('Nuk ke leje për këtë material.');
    }

    $filename = basename($downloadMaterial['file_path']);
    $file = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($file)) {
        http_response_code(404);
        exit('Skedari nuk u gjet në server.');
    }

    $extension = strtolower(
        pathinfo($file, PATHINFO_EXTENSION)
    );

    $mimeTypes = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    ];

    $mime = $mimeTypes[$extension]
        ?? 'application/octet-stream';

    $safeTitle = trim(
        preg_replace(
            '/[^a-zA-Z0-9_\-\s]/u',
            '',
            $downloadMaterial['title']
        )
    );

    if ($safeTitle === '') {
        $safeTitle = 'material';
    }

    $downloadName = $safeTitle . '.' . $extension;

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($file));
    header(
        'Content-Disposition: inline; filename="' .
        $downloadName .
        '"'
    );
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    readfile($file);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();

        $action = $_POST['action'] ?? '';

        if (
            $action === 'upload_official' &&
            in_array($role, ['profesor', 'admin'], true)
        ) {
            $courseId = (int)($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($courseId <= 0 || $title === '') {
                throw new Exception(
                    'Plotëso lëndën dhe titullin e materialit.'
                );
            }

            if ($role === 'profesor') {
                $stmt = $conn->prepare("
                    SELECT course_id
                    FROM courses
                    WHERE course_id = ?
                    AND professor_id = ?
                    LIMIT 1
                ");

                $stmt->bind_param(
                    'ii',
                    $courseId,
                    $professorId
                );

                $stmt->execute();
                $allowedCourse = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$allowedCourse) {
                    throw new Exception(
                        'Nuk ke leje të ngarkosh material për këtë lëndë.'
                    );
                }
            }

            $filePath = materialsUploadFile(
                $_FILES['file'] ?? [],
                $uploadDir
            );

            $stmt = $conn->prepare("
                INSERT INTO materials
                (
                    course_id,
                    title,
                    description,
                    file_path,
                    uploaded_at
                )
                VALUES (?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                'isss',
                $courseId,
                $title,
                $description,
                $filePath
            );

            $stmt->execute();
            $stmt->close();

            $flash = 'Materiali u publikua me sukses.';
            $flashType = 'success';
        }

        if ($action === 'upload_student' && $role === 'student') {

            if (!$studentId) {
                throw new Exception(
                    'Profili i studentit nuk u gjet.'
                );
            }

            $courseId = (int)($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($courseId <= 0 || $title === '') {
                throw new Exception(
                    'Plotëso lëndën dhe titullin e materialit.'
                );
            }

            $stmt = $conn->prepare("
                SELECT 1
                FROM enrollments
                WHERE student_id = ?
                AND course_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'ii',
                $studentId,
                $courseId
            );

            $stmt->execute();
            $enrolled = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$enrolled) {
                throw new Exception(
                    'Nuk je i regjistruar në këtë lëndë.'
                );
            }

            $filePath = materialsUploadFile(
                $_FILES['file'] ?? [],
                $uploadDir
            );

            $stmt = $conn->prepare("
                INSERT INTO student_material_submissions
                (
                    student_id,
                    course_id,
                    title,
                    description,
                    file_path,
                    status,
                    uploaded_at
                )
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
            ");

            $stmt->bind_param(
                'iisss',
                $studentId,
                $courseId,
                $title,
                $description,
                $filePath
            );

            $stmt->execute();
            $stmt->close();

            $flash =
                'Materiali u dërgua dhe është në pritje të shqyrtimit.';

            $flashType = 'success';
        }

        if (
            $action === 'review_submission' &&
            in_array($role, ['profesor', 'admin'], true)
        ) {
            $submissionId = (int)($_POST['submission_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            $reviewComment = trim($_POST['review_comment'] ?? '');

            if (!in_array($status, ['approved', 'rejected'], true)) {
                throw new Exception('Status i pavlefshëm.');
            }

            $stmt = $conn->prepare("
                SELECT
                    submission_id,
                    course_id
                FROM student_material_submissions
                WHERE submission_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'i',
                $submissionId
            );

            $stmt->execute();
            $submission = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$submission) {
                throw new Exception('Dërgesa nuk u gjet.');
            }

            if ($role === 'profesor') {
                $stmt = $conn->prepare("
                    SELECT course_id
                    FROM courses
                    WHERE course_id = ?
                    AND professor_id = ?
                    LIMIT 1
                ");

                $stmt->bind_param(
                    'ii',
                    $submission['course_id'],
                    $professorId
                );

                $stmt->execute();
                $allowed = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$allowed) {
                    throw new Exception(
                        'Nuk ke leje për këtë dërgesë.'
                    );
                }
            }

            $stmt = $conn->prepare("
                UPDATE student_material_submissions
                SET
                    status = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW(),
                    review_comment = ?
                WHERE submission_id = ?
            ");

            $stmt->bind_param(
                'sisi',
                $status,
                $userId,
                $reviewComment,
                $submissionId
            );

            $stmt->execute();
            $stmt->close();

            $flash = $status === 'approved'
                ? 'Materiali u miratua me sukses.'
                : 'Materiali u refuzua.';

            $flashType =
                $status === 'approved'
                    ? 'success'
                    : 'warning';
        }

        if (
            $action === 'delete_official' &&
            in_array($role, ['profesor', 'admin'], true)
        ) {
            $materialId = (int)($_POST['material_id'] ?? 0);

            $stmt = $conn->prepare("
                SELECT
                    m.material_id,
                    m.file_path,
                    c.professor_id
                FROM materials m
                INNER JOIN courses c
                    ON c.course_id = m.course_id
                WHERE m.material_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'i',
                $materialId
            );

            $stmt->execute();
            $material = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$material) {
                throw new Exception(
                    'Materiali nuk u gjet.'
                );
            }

            if (
                $role === 'profesor' &&
                (int)$material['professor_id'] !== (int)$professorId
            ) {
                throw new Exception(
                    'Nuk ke leje për ta fshirë këtë material.'
                );
            }

            $stmt = $conn->prepare("
                DELETE FROM materials
                WHERE material_id = ?
            ");

            $stmt->bind_param(
                'i',
                $materialId
            );

            $stmt->execute();
            $stmt->close();

            materialsDeleteFile(
                $material['file_path'],
                $uploadDir
            );

            $flash = 'Materiali u fshi me sukses.';
            $flashType = 'success';
        }

        if (
            $action === 'delete_submission' &&
            $role === 'student'
        ) {
            $submissionId = (int)($_POST['submission_id'] ?? 0);

            $stmt = $conn->prepare("
                SELECT
                    submission_id,
                    file_path,
                    status
                FROM student_material_submissions
                WHERE submission_id = ?
                AND student_id = ?
                LIMIT 1
            ");

            $stmt->bind_param(
                'ii',
                $submissionId,
                $studentId
            );

            $stmt->execute();
            $submission = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$submission) {
                throw new Exception(
                    'Dërgesa nuk u gjet.'
                );
            }

            if ($submission['status'] === 'approved') {
                throw new Exception(
                    'Materiali i miratuar nuk mund të fshihet.'
                );
            }

            $stmt = $conn->prepare("
                DELETE FROM student_material_submissions
                WHERE submission_id = ?
                AND student_id = ?
            ");

            $stmt->bind_param(
                'ii',
                $submissionId,
                $studentId
            );

            $stmt->execute();
            $stmt->close();

            materialsDeleteFile(
                $submission['file_path'],
                $uploadDir
            );

            $flash = 'Dërgesa u fshi.';
            $flashType = 'success';
        }

    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'error';
    }
}

$courses = [];

if ($role === 'student' && $studentId) {

    $stmt = $conn->prepare("
        SELECT
            c.course_id,
            c.name,
            c.code,
            c.semester
        FROM courses c
        INNER JOIN enrollments e
            ON e.course_id = c.course_id
        WHERE e.student_id = ?
        ORDER BY c.semester, c.name
    ");

    $stmt->bind_param(
        'i',
        $studentId
    );

    $stmt->execute();

    $courses =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'profesor' && $professorId) {

    $stmt = $conn->prepare("
        SELECT
            c.course_id,
            c.name,
            c.code,
            c.semester
        FROM courses c
        WHERE c.professor_id = ?
        ORDER BY c.semester, c.name
    ");

    $stmt->bind_param(
        'i',
        $professorId
    );

    $stmt->execute();

    $courses =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'admin') {

    $result = $conn->query("
        SELECT
            course_id,
            name,
            code,
            semester
        FROM courses
        ORDER BY semester, name
    ");

    if ($result) {
        $courses =
            $result->fetch_all(MYSQLI_ASSOC);
    }
}

$officialMaterials = [];

if ($role === 'student' && $studentId) {

    $stmt = $conn->prepare("
        SELECT
            m.material_id,
            m.title,
            m.description,
            m.file_path,
            m.uploaded_at,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code,
            CONCAT(
                p.first_name,
                ' ',
                p.last_name
            ) AS professor_name
        FROM materials m
        INNER JOIN courses c
            ON c.course_id = m.course_id
        LEFT JOIN professors p
            ON p.professor_id = c.professor_id
        INNER JOIN enrollments e
            ON e.course_id = c.course_id
        WHERE e.student_id = ?
        ORDER BY m.uploaded_at DESC
    ");

    $stmt->bind_param(
        'i',
        $studentId
    );

    $stmt->execute();

    $officialMaterials =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'profesor' && $professorId) {

    $stmt = $conn->prepare("
        SELECT
            m.material_id,
            m.title,
            m.description,
            m.file_path,
            m.uploaded_at,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code,
            CONCAT(
                p.first_name,
                ' ',
                p.last_name
            ) AS professor_name
        FROM materials m
        INNER JOIN courses c
            ON c.course_id = m.course_id
        LEFT JOIN professors p
            ON p.professor_id = c.professor_id
        WHERE c.professor_id = ?
        ORDER BY m.uploaded_at DESC
    ");

    $stmt->bind_param(
        'i',
        $professorId
    );

    $stmt->execute();

    $officialMaterials =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'admin') {

    $result = $conn->query("
        SELECT
            m.material_id,
            m.title,
            m.description,
            m.file_path,
            m.uploaded_at,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code,
            CONCAT(
                p.first_name,
                ' ',
                p.last_name
            ) AS professor_name
        FROM materials m
        INNER JOIN courses c
            ON c.course_id = m.course_id
        LEFT JOIN professors p
            ON p.professor_id = c.professor_id
        ORDER BY m.uploaded_at DESC
    ");

    if ($result) {
        $officialMaterials =
            $result->fetch_all(MYSQLI_ASSOC);
    }
}

$studentSubmissions = [];

if ($role === 'student' && $studentId) {

    $stmt = $conn->prepare("
        SELECT
            sm.submission_id,
            sm.title,
            sm.description,
            sm.file_path,
            sm.status,
            sm.uploaded_at,
            sm.review_comment,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code
        FROM student_material_submissions sm
        INNER JOIN courses c
            ON c.course_id = sm.course_id
        WHERE sm.student_id = ?
        ORDER BY sm.uploaded_at DESC
    ");

    $stmt->bind_param(
        'i',
        $studentId
    );

    $stmt->execute();

    $studentSubmissions =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'profesor' && $professorId) {

    $stmt = $conn->prepare("
        SELECT
            sm.submission_id,
            sm.title,
            sm.description,
            sm.file_path,
            sm.status,
            sm.uploaded_at,
            sm.review_comment,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code,
            CONCAT(
                s.first_name,
                ' ',
                s.last_name
            ) AS student_name
        FROM student_material_submissions sm
        INNER JOIN courses c
            ON c.course_id = sm.course_id
        INNER JOIN students s
            ON s.student_id = sm.student_id
        WHERE c.professor_id = ?
        ORDER BY
            CASE
                WHEN sm.status = 'pending' THEN 0
                ELSE 1
            END,
            sm.uploaded_at DESC
    ");

    $stmt->bind_param(
        'i',
        $professorId
    );

    $stmt->execute();

    $studentSubmissions =
        $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

} elseif ($role === 'admin') {

    $result = $conn->query("
        SELECT
            sm.submission_id,
            sm.title,
            sm.description,
            sm.file_path,
            sm.status,
            sm.uploaded_at,
            sm.review_comment,
            c.course_id,
            c.name AS course_name,
            c.code AS course_code,
            CONCAT(
                s.first_name,
                ' ',
                s.last_name
            ) AS student_name
        FROM student_material_submissions sm
        INNER JOIN courses c
            ON c.course_id = sm.course_id
        INNER JOIN students s
            ON s.student_id = sm.student_id
        ORDER BY
            CASE
                WHEN sm.status = 'pending' THEN 0
                ELSE 1
            END,
            sm.uploaded_at DESC
    ");

    if ($result) {
        $studentSubmissions =
            $result->fetch_all(MYSQLI_ASSOC);
    }
}

$officialCount = count($officialMaterials);

$pendingCount = 0;
$approvedCount = 0;

foreach ($studentSubmissions as $submission) {

    if ($submission['status'] === 'pending') {
        $pendingCount++;
    }

    if ($submission['status'] === 'approved') {
        $approvedCount++;
    }
}

$menu = [
    ['Ballina', 'fa-house', '../Raporti 3/dashboard.php'],
    ['Lëndët', 'fa-book-open', '../Raporti 3/courses.php'],
    ['Orari', 'fa-calendar-days', '../Raporti 4/schedule.php'],
    ['Detyrat', 'fa-clipboard-list', '../Raporti 3/assignments.php'],
    ['Notat', 'fa-chart-column', '../Raporti 3/grades.php'],
    ['Provimet', 'fa-graduation-cap', '../Raporti 4/exams.php'],
    ['Materialet', 'fa-folder-open', '../Raporti 4/materials.php'],
    ['Mesazhet', 'fa-comment-dots', '../Raporti 3/messages.php']
];

$csrf = csrfToken();
?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Materialet | Student Hub</title>

    <link
        rel="stylesheet"
        href="../Raporti%202/css/courses.css?v=2"
    >

    <link
        rel="stylesheet"
        href="../Raporti%202/css/dashboard.css"
    >

    <link
        rel="stylesheet"
        href="./css/materials.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
        <link rel="stylesheet" href="../Raporti%202/css/header-standard.css?v=2">
        <style>
    body,
    button,
    input,
    select,
    textarea {
        font-family: 'Inter', Arial, sans-serif !important;
    }

    .sidebar,
    .sidebar * {
        font-family: 'Inter', Arial, sans-serif !important;
    }

    .sidebar-logo h2,
    .materials-content h2,
    .materials-content h3,
    .materials-content h4 {
        font-family: 'Playfair Display', Georgia, serif !important;
    }

    .materials-content p,
    .materials-content span,
    .materials-content label,
    .materials-content input,
    .materials-content select,
    .materials-content textarea,
    .materials-content button {
        font-family: 'Inter', Arial, sans-serif !important;
    }
    <style>
    .sidebar i,
    .sidebar .fa-solid,
    .sidebar .fa-regular,
    .sidebar .fa-brands {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
        font-style: normal !important;
    }

    .sidebar .fa-solid::before {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
    }
</style>
</style>

</head>

<body>

<aside class="sidebar">

    <div class="sidebar-logo">

        <div class="brand-symbol">
            U
        </div>

        <div>
            <h2>Student Hub</h2>
            <p>Portali i Studentëve</p>
        </div>

    </div>

    <nav class="sidebar-menu">

        <a
            href="../Raporti%203/dashboard.php"
            class="menu-link"
        >
            <i class="fa-solid fa-house"></i>
            <span>Ballina</span>
        </a>

        <a
            href="../Raporti%203/courses.php"
            class="menu-link"
        >
            <i class="fa-solid fa-book-open"></i>
            <span>Lëndët</span>
        </a>

        <a
            href="schedule.php"
            class="menu-link"
        >
            <i class="fa-solid fa-calendar-days"></i>
            <span>Orari</span>
        </a>

        <a
            href="../Raporti%203/assignments.php"
            class="menu-link"
        >
            <i class="fa-solid fa-clipboard-list"></i>
            <span>Detyrat</span>
        </a>

        <a
            href="../Raporti%203/grades.php"
            class="menu-link"
        >
            <i class="fa-solid fa-chart-column"></i>
            <span>Notat</span>
        </a>

        <a
            href="../Raporti%204/exams.php"
            class="menu-link"
        >
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Provimet</span>
        </a>

        <a
            href="materials.php"
            class="menu-link active"
        >
            <i class="fa-solid fa-folder-open"></i>
            <span>Materialet</span>
        </a>

        <a
            href="../Raporti%203/messages.php"
            class="menu-link"
        >
            <i class="fa-solid fa-comment-dots"></i>
            <span>Mesazhet</span>
        </a>

    </nav>

    <div class="sidebar-image"></div>

</aside>

<main class="main-panel">

    <div class="topbar">

        <div class="breadcrumb">

            <a href="../Raporti%203/dashboard.php">
                Ballina
            </a>

            <i class="fa-solid fa-chevron-right"></i>

            <span>Materialet</span>

        </div>

        <a
            href="../Raporti%203/logout.php"
            class="logout-btn"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Kthehu
        </a>

    </div>

    <div class="materials-content">

        <section class="materials-hero">

            <h2>Materialet mësimore</h2>

            <p>
                Ligjërata, dokumente dhe materiale të ndara
                për lëndët e tua.
            </p>

        </section>

        <?php if ($flash): ?>

            <div class="materials-notice <?= e($flashType) ?>">

                <i class="fa-solid
                    <?= $flashType === 'success'
                        ? 'fa-circle-check'
                        : ($flashType === 'warning'
                            ? 'fa-triangle-exclamation'
                            : 'fa-circle-exclamation') ?>">
                </i>

                <span>
                    <?= e($flash) ?>
                </span>

            </div>

        <?php endif; ?>

        <?php if (!$roleHasCourseProfile): ?>

            <div class="materials-profile-warning">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <span>
                    Profili yt nuk është i lidhur me një profil
                    <?= e($roleLabel) ?> në sistem.
                </span>

            </div>

        <?php endif; ?>

        <div class="materials-stats">

            <div class="material-stat">

                <div class="material-stat-icon">
                    <i class="fa-solid fa-folder-open"></i>
                </div>

                <div>
                    <h3><?= $officialCount ?></h3>
                    <span>Materiale zyrtare</span>
                </div>

            </div>

            <div class="material-stat">

                <div class="material-stat-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div>
                    <h3><?= $pendingCount ?></h3>
                    <span>Në pritje</span>
                </div>

            </div>

            <div class="material-stat">

                <div class="material-stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div>
                    <h3><?= $approvedCount ?></h3>
                    <span>Të miratuara</span>
                </div>

            </div>

        </div>

        <?php if ($role === 'profesor' || $role === 'admin'): ?>

            <section class="material-card">

                <div class="material-card-header">

                    <div class="material-card-title">

                        <i class="fa-solid fa-cloud-arrow-up"></i>

                        <div>

                            <h3>Ngarko material zyrtar</h3>

                            <p>
                                Materiali publikohet menjëherë
                                për studentët e lëndës së zgjedhur.
                            </p>

                        </div>

                    </div>

                </div>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    class="material-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrf) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="upload_official"
                    >

                    <div class="material-form-group">

                        <label for="course_id">
                            Lënda
                        </label>

                        <select
                            name="course_id"
                            id="course_id"
                            required
                        >

                            <option value="">
                                Zgjedh lëndën
                            </option>

                            <?php foreach ($courses as $course): ?>

                                <option
                                    value="<?= (int)$course['course_id'] ?>"
                                >
                                    <?= e($course['name']) ?>
                                    (<?= e($course['code']) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="material-form-group">

                        <label for="title">
                            Titulli i materialit
                        </label>

                        <input
                            type="text"
                            name="title"
                            id="title"
                            maxlength="200"
                            required
                        >

                    </div>

                    <div class="material-form-group">

                        <label for="description">
                            Përshkrimi
                        </label>

                        <textarea
                            name="description"
                            id="description"
                            placeholder="Përshkrim i shkurtër i materialit..."
                        ></textarea>

                    </div>

                    <div class="material-form-group">

                        <label for="file">
                            Skedari
                        </label>

                        <input
                            class="material-file"
                            type="file"
                            name="file"
                            id="file"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.webp"
                            required
                        >

                        <span class="material-form-help">
                            PDF, Word, PowerPoint ose fotografi.
                            Madhësia maksimale: 15 MB.
                        </span>

                    </div>

                    <button
                        type="submit"
                        class="material-submit"
                    >
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        Publiko materialin
                    </button>

                </form>

            </section>

        <?php elseif ($role === 'student'): ?>

            <section class="material-card">

                <div class="material-card-header">

                    <div class="material-card-title">

                        <i class="fa-solid fa-file-arrow-up"></i>

                        <div>

                            <h3>Dërgo material</h3>

                            <p>
                                Dërgo shënime ose materiale që mund
                                të jenë të dobishme për studentët.
                            </p>

                        </div>

                    </div>

                </div>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    class="material-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrf) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="upload_student"
                    >

                    <div class="material-form-group">

                        <label for="student_course_id">
                            Lënda
                        </label>

                        <select
                            name="course_id"
                            id="student_course_id"
                            required
                        >

                            <option value="">
                                Zgjedh lëndën
                            </option>

                            <?php foreach ($courses as $course): ?>

                                <option
                                    value="<?= (int)$course['course_id'] ?>"
                                >
                                    <?= e($course['name']) ?>
                                    (<?= e($course['code']) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="material-form-group">

                        <label for="student_title">
                            Titulli
                        </label>

                        <input
                            type="text"
                            name="title"
                            id="student_title"
                            maxlength="200"
                            required
                        >

                    </div>

                    <div class="material-form-group">

                        <label for="student_description">
                            Përshkrimi
                        </label>

                        <textarea
                            name="description"
                            id="student_description"
                            placeholder="Përshkrim i shkurtër..."
                        ></textarea>

                    </div>

                    <div class="material-form-group">

                        <label for="student_file">
                            Skedari
                        </label>

                        <input
                            class="material-file"
                            type="file"
                            name="file"
                            id="student_file"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.webp"
                            required
                        >

                        <span class="material-form-help">
                            PDF, Word, PowerPoint ose fotografi.
                            Madhësia maksimale: 15 MB.
                        </span>

                    </div>

                    <button
                        type="submit"
                        class="material-submit pink"
                    >
                        <i class="fa-solid fa-paper-plane"></i>
                        Dërgo materialin
                    </button>

                </form>

            </section>

        <?php endif; ?>

        <section class="materials-section">

            <div class="materials-section-header">

                <div>

                    <h2>Materialet zyrtare</h2>

                    <p>
                        Dokumentet e publikuara nga profesorët.
                    </p>

                </div>

                <span class="materials-section-count">
                    <?= $officialCount ?> materiale
                </span>

            </div>

            <?php if (!$officialMaterials): ?>

                <div class="material-empty">

                    <i class="fa-regular fa-folder-open"></i>

                    <h4>
                        Nuk ka ende materiale zyrtare
                    </h4>

                    <p>
                        Kur të publikohet një material për
                        lëndët përkatëse, ai do të shfaqet këtu.
                    </p>

                </div>

            <?php else: ?>

                <div class="material-list">

                    <?php foreach ($officialMaterials as $material): ?>

                        <article class="material-item">

                            <div
                                class="material-file-icon
                                <?= e(materialsFileClass($material['file_path'])) ?>"
                            >
                                <i
                                    class="fa-solid
                                    <?= e(materialsFileIcon($material['file_path'])) ?>"
                                ></i>
                            </div>

                            <div class="material-item-info">

                                <h4>
                                    <?= e($material['title']) ?>
                                </h4>

                                <?php if (!empty($material['description'])): ?>

                                    <p>
                                        <?= e($material['description']) ?>
                                    </p>

                                <?php endif; ?>

                                <div class="material-meta">

                                    <span class="material-course-label">

                                        <i class="fa-solid fa-book"></i>

                                        <?= e($material['course_name']) ?>

                                    </span>

                                    <span class="material-course-code">
                                        <?= e($material['course_code']) ?>
                                    </span>

                                    <?php if (!empty($material['professor_name'])): ?>

                                        <span>

                                            <i class="fa-solid fa-user"></i>

                                            <?= e($material['professor_name']) ?>

                                        </span>

                                    <?php endif; ?>

                                    <span>

                                        <i class="fa-regular fa-calendar"></i>

                                        <?= e(
                                            date(
                                                'd.m.Y',
                                                strtotime(
                                                    $material['uploaded_at']
                                                )
                                            )
                                        ) ?>

                                    </span>

                                </div>

                            </div>

                            <div class="material-actions">

                                <a
                                    href="?download=<?= (int)$material['material_id'] ?>"
                                    class="material-action"
                                    title="Shiko / Shkarko"
                                    target="_blank"
                                >
                                    <i class="fa-solid fa-download"></i>
                                </a>

                                <?php if (
                                    $role === 'profesor' ||
                                    $role === 'admin'
                                ): ?>

                                    <form
                                        method="POST"
                                        class="material-delete-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_official"
                                        >

                                        <input
                                            type="hidden"
                                            name="material_id"
                                            value="<?= (int)$material['material_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="material-action delete"
                                            title="Fshi"
                                            onclick="return confirm('A dëshiron ta fshish këtë material?')"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <section class="materials-section">

            <div class="materials-section-header">

                <div>

                    <h2>
                        <?= $role === 'student'
                            ? 'Materialet e mia'
                            : 'Materialet e dërguara nga studentët' ?>
                    </h2>

                    <p>
                        <?= $role === 'student'
                            ? 'Shiko statusin e materialeve që ke dërguar.'
                            : 'Shqyrto materialet e dërguara dhe vendos nëse duhet të publikohen.' ?>
                    </p>

                </div>

                <span class="materials-section-count">
                    <?= $role === 'student'
                        ? count($studentSubmissions)
                        : $pendingCount . ' në pritje' ?>
                </span>

            </div>

            <?php if (!$studentSubmissions): ?>

                <div class="material-empty">

                    <i class="fa-regular fa-file-lines"></i>

                    <h4>
                        Nuk ka ende dërgesa
                    </h4>

                    <p>
                        <?= $role === 'student'
                            ? 'Materialet që dërgon do të shfaqen në këtë pjesë.'
                            : 'Materialet e ndara nga studentët do të shfaqen në këtë pjesë.' ?>
                    </p>

                </div>

            <?php else: ?>

                <div class="material-list">

                    <?php foreach ($studentSubmissions as $submission): ?>

                        <article class="material-item">

                            <div
                                class="material-file-icon
                                <?= e(materialsFileClass($submission['file_path'])) ?>"
                            >
                                <i
                                    class="fa-solid
                                    <?= e(materialsFileIcon($submission['file_path'])) ?>"
                                ></i>
                            </div>

                            <div class="material-item-info">

                                <h4>
                                    <?= e($submission['title']) ?>
                                </h4>

                                <?php if (!empty($submission['description'])): ?>

                                    <p>
                                        <?= e($submission['description']) ?>
                                    </p>

                                <?php endif; ?>

                                <div class="material-meta">

                                    <span class="material-course-label">

                                        <i class="fa-solid fa-book"></i>

                                        <?= e($submission['course_name']) ?>

                                    </span>

                                    <span>
                                        <?= e($submission['course_code']) ?>
                                    </span>

                                    <?php if (!empty($submission['student_name'])): ?>

                                        <span>

                                            <i class="fa-solid fa-user"></i>

                                            <?= e($submission['student_name']) ?>

                                        </span>

                                    <?php endif; ?>

                                    <span>

                                        <i class="fa-regular fa-calendar"></i>

                                        <?= e(
                                            date(
                                                'd.m.Y',
                                                strtotime(
                                                    $submission['uploaded_at']
                                                )
                                            )
                                        ) ?>

                                    </span>

                                </div>

                                <?php if (
                                    $submission['status'] === 'pending'
                                ): ?>

                                    <div class="material-review">

                                        <span
                                            class="material-status status-pending"
                                        >
                                            <i class="fa-solid fa-clock"></i>
                                            Në pritje
                                        </span>

                                    </div>

                                <?php elseif (
                                    $submission['status'] === 'approved'
                                ): ?>

                                    <div class="material-review">

                                        <span
                                            class="material-status status-approved"
                                        >
                                            <i class="fa-solid fa-circle-check"></i>
                                            Miratuar
                                        </span>

                                        <?php if (
                                            !empty(
                                                $submission['review_comment']
                                            )
                                        ): ?>

                                            <p>
                                                <?= e(
                                                    $submission['review_comment']
                                                ) ?>
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                <?php elseif (
                                    $submission['status'] === 'rejected'
                                ): ?>

                                    <div class="material-review">

                                        <span
                                            class="material-status status-rejected"
                                        >
                                            <i class="fa-solid fa-circle-xmark"></i>
                                            Refuzuar
                                        </span>

                                        <?php if (
                                            !empty(
                                                $submission['review_comment']
                                            )
                                        ): ?>

                                            <p>
                                                <?= e(
                                                    $submission['review_comment']
                                                ) ?>
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="material-actions">

                                <?php if (
                                    $submission['status'] === 'approved'
                                ): ?>

                                    <a
                                        href="?download=<?= (int)$submission['submission_id'] ?>"
                                        class="material-action"
                                        title="Shiko / Shkarko"
                                        target="_blank"
                                    >
                                        <i class="fa-solid fa-download"></i>
                                    </a>

                                <?php elseif ($role === 'student'): ?>

                                    <form
                                        method="POST"
                                        class="material-delete-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_submission"
                                        >

                                        <input
                                            type="hidden"
                                            name="submission_id"
                                            value="<?= (int)$submission['submission_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="material-action delete"
                                            title="Fshi"
                                            onclick="return confirm('A dëshiron ta fshish këtë dërgesë?')"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <?php if (
                                    ($role === 'profesor' ||
                                    $role === 'admin') &&
                                    $submission['status'] !== 'approved'
                                ): ?>

                                    <a
                                        href="?download=<?= (int)$submission['submission_id'] ?>"
                                        class="material-action"
                                        title="Shiko / Shkarko"
                                        target="_blank"
                                    >
                                        <i class="fa-solid fa-download"></i>
                                    </a>

                                <?php endif; ?>

                            </div>

                        </article>

                        <?php if (
                            ($role === 'profesor' ||
                            $role === 'admin') &&
                            $submission['status'] === 'pending'
                        ): ?>

                            <div
                                class="material-review"
                                style="margin-top:-5px; margin-bottom:12px;"
                            >

                                <form
                                    method="POST"
                                    class="material-review-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrf) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="review_submission"
                                    >

                                    <input
                                        type="hidden"
                                        name="submission_id"
                                        value="<?= (int)$submission['submission_id'] ?>"
                                    >

                                    <input
                                        type="text"
                                        name="review_comment"
                                        maxlength="500"
                                        placeholder="Koment për studentin, nëse nevojitet..."
                                    >

                                    <button
                                        type="submit"
                                        name="status"
                                        value="approved"
                                        class="material-review-btn approve"
                                    >
                                        <i class="fa-solid fa-check"></i>
                                        Aprovo
                                    </button>

                                    <button
                                        type="submit"
                                        name="status"
                                        value="rejected"
                                        class="material-review-btn reject"
                                    >
                                        <i class="fa-solid fa-xmark"></i>
                                        Refuzo
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

</body>
</html>