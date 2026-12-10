<?php
$dosenPageTitles = [
    "rooms" => "Kontrol Ruangan",
    "schedule" => "Jadwal Kelas",
    "history" => "Riwayat Kehadiran",
    "attendance" => "Kelola Kehadiran",
    "profile" => "Profil Dosen",
    "leave" => "Pengajuan Izin / Sakit", // [TAMBAHAN CLAUDE] poin d
];
$dosenPageLinks = [
    "rooms" => ["Dosen.php", "Ruangan"],
    "schedule" => ["Dosen_Jadwal.php", "Jadwal"],
    "history" => ["Dosen_Riwayat.php", "Riwayat"],
    "attendance" => ["Dosen_Kehadiran.php", "Kelola Kehadiran"],
    "profile" => ["Dosen_Profil.php", "Profil"],
    "leave" => ["Dosen_Izin.php", "Izin / Sakit"], // [TAMBAHAN CLAUDE] poin d
];
$dosenPageIcons = [
    "rooms" => "🚪",
    "schedule" => "📅",
    "history" => "🕘",
    "attendance" => "✅",
    "profile" => "👤",
    "leave" => "🩺",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#223a6f" />
    <title><?= dosenEscape($dosenPageTitles[$activeDosenPage] ?? "Dosen") ?> | Absensi Kampus</title>
    <link rel="icon" type="image/png" sizes="256x256" href="../siabak-favicon.png?v=20261125" />
    <link rel="stylesheet" href="../Visual.css?v=20261210-dashboard-redesign-v1" />
    <script src="Dashboard_Navigation.js" defer></script>
</head>
<body class="home-page student-app dosen-app<?= $activeDosenPage === "rooms" ? " dosen-dashboard-home" : "" ?>">
    <header class="header student-app-header">
        <div class="student-app-header-inner">
            <button class="dashboard-menu-toggle" type="button" aria-expanded="false"
                    aria-controls="dashboard-navigation" aria-label="Buka menu navigasi"
                    data-dashboard-menu-toggle>
                <span></span><span></span><span></span>
            </button>
            <a class="logo" href="Dosen.php" aria-label="Beranda Dosen">
                <img src="../Logo SIABAK Akademik Modern.png" alt="" class="logo-image" />
            </a>
            <div class="student-account-actions">
                <span class="session-user">Dosen: <?= dosenEscape($dosenDisplayName) ?></span>
                <form action="../Koneksi/Logout.php" method="post">
                    <button class="nav-button nav-button-secondary" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <button class="dashboard-menu-backdrop" type="button" aria-label="Tutup menu navigasi"
            tabindex="-1" data-dashboard-menu-close></button>
    <main class="student-app-layout">
        <nav id="dashboard-navigation" class="student-app-nav dosen-app-nav dashboard-sidebar"
             aria-label="Menu dosen" aria-hidden="true" inert data-dashboard-navigation>
            <div class="dashboard-sidebar-heading">
                <div class="dashboard-sidebar-brand">
                    <img src="../siabak-favicon.png" alt="" />
                    <span><strong>SIABAK</strong><small>MENU DOSEN</small></span>
                </div>
                <button class="dashboard-menu-close" type="button" aria-label="Tutup menu navigasi"
                        data-dashboard-menu-close>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </button>
            </div>
            <p class="dashboard-sidebar-caption">Navigasi utama</p>
            <?php foreach ($dosenPageLinks as $pageKey => $pageLink): ?>
                <a class="dashboard-nav-link" href="<?= dosenEscape($pageLink[0]) ?>"
                   <?= $activeDosenPage === $pageKey ? 'aria-current="page"' : "" ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true"><?= $dosenPageIcons[$pageKey] ?></span>
                    <span class="dashboard-nav-label"><?= dosenEscape($pageLink[1]) ?></span>
                    <svg class="dashboard-nav-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="student-app-content">
