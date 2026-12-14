<?php
//ini karna semua hasil pengolahan jadi dungsinya read aja
// FUNGSI BUKU BESAR
function getDataBukuBesar($conn) {

    $query = mysqli_query($conn, "
        SELECT
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun,
            a.Saldo_Normal,
            j.Tanggal_Jurnal,
            j.Keterangan,
            j.Reff_Transaksi,
            j.Debit,
            j.Kredit,
            j.ID_Jurnal
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
        ORDER BY a.Kode_Akun, j.Tanggal_Jurnal, j.ID_Jurnal
    ");

    if (!$query) {
        die('Gagal mengambil data Buku Besar: ' . mysqli_error($conn));
    }

    $dataBukuBesar = [];

    //mengambil data satu satu
    while ($data = mysqli_fetch_assoc($query)) {

        //mengambil id akun
        $id = $data['ID_Akun'];

        //ngecek udh punya penyimpanan belum si akunnya
        if (!isset($dataBukuBesar[$id])) {
            $dataBukuBesar[$id] = [
                'kode' => $data['Kode_Akun'],
                'nama' => $data['Nama_Akun'],
                'transaksi' => []
            ];
        }

        // Kalau ID_Jurnal tidak NULL (berarti ada transaksi), data transaksinya dimasukkan ke array diatas
        if ($data['ID_Jurnal'] !== null) {

            $dataBukuBesar[$id]['transaksi'][] = [
                'tanggal' => $data['Tanggal_Jurnal'],
                'keterangan' => $data['Keterangan'],
                'referensi' => $data['Reff_Transaksi'],
                'debit' => (float) $data['Debit'],
                'kredit' => (float) $data['Kredit'],
                'saldo_normal' => $data['Saldo_Normal']
            ];
        }
    }

    return $dataBukuBesar;
}

//neraca
function getDataNeraca($conn) {

    $query = mysqli_query($conn, "
        SELECT
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun,
            a.Saldo_Normal,
            COALESCE(SUM(j.Debit), 0) AS Total_Debit,
            COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
        WHERE a.Kode_Akun LIKE '1%'
           OR a.Kode_Akun LIKE '2%'
           OR a.Kode_Akun LIKE '3%'
        GROUP BY a.ID_Akun, a.Kode_Akun, a.Nama_Akun, a.Saldo_Normal
        ORDER BY a.Kode_Akun
    ");

    //nge cek query berhasil atau ngga
    if (!$query) {
        die('Gagal mengambil data Neraca: ' . mysqli_error($conn));
    }

    $dataAset = [];
    $dataUtang = [];
    $dataModal = [];

    $totalAset = 0;
    $totalUtang = 0;
    $totalModalAkun = 0;

    //php nya ngambil query 1 per 1
    while ($akun = mysqli_fetch_assoc($query)) {

        if ($akun['Saldo_Normal'] == 'Debit') {
            $saldo = $akun['Total_Debit'] - $akun['Total_Kredit'];
        } else {
            $saldo = $akun['Total_Kredit'] - $akun['Total_Debit'];
        }

        $kode = substr($akun['Kode_Akun'], 0, 1);

        if ($kode == '1') {

            $dataAset[] = [
                'nama' => $akun['Nama_Akun'],
                'saldo' => $saldo
            ];

            $totalAset += $saldo;

        } elseif ($kode == '2') {

            $dataUtang[] = [
                'nama' => $akun['Nama_Akun'],
                'saldo' => $saldo
            ];

            $totalUtang += $saldo;

        } elseif ($kode == '3') {

            $dataModal[] = [
                'kode' => $akun['Kode_Akun'],
                'nama' => $akun['Nama_Akun'],
                'saldo' => $saldo
            ];

            if ($akun['Kode_Akun'] == '302') {
                $totalModalAkun -= $saldo;
            } else {
                $totalModalAkun += $saldo;
            }
        }
    }

    $queryLaba = mysqli_query($conn, "
        SELECT
            a.Kode_Akun,
            a.Saldo_Normal,
            COALESCE(SUM(j.Debit), 0) AS Total_Debit,
            COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
        WHERE a.Kode_Akun LIKE '4%'
           OR a.Kode_Akun LIKE '5%'
        GROUP BY a.ID_Akun, a.Kode_Akun, a.Saldo_Normal
    ");

    if (!$queryLaba) {
        die('Gagal mengambil data laba neraca: ' . mysqli_error($conn));
    }

    $pendapatan = 0;
    $hpp = 0;
    $beban = 0;

    while ($akun = mysqli_fetch_assoc($queryLaba)) {

        if ($akun['Kode_Akun'] == '501') {
            $hpp += $akun['Total_Debit'] - $akun['Total_Kredit'];

        } elseif ($akun['Saldo_Normal'] == 'Kredit') {
            $pendapatan += $akun['Total_Kredit'] - $akun['Total_Debit'];

        } else {
            $beban += $akun['Total_Debit'] - $akun['Total_Kredit'];
        }
    }

    $labaBersih = $pendapatan - $hpp - $beban;
    $totalModal = $totalModalAkun + $labaBersih;
    $totalPasiva = $totalUtang + $totalModal;

    return [
        'aset' => $dataAset,
        'utang' => $dataUtang,
        'modal' => $dataModal,
        'total_aset' => $totalAset,
        'total_utang' => $totalUtang,
        'total_modal' => $totalModal,
        'laba_bersih' => $labaBersih,
        'total_pasiva' => $totalPasiva
    ];
}

// FUNGSI LAPORAN ARUS KAS
function getDataArusKas($conn) {

    $query = mysqli_query($conn, "
        SELECT
            j.ID_Jurnal,
            j.Tanggal_Jurnal,
            j.Debit,
            j.Kredit,
            j.Reff_Transaksi,
            j.ID_Penerimaan,
            j.ID_Pembayaran,
            a.Kode_Akun,
            a.Nama_Akun,
            p.ID_Pembelian,
            p.ID_Beban,

            EXISTS (
                SELECT 1
                FROM jurnal_umum j2
                JOIN akun a2 ON j2.ID_Akun = a2.ID_Akun
                WHERE j2.Reff_Transaksi = j.Reff_Transaksi
                  AND a2.Kode_Akun = '104'
            ) AS Ada_Investasi,

            EXISTS (
                SELECT 1
                FROM jurnal_umum j2
                JOIN akun a2 ON j2.ID_Akun = a2.ID_Akun
                WHERE j2.Reff_Transaksi = j.Reff_Transaksi
                  AND a2.Kode_Akun IN ('301', '302')
            ) AS Ada_Pendanaan

        FROM jurnal_umum j
        JOIN akun a ON j.ID_Akun = a.ID_Akun
        LEFT JOIN pembayaran p ON j.ID_Pembayaran = p.ID_Pembayaran
        WHERE a.Kode_Akun IN ('101', '102')
        ORDER BY j.Tanggal_Jurnal ASC, j.ID_Jurnal ASC
    ");

    if (!$query) {
        die('Gagal mengambil data Arus Kas: ' . mysqli_error($conn));
    }

    $operasionalMasuk = 0;
    $operasionalKeluar = 0;
    $investasiMasuk = 0;
    $investasiKeluar = 0;
    $pendanaanMasuk = 0;
    $pendanaanKeluar = 0;

    $saldoKas = [
        '101' => 0,
        '102' => 0
    ];

    $dataArusKas = [];

    while ($data = mysqli_fetch_assoc($query)) {

        $kode = $data['Kode_Akun'];

        $saldoKas[$kode] += $data['Debit'] - $data['Kredit'];

        $masuk = (float) $data['Debit'];
        $keluar = (float) $data['Kredit'];

        if ($data['Reff_Transaksi'] == 'MODAL-AWAL' || $data['Ada_Pendanaan']) {

            $aktivitas = 'Pendanaan';
            $pendanaanMasuk += $masuk;
            $pendanaanKeluar += $keluar;

        } elseif ($data['Ada_Investasi']) {

            $aktivitas = 'Investasi';
            $investasiMasuk += $masuk;
            $investasiKeluar += $keluar;

        } else {

            $aktivitas = 'Operasional';
            $operasionalMasuk += $masuk;
            $operasionalKeluar += $keluar;
        }

        $dataArusKas[] = [
            'tanggal' => $data['Tanggal_Jurnal'],
            'akun' => $data['Nama_Akun'],
            'referensi' => $data['Reff_Transaksi'],
            'aktivitas' => $aktivitas,
            'masuk' => $masuk,
            'keluar' => $keluar
        ];
    }

    $totalMasuk = $operasionalMasuk + $investasiMasuk + $pendanaanMasuk;
    $totalKeluar = $operasionalKeluar + $investasiKeluar + $pendanaanKeluar;

    $arusKasOperasional = $operasionalMasuk - $operasionalKeluar;
    $arusKasInvestasi = $investasiMasuk - $investasiKeluar;
    $arusKasPendanaan = $pendanaanMasuk - $pendanaanKeluar;

    $kenaikanKas = $arusKasOperasional + $arusKasInvestasi + $arusKasPendanaan;

    $saldoAkhir = $saldoKas['101'] + $saldoKas['102'];
    $saldoAwal = $saldoAkhir - $kenaikanKas;

    return [
        'operasional_masuk' => $operasionalMasuk,
        'operasional_keluar' => $operasionalKeluar,
        'investasi_masuk' => $investasiMasuk,
        'investasi_keluar' => $investasiKeluar,
        'pendanaan_masuk' => $pendanaanMasuk,
        'pendanaan_keluar' => $pendanaanKeluar,
        'arus_kas_operasional' => $arusKasOperasional,
        'arus_kas_investasi' => $arusKasInvestasi,
        'arus_kas_pendanaan' => $arusKasPendanaan,
        'total_masuk' => $totalMasuk,
        'total_keluar' => $totalKeluar,
        'kenaikan_kas' => $kenaikanKas,
        'saldo_awal' => $saldoAwal,
        'saldo_akhir' => $saldoAkhir,
        'rincian' => $dataArusKas
    ];
}

// FUNGSI LAPORAN LABA RUGI
function getDataLabaRugi($conn) {

    $query = mysqli_query($conn, "
        SELECT
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun,
            a.Saldo_Normal,
            COALESCE(SUM(j.Debit), 0) AS Total_Debit,
            COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
        WHERE a.Jenis_Laporan = 'Laba Rugi'
        GROUP BY a.ID_Akun, a.Kode_Akun, a.Nama_Akun, a.Saldo_Normal
        ORDER BY a.Kode_Akun
    ");

    if (!$query) {
        die('Gagal mengambil data Laba Rugi: ' . mysqli_error($conn));
    }

    $totalPendapatan = 0;
    $totalHPP = 0;
    $totalBeban = 0;

    $dataPendapatan = [];
    $dataBeban = [];

    while ($akun = mysqli_fetch_assoc($query)) {

        if ($akun['Kode_Akun'] == '501') {

            $totalHPP += $akun['Total_Debit'] - $akun['Total_Kredit'];

        } elseif ($akun['Saldo_Normal'] == 'Kredit') {

            $saldo = $akun['Total_Kredit'] - $akun['Total_Debit'];
            $totalPendapatan += $saldo;

            $dataPendapatan[] = [
                'nama' => $akun['Nama_Akun'],
                'saldo' => $saldo
            ];

        } else {

            $saldo = $akun['Total_Debit'] - $akun['Total_Kredit'];
            $totalBeban += $saldo;

            $dataBeban[] = [
                'nama' => $akun['Nama_Akun'],
                'saldo' => $saldo
            ];
        }
    }

    $labaKotor = $totalPendapatan - $totalHPP;
    $labaBersih = $labaKotor - $totalBeban;

    return [
        'pendapatan' => $dataPendapatan,
        'beban' => $dataBeban,
        'total_pendapatan' => $totalPendapatan,
        'total_hpp' => $totalHPP,
        'total_beban' => $totalBeban,
        'laba_kotor' => $labaKotor,
        'laba_bersih' => $labaBersih
    ];
}

// FUNGSI LAPORAN PERUBAHAN MODAL
function getDataPerubahanModal($conn) {

    $query = mysqli_query($conn, "
        SELECT
            a.Kode_Akun,
            a.Nama_Akun,
            a.Saldo_Normal,
            COALESCE(SUM(j.Debit), 0) AS Total_Debit,
            COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
        WHERE a.Kode_Akun LIKE '3%'
           OR a.Kode_Akun LIKE '4%'
           OR a.Kode_Akun LIKE '5%'
        GROUP BY
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun,
            a.Saldo_Normal
        ORDER BY a.Kode_Akun
    ");

    if (!$query) {
        die('Gagal mengambil data Perubahan Modal: ' . mysqli_error($conn));
    }

    $modalAwal = 0;
    $prive = 0;
    $pendapatan = 0;
    $hpp = 0;
    $beban = 0;

    while ($akun = mysqli_fetch_assoc($query)) {

        $kode = $akun['Kode_Akun'];
        $debit = (float) $akun['Total_Debit'];
        $kredit = (float) $akun['Total_Kredit'];

        if ($kode == '301') {

            $modalAwal = $kredit - $debit;

        } elseif ($kode == '302') {

            $prive = $debit - $kredit;

        } elseif (substr($kode, 0, 1) == '4') {

            $pendapatan += $kredit - $debit;

        } elseif ($kode == '501') {

            $hpp += $debit - $kredit;

        } elseif (substr($kode, 0, 1) == '5') {

            $beban += $debit - $kredit;
        }
    }

    $labaBersih = $pendapatan - $hpp - $beban;
    $modalAkhir = $modalAwal + $labaBersih - $prive;

    return [
        'modal_awal' => $modalAwal,
        'laba_bersih' => $labaBersih,
        'prive' => $prive,
        'modal_akhir' => $modalAkhir
    ];
}
