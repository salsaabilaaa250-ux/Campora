<?php
require_once __DIR__ . '/../Koneksi.php';

$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';

// Mengambil data barang yang stoknya masih tersedia
$queryBarang = mysqli_query($conn, "
    SELECT 
        barang.ID_Barang,
        barang.Kode_Barang,
        barang.Nama_Barang,
        barang.Harga_Jual,
        barang.Stock,
        barang.Gambar,
        kategori_barang.nama_kategori AS Nama_Kategori
    FROM barang
    LEFT JOIN kategori_barang
        ON barang.ID_Kategori = kategori_barang.ID_Kategori
    WHERE 
        barang.Stock > 0
        AND (
            barang.Kode_Barang LIKE '%$cari%'
            OR barang.Nama_Barang LIKE '%$cari%'
            OR kategori_barang.nama_kategori LIKE '%$cari%'
        )
    ORDER BY barang.Nama_Barang ASC
");

// Mengambil jumlah jenis barang yang stoknya tersedia
$queryJumlahBarang = mysqli_query($conn, "
    SELECT COUNT(*) AS total_barang
    FROM barang
    WHERE Stock > 0
");

$jumlahBarang = mysqli_fetch_assoc($queryJumlahBarang)['total_barang'];

// Mengambil total stok
$queryTotalStok = mysqli_query($conn, "
    SELECT COALESCE(SUM(Stock), 0) AS total_stok
    FROM barang
");

$totalStok = mysqli_fetch_assoc($queryTotalStok)['total_stok'];

// Mengambil jumlah kategori
$queryKategori = mysqli_query($conn, "
    SELECT COUNT(*) AS total_kategori FROM kategori_barang
");

$jumlahKategori = mysqli_fetch_assoc($queryKategori)['total_kategori'];
?>

<div class="persediaan-page">

    <div class="persediaan-heading">
        <div>
            <span class="persediaan-label">INVENTORY MANAGEMENT</span>
            <h2>Persediaan Barang</h2>
        </div>
    </div>

    <div class="persediaan-summary">

        <div class="persediaan-card">
            <div class="persediaan-card-icon">📦</div>
            <div>
                <span>Total Jenis Barang</span>
                <h3><?= $jumlahBarang; ?></h3>
                <small>Barang terdaftar</small>
            </div>
        </div>

        <div class="persediaan-card">
            <div class="persediaan-card-icon">🏕️</div>
            <div>
                <span>Total Stok</span>
                <h3><?= $totalStok; ?></h3>
                <small>Unit tersedia</small>
            </div>
        </div>

        <div class="persediaan-card">
            <div class="persediaan-card-icon">🗂️</div>
            <div>
                <span>Kategori Barang</span>
                <h3><?= $jumlahKategori; ?></h3>
                <small>Kategori terdaftar</small>
            </div>
        </div>

    </div>

    <div class="persediaan-container">

        <div class="persediaan-table-heading">
            <div>
                <h3>Daftar Barang</h3>
                <p>Informasi barang dan jumlah stok yang tersedia.</p>
            </div>

            <form method="GET" action="index.php" class="persediaan-search">
                <input type="hidden" name="page" value="persediaan">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari kode atau nama barang..."
                    value="<?= htmlspecialchars($cari); ?>"
                >

                <button type="submit">Cari</button>
            </form>
        </div>

        <div class="persediaan-table-wrapper">
            <table class="persediaan-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Barang</th>
                        <th>Kode Barang</th>
                        <th>Kategori</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($queryBarang) > 0) { ?>

                        <?php $no = 1; ?>

                        <?php while ($barang = mysqli_fetch_assoc($queryBarang)) { ?>

                            <?php
                            $stok = (int) $barang['Stock'];

                            if ($stok <= 5) {
                                $status = 'Stok Menipis';
                                $kelasStatus = 'stok-menipis';
                            } else {
                                $status = 'Tersedia';
                                $kelasStatus = 'stok-tersedia';
                            }
                            ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <div class="barang-info">

                                        <?php
                                        $gambar = trim($barang['Gambar'] ?? '');

                                        if ($gambar != '') {
                                            if (
                                                strpos($gambar, 'http://') === 0 ||
                                                strpos($gambar, 'https://') === 0 ||
                                                strpos($gambar, 'Assets/') === 0
                                            ) {
                                                $gambarBarang = $gambar;
                                            } else {
                                                $gambarBarang = 'Assets/Images/' . $gambar;
                                            }
                                        }
                                        ?>

                                        <?php if ($gambar != '') { ?>

                                            <img
                                                src="<?= htmlspecialchars($gambarBarang); ?>"
                                                alt="<?= htmlspecialchars($barang['Nama_Barang']); ?>"
                                            >

                                        <?php } else { ?>

                                            <div class="barang-no-image">📦</div>

                                        <?php } ?>

                                        <strong>
                                            <?= htmlspecialchars($barang['Nama_Barang']); ?>
                                        </strong>

                                    </div>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['Kode_Barang']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['Nama_Kategori'] ?? '-'); ?>
                                </td>

                                <td>
                                    Rp <?= number_format($barang['Harga_Jual'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <?= $stok; ?> unit
                                </td>

                                <td>
                                    <span class="stok-status <?= $kelasStatus; ?>">
                                        <?= $status; ?>
                                    </span>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="7" class="persediaan-empty">
                                Data barang tidak ditemukan.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>
        </div>

        <div class="persediaan-table-footer">
            <span>Menampilkan data persediaan CAMPORA</span>
            <span>EXPLORE YOUR LIMITS.</span>
        </div>

    </div>

</div>
