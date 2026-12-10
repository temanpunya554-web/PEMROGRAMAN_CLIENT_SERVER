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
    "rooms" => '<svg viewBox="0 0 24 24"><path d="M4 21V4a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v17"/><path d="M2 21h20"/><path d="M14 12h.01"/></svg>',
    "schedule" => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
    "history" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    "attendance" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>',
    "profile" => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c.7-4 3.4-6 8-6s7.3 2 8 6"/></svg>',
    "leave" => '<svg viewBox="0 0 24 24"><path d="M20.8 8.6c0 5.2-8.8 10-8.8 10s-8.8-4.8-8.8-10A4.6 4.6 0 0 1 12 6.1a4.6 4.6 0 0 1 8.8 2.5Z"/><path d="M12 8.5v5M9.5 11h5"/></svg>',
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
    <link rel="stylesheet" href="../Visual.css?v=20261210-dashboard-ui-v14" />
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
