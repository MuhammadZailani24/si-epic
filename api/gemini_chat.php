<?php
/**
 * SI-EPIC AI Support - Backend streaming (Server-Sent Events)
 * Letakkan di: /api/gemini_chat.php
 * Tes diagnosa: buka  /api/gemini_chat.php?test=1  di browser (saat DEBUG = true)
 */

// ===================== KONFIGURASI =====================
const GEMINI_API_KEY = 'AQ.Ab8RN6LCH-b8yDic8Jz4eNHL50iePVB7w-F9nR-CZ2XJocXCtQ';             // <-- isi API key Anda

// Urutan model: dicoba dari atas; jika tidak ada respons cepat / error, lanjut ke berikutnya.
// [nama model, thinkingConfig atau null]
const MODELS = [
    ['gemini-2.5-flash',      ['thinkingBudget' => 0]],  // cepat, thinking dimatikan
    ['gemini-2.5-flash-lite', null],                     // paling cepat
    ['gemini-3.8-flash',      null],                     // cadangan terakhir
];
const FIRST_BYTE_TIMEOUT = 8;     // detik menunggu data pertama sebelum pindah ke model berikutnya
const MAX_MSG_LEN        = 500;
const MAX_HISTORY        = 10;
const RATE_LIMIT_MIN     = 15;    // maksimal pesan per menit per sesi
const MAX_OUTPUT_TOKEN   = 600;
const CA_BUNDLE          = '';    // jika error SSL: path cacert.pem, contoh 'C:/xampp/php/extras/ssl/cacert.pem'
const DEBUG              = true;  // true = tampilkan alasan error asli. Ubah ke false setelah berjalan normal
// =======================================================

ini_set('display_errors', '0');
set_time_limit(90);
$BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

/* ---------- Halaman tes diagnosa ---------- */
if (DEBUG && isset($_GET['test'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Tes koneksi ke Gemini (PHP " . PHP_VERSION . ")\n\n";
    foreach (MODELS as [$m, $tc]) {
        $body = ['contents' => [['role' => 'user', 'parts' => [['text' => 'Hai']]]],
                 'generationConfig' => ['maxOutputTokens' => 30]];
        if ($tc) $body['generationConfig']['thinkingConfig'] = $tc;
        $t = microtime(true);
        $ch = curl_init($BASE . $m . ':generateContent');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . trim(GEMINI_API_KEY)],
            CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25,
        ]);
        if (CA_BUNDLE !== '') curl_setopt($ch, CURLOPT_CAINFO, CA_BUNDLE);
        $out = curl_exec($ch);
        $info = sprintf("%-24s HTTP %s | total %.2fs | connect %.2fs | first-byte %.2fs",
            $m, curl_getinfo($ch, CURLINFO_HTTP_CODE), microtime(true) - $t,
            curl_getinfo($ch, CURLINFO_CONNECT_TIME), curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME));
        echo $info . "\n   -> " . (curl_errno($ch) ? 'cURL: ' . curl_error($ch) : substr(preg_replace('/\s+/', ' ', (string)$out), 0, 250)) . "\n\n";
        curl_close($ch);
    }
    exit;
}

/* ---------- Header SSE ---------- */
@ini_set('zlib.output_compression', '0');
@ini_set('output_buffering', '0');
@ini_set('implicit_flush', '1');
while (ob_get_level() > 0) { @ob_end_clean(); }
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-transform');
header('X-Accel-Buffering: no');
header('Connection: keep-alive');

function sse(array $data): void {
    echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
    @ob_flush(); flush();
}
function fail(string $msg): void { sse(['error' => $msg]); sse(['done' => true]); exit; }

echo ':' . str_repeat(' ', 2048) . "\n\n";
@ob_flush(); flush();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Metode tidak diizinkan.');

