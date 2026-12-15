<?php

return [
    /*
    | Wilayah bawaan untuk tampilan admin (mis. Tunjangan departemen).
    | 20003 = Uni Indonesia Kawasan Barat (WIUM).
    */
    'default_wilayah_id' => 20003,

    /*
    | Sistem pengganti untuk laporan keuangan. Dipakai di halaman pemberitahuan
    | saat akses keuangan sebuah Business Unit ditutup.
    */
    'portal' => [
        'name' => 'Portal Employee CIUM',
        'url' => 'https://portal.ciumcloud.org',
    ],

    /*
    | Kode singkat wilayah (mis. di Log aktivitas). Jika tidak diisi di sini,
    | kode dibentuk dari huruf depan nama Inggris wilayah:
    | Central Indonesia Union Mission -> CIUM, West Indonesia Union Mission -> WIUM.
    | Contoh mengganti: 9 => 'WKR',
    */
    'wilayah_codes' => [
    ],

    /*
    | Pengecualian Akses keuangan: pegawai dengan ACCNT_CODE di daftar ini tetap
    | bisa membuka keuangan personal dan travel walaupun Business Unit-nya
    | ditutup di Admin > Akses keuangan. Hapus kode untuk menutupnya lagi.
    */
    'finance_open_accounts' => [
        'ERMANKE01',    // Kevin Jeremy Manurip (CIUM), travel ETMANKE01
        // CIUM, dibuka 15 Des 2026
        'ERPRATA01',    // Windi Pratama
        'ERSUYAN01',    // Suyanto
        'ERSUWAJ01',    // Suwaji
        'ERSUPRI01',    // Supriyadi
        'ERSUNAD01',    // Sunaryo Ade
        'ERSETIA01',    // Setiadji
        'ERJAHAR01',    // Jahari
        'ERFADIL01',    // Fadila
        'ERARUFR01',    // Aruan Friska
        'ERSARAN01',    // Anita Meliana Saragih
        'ERAHMRI01',    // Ahmadi Riantoro
        'ERHOLID01',    // Holidi
        'ERMARYA01',    // Maryatno
        'ERCHRNI01',    // Nicolas Chrissutianto
    ],

    /*
    | Wilayah yang anggaran departemennya TIDAK ditampilkan di halaman
    | Keuangan/Tunjangan departemen (pilihan admin). Hapus ID dari daftar ini
    | untuk menampilkannya kembali.
    */
    'hidden_budget_wilayah_ids' => [
        2,      // Konfrens DKI Jakarta
        6,      // Konfrens Jawa Barat
        7,      // Daerah Jawa Kawasan Tengah
        8,      // Konfrens Jawa Kawasan Timur
        9,      // Wilayah Kalimantan Barat
        10,     // Daerah Kalimantan Kawasan Timur
        11,     // Daerah Nusa Tenggara
        // 10002 (Konfrens Jakarta-Banten) ditampilkan lagi per 1 Des 2026;
        // akses per departemen diatur di Admin > Akses keuangan.
    ],

    /*
    | Aplikasi Android.
    | Untuk merilis versi baru: ganti file di storage/app/android/SIPekan.apk
    | lalu ubah 'version' di bawah.
    */
    'android' => [
        'file' => 'android/SIPekan.apk',   // relatif terhadap storage/app
        'version' => '1.0.0',
        'min_android' => '6.0',
    ],
];
