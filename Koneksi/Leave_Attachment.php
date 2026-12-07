<?php
session_start();

if (!isset($_SESSION["username"]) || !is_string($_SESSION["username"])) {
    http_response_code(401);
    exit("Silakan login terlebih dahulu.");
}

$requestId = filter_input(INPUT_GET, "request_id", FILTER_VALIDATE_INT);
if (!$requestId || $requestId < 1) {
    http_response_code(400);
    exit("Permintaan lampiran tidak valid.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . "/Koneksi.php";
    mysqli_set_charset($conn, "utf8mb4");

    $roleStatement = mysqli_prepare($conn, "SELECT `Role` FROM `login` WHERE `Username` = ? LIMIT 1");
    mysqli_stmt_bind_param($roleStatement, "s", $_SESSION["username"]);
    mysqli_stmt_execute($roleStatement);
    mysqli_stmt_bind_result($roleStatement, $role);
    $accountFound = mysqli_stmt_fetch($roleStatement);
    mysqli_stmt_close($roleStatement);

    if (!$accountFound || !in_array($role, ["mahasiswa", "dosen"], true)) {
        http_response_code(403);
        exit("Akses lampiran ditolak.");
    }

    if ($role === "mahasiswa") {
        $requestStatement = mysqli_prepare(
            $conn,
            "SELECT `Attachment` FROM `student_leave_requests`
             WHERE `Id` = ? AND `StudentUsername` = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($requestStatement, "is", $requestId, $_SESSION["username"]);
    } else {
        $requestStatement = mysqli_prepare(
            $conn,
            "SELECT r.`Attachment`
             FROM `student_leave_requests` AS r
             INNER JOIN `dosen_course_assignments` AS a
                     ON a.`ScheduleId` = r.`ScheduleId` AND a.`DosenUsername` = ?
             WHERE r.`Id` = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($requestStatement, "si", $_SESSION["username"], $requestId);
    }
    mysqli_stmt_execute($requestStatement);
    mysqli_stmt_bind_result($requestStatement, $attachmentFilename);
    $requestFound = mysqli_stmt_fetch($requestStatement);
    mysqli_stmt_close($requestStatement);

    if (!$requestFound || !is_string($attachmentFilename)
        || !preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $attachmentFilename)) {
        http_response_code(404);
        exit("Lampiran tidak ditemukan.");
    }

    $attachmentPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . "Uploads" . DIRECTORY_SEPARATOR
        . "Mahasiswa" . DIRECTORY_SEPARATOR . "SuratSakit" . DIRECTORY_SEPARATOR . $attachmentFilename;
    if (!is_file($attachmentPath) || !is_readable($attachmentPath)) {
        http_response_code(404);
        exit("Lampiran tidak ditemukan.");
    }

    $mimeTypes = ["pdf" => "application/pdf", "jpg" => "image/jpeg", "png" => "image/png"];
    $extension = pathinfo($attachmentFilename, PATHINFO_EXTENSION);
    header("Content-Type: " . $mimeTypes[$extension]);
    header("Content-Disposition: attachment; filename=\"surat-dokter-" . (int) $requestId . "." . $extension . "\"");
    header("Content-Length: " . filesize($attachmentPath));
    header("Cache-Control: private, no-store, max-age=0");
    header("X-Content-Type-Options: nosniff");
    readfile($attachmentPath);
} catch (Throwable $error) {
    error_log("Leave attachment download error: " . $error->getMessage());
    http_response_code(500);
    exit("Lampiran tidak dapat diunduh.");
}
