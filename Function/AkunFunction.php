<?php

//CUMAN READ FUNGSINYA
// Mengambil seluruh data akun beserta total debit dan kredit
function getDataAkun($conn) {

    $query = mysqli_query($conn, "
        SELECT                                             
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun,

            COALESCE(SUM(j.Debit), 0) AS Debit,
            COALESCE(SUM(j.Kredit), 0) AS Kredit
        FROM akun a
        LEFT JOIN jurnal_umum j   
            ON a.ID_Akun = j.ID_Akun

        GROUP BY
            a.ID_Akun,
            a.Kode_Akun,
            a.Nama_Akun

        ORDER BY a.Kode_Akun ASC
    ");

    return $query;
}

?>