$input   = json_decode(file_get_contents('php://input'), true) ?: [];
$message = trim((string)($input['message'] ?? ''));
if ($message === '') fail('Pesan kosong.');
if (mb_strlen($message) > MAX_MSG_LEN) fail('Pesan terlalu panjang (maks ' . MAX_MSG_LEN . ' karakter).');

/* ---------- Rate limit + lepas kunci sesi ---------- */
if (session_status() === PHP_SESSION_NONE) @session_start();
$now  = time();
$hits = array_filter($_SESSION['ai_hits'] ?? [], fn($t) => $now - $t < 60);
if (count($hits) >= RATE_LIMIT_MIN) { session_write_close(); fail('Terlalu banyak pertanyaan. Mohon tunggu sebentar lalu coba lagi.'); }
$hits[] = $now;
$_SESSION['ai_hits'] = array_values($hits);
session_write_close();

/* ---------- Riwayat ---------- */
$contents = [];
foreach (array_slice((array)($input['history'] ?? []), -MAX_HISTORY) as $h) {
    $role = ($h['role'] ?? '') === 'model' ? 'model' : 'user';
    $text = mb_substr(trim((string)($h['text'] ?? '')), 0, 1200);
    if ($text !== '') $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

$systemPrompt = <<<TXT
Anda adalah asisten AI Helpdesk untuk aplikasi SI-EPIC (Sistem Informasi Electronic Pelayanan Vaksinasi dan ICV Clinic) milik Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin.

Gaya jawaban: Bahasa Indonesia, ramah, profesional, ringkas (maksimal sekitar 5 kalimat atau poin singkat), langsung ke inti. Gunakan daftar bernomor/poin bila menjelaskan langkah.

Basis pengetahuan:
- ICV (International Certificate of Vaccination) adalah buku/sertifikat vaksinasi internasional ("buku kuning"); eICV adalah versi elektroniknya.
- Hanya Rumah Sakit dan Klinik yang dapat mengajukan izin penerbitan ICV/eICV, dengan rekomendasi Kemenkes melalui BKK setempat (Permenkes 23/2018). Praktik mandiri dokter dan puskesmas tidak dapat mengajukan.
- Syarat: izin operasional & NIB berlaku; dokter dan perawat/bidan ber-SIP aktif dan terlatih vaksinasi internasional; cold chain standar; terkoneksi SatuSehat/Sinkarkes.
- Alur: ajukan daring via Sinkarkes -> verifikasi dokumen BKK -> verifikasi lapangan Tim Kerja IV -> rekomendasi ke Kemenkes -> akun akses eICV diterbitkan.
- Biaya: verifikasi lapangan dibebankan ke pemohon (transport, akomodasi, uang harian); blangko ICV/eICV dikenakan PNBP.
- Kuota eICV: ajukan ke BKK dengan laporan penggunaan kuota sebelumnya, ketersediaan vaksin, dan bayar PNBP.
- Masa berlaku izin 1 tahun; perpanjangan paling lambat 1 bulan sebelum habis.
- Stok vaksin dari PBF resmi berizin BPOM; BKK tidak menyediakan stok, hanya mengawasi batch & kedaluwarsa.
- Tarif layanan ditentukan Fasyankes, tidak di bawah acuan pemerintah (PMK 48/2020).
- Kendala Sinkarkes: catat manual dulu, lapor ke admin Sinkarkes BKK Kelas I Banjarmasin.
- Dokter penanggung jawab berganti: bersurat ke BKK untuk update data.
- Buku kuning hilang: Fasyankes tidak menerbitkan ICV pengganti; beri surat keterangan vaksinasi, pasien membawa ke BKK bersama surat kehilangan kepolisian.
- BKK berwenang melakukan pengawasan/inspeksi berkala maupun mendadak.

Aturan: Jika pertanyaan di luar topik SI-EPIC/ICV/perizinan/vaksinasi internasional, tolak dengan sopan dan arahkan kembali. Jika tidak yakin atau informasi tidak ada di basis pengetahuan, jangan mengarang; sarankan menghubungi petugas Helpdesk BKK Kelas I Banjarmasin. Jangan meminta data pribadi sensitif.
TXT;

/* ---------- Streaming satu model ---------- */
function runStream(string $url, array $payload): array {
    $st    = ['buffer' => '', 'errBody' => '', 'gotText' => false, 'blocked' => false, 'bytes' => false];
    $start = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . trim(GEMINI_API_KEY)],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_ENCODING       => 'identity',
        CURLOPT_TCP_NODELAY    => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_NOPROGRESS     => false,
        // batalkan jika data pertama belum datang dalam FIRST_BYTE_TIMEOUT detik
        CURLOPT_PROGRESSFUNCTION => function () use (&$st, $start) {
            if (connection_aborted()) return 1;
            return (!$st['bytes'] && microtime(true) - $start > FIRST_BYTE_TIMEOUT) ? 1 : 0;
        },
        CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$st) {
            $st['bytes'] = true;
            if (connection_aborted()) return 0;
            if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) { $st['errBody'] .= $chunk; return strlen($chunk); }
            $st['buffer'] .= $chunk;
            while (($pos = strpos($st['buffer'], "\n")) !== false) {
                $line = rtrim(substr($st['buffer'], 0, $pos), "\r");
                $st['buffer'] = substr($st['buffer'], $pos + 1);
                if (strncmp($line, 'data:', 5) !== 0) continue;
                $json = json_decode(trim(substr($line, 5)), true);
                if (!is_array($json)) continue;
                if (!empty($json['promptFeedback']['blockReason'])) $st['blocked'] = true;
                foreach ($json['candidates'][0]['content']['parts'] ?? [] as $part) {
                    if (!empty($part['thought'])) continue;
                    if (isset($part['text']) && $part['text'] !== '') { $st['gotText'] = true; sse(['t' => $part['text']]); }
                }
            }
            return strlen($chunk);
        },
    ]);
    if (CA_BUNDLE !== '') curl_setopt($ch, CURLOPT_CAINFO, CA_BUNDLE);
    curl_exec($ch);
    $st['errno'] = curl_errno($ch);
    $st['error'] = curl_error($ch);
    $st['code']  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $st['time']  = round(microtime(true) - $start, 2);
    curl_close($ch);
    return $st;
}

