
<?php

function simpanModalAwal($conn, $tanggal, $jumlah) {
    mysqli_begin_transaction($conn);

    try {
        if ($jumlah <= 0) {
            throw new Exception("Jumlah modal harus lebih dari 0.");
        }

        // Cegah modal awal dicatat dua kali
        $cek = mysqli_query($conn, "
            SELECT ID_Jurnal
            FROM jurnal_umum
            WHERE Reff_Transaksi = 'MODAL-AWAL'
            LIMIT 1
        ");

        if (mysqli_num_rows($cek) > 0) {
            throw new Exception("Modal awal sudah pernah dicatat.");
        }

        // Ambil ID akun Bank dan Modal Pemilik
        $bank = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT ID_Akun FROM akun WHERE Kode_Akun = '102'
        "));

        $modal = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT ID_Akun FROM akun WHERE Kode_Akun = '301'
        "));

        if (!$bank || !$modal) {
            throw new Exception("Akun Bank atau Modal Pemilik tidak ditemukan.");
        }

        // Debit Bank
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (ID_Akun, ID_Pembayaran, ID_Penerimaan, Tanggal_Jurnal,
             Debit, Kredit, Keterangan, Reff_Transaksi)
            VALUES (?, NULL, NULL, ?, ?, 0, 'Setoran Modal Awal Pemilik', 'MODAL-AWAL')
        ");

        mysqli_stmt_bind_param($stmt, "isd", $bank['ID_Akun'], $tanggal, $jumlah);
        mysqli_stmt_execute($stmt);

        // Kredit Modal Pemilik
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (ID_Akun, ID_Pembayaran, ID_Penerimaan, Tanggal_Jurnal,
             Debit, Kredit, Keterangan, Reff_Transaksi)
            VALUES (?, NULL, NULL, ?, 0, ?, 'Setoran Modal Awal Pemilik', 'MODAL-AWAL')
        ");

        mysqli_stmt_bind_param($stmt, "isd", $modal['ID_Akun'], $tanggal, $jumlah);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        return true;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}
