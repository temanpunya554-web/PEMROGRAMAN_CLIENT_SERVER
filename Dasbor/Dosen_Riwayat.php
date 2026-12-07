<?php
require_once __DIR__ . "/Dosen_Auth.php";
$activeDosenPage = "history";

$selectedDate = trim($_GET["date"] ?? date("Y-m-d"));
$dateParsed = DateTime::createFromFormat("Y-m-d", $selectedDate);
if (!$dateParsed || $dateParsed->format("Y-m-d") !== $selectedDate) {
    $selectedDate = date("Y-m-d");
}

try {
    $hasScheduleColumn = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM `class_attendance` LIKE 'ScheduleId'")) === 1;
    $hasCourseAttendance = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'course_attendance'")) === 1;
    $hasDosenAssignments = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'dosen_course_assignments'")) === 1;
    $scheduleIdSelect = $hasScheduleColumn ? "attendance.`ScheduleId`" : "NULL AS `ScheduleId`";
    $courseSelect = $hasScheduleColumn ? "schedules.`CourseName`" : "NULL AS `CourseName`";
    $courseJoin = $hasScheduleColumn ? "LEFT JOIN `class_schedules` AS schedules ON schedules.`Id` = attendance.`ScheduleId`" : "";

    $attendanceStatement = mysqli_prepare(
        $conn,
        "SELECT attendance.`Id` AS `AttendanceId`, attendance.`Username`, attendance.`RoomName`,
                {$scheduleIdSelect}, {$courseSelect},
                attendance.`FingerprintVerified`, attendance.`FaceVerified`, attendance.`VerifiedAt`,
                COALESCE(profiles.`FullName`, attendance.`Username`) AS `FullName`
         FROM class_attendance AS attendance
         {$courseJoin}
         LEFT JOIN mahasiswa_profiles AS profiles ON profiles.Username = attendance.Username
         WHERE DATE(attendance.VerifiedAt) = ?
         ORDER BY attendance.VerifiedAt DESC"
    );
    mysqli_stmt_bind_param($attendanceStatement, "s", $selectedDate);
    mysqli_stmt_execute($attendanceStatement);
    $attendanceResult = mysqli_stmt_get_result($attendanceStatement);
    $biometricRows = mysqli_fetch_all($attendanceResult, MYSQLI_ASSOC);
    mysqli_stmt_close($attendanceStatement);

    $attendanceHistoryByKey = [];
    foreach ($biometricRows as $row) {
        $key = $hasScheduleColumn && $row["ScheduleId"] !== null
            ? $row["Username"] . "|" . (int) $row["ScheduleId"] . "|" . $selectedDate
            : "biometric|" . (int) $row["AttendanceId"];
        $row["AttendanceDate"] = $selectedDate;
        $row["Status"] = "Hadir";
        $row["MarkedBy"] = null;
        $row["Source"] = "Biometrik";
        $attendanceHistoryByKey[$key] = $row;
    }

    if ($hasCourseAttendance && $hasDosenAssignments) {
        $courseHistory = mysqli_prepare(
            $conn,
            "SELECT records.`Username`, records.`ScheduleId`, records.`AttendanceDate`, records.`Status`,
                    records.`MarkedBy`, schedules.`CourseName`, schedules.`RoomName`,
                    COALESCE(profiles.`FullName`, records.`Username`) AS `FullName`
             FROM `course_attendance` AS records
             INNER JOIN `class_schedules` AS schedules ON schedules.`Id` = records.`ScheduleId`
             INNER JOIN `dosen_course_assignments` AS assignments
                     ON assignments.`ScheduleId` = records.`ScheduleId` AND assignments.`DosenUsername` = ?
             LEFT JOIN `mahasiswa_profiles` AS profiles ON profiles.`Username` = records.`Username`
             WHERE records.`AttendanceDate` = ?
             ORDER BY schedules.`CourseName`, `FullName`, records.`Username`"
        );
        mysqli_stmt_bind_param($courseHistory, "ss", $dosenUsername, $selectedDate);
        mysqli_stmt_execute($courseHistory);
        $courseHistoryResult = mysqli_stmt_get_result($courseHistory);
        $courseRows = mysqli_fetch_all($courseHistoryResult, MYSQLI_ASSOC);
        mysqli_stmt_close($courseHistory);

        foreach ($courseRows as $row) {
            $key = $row["Username"] . "|" . (int) $row["ScheduleId"] . "|" . $row["AttendanceDate"];
            if (isset($attendanceHistoryByKey[$key])) {
                $attendanceHistoryByKey[$key]["Status"] = $row["Status"];
                $attendanceHistoryByKey[$key]["MarkedBy"] = $row["MarkedBy"];
                if ($row["MarkedBy"] !== $row["Username"]) {
                    $attendanceHistoryByKey[$key]["Source"] = "Dosen dan biometrik";
                }
                continue;
            }

            $attendanceHistoryByKey[$key] = [
                "AttendanceId" => null,
                "Username" => $row["Username"],
                "RoomName" => $row["RoomName"],
                "ScheduleId" => $row["ScheduleId"],
                "CourseName" => $row["CourseName"],
                "FingerprintVerified" => 0,
                "FaceVerified" => 0,
                "VerifiedAt" => null,
                "FullName" => $row["FullName"],
                "AttendanceDate" => $row["AttendanceDate"],
                "Status" => $row["Status"],
                "MarkedBy" => $row["MarkedBy"],
                "Source" => $row["MarkedBy"] === $row["Username"] ? "Mahasiswa" : "Dosen",
            ];
        }
    }

    $attendanceRows = array_values($attendanceHistoryByKey);
    usort($attendanceRows, static function ($first, $second) {
        $courseOrder = strcmp((string) $first["CourseName"], (string) $second["CourseName"]);
        if ($courseOrder !== 0) {
            return $courseOrder;
        }
        $nameOrder = strcmp($first["FullName"], $second["FullName"]);
        if ($nameOrder !== 0) {
            return $nameOrder;
        }
        return strcmp($first["Username"], $second["Username"]);
    });
} catch (Throwable $error) {
    error_log("Dosen attendance history error: " . $error->getMessage());
    http_response_code(500);
    exit("Riwayat kehadiran tidak dapat dimuat.");
}

