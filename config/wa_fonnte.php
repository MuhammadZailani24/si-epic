<?php
// config/wa_fonnte.php

/**
 * Mengirim notifikasi WhatsApp khusus ke Grup Petugas melalui API Fonnte
 * Dilengkapi fitur Anti-Spam (Fonnte delay + proteksi duplikat 15 detik)
 */
function kirimNotifWAGrup($pesan) {
    $token      = "hYJytUKE8ixvymnDzm9A";
    $id_grup_wa = "120363431240768532@g.us";

    if (empty($token) || empty($id_grup_wa) || strpos($id_grup_wa, 'XXXX') !== false) {
        return false;
    }

    // 1. Anti-Spam Server-Side: Cegah pesan identik terkirim ganda dalam 15 detik
    $lock_dir  = sys_get_temp_dir();
    $lock_file = $lock_dir . DIRECTORY_SEPARATOR . 'fonnte_lock_' . md5($id_grup_wa . '|' . trim($pesan));
    if (file_exists($lock_file) && (time() - filemtime($lock_file)) < 15) {
        return false;
    }
    @file_put_contents($lock_file, time());

    // 2. Kirim ke API Fonnte dengan parameter anti-spam (delay)
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_POSTFIELDS     => [
            'target'      => $id_grup_wa,
            'message'     => $pesan,
            'delay'       => '3-6', // Jeda acak anti-spam bawaan Fonnte (3 sampai 6 detik)
            'countryCode' => '62',
        ],
        CURLOPT_HTTPHEADER     => [
            "Authorization: $token"
        ],
    ]);

    $response = curl_exec($curl);
    $err      = curl_error($curl);
    curl_close($curl);

    return empty($err) ? $response : false;
}