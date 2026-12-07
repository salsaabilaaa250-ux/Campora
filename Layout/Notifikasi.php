<?php
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    $jenis = $_SESSION['jenis_pesan'];

    unset($_SESSION['pesan']);
    unset($_SESSION['jenis_pesan']);
?>

    <div class="notifikasi <?= $jenis; ?>">
        <span>
            <?= $jenis == 'berhasil' ? '✓' : '!' ?>
        </span>

        <?= htmlspecialchars($pesan); ?>
    </div>

<?php } ?>