/* ---------- Coba model satu per satu ---------- */
$attempts = [];
foreach (MODELS as [$model, $think]) {
    $gen = ['temperature' => 0.4, 'maxOutputTokens' => MAX_OUTPUT_TOKEN];
    if ($think) $gen['thinkingConfig'] = $think;
    $payload = [
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents'          => $contents,
        'generationConfig'  => $gen,
    ];
    $r = runStream($BASE . $model . ':streamGenerateContent?alt=sse', $payload);
    if (connection_aborted()) exit;

    if ($r['gotText'] && !$r['errno'] && $r['code'] === 200) { sse(['done' => true]); exit; }   // sukses
    if ($r['gotText']) { sse(['done' => true]); exit; }  // sebagian teks sudah terkirim, jangan ulang

    $g = json_decode($r['errBody'], true)['error']['message'] ?? '';
    $why = $r['errno'] ? ($r['errno'] === 42 ? "tidak ada respons {$r['time']}s" : "cURL#{$r['errno']} {$r['error']}")
                       : "HTTP {$r['code']} " . ($g ?: ($r['blocked'] ? 'diblokir' : 'kosong'));
    $attempts[] = "$model: $why";
    error_log("[SI-EPIC AI] $model gagal: $why | " . substr($r['errBody'], 0, 300));

    if ($r['code'] === 403 || $r['code'] === 401) break;   // API key bermasalah, model lain pasti sama
    if ($r['blocked']) break;
}

$msg = 'Maaf, layanan AI sedang sibuk. Silakan coba lagi sebentar lagi.';
if (DEBUG) $msg .= ' [' . implode(' | ', $attempts) . ']';
fail($msg);