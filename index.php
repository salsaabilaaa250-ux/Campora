
<?php
require_once 'Koneksi.php';

$page = isset($_GET['page']) ? strtolower($_GET['page']) : 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAMPORA | Outdoor Equipment</title>

    <link rel="stylesheet" href="Assets/css/Dasar.css">
    <link rel="stylesheet" href="Assets/css/Header.css">
    <link rel="stylesheet" href="Assets/css/Dashboard.css">
    <link rel="stylesheet" href="Assets/css/Profil.css">
    <link rel="stylesheet" href="Assets/css/Akun.css">
    <link rel="stylesheet" href="Assets/css/POS.css">
    <link rel="stylesheet" href="Assets/css/Penjualan.css">
    <link rel="stylesheet" href="Assets/css/Pembelian.css">
    <link rel="stylesheet" href="Assets/css/Beban.css">
    <link rel="stylesheet" href="Assets/css/Persediaan.css">
    <link rel="stylesheet" href="Assets/css/Jurnal.css">
    <link rel="stylesheet" href="Assets/css/Laporan.css">
    <link rel="stylesheet" href="Assets/css/footer.css">
    <link rel="stylesheet" href="Assets/css/responsive.css">

</head>

<body>

<div class="campora-wrapper">

    <!-- HEADER ATAS -->
    <div class="top-header">
        <div class="top-header-left">
            <span>EXPLORE • DISCOVER • ADVENTURE</span>
        </div>

        <div class="top-header-right">
            <span>Outdoor Equipment Management System</span>
            <span class="top-divider">|</span>
            <span>Welcome to CAMPORA</span>
        </div>
    </div>

    <!-- NAVIGASI UTAMA -->
    <header class="main-header">

        <a href="index.php" class="brand">
            <img src="Assets/Images/LogoCampora .Png" alt="Logo CAMPORA">

            <div class="brand-text">
                <h1>CAMPORA</h1>
                <p>OUTDOOR EQUIPMENT</p>
            </div>
        </a>

        <nav class="main-navigation">

            <a href="index.php"
               class="<?= $page == 'dashboard' ? 'active' : '' ?>">
                Dashboard
            </a>

            <a href="index.php?page=profil"
               class="<?= $page == 'profil' ? 'active' : '' ?>">
                Profil
            </a>

            <a href="index.php?page=pos"
               class="<?= $page == 'pos' ? 'active' : '' ?>">
                POS
            </a>

            <a href="index.php?page=akun"
               class="<?= $page == 'akun' ? 'active' : '' ?>">
                Akun
            </a>

            <a href="index.php?page=pembelian"
               class="<?= $page == 'pembelian' ? 'active' : '' ?>">
                Pembelian
            </a>

            <a href="index.php?page=beban"
               class="<?= $page == 'beban' ? 'active' : '' ?>">
                Beban
            </a>

            <a href="index.php?page=penjualan"
               class="<?= $page == 'penjualan' ? 'active' : '' ?>">
                Penjualan
            </a>

            <a href="index.php?page=persediaan"
               class="<?= $page == 'persediaan' ? 'active' : '' ?>">
                Persediaan
            </a>

            <a href="index.php?page=jurnal"
               class="<?= $page == 'jurnal' ? 'active' : '' ?>">
                Jurnal
            </a>

            <a href="index.php?page=laporan"
               class="<?= $page == 'laporan' ? 'active' : '' ?>">
                Laporan
            </a>

        </nav>

        <div class="header-actions">
            <a href="index.php?page=akun" title="Akun">♙</a>
        </div>

    </header>

    <!-- KONTEN HALAMAN -->
    <main class="content">

        <?php

        if ($page == 'dashboard') {

        ?>

        <section class="dashboard-hero">

            <div class="hero-overlay"></div>

            <div class="hero-content">

                <span class="hero-label">
                    BUILT FOR ADVENTURE
                </span>

                <h2>
                    EXPLORE THE WILD.
                    <br>
                    <span>EQUIP YOUR JOURNEY.</span>
                </h2>

                <p>
                    Temukan dan kelola perlengkapan petualangan
                    bersama CAMPORA.
                </p>

                <a href="index.php?page=pos" class="hero-button">
                    MULAI TRANSAKSI
                </a>

            </div>

            <div class="hero-bottom">
                <span>YOUR ADVENTURE STARTS HERE</span>
                <span>CAMPORA © 2026</span>
            </div>

        </section>

        <section class="dashboard-welcome">

            <div>
                <span class="section-label">WELCOME TO CAMPORA</span>
                <h2>Manage Your Outdoor Business</h2>
                <p>
                    Kelola aktivitas penjualan, pembelian,
                    persediaan, dan keuangan CAMPORA dalam satu sistem.
                </p>
            </div>

            <div class="welcome-decoration">
                <span>01</span>
                <p>EXPLORE MORE</p>
            </div>

        </section>

        <?php

        } elseif ($page == 'profil') {

            include 'Pages/Profil.php';

        } elseif ($page == 'pos') {

            include 'Pages/POS.php';

        } elseif ($page == 'akun') {

            include 'Pages/Akun.php';

        } elseif ($page == 'pembelian') {

            include 'Pages/Pembelian.php';

        } elseif ($page == 'tambah_pembelian') {

            include 'Pages/TambahPembelian.php';

        } elseif ($page == 'beban') {

            include 'Pages/Beban.php';

        } elseif ($page == 'penjualan') {

            include 'Pages/Penjualan.php';

        } elseif ($page == 'detail_penjualan') {

            include 'Pages/DetailPenjualan.php';

        } elseif ($page == 'persediaan') {

            include 'Pages/Persediaan.php';

        } elseif ($page == 'jurnal') {

            include 'Pages/Jurnal.php';

        } elseif ($page == 'laporan') {

            include 'Pages/Laporan.php';

        } else {

            echo '<div class="empty-page">';
            echo '<h2>Halaman sedang dikembangkan</h2>';
            echo '<p>Fitur CAMPORA akan segera tersedia.</p>';
            echo '</div>';

        }

        ?>

    </main>

    <!-- FOOTER -->
    <footer class="campora-footer">
        <p>© 2026 CAMPORA — OUTDOOR EQUIPMENT MANAGEMENT</p>
        <span>EXPLORE YOUR LIMITS.</span>
    </footer>

</div>

</body>
</html>
