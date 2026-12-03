<?php
$sub = isset($_GET['sub']) ? strtolower($_GET['sub']) : '';

$daftarLaporan = [
    'buku_besar' => [
        'judul' => 'Buku Besar',
        'deskripsi' => 'Pencatatan seluruh transaksi berdasarkan masing-masing akun.',
        'icon' => '📚'
    ],
    'neraca_saldo' => [
        'judul' => 'Neraca Saldo',
        'deskripsi' => 'Menampilkan saldo akhir setiap akun pada periode tertentu.',
        'icon' => '📊'
    ],
    'kas' => [
        'judul' => 'Laporan Kas',
        'deskripsi' => 'Menampilkan seluruh transaksi yang memengaruhi akun kas.',
        'icon' => '💰'
    ],
    'laba_rugi' => [
        'judul' => 'Laporan Laba Rugi',
        'deskripsi' => 'Menampilkan pendapatan dikurangi seluruh beban.',
        'icon' => '📈'
    ],
    'perubahan_modal' => [
        'judul' => 'Laporan Perubahan Modal',
        'deskripsi' => 'Menampilkan perubahan modal berdasarkan transaksi dan hasil usaha.',
        'icon' => '🏛️'
    ]
];
?>

<div class="laporan-page">

    <?php if ($sub == '' || !isset($daftarLaporan[$sub])): ?>

        <div class="laporan-heading">
            <span class="laporan-label">FINANCIAL REPORT</span>
            <h2>Laporan Keuangan</h2>
            <p>
                Kelola dan pantau laporan keuangan CAMPORA
                melalui berbagai laporan akuntansi.
            </p>
        </div>

        <div class="laporan-grid">

            <?php foreach ($daftarLaporan as $key => $laporan): ?>

                <a href="index.php?page=laporan&sub=<?= $key ?>"
                   class="laporan-card">

                    <div class="laporan-icon">
                        <?= $laporan['icon'] ?>
                    </div>

                    <div class="laporan-card-content">
                        <h3><?= htmlspecialchars($laporan['judul']) ?></h3>

                        <p>
                            <?= htmlspecialchars($laporan['deskripsi']) ?>
                        </p>

                        <span class="laporan-link">
                            Lihat Laporan →
                        </span>
                    </div>

                </a>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="laporan-detail-heading">

            <a href="index.php?page=laporan" class="laporan-back">
                ← Kembali ke Laporan
            </a>

            <span class="laporan-label">FINANCIAL REPORT</span>

            <h2>
                <?= htmlspecialchars($daftarLaporan[$sub]['judul']) ?>
            </h2>

            <p>
                <?= htmlspecialchars($daftarLaporan[$sub]['deskripsi']) ?>
            </p>

        </div>

        <div class="laporan-detail-container">

            <?php
            switch ($sub) {

                case 'buku_besar':
                    echo '<h3>Buku Besar</h3>';
                    echo '<p>Bagian pencatatan transaksi dan saldo setiap akun akan ditampilkan di sini.</p>';
                    break;

                case 'neraca_saldo':
                    echo '<h3>Neraca Saldo</h3>';
                    echo '<p>Bagian daftar saldo debit dan kredit seluruh akun akan ditampilkan di sini.</p>';
                    break;

                case 'kas':
                    echo '<h3>Laporan Kas</h3>';
                    echo '<p>Bagian pencatatan transaksi akun kas akan ditampilkan di sini.</p>';
                    break;

                case 'laba_rugi':
                    echo '<h3>Laporan Laba Rugi</h3>';
                    echo '<p>Bagian perhitungan pendapatan dan beban akan ditampilkan di sini.</p>';
                    break;

                case 'perubahan_modal':
                    echo '<h3>Laporan Perubahan Modal</h3>';
                    echo '<p>Bagian perhitungan perubahan modal akan ditampilkan di sini.</p>';
                    break;
            }
            ?>

        </div>

    <?php endif; ?>

</div>