require __DIR__ . "/Dosen_Header.php";
?>
<section class="student-page-heading">
    <p class="home-eyebrow">RIWAYAT KEHADIRAN</p>
    <h1>Mahasiswa yang mengisi absensi</h1>
    <p>Pilih tanggal untuk melihat atau mengekspor data kehadiran.</p>
</section>

<section class="student-content-panel">
    <form class="student-history-filters dosen-history-filters" method="get" action="Dosen_Riwayat.php">
        <label for="attendance-date">
            Tanggal absensi
            <input id="attendance-date" name="date" type="date" value="<?= dosenEscape($selectedDate) ?>" />
        </label>
        <button class="home-button" type="submit">Tampilkan</button>
        <a class="home-button"
           href="../Koneksi/Export_Attendance.php?start_date=<?= urlencode($selectedDate) ?>&amp;end_date=<?= urlencode($selectedDate) ?>">
            Ekspor ke Excel
        </a>
    </form>

    <p class="student-history-count"><?= count($attendanceRows) ?> data pada tanggal ini.</p>

    <?php if (!$attendanceRows): ?>
        <p class="admin-empty">Belum ada absensi yang tercatat.</p>
    <?php else: ?>
        <div class="attendance-table-wrap">
            <table class="attendance-table">
                <thead>
                    <tr><th>NIM</th><th>Nama</th><th>Mata kuliah</th><th>Tanggal</th><th>Ruangan</th><th>Status</th><th>Sumber</th><th>Sidik Jari</th><th>Wajah</th><th>Waktu</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceRows as $row): ?>
                        <tr>
                            <td><?= dosenEscape($row["Username"]) ?></td>
                            <td><?= dosenEscape($row["FullName"]) ?></td>
                            <td><?= $row["CourseName"] !== null ? dosenEscape($row["CourseName"]) : "-" ?></td>
                            <td><?= dosenEscape($row["AttendanceDate"]) ?></td>
                            <td><?= dosenEscape($row["RoomName"]) ?></td>
                            <td><?= dosenEscape($row["Status"]) ?></td>
                            <td><?= dosenEscape($row["Source"]) ?></td>
                            <td><?= $row["FingerprintVerified"] ? "Berhasil" : "-" ?></td>
                            <td><?= $row["FaceVerified"] ? "Berhasil" : "-" ?></td>
                            <td><?= $row["VerifiedAt"] ? dosenEscape($row["VerifiedAt"]) : "-" ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . "/Dosen_Footer.php"; ?>
