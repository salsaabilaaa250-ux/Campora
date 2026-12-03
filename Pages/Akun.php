
<?php
require_once __DIR__ . '/../Koneksi.php';

// PROSES SIMPAN DATA AKUN
if (isset($_POST['simpan'])) {
    $kode = mysqli_real_escape_string($conn, $_POST['kode']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $saldo = mysqli_real_escape_string($conn, $_POST['saldo']);

    $simpan = mysqli_query($conn, "
        INSERT INTO akun (Kode_Akun, Nama_Akun, Jenis_Laporan, Saldo_Normal)
        VALUES ('$kode', '$nama', '$jenis', '$saldo')
    ");

    if ($simpan) {
        echo "<script>alert('Data akun berhasil ditambahkan!'); window.location='index.php?page=Akun';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal menambahkan data akun!');</script>";
    }
}

// AMBIL DATA AKUN
$query = mysqli_query($conn, "
    SELECT 
        a.Kode_Akun,
        a.Nama_Akun,
        COALESCE(SUM(j.Debit), 0) AS Debit,
        COALESCE(SUM(j.Kredit), 0) AS Kredit
    FROM akun a
    LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
    GROUP BY a.ID_Akun, a.Kode_Akun, a.Nama_Akun
    ORDER BY a.Kode_Akun ASC
");
?>

<div class="akun-page">

    <!-- HEADER AKUN -->
    <div class="akun-topbar">

        <div class="akun-heading">
            <h2>Daftar Akun</h2>
            <p>Informasi akun keuangan CAMPORA.</p>
        </div>

        <!-- INFORMASI KONTAK -->
        <div class="akun-contact">

            <div class="akun-contact-item">
                <span>Instagram: @usernamecampora</span>
            </div>

            <div class="akun-contact-item">
                <span>Alamat: Alamat CAMPORA</span>
            </div>

        </div>

    </div>

    <!-- FORM TAMBAH AKUN -->
    <div class="akun-card">

        <div class="akun-card-header">
            <h3>Tambah Data Akun</h3>
        </div>

        <form method="POST" class="akun-form">

            <div class="akun-form-grid">

                <div class="akun-form-group">
                    <label>Kode Akun</label>
                    <input type="text" name="kode"
                        placeholder="Contoh: 101" required>
                </div>

                <div class="akun-form-group">
                    <label>Nama Akun</label>
                    <input type="text" name="nama"
                        placeholder="Masukkan nama akun" required>
                </div>

                <div class="akun-form-group">
                    <label>Jenis Laporan</label>
                    <select name="jenis" required>
                        <option value="">Pilih Jenis Laporan</option>
                        <option value="Neraca">Neraca</option>
                        <option value="Laba Rugi">Laba Rugi</option>
                    </select>
                </div>

                <div class="akun-form-group">
                    <label>Saldo Normal</label>
                    <select name="saldo" required>
                        <option value="">Pilih Saldo Normal</option>
                        <option value="Debit">Debit</option>
                        <option value="Kredit">Kredit</option>
                    </select>
                </div>

            </div>

            <button type="submit" name="simpan" class="akun-add-button">
                + Simpan Akun
            </button>

        </form>

    </div>

    <!-- TABEL AKUN -->
    <div class="akun-card" style="margin-top: 25px;">

        <div class="akun-card-header">
            <h3>Data Akun</h3>
        </div>

        <div class="akun-table-wrapper">
            <table class="akun-table">

                <thead>
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query) > 0) { ?>

                        <?php while ($data = mysqli_fetch_assoc($query)) { ?>
                            <tr>
                                <td><?= htmlspecialchars($data['Kode_Akun']); ?></td>
                                <td><?= htmlspecialchars($data['Nama_Akun']); ?></td>
                                <td>Rp <?= number_format($data['Debit'], 0, ',', '.'); ?></td>
                                <td>Rp <?= number_format($data['Kredit'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4">Belum ada data akun.</td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>
        </div>

    </div>

</div>
