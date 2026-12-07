<?php
$page = isset($page) ? $page : 'Dashboard';
?>

<!-- HEADER ATAS -->
<div class="top-header">
    <span>EXPLORE • DISCOVER • ADVENTURE</span>
    <span>Outdoor Equipment Management System</span>
</div>

<!-- NAVIGASI UTAMA -->
<header class="main-header">

    <!-- LOGO DAN JUDUL -->
    <a href="index.php" class="brand">

        <img src="Assets/Images/LogoCampora .Png" alt="Logo CAMPORA">

        <div class="brand-text">
            <h1>CAMPORA</h1>
            <p>OUTDOOR EQUIPMENT</p>
        </div>

    </a>

    <!-- MENU NAVIGASI -->
    <nav class="main-navigation">

        <a href="index.php" class="<?= $page == 'dashboard' ? 'active' : '' ?>">
            Home
        </a>

        <a href="index.php?page=profil" class="<?= $page == 'profil' ? 'active' : '' ?>">
            Profil
        </a>

        <a href="index.php?page=pos" class="<?= $page == 'pos' ? 'active' : '' ?>">
            POS
        </a>

        <a href="index.php?page=akun" class="<?= $page == 'akun' ? 'active' : '' ?>">
            Akun
        </a>

        <a href="index.php?page=pembelian" class="<?= $page == 'pembelian' ? 'active' : '' ?>">
            Pembelian
        </a>

        <a href="index.php?page=beban" class="<?= $page == 'beban' ? 'active' : '' ?>">
            Beban
        </a>

        <a href="index.php?page=penjualan" class="<?= $page == 'penjualan' ? 'active' : '' ?>">
            Penjualan
        </a>

        <a href="index.php?page=persediaan" class="<?= $page == 'persediaan' ? 'active' : '' ?>">
            Persediaan
        </a>

        <a href="index.php?page=jurnal" class="<?= $page == 'jurnal' ? 'active' : '' ?>">
            Jurnal
        </a>

        <a href="index.php?page=transaksi_lainnya" class="<?= $page == 'transaksi_lainnya' ? 'active' : '' ?>">
            Transaksi Lainnya
        </a>

        <a href="index.php?page=laporan" class="<?= $page == 'laporan' ? 'active' : '' ?>">
            Laporan
        </a>

    </nav>

    <!-- PROFIL -->
    <div class="header-actions">
        <a href="index.php?page=profil" title="Profil">♙</a>
    </div>

</header>
