<?php
//inimah full CRUD
//create
// Menentukan pasangan akun transaksi
function tentukanAkunTransaksiLainnya($conn, $jenis, $metode) {

    if ($metode == 'kas') {
        $akunUang = '101';
    } elseif ($metode == 'bank') {
        $akunUang = '102';
    } else {
        throw new Exception("Metode pembayaran tidak valid.");
    }

    if ($jenis == 'peralatan') {
        $akunDebit = '104';
        $akunKredit = $akunUang;
        $namaTransaksi = 'Pembelian Peralatan';

    } elseif ($jenis == 'modal') {
        $akunDebit = $akunUang;
        $akunKredit = '301';
        $namaTransaksi = 'Setoran Modal';

    } elseif ($jenis == 'prive') {
        $akunDebit = '302';
        $akunKredit = $akunUang;
        $namaTransaksi = 'Pengambilan Prive';

    } elseif ($jenis == 'pendapatan') {
        $akunDebit = $akunUang;
        $akunKredit = '402';
        $namaTransaksi = 'Pendapatan Lain-lain';

    } else {
        throw new Exception("Jenis transaksi tidak valid.");
    }

    $akunDebit = mysqli_real_escape_string($conn, $akunDebit);
    $akunKredit = mysqli_real_escape_string($conn, $akunKredit);

    $query = mysqli_query($conn, "
        SELECT ID_Akun, Kode_Akun
        FROM akun
        WHERE Kode_Akun IN ('$akunDebit', '$akunKredit')
    ");

    if (!$query) {
        throw new Exception(mysqli_error($conn));
    }

    $daftarAkun = [];

    while ($akun = mysqli_fetch_assoc($query)) {
        $daftarAkun[$akun['Kode_Akun']] = $akun['ID_Akun'];
    }

    if (
        !isset($daftarAkun[$akunDebit]) ||
        !isset($daftarAkun[$akunKredit])
    ) {
        throw new Exception("Akun transaksi tidak ditemukan.");
    }

    return [
        'debit' => $daftarAkun[$akunDebit],
        'kredit' => $daftarAkun[$akunKredit],
        'nama' => $namaTransaksi
    ];
}


// Menyimpan pasangan jurnal
function simpanPasanganJurnalTL(
    $conn,
    $tanggal,
    $nominal,
    $keterangan,
    $reff,
    $idDebit,
    $idKredit
) {

    $queryDebit = mysqli_prepare($conn, "
        INSERT INTO jurnal_umum
        (
            ID_Akun,
            Tanggal_Jurnal,
            Debit,
            Kredit,
            Keterangan,
            Reff_Transaksi
        )
        VALUES (?, ?, ?, 0, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $queryDebit,
        "isdss",
        $idDebit,
        $tanggal,
        $nominal,
        $keterangan,
        $reff
    );

    if (!mysqli_stmt_execute($queryDebit)) {
        throw new Exception(mysqli_stmt_error($queryDebit));
    }

    $queryKredit = mysqli_prepare($conn, "
        INSERT INTO jurnal_umum
        (
            ID_Akun,
            Tanggal_Jurnal,
            Debit,
            Kredit,
            Keterangan,
            Reff_Transaksi
        )
        VALUES (?, ?, 0, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $queryKredit,
        "isdss",
        $idKredit,
        $tanggal,
        $nominal,
        $keterangan,
        $reff
    );

    if (!mysqli_stmt_execute($queryKredit)) {
        throw new Exception(mysqli_stmt_error($queryKredit));
    }
}


// READ Menampilkan seluruh transaksi lainnya
function getAllTransaksiLainnya($conn) {

    return mysqli_query($conn, "
        SELECT
            j.Reff_Transaksi,
            MIN(j.Tanggal_Jurnal) AS Tanggal,
            MAX(j.Keterangan) AS Keterangan,
            SUM(j.Debit) AS Nominal,
            MAX(
                CASE
                    WHEN a.Kode_Akun IN ('101', '102')
                    THEN a.Kode_Akun
                END
            ) AS Kode_Akun_Uang
        FROM jurnal_umum j
        JOIN akun a ON j.ID_Akun = a.ID_Akun
        WHERE
            j.Reff_Transaksi LIKE 'TL-%'
            OR j.Reff_Transaksi = 'MODAL-AWAL'
        GROUP BY j.Reff_Transaksi
        ORDER BY MIN(j.Tanggal_Jurnal) DESC
    ");
}

// ini misal mau ngedit, disini data lama di form dimunculkan
function getDetailTransaksiLainnya($conn, $reff) {
    $query = mysqli_prepare($conn, "
        SELECT
            j.Reff_Transaksi,
            MIN(j.Tanggal_Jurnal) AS Tanggal,
            MAX(j.Keterangan) AS Keterangan,
            SUM(j.Debit) AS Nominal,
            MAX(
                CASE
                    WHEN a.Kode_Akun IN ('101', '102')
                    THEN a.Kode_Akun
                END
            ) AS Kode_Akun_Uang
        FROM jurnal_umum j
        JOIN akun a ON j.ID_Akun = a.ID_Akun
        WHERE j.Reff_Transaksi = ?
        GROUP BY j.Reff_Transaksi
    ");

    mysqli_stmt_bind_param($query, "s", $reff);
    mysqli_stmt_execute($query);

    return mysqli_fetch_assoc(mysqli_stmt_get_result($query));
}


// CREATEE NAMBAH TRANSAKSI BARU
function simpanTransaksiLainnya($conn, $data) {

    try {

        $jenis = $data['jenis_transaksi'];
        $tanggal = $data['tanggal'];
        $nominal = (float) $data['nominal'];
        $metode = $data['metode'];
        $keterangan = trim($data['keterangan']);

        if ($nominal <= 0 || $tanggal == '' || $keterangan == '') {
            throw new Exception("Data transaksi belum lengkap.");
        }

        $akun = tentukanAkunTransaksiLainnya($conn, $jenis, $metode);

        $reff = $jenis == 'modal'
            ? 'MODAL-AWAL'
            : 'TL-' . date('YmdHis') . '-' . mt_rand(100, 999);

        $keteranganJurnal = $akun['nama'] . ' - ' . $keterangan;

        mysqli_begin_transaction($conn);

        if ($jenis == 'modal') {
            //Mengecek apakah modal awal udh prnah dicatat atau belum
            $cek = mysqli_query($conn, "
                SELECT COUNT(*) AS jumlah
                FROM jurnal_umum
                WHERE Reff_Transaksi = 'MODAL-AWAL'
            ");

            $hasil = mysqli_fetch_assoc($cek);

            if ($hasil['jumlah'] > 0) {
                throw new Exception("Modal awal CAMPORA sudah pernah dicatat.");
            }
        }

        //ini proses nyimpen ke jurnalnya
        simpanPasanganJurnalTL(
            $conn,
            $tanggal,
            $nominal,
            $keteranganJurnal,
            $reff,
            $akun['debit'],
            $akun['kredit']
        );

        mysqli_commit($conn);

        return "Transaksi berhasil disimpan.";

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        return "Transaksi gagal disimpan: " . $e->getMessage();
    }
}


// UPDATE DAN MEMPERBARUI JURNAL
function updateTransaksiLainnya($conn, $data) {

    try {

        $reff = $data['reff'];
        $jenis = $data['jenis_transaksi'];
        $tanggal = $data['tanggal'];
        $nominal = (float) $data['nominal'];
        $metode = $data['metode'];
        $keterangan = trim($data['keterangan']);

        if (
            $nominal <= 0 ||
            $tanggal == '' ||
            $keterangan == '' ||
            $reff == ''
        ) {
            throw new Exception("Data transaksi belum lengkap.");
        }

        if (
            $reff != 'MODAL-AWAL' &&
            strpos($reff, 'TL-') !== 0
        ) {
            throw new Exception("Referensi transaksi tidak valid.");
        }

        $akun = tentukanAkunTransaksiLainnya($conn, $jenis, $metode);

        mysqli_begin_transaction($conn);

        if ($jenis == 'modal' && $reff != 'MODAL-AWAL') {

            $cek = mysqli_query($conn, "
                SELECT COUNT(*) AS jumlah
                FROM jurnal_umum
                WHERE Reff_Transaksi = 'MODAL-AWAL'
            ");

            $hasil = mysqli_fetch_assoc($cek);

            if ($hasil['jumlah'] > 0) {
                throw new Exception("Modal awal CAMPORA sudah pernah dicatat.");
            }
        }

        $hapus = mysqli_prepare($conn, "
            DELETE FROM jurnal_umum
            WHERE Reff_Transaksi = ?
        ");

        mysqli_stmt_bind_param($hapus, "s", $reff);

        if (!mysqli_stmt_execute($hapus)) {
            throw new Exception(mysqli_stmt_error($hapus));
        }

        $keteranganJurnal = $akun['nama'] . ' - ' . $keterangan;

        simpanPasanganJurnalTL(
            $conn,
            $tanggal,
            $nominal,
            $keteranganJurnal,
            $reff,
            $akun['debit'],
            $akun['kredit']
        );

        mysqli_commit($conn);

        return "Transaksi berhasil diperbarui.";

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        return "Transaksi gagal diperbarui: " . $e->getMessage();
    }
}


// Menghapus transaksi beserta jurnalnya
function hapusTransaksiLainnya($conn, $reff) {

    if (
        $reff == '' ||
        (
            $reff != 'MODAL-AWAL' &&
            strpos($reff, 'TL-') !== 0
        )
    ) {
        return "Referensi transaksi tidak valid.";
    }

    mysqli_begin_transaction($conn);

    try {

        $query = mysqli_prepare($conn, "
            DELETE FROM jurnal_umum
            WHERE Reff_Transaksi = ?
        ");

        mysqli_stmt_bind_param($query, "s", $reff);

        if (!mysqli_stmt_execute($query)) {
            throw new Exception(mysqli_stmt_error($query));
        }

        if (mysqli_stmt_affected_rows($query) == 0) {
            throw new Exception("Transaksi tidak ditemukan.");
        }

        mysqli_commit($conn);

        return "Transaksi berhasil dihapus.";

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        return "Transaksi gagal dihapus: " . $e->getMessage();
    }
}

?>
