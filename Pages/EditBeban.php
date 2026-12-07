<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/BebanFunction.php';

$id = (int) ($_GET['id'] ?? 0);

$query = mysqli_prepare($conn, "
    SELECT
        b.ID_Beban,
        b.Keterangan,
        p.Tanggal_Pembayaran,
        p.Jumlah_Pembayaran,
        p.Metode_Pembayaran,
        j.ID_Akun
    FROM beban b
    JOIN pembayaran p
        ON b.ID_Beban = p.ID_Beban
    JOIN jurnal_umum j
        ON p.ID_Pembayaran = j.ID_Pembayaran
    WHERE b.ID_Beban = ?
      AND j.Debit > 0
    LIMIT 1
");

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$data = mysqli_fetch_assoc(mysqli_stmt_get_result($query));

if (!$data) {
    die("Data beban tidak ditemukan.");
}

$akunBeban = getAllAkunBeban($conn);

?>

<div class="beban-container">

    <!-- HEADER HALAMAN -->

    <div class="beban-header">
        <div>
            <span class="beban-label">FINANCIAL MANAGEMENT</span>
            <h2>Edit Transaksi Beban</h2>
            <p>Perbarui informasi pengeluaran operasional CAMPORA.</p>
        </div>

        <a href="index.php?page=beban" class="btn-reset-beban">
            Kembali
        </a>
    </div>

    <!-- FORM EDIT -->

    <section class="beban-card">

        <div class="beban-card-header">
            <h3>Form Edit Pengeluaran</h3>
            <p>Ubah informasi transaksi beban sesuai data terbaru.</p>
        </div>

        <form action="index.php?page=edit_beban&id=<?= $id ?>" method="POST">

            <div class="beban-form-grid">

                <div class="beban-form-group">
                    <label>Tanggal Pengeluaran</label>

                    <input
                        type="date"
                        name="Tanggal_Pembayaran"
                        value="<?= htmlspecialchars($data['Tanggal_Pembayaran']) ?>"
                        required
                    >
                </div>

                <div class="beban-form-group">
                    <label>Akun Beban</label>

                    <select name="ID_Akun" required>

                        <?php while ($akun = mysqli_fetch_assoc($akunBeban)) { ?>

                            <option
                                value="<?= $akun['ID_Akun'] ?>"
                                <?= $akun['ID_Akun'] == $data['ID_Akun'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($akun['Kode_Akun'] . ' - ' . $akun['Nama_Akun']) ?>
                            </option>

                        <?php } ?>

                    </select>
                </div>

                <div class="beban-form-group">
                    <label>Nominal Pengeluaran</label>

                    <input
                        type="number"
                        name="Jumlah_Pembayaran"
                        min="1"
                        step="0.01"
                        value="<?= htmlspecialchars($data['Jumlah_Pembayaran']) ?>"
                        required
                    >
                </div>

                <div class="beban-form-group">
                    <label>Metode Pembayaran</label>

                    <select name="Metode_Pembayaran" required>

                        <option value="Cash"
                            <?= $data['Metode_Pembayaran'] == 'Cash' ? 'selected' : '' ?>>
                            Cash
                        </option>

                        <option value="QRIS"
                            <?= $data['Metode_Pembayaran'] == 'QRIS' ? 'selected' : '' ?>>
                            QRIS
                        </option>

                    </select>
                </div>

                <div class="beban-form-group full-width">
                    <label>Keterangan</label>

                    <textarea
                        name="Keterangan"
                        rows="4"
                        required
                    ><?= htmlspecialchars($data['Keterangan']) ?></textarea>
                </div>

            </div>

            <div class="beban-form-actions">

                <a href="index.php?page=beban" class="btn-reset-beban">
                    Batal
                </a>

                <button
                    type="submit"
                    name="simpan_edit_beban"
                    class="btn-simpan-beban"
                >
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </section>

</div>