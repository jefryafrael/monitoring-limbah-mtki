<?php
return [
    // ================= SMTP GMAIL =================
    'smtp_host'    => 'smtp.gmail.com',
    'smtp_port'    => 587,
    'smtp_secure' => 'tls',

    // ================= AKUN PENGIRIM =================
    // WAJIB pakai APP PASSWORD Gmail (bukan password login)
    'smtp_user' => 'monitoringlimbah2026@gmail.com',
    'smtp_pass' => 'mwzsahlkgfzcjzea',

    // ================= INFO EMAIL =================
    'from'      => 'monitoringlimbah2026@gmail.com',
    'from_name' => 'Sistem Monitoring Limbah',

      // ================= EMAIL TUJUAN =================
    // bisa lebih dari satu
    'to' => [
        'jefryafrael06@gmail.com',
        //'fahri.nugraha@samudera.id'
        //'ga@samudera.id',
        //'admin@samudera.id',
    ],

    // optional (CC)
    'cc' => [
         'jefriafrael@gmail.com',
         'yoseph.amor@samudera.id',
        //'audit@samudera.id',
    ],
    

    //fahri.nugraha@samudera.id
];