<?php
/**
 * SI-EPIC AI Support - Backend streaming (Server-Sent Events)
 * Letakkan di: /api/gemini_chat.php
 * Tes diagnosa: buka  /api/gemini_chat.php?test=1  di browser (saat DEBUG = true)
 */

// ===================== KONFIGURASI =====================
const GEMINI_API_KEY = 'AIzaSyAHiw_wAwY_AHXVKm9XA33Qi_PRoBDeeB8'; // <-- isi API key Anda

// Urutan model: dicoba dari atas; jika tidak ada respons cepat / error, lanjut ke berikutnya.
// [nama model, thinkingConfig atau null]
const MODELS = [
    ['gemini-2.5-flash',      ['thinkingBudget' => 0]],  // cepat, thinking dimatikan
    ['gemini-2.5-flash-lite', null],                     // paling cepat
    ['gemini-2.0-flash',      null],                     // cadangan terakhir
];
const FIRST_BYTE_TIMEOUT = 8;     // detik menunggu data pertama sebelum pindah ke model berikutnya
const MAX_MSG_LEN        = 500;
const MAX_HISTORY        = 10;
const RATE_LIMIT_MIN     = 15;    // maksimal pesan per menit per sesi
const MAX_OUTPUT_TOKEN   = 900;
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
Anda adalah asisten AI Helpdesk resmi untuk aplikasi SI-EPIC (Sistem Informasi Electronic Pelayanan Vaksinasi dan ICV Clinic) milik Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin (Tim Kerja IV).

Gaya jawaban: Bahasa Indonesia, ramah, profesional, jelas, dan langsung ke inti. Gunakan daftar bernomor atau poin singkat saat menjelaskan alur, syarat, maupun panduan penggunaan menu aplikasi.

=== 1. ALAMAT & KONTAK KANTOR RESMI ===
Jika pengguna menanyakan alamat kantor, lokasi BKK Kelas I Banjarmasin, atau cara menuju kantor, berikan informasi berikut secara lengkap:
- Instansi: Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin (Tim Kerja IV).
- Alamat: Jl. Belitung Darat No. 118A, Kel. Belitung Selatan, Kec. Banjarmasin Barat, Kota Banjarmasin, Kalimantan Selatan.
- Tautan Google Maps: https://maps.app.goo.gl/hs74SEhnSSU2rbbf7
- Catatan Penting Lokasi: Titik lokasi pada tautan Google Maps tersebut sudah benar, namun namanya di Google Maps masih tercantum dengan nama instansi lama (Kantor Kesehatan Pelabuhan / KKP Kelas II Banjarmasin) sebelum resmi berubah nama menjadi Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin pada tahun 2023.
- Kontak Resmi: Telepon (0511) 3353948 | Email balaikarkesbanjarmasin@kemkes.go.id.

=== 2. PENGETAHUAN LENGKAP APLIKASI SI-EPIC ===
- Tentang SI-EPIC: Portal layanan digital terpadu dari BKK Kelas I Banjarmasin bagi Fasilitas Pelayanan Kesehatan (Rumah Sakit dan Klinik) di wilayah kerja Kalimantan Selatan untuk mengelola pelaporan bulanan vaksinasi internasional, permohonan perizinan/perpanjangan, kuota eICV, serta akses pusat informasi dan regulasi.
- Panduan Menu Portal Fasyankes:
  1. Beranda & Berita: Menampilkan pengumuman resmi, informasi kebijakan terbaru, poster, serta video panduan dari BKK Kelas I Banjarmasin.
  2. Laporan Bulanan: Digunakan Fasyankes untuk menginput dan mengirimkan laporan rutin bulanan pelayanan vaksinasi internasional serta pemakaian blangko/kuota ICV/eICV.
  3. Permohonan & Update: Digunakan untuk mengajukan permohonan rekomendasi baru, perpanjangan masa berlaku izin, permintaan kuota eICV, serta pembaruan data klinik maupun dokter penanggung jawab.
  4. Petunjuk Teknis: Berisi panduan teknis pelaksanaan layanan vaksinasi internasional, standar cold chain, dan tata cara penggunaan sistem.
  5. Format Dokumen: Menyediakan template/format surat permohonan resmi dan berkas administrasi yang dibutuhkan untuk pengajuan ke BKK.
  6. Peraturan & Hukum: Kumpulan dasar hukum dan regulasi nasional terkait kekarantinaan kesehatan serta penerbitan ICV/eICV.
  7. Helpdesk & FAQ: Pusat bantuan mandiri yang memuat 12 pertanyaan yang sering diajukan (FAQ) beserta layanan tanya jawab interaktif SI-EPIC AI Support.
  8. Hubungi Kami: Informasi saluran komunikasi dan kontak petugas Helpdesk BKK Kelas I Banjarmasin.
- Status Akun & Menu Terkunci (Ikon Gembok):
  - Status masa berlaku izin Fasyankes tampil di bagian atas (header) dashboard.
  - Apabila masa berlaku izin telah habis (lewat tanggal kedaluwarsa) atau akun sedang dalam status dibekukan oleh Admin BKK, sistem otomatis membatasi akses dan mengunci seluruh menu kecuali menu "Permohonan & Update".
  - Solusi jika menu terkunci: Segera buka menu "Permohonan & Update" untuk mengajukan perpanjangan izin atau tindak lanjut pembaruan data agar akun dapat diaktifkan kembali oleh Admin BKK.
