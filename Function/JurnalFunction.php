<?php

//jurnal cuman read
// Mengambil data jurnal umum
function getDataJurnal($conn) {

    $query = mysqli_query($conn, "
        SELECT
            j.ID_Jurnal,
            j.Tanggal_Jurnal,
            j.ID_Akun,
            a.Nama_Akun,
            j.Keterangan,
            j.Reff_Transaksi,
            j.Debit,
            j.Kredit
        FROM jurnal_umum j
        LEFT JOIN akun a
            ON j.ID_Akun = a.ID_Akun
        ORDER BY
            j.ID_Jurnal DESC
    ");

    return $query;
}

?>
