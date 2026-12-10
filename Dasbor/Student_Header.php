<?php
$studentPageTitles = [
    "home" => "Beranda",
    "attendance" => "Absensi",
    "profile" => "Profil",
    "biometrics" => "Biometrik",
    "history" => "Riwayat",
    "leave" => "Izin / Sakit", // [TAMBAHAN CLAUDE] poin d
];
$studentPageLinks = [
    "home" => ["Beranda.php", "Beranda"],
    "attendance" => ["Absensi.php", "Absensi"],
    "profile" => ["Profil.php", "Profil"],
    "biometrics" => ["Biometrik.php", "Biometrik"],
    "history" => ["Riwayat.php", "Riwayat"],
    "leave" => ["Izin.php", "Izin / Sakit"], // [TAMBAHAN CLAUDE] poin d
];
$studentPageIcons = [
    "home" => "🏠",
    "attendance" => "✅",
    "profile" => "👤",
    "biometrics" => "🔐",
    "history" => "🕘",
    "leave" => "🩺",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#223a6f" />
    <title><?= studentEscape($studentPageTitles[$activeStudentPage] ?? "Mahasiswa") ?> | Absensi Kampus</title>
    <link rel="icon" type="image/png" sizes="256x256" href="../siabak-favicon.png?v=20261125" />
    <link rel="stylesheet" href="../Visual.css?v=20261210-dashboard-redesign-v1" />
    <script src="Dashboard_Navigation.js" defer></script>
</head>
<body class="home-page student-app<?= $activeStudentPage === "home" ? " student-dashboard-home" : "" ?>">
    <header class="header student-app-header">
        <div class="student-app-header-inner">
            <button class="dashboard-menu-toggle" type="button" aria-expanded="false"
                    aria-controls="dashboard-navigation" aria-label="Buka menu navigasi"
                    data-dashboard-menu-toggle>
                <span></span><span></span><span></span>
            </button>
            <a class="logo" href="Beranda.php" aria-label="Beranda Mahasiswa">
                <img src="../Logo SIABAK Akademik Modern.png" alt="" class="logo-image" />
            </a>
            <div class="student-account-actions">
                <span class="session-user"><?= studentEscape($studentDisplayName) ?></span>
                <form action="../Koneksi/Logout.php" method="post">
                    <button class="nav-button nav-button-secondary" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <button class="dashboard-menu-backdrop" type="button" aria-label="Tutup menu navigasi"
            tabindex="-1" data-dashboard-menu-close></button>
    <main class="student-app-layout">
        <nav id="dashboard-navigation" class="student-app-nav dashboard-sidebar"
             aria-label="Menu mahasiswa" aria-hidden="true" inert data-dashboard-navigation>
            <div class="dashboard-sidebar-heading">
                <div class="dashboard-sidebar-brand">
                    <img src="../siabak-favicon.png" alt="" />
                    <span><strong>SIABAK</strong><small>MENU MAHASISWA</small></span>
                </div>
                <button class="dashboard-menu-close" type="button" aria-label="Tutup menu navigasi"
                        data-dashboard-menu-close>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </button>
            </div>
            <p class="dashboard-sidebar-caption">Navigasi utama</p>
            <?php foreach ($studentPageLinks as $pageKey => $pageLink): ?>
                <a class="dashboard-nav-link" href="<?= studentEscape($pageLink[0]) ?>"
                   <?= $activeStudentPage === $pageKey ? 'aria-current="page"' : "" ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true"><?= $studentPageIcons[$pageKey] ?></span>
                    <span class="dashboard-nav-label"><?= studentEscape($pageLink[1]) ?></span>
                    <svg class="dashboard-nav-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="student-app-content">