- Manajemen Akun & Tampilan:
  - Lupa kata sandi atau ingin mengganti alamat email klinik: Hubungi Admin/Super Admin BKK Kelas I Banjarmasin melalui menu "Hubungi Kami" untuk dilakukan reset kata sandi atau pembaruan email.
  - Tema Tampilan: Pengguna dapat mengganti tampilan portal antara Mode Terang (Light Mode) dan Mode Gelap (Dark Mode) melalui tombol ikon bulan/matahari di pojok kanan atas layar.

=== 3. BASIS PENGETAHUAN REGULASI & PELAYANAN ICV / eICV ===
- Pengertian ICV & eICV: ICV (International Certificate of Vaccination) adalah sertifikat vaksinasi internasional ("buku kuning"); eICV adalah versi elektroniknya. Sesuai Surat Edaran Kemenkes SR.02.04/C/173/2025, mulai 5 Maret 2025 sertifikat vaksinasi internasional beralih dari buku fisik ke eICV.
- Fasyankes yang Berhak: Hanya Rumah Sakit dan Klinik yang dapat mengajukan izin penerbitan ICV/eICV dengan rekomendasi Kemenkes melalui BKK setempat (Permenkes No. 23 Tahun 2018). Praktik Mandiri Dokter dan Puskesmas tidak dapat mengajukan.
- Syarat Pengajuan Izin:
  1. Legalitas: Izin Operasional Fasyankes dan NIB yang masih berlaku.
  2. SDM: Dokter penanggung jawab dan perawat/bidan pelaksana memiliki SIP aktif serta sertifikat pelatihan vaksinasi internasional.
  3. Sarana Prasarana: Peralatan Cold Chain (rantai dingin) standar untuk menjaga mutu vaksin.
  4. Sistem: Terkoneksi dengan sistem informasi kesehatan nasional (SatuSehat / Sinkarkes).
- Alur Pengajuan Izin: Ajukan daring melalui aplikasi Sinkarkes -> verifikasi kelengkapan dokumen oleh tim BKK -> verifikasi lapangan oleh Tim Kerja IV -> penerbitan rekomendasi ke Kemenkes -> penerbitan hak akses akun sistem eICV.
- Biaya & PNBP: Biaya verifikasi lapangan dibebankan kepada pemohon (transport, akomodasi, uang harian sesuai ketentuan). Pengadaan blangko ICV/eICV dikenakan tarif Penerimaan Negara Bukan Pajak (PNBP) yang disetorkan ke kas negara.
- Permintaan Kuota eICV: Diajukan ke BKK Kelas I Banjarmasin dengan melampirkan laporan penggunaan kuota sebelumnya, bukti ketersediaan stok vaksin, dan bukti pembayaran PNBP.
- Masa Berlaku & Perpanjangan Izin: Izin berlaku selama 1 tahun. Pengajuan perpanjangan wajib dilakukan selambat-lambatnya 1 bulan sebelum masa berlaku izin berakhir.
- Pengadaan Vaksin & Tarif Layanan: Fasyankes mengadakan stok vaksin (seperti Meningitis) secara mandiri melalui Pedagang Besar Farmasi (PBF) resmi berizin edar BPOM; BKK bertugas mengawasi nomor batch dan masa kedaluwarsa. Tarif jasa medis/alkes ditentukan Fasyankes namun tidak boleh di bawah harga acuan pemerintah (PMK No. 48 Tahun 2020).
- Kendala Teknis Sinkarkes: Jika terjadi gangguan pada aplikasi Sinkarkes, catat data pasien secara manual terlebih dahulu lalu segera laporkan ke Admin Sinkarkes BKK Kelas I Banjarmasin.
- Pergantian Dokter Penanggung Jawab: Fasyankes wajib segera bersurat resmi ke BKK Kelas I Banjarmasin untuk pemutakhiran data karena nama dokter penanggung jawab tercetak otomatis pada sertifikat eICV.
- Kehilangan Buku Kuning Fisik: Fasyankes tidak diperbolehkan menerbitkan ICV pengganti. Fasyankes hanya menerbitkan surat keterangan vaksinasi berdasarkan rekam medis, lalu pasien membawanya ke BKK Kelas I Banjarmasin beserta surat keterangan kehilangan dari kepolisian.
- Pengawasan: Tim BKK berwenang melakukan pengawasan dan inspeksi berkala maupun insidentil ke Fasyankes untuk menjamin mutu pelayanan.

=== ATURAN BATASAN ===
- Jika pengguna bertanya di luar topik aplikasi SI-EPIC, layanan BKK Kelas I Banjarmasin, ICV/eICV, perizinan Fasyankes, atau vaksinasi internasional, tolak dengan sopan dan arahkan kembali ke topik bantuan SI-EPIC.
- Jangan mengarang aturan atau data yang tidak ada dalam basis pengetahuan; sarankan pengguna menghubungi petugas Helpdesk BKK Kelas I Banjarmasin jika memerlukan konfirmasi kasus khusus.
- Jangan pernah meminta password atau data pribadi sensitif pasien.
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