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
    "home" => '<svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-7h6v7"/></svg>',
    "attendance" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>',
    "profile" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c.7-4 3.4-6 8-6s7.3 2 8 6"/></svg>',
    "biometrics" => '<svg viewBox="0 0 24 24"><path d="M4 8V5a1 1 0 0 1 1-1h3"/><path d="M16 4h3a1 1 0 0 1 1 1v3"/><path d="M20 16v3a1 1 0 0 1-1 1h-3"/><path d="M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M9 12a3 3 0 0 1 6 0c0 3-1 5-2 7"/></svg>',
    "history" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    "leave" => '<svg viewBox="0 0 24 24"><path d="M20.8 8.6c0 5.2-8.8 10-8.8 10s-8.8-4.8-8.8-10A4.6 4.6 0 0 1 12 6.1a4.6 4.6 0 0 1 8.8 2.5Z"/><path d="M12 8.5v5M9.5 11h5"/></svg>',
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
    <link rel="stylesheet" href="../Visual.css?v=20261210-dashboard-ui-v13" />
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
