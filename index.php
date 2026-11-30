
<?php
require_once 'koneksi.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAMPORA</title>

    <link rel="stylesheet" href="Assets/css/style.css">
</head>
<body>

    <div class="container">

        <!-- Sidebar -->
        <aside class="sidebar">
            <h2>CAMPORA</h2>
            <p>Camping Equipment Management</p>

            <nav>
                <a href="index.php" class="<?= $page == 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="index.php?page=profil" class="<?= $page == 'profil' ? 'active' : '' ?>">Profil</a>
                <a href="index.php?page=POS" class="<?= $page == 'POS' ? 'active' : '' ?>">POS</a>
                <a href="index.php?page=akun" class="<?= $page == 'akun' ? 'active' : '' ?>">Akun</a>
                <a href="index.php?page=jurnal" class="<?= $page == 'jurnal' ? 'active' : '' ?>">Jurnal Umum</a>
                <a href="index.php?page=pembelian" class="<?= $page == 'pembelian' ? 'active' : '' ?>">Pembelian</a>
                <a href="index.php?page=penjualan" class="<?= $page == 'penjualan' ? 'active' : '' ?>">Penjualan</a>
                <a href="index.php?page=persediaan" class="<?= $page == 'persediaan' ? 'active' : '' ?>">Persediaan</a>
                <a href="index.php?page=bukubesar" class="<?= $page == 'bukubesar' ? 'active' : '' ?>">Buku Besar</a>
                <a href="index.php?page=laporan" class="<?= $page == 'laporan' ? 'active' : '' ?>">Laporan Keuangan</a>
            </nav>
        </aside>

        <!-- Konten Utama -->
        <main class="content">
        <?php
        if ($page == 'dashboard') {
            echo '<h1>Dashboard</h1>';
            echo '<p>Selamat datang di sistem CAMPORA!</p>';
        } elseif ($page == 'profil') {
            include 'Pages/Profil.php';
        } elseif ($page == 'penjualan') {
            include 'Pages/Penjualan.php';
        } elseif ($page == 'POS') {
            include 'Pages/POS.php';
        } elseif ($page == 'jurnal') {
            include 'Pages/Jurnal.php';
        } else {
            echo '<h1>Halaman ' . htmlspecialchars($page) . '</h1>';
            echo '<p>Halaman sedang dalam proses pengembangan.</p>';
        }
        ?>
        </main>

    </div>

</body>
</html>
