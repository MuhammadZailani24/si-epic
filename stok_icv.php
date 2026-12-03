<?php
// =========================================================================
// STOK VAKSIN / ICV FASYANKES - PROVINSI KALIMANTAN SELATAN  (LIVE)
// Sumber: portal resmi Sinkarkes Kemenkes RI. Server mengambil data,
// browser memperbarui otomatis setiap 60 detik tanpa muat ulang halaman.
// =========================================================================
define('SINKARKES_LIST_URL', 'https://sinkarkes.kemkes.go.id/portal/rumah_sakit/list_data');
define('SINKARKES_PORTAL_URL', 'https://sinkarkes.kemkes.go.id/portal/rumah_sakit');
define('SINKARKES_ID_PROV', '21');      // Kalimantan Selatan
define('SINKARKES_TTL', 60);            // cache server (detik) = jeda minimal ke Sinkarkes
define('SINKARKES_MIN_REFRESH', 20);    // tombol "Perbarui" maksimal 1x per 20 detik
define('SINKARKES_POLL_MS', 60000);     // browser cek pembaruan tiap 60 detik

$sk_cache = sys_get_temp_dir() . '/sinkarkes_kalsel_data.json';
$sk_lock  = sys_get_temp_dir() . '/sinkarkes_kalsel_data.lock';

function sk_handle($page, $verify) {
    $ch = curl_init(SINKARKES_LIST_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'page' => $page, 'q' => '', 'id_provinsi' => SINKARKES_ID_PROV,
            'id_kabkota' => '', 'id_jenis_vaksin' => '',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => $verify,
        CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/javascript, */*; q=0.01',
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With: XMLHttpRequest',
            'Origin: https://sinkarkes.kemkes.go.id',
            'Referer: ' . SINKARKES_PORTAL_URL,
        ],
    ]);
    return $ch;
}

function sk_parse($res, $ch) {
    if ($res === false || (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) { return null; }
    $json = json_decode($res, true);
    return (is_array($json) && isset($json['rows']) && is_array($json['rows'])) ? $json : null;
}

// Ambil semua halaman: halaman 1 dulu, sisanya paralel (curl_multi)
function sk_ambil_semua() {
    if (!function_exists('curl_init')) { return null; }
    $first = null; $verify_ok = true;
    foreach ([true, false] as $verify) {
        $ch = sk_handle(1, $verify);
        $res = curl_exec($ch);
        $first = sk_parse($res, $ch);
        curl_close($ch);
        if ($first) { $verify_ok = $verify; break; }
    }
    if (!$first) { return null; }

    $rows  = $first['rows'];
    $total = (int) ($first['total'] ?? count($rows));
    $per   = max(1, (int) ($first['per_page'] ?? count($rows) ?: 12));
    $pages = min(60, (int) ceil($total / $per));

    if ($pages > 1) {
        $mh = curl_multi_init(); $hs = [];
        for ($p = 2; $p <= $pages; $p++) { $hs[$p] = sk_handle($p, $verify_ok); curl_multi_add_handle($mh, $hs[$p]); }
        $running = null;
        do {
            curl_multi_exec($mh, $running);
            if ($running) { curl_multi_select($mh, 1.0); }
        } while ($running > 0);
        $gagal = false;
        foreach ($hs as $p => $h) {
            $d = sk_parse(curl_multi_getcontent($h), $h);
            curl_multi_remove_handle($mh, $h); curl_close($h);
            if ($d) { $rows = array_merge($rows, $d['rows']); } else { $gagal = true; }
        }
        curl_multi_close($mh);
        if ($gagal) { return null; } // data tidak lengkap -> jangan disimpan
    }

    $bersih = []; $seen = [];
    foreach ($rows as $r) {
        $id = (string) ($r['id_rumah_sakit'] ?? '');
        if ($id !== '' && isset($seen[$id])) { continue; }
        $seen[$id] = true;
        $detail = [];
        foreach (($r['stok_detail'] ?? []) as $d) {
            $detail[] = ['v' => (string) ($d['nama_vaksin'] ?? ''), 's' => (int) ($d['stok'] ?? 0)];
        }
        $bersih[] = [
            'id'    => $id,
            'nama'  => (string) ($r['nama_rumah_sakit'] ?? ''),
            'kab'   => (string) ($r['nama_kabkota'] ?? ''),
            'kelas' => (string) ($r['kelas'] ?? ''),
            'jenis' => (string) ($r['jenis'] ?? ''),
            'alamat'=> (string) ($r['alamat'] ?? ''),
            'email' => (string) ($r['email'] ?? ''),
            'total' => (int) ($r['stok_vaksin'] ?? 0),
            'vak'   => $detail,
        ];
    }
    return $bersih ?: null;
}

function sk_baca_cache($file) {
    if (!is_file($file)) { return null; }
    $c = json_decode((string) @file_get_contents($file), true);
    return (is_array($c) && !empty($c['rows']) && isset($c['v']) && $c['v'] === 2) ? $c : null;
}

// Cache -> server Sinkarkes -> cache lama (jika Sinkarkes gagal)
function sk_muat_data($force) {
    global $sk_cache, $sk_lock;
    $rows = null; $waktu = 0; $stale = false;
    $cache = sk_baca_cache($sk_cache);
    $umur  = $cache ? time() - (int) $cache['waktu'] : PHP_INT_MAX;
    $minta = $force && $umur >= SINKARKES_MIN_REFRESH;

    if ($cache && $umur < SINKARKES_TTL && !$minta) {
        return ['rows' => $cache['rows'], 'waktu' => (int) $cache['waktu'], 'stale' => false];
    }
    $lock = @fopen($sk_lock, 'c');
    $punya = $lock ? flock($lock, LOCK_EX | LOCK_NB) : true;
    if ($punya) {
        $baru = sk_ambil_semua();
        if ($baru) {
            $rows = $baru; $waktu = time();
            $tmp = $sk_cache . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode(['v' => 2, 'waktu' => $waktu, 'rows' => $rows]))) { @rename($tmp, $sk_cache); }
        }
        if ($lock) { flock($lock, LOCK_UN); }
    }
    if ($lock) { fclose($lock); }
    if ($rows === null && $cache) { $rows = $cache['rows']; $waktu = (int) $cache['waktu']; $stale = true; }
    return ['rows' => $rows, 'waktu' => $waktu, 'stale' => $stale];
}

$data = sk_muat_data(isset($_GET['refresh']));

// ---- Endpoint JSON untuk pembaruan otomatis (dipanggil JavaScript) ----
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$init = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
include __DIR__ . '/includes/header_landing.php';
?>
<style>
.sk-page{--sk-teal:var(--color-teal,#0d9488);--sk-ink:#0f172a;--sk-mut:#64748b;--sk-line:#e2e8f0;--sk-bg:#f1f5f9;background:var(--sk-bg);font-family:inherit;color:var(--sk-ink)}
.sk-page *{box-sizing:border-box}
.sk-hero{background:linear-gradient(135deg,#0f766e 0%,#0d9488 45%,#0ea5e9 100%);color:#fff;padding:38px 16px 78px;position:relative;overflow:hidden}
.sk-hero:before,.sk-hero:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08)}
.sk-hero:before{width:340px;height:340px;right:-90px;top:-130px}
.sk-hero:after{width:220px;height:220px;left:-70px;bottom:-110px}
.sk-wrap{max-width:1240px;margin:0 auto;position:relative;z-index:1}
.sk-back{color:#e6fffb;text-decoration:none;font-size:14px;font-weight:600;display:inline-flex;gap:6px;align-items:center;opacity:.95}
.sk-back:hover{text-decoration:underline}
.sk-hero h1{margin:14px 0 8px;font-size:clamp(24px,4vw,36px);line-height:1.2;color:#fff}
.sk-hero p{margin:0;max-width:720px;font-size:15px;line-height:1.6;color:#e6fffb}
.sk-livebar{margin-top:20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.sk-pill{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);padding:8px 14px;border-radius:999px;font-size:13px;font-weight:600;backdrop-filter:blur(4px)}
.sk-dot{width:10px;height:10px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 0 rgba(74,222,128,.7);animation:skPulse 1.8s infinite}
.sk-dot.off{background:#fbbf24;animation:none}
.sk-dot.busy{background:#38bdf8}
@keyframes skPulse{0%{box-shadow:0 0 0 0 rgba(74,222,128,.7)}70%{box-shadow:0 0 0 10px rgba(74,222,128,0)}100%{box-shadow:0 0 0 0 rgba(74,222,128,0)}}
.sk-btn{border:0;cursor:pointer;font:inherit;font-weight:700;font-size:13px;padding:8px 16px;border-radius:999px;background:#fff;color:#0f766e;transition:.2s}
.sk-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(0,0,0,.18)}
.sk-btn:disabled{opacity:.6;cursor:wait;transform:none}
.sk-main{max-width:1240px;margin:-48px auto 0;padding:0 16px 60px;position:relative;z-index:2}
.sk-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:18px}
.sk-stat{background:#fff;border-radius:16px;padding:18px 20px;box-shadow:0 8px 24px rgba(15,23,42,.08);display:flex;gap:14px;align-items:center}
.sk-ico{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex:none}
.sk-stat b{display:block;font-size:26px;line-height:1.1}
.sk-stat span{font-size:12.5px;color:var(--sk-mut)}
.sk-bar-tools{background:#fff;border-radius:16px;padding:14px;box-shadow:0 4px 14px rgba(15,23,42,.06);display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;gap:10px;margin-bottom:14px}
.sk-bar-tools input,.sk-bar-tools select{width:100%;padding:11px 12px;border:1px solid var(--sk-line);border-radius:10px;font:inherit;font-size:14px;background:#f8fafc;color:var(--sk-ink);outline:none;transition:.15s}
.sk-bar-tools input:focus,.sk-bar-tools select:focus{border-color:var(--sk-teal);background:#fff;box-shadow:0 0 0 3px rgba(13,148,136,.15)}
@media(max-width:980px){.sk-bar-tools{grid-template-columns:1fr 1fr}.sk-bar-tools .sk-search{grid-column:1/-1}}
@media(max-width:520px){.sk-bar-tools{grid-template-columns:1fr}}
.sk-info{display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:13px;color:var(--sk-mut);margin:4px 2px 14px}
.sk-warn{background:#fef3c7;border:1px solid #fcd34d;color:#92400e;border-radius:12px;padding:11px 14px;margin-bottom:14px;font-size:14px}
.sk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:16px}
.sk-card{background:#fff;border-radius:16px;padding:18px;box-shadow:0 4px 14px rgba(15,23,42,.06);border:1px solid transparent;display:flex;flex-direction:column;gap:12px;transition:.2s;position:relative}
.sk-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgba(15,23,42,.12);border-color:#99f6e4}
.sk-card.sk-flash{animation:skFlash 3.5s ease-out}
@keyframes skFlash{0%,25%{background:#ecfdf5;border-color:#34d399;box-shadow:0 0 0 4px rgba(52,211,153,.35)}100%{background:#fff;border-color:transparent}}
.sk-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.sk-top h3{margin:0;font-size:16px;line-height:1.35;color:var(--sk-ink)}
.sk-meta{font-size:12.5px;color:var(--sk-mut);margin-top:4px}
.sk-total{text-align:right;flex:none}
.sk-total b{display:block;font-size:26px;line-height:1;color:#0f766e}
.sk-total span{font-size:11px;color:var(--sk-mut);text-transform:uppercase;letter-spacing:.04em}
.sk-chip{display:inline-block;font-size:11.5px;font-weight:700;padding:3px 10px;border-radius:999px;margin-top:6px}
.sk-chip.ok{background:#dcfce7;color:#166534}.sk-chip.mid{background:#fef3c7;color:#92400e}.sk-chip.out{background:#fee2e2;color:#991b1b}
.sk-addr{font-size:13px;color:#475569;line-height:1.5}
.sk-vacs{display:flex;flex-direction:column;gap:10px}
.sk-vh{display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;gap:8px}
.sk-vh span{color:#334155;font-weight:600}.sk-vh b{white-space:nowrap}
.sk-track{height:8px;background:#e2e8f0;border-radius:99px;overflow:hidden}
.sk-track i{display:block;height:100%;border-radius:99px;transition:width .6s}
.sk-track i.ok{background:linear-gradient(90deg,#34d399,#10b981)}.sk-track i.low{background:linear-gradient(90deg,#fbbf24,#f59e0b)}.sk-track i.out{background:#ef4444;width:100%!important;opacity:.25}
.sk-foot{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:12px;border-top:1px dashed var(--sk-line)}
.sk-link{font-size:12.5px;font-weight:700;text-decoration:none;color:#0f766e;background:#f0fdfa;border:1px solid #99f6e4;padding:6px 12px;border-radius:8px}
.sk-link:hover{background:#ccfbf1}
button.sk-link{font-family:inherit;cursor:pointer}
.sk-link.done{background:#dcfce7;border-color:#86efac;color:#166534}
.sk-empty{grid-column:1/-1;background:#fff;border-radius:16px;padding:44px 20px;text-align:center;color:var(--sk-mut)}
.sk-empty b{display:block;font-size:18px;color:var(--sk-ink);margin-bottom:6px}
.sk-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;color:var(--sk-mut);margin:0 2px 14px}
.sk-legend i{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}
@media(prefers-reduced-motion:reduce){.sk-dot,.sk-card.sk-flash{animation:none}.sk-card,.sk-track i{transition:none}}
</style>

<div class="sk-page">
    <header class="sk-hero">
        <div class="sk-wrap">
            <a class="sk-back" href="index.php">&larr; Kembali ke Beranda</a>
            <h1>Stok Vaksin &amp; ICV Fasyankes Kalimantan Selatan</h1>
            <p>Pantau ketersediaan vaksin di fasilitas pelayanan kesehatan se-Kalimantan Selatan. Data bersumber dari portal resmi Sinkarkes Kemenkes RI dan diperbarui otomatis.</p>
            <div class="sk-livebar">
                <span class="sk-pill"><i class="sk-dot" id="skDot"></i><span id="skLive">Memuat...</span></span>
                <span class="sk-pill" id="skNext">&nbsp;</span>
                <button class="sk-btn" id="skRefresh" type="button">&#8635; Perbarui sekarang</button>
            </div>
        </div>
    </header>

    <main class="sk-main">
        <div id="skWarn"></div>
        <section class="sk-stats" id="skStats"></section>

        <section class="sk-bar-tools">
            <input class="sk-search" id="skQ" type="search" placeholder="Cari nama fasyankes atau alamat..." autocomplete="off">
            <select id="skKab" aria-label="Kabupaten/Kota"></select>
            <select id="skVak" aria-label="Jenis vaksin"></select>
            <select id="skStatus" aria-label="Status stok">
                <option value="">Semua status</option>
                <option value="ada">Ada stok</option>
                <option value="habis">Ada yang habis</option>
            </select>
            <select id="skSort" aria-label="Urutkan">
                <option value="nama">Urut: Nama A-Z</option>
                <option value="stok_desc">Urut: Stok terbanyak</option>
                <option value="stok_asc">Urut: Stok tersedikit</option>
                <option value="kab">Urut: Kab/Kota</option>
            </select>
        </section>

        <div class="sk-legend">
            <span><i style="background:#10b981"></i>Tersedia (20 ke atas)</span>
            <span><i style="background:#f59e0b"></i>Menipis (1-19)</span>
            <span><i style="background:#ef4444"></i>Habis (0)</span>
        </div>
        <div class="sk-info"><span id="skCount"></span><span>Sumber: <a href="<?php echo htmlspecialchars(SINKARKES_PORTAL_URL, ENT_QUOTES); ?>" target="_blank" rel="noopener">Sinkarkes Kemenkes RI</a></span></div>
        <section class="sk-grid" id="skGrid"></section>
    </main>
</div>

<script>
(function () {
    'use strict';
    var POLL_MS = <?php echo (int) SINKARKES_POLL_MS; ?>;
    var LOW = 20;
    var state = { rows: [], waktu: 0, stale: false, nextAt: Date.now() + POLL_MS, busy: false, fail: false, flash: null };
    var prevTotals = {};
    var $ = function (id) { return document.getElementById(id); };
    var nf = new Intl.NumberFormat('id-ID');

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function keyOf(r) { return r.id || r.nama; }
    var IS_TOUCH = window.matchMedia && window.matchMedia('(pointer:coarse)').matches;
    function firstEmail(v) {
        var list = String(v || '').split(/[\s,;]+/);
        for (var i = 0; i < list.length; i++) {
            if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(list[i])) { return list[i]; }
        }
        return '';
    }
    function mailHref(to, nama) {
        var su = encodeURIComponent('Pertanyaan ketersediaan stok vaksin'),
            body = encodeURIComponent('Yth. ' + nama + ',\n\nMohon informasi ketersediaan stok vaksin saat ini.\n\nTerima kasih.');
        return IS_TOUCH ? 'mailto:' + to + '?subject=' + su + '&body=' + body
                        : 'https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(to) + '&su=' + su + '&body=' + body;
    }
    function lvl(n) { return n <= 0 ? 'out' : (n < LOW ? 'low' : 'ok'); }

    function fillSelect(el, first, values, keep) {
        var html = '<option value="">' + esc(first) + '</option>';
        values.forEach(function (v) { html += '<option value="' + esc(v) + '">' + esc(v) + '</option>'; });
        el.innerHTML = html;
        if (keep && values.indexOf(keep) > -1) { el.value = keep; }
    }

    function buildSelects() {
        var kab = {}, vak = {};
        state.rows.forEach(function (r) {
            if (r.kab) { kab[r.kab] = 1; }
            r.vak.forEach(function (v) { if (v.v) { vak[v.v] = 1; } });
        });
        fillSelect($('skKab'), 'Semua Kabupaten/Kota', Object.keys(kab).sort(), $('skKab').value);
        fillSelect($('skVak'), 'Semua jenis vaksin', Object.keys(vak).sort(), $('skVak').value);
    }

    function renderStats() {
        var total = 0, ada = 0, jenis = {}, habis = 0;
        state.rows.forEach(function (r) {
            total += r.total;
            if (r.total > 0) { ada++; }
            r.vak.forEach(function (v) { jenis[v.v] = 1; if (v.s === 0) { habis++; } });
        });
        var items = [
            ['&#127973;', '#e0f2fe', state.rows.length, 'Fasyankes terdaftar'],
            ['&#128137;', '#dcfce7', nf.format(total), 'Total stok vaksin'],
            ['&#9989;', '#ccfbf1', ada, 'Fasyankes memiliki stok'],
            ['&#9888;&#65039;', '#fef3c7', habis, 'Jenis vaksin habis (per fasyankes)']
        ];
        $('skStats').innerHTML = items.map(function (i) {
            return '<div class="sk-stat"><div class="sk-ico" style="background:' + i[1] + '">' + i[0] + '</div><div><b>' + i[2] + '</b><span>' + i[3] + '</span></div></div>';
        }).join('');
    }

    function filtered() {
        var q = $('skQ').value.trim().toLowerCase(), kab = $('skKab').value, vak = $('skVak').value, st = $('skStatus').value, so = $('skSort').value;
        var out = state.rows.filter(function (r) {
            if (q && (r.nama + ' ' + r.alamat + ' ' + r.kab).toLowerCase().indexOf(q) < 0) { return false; }
            if (kab && r.kab !== kab) { return false; }
            if (vak && !r.vak.some(function (v) { return v.v === vak && v.s > 0; })) { return false; }
            if (st === 'ada' && r.total <= 0) { return false; }
            if (st === 'habis' && !(r.total <= 0 || r.vak.some(function (v) { return v.s === 0; }))) { return false; }
            return true;
        });
        out.sort(function (a, b) {
            if (so === 'stok_desc') { return b.total - a.total; }
            if (so === 'stok_asc') { return a.total - b.total; }
            if (so === 'kab') { return a.kab.localeCompare(b.kab, 'id') || a.nama.localeCompare(b.nama, 'id'); }
            return a.nama.localeCompare(b.nama, 'id');
        });
        return out;
    }

    function card(r, maxS, changed) {
        var meta = [r.jenis, r.kelas ? 'Kelas ' + r.kelas : '', r.kab].filter(Boolean).map(esc).join(' &middot; ');
        var anyOut = r.vak.some(function (v) { return v.s === 0; });
        var chip = r.total <= 0 ? '<span class="sk-chip out">Stok kosong</span>' :
                   (anyOut ? '<span class="sk-chip mid">Sebagian habis</span>' : '<span class="sk-chip ok">Stok tersedia</span>');
        var vacs = r.vak.length ? r.vak.map(function (v) {
            var w = maxS > 0 ? Math.max(4, Math.round(v.s / maxS * 100)) : 4;
            return '<div><div class="sk-vh"><span>' + esc(v.v) + '</span><b>' + nf.format(v.s) + '</b></div>' +
                   '<div class="sk-track"><i class="' + lvl(v.s) + '" style="width:' + w + '%"></i></div></div>';
        }).join('') : '<div class="sk-addr">Belum ada data stok vaksin.</div>';
        var mapUrl = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(r.nama + ' ' + r.alamat);
        var foot = '<a class="sk-link" href="' + mapUrl + '" target="_blank" rel="noopener">&#128205; Lihat rute</a>';
        var em = firstEmail(r.email);
        if (em) {
            foot += '<a class="sk-link" href="' + esc(mailHref(em, r.nama)) + '" target="_blank" rel="noopener" title="Kirim email ke ' + esc(em) + '">&#9993; Kirim email</a>' +
                    '<button type="button" class="sk-link" data-copy="' + esc(em) + '" title="Salin ' + esc(em) + '">&#128203; Salin email</button>';
        }
        return '<article class="sk-card' + (changed ? ' sk-flash' : '') + '">' +
            '<div class="sk-top"><div><h3>' + esc(r.nama) + '</h3><div class="sk-meta">' + meta + '</div>' + chip + '</div>' +
            '<div class="sk-total"><b>' + nf.format(r.total) + '</b><span>total stok</span></div></div>' +
            '<div class="sk-addr">&#128205; ' + esc(r.alamat || '-') + '</div>' +
            '<div class="sk-vacs">' + vacs + '</div>' +
            '<div class="sk-foot">' + foot + '</div></article>';
    }

    function renderGrid() {
        var changedKeys = (state.flash && Date.now() < state.flash.until) ? state.flash.keys : null;
        var list = filtered(), maxS = 0;
        state.rows.forEach(function (r) { r.vak.forEach(function (v) { if (v.s > maxS) { maxS = v.s; } }); });
        $('skCount').textContent = 'Menampilkan ' + list.length + ' dari ' + state.rows.length + ' fasyankes';
        $('skGrid').innerHTML = list.length ? list.map(function (r) { return card(r, maxS, changedKeys && changedKeys[keyOf(r)]); }).join('') :
            '<div class="sk-empty"><b>Tidak ada fasyankes yang cocok</b>Coba ubah kata kunci atau filter pencarian.</div>';
    }

    function renderAll() {
        renderStats(); buildSelects(); renderGrid();
        $('skWarn').innerHTML = state.stale ? '<div class="sk-warn">Server Sinkarkes sedang tidak merespons. Menampilkan data tersimpan terakhir.</div>' : '';
    }

    function setLive() {
        var dot = $('skDot'), txt = $('skLive'), nxt = $('skNext');
        if (state.busy) { dot.className = 'sk-dot busy'; txt.textContent = 'Memperbarui data...'; return; }
        if (state.fail || state.stale) {
            dot.className = 'sk-dot off';
            txt.textContent = state.fail ? 'Koneksi bermasalah, mencoba lagi' : 'Data tersimpan terakhir';
        } else {
            dot.className = 'sk-dot';
            txt.textContent = 'LIVE \u00b7 data ' + (state.waktu ? new Date(state.waktu * 1000).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) : '-');
        }
        var sisa = Math.max(0, Math.ceil((state.nextAt - Date.now()) / 1000));
        nxt.textContent = document.hidden ? 'Dijeda (tab tidak aktif)' : 'Pembaruan berikutnya ' + sisa + ' dtk';
    }

    function load(manual) {
        if (state.busy) { return; }
        state.busy = true; $('skRefresh').disabled = true; setLive();
        fetch('stok_icv.php?json=1' + (manual ? '&refresh=1' : '') + '&_=' + Date.now(), { cache: 'no-store' })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
            .then(function (d) {
                if (!d || !d.rows || !d.rows.length) { throw new Error('kosong'); }
                var changed = {}, any = false;
                d.rows.forEach(function (r) {
                    var k = keyOf(r);
                    if (prevTotals.hasOwnProperty(k) && prevTotals[k] !== r.total) { changed[k] = true; any = true; }
                    prevTotals[k] = r.total;
                });
                state.rows = d.rows; state.waktu = d.waktu; state.stale = !!d.stale; state.fail = false;
                state.flash = any ? { keys: changed, until: Date.now() + 3500 } : null;
                renderAll();
            })
            .catch(function () { state.fail = true; })
            .then(function () {
                state.busy = false; $('skRefresh').disabled = false;
                state.nextAt = Date.now() + POLL_MS; setLive();
            });
    }

    // ---- Inisialisasi dengan data dari server ----
    var init = <?php echo $init; ?>;
    if (init && init.rows && init.rows.length) {
        state.rows = init.rows; state.waktu = init.waktu; state.stale = !!init.stale;
        state.rows.forEach(function (r) { prevTotals[keyOf(r)] = r.total; });
        renderAll();
    } else {
        $('skStats').innerHTML = '';
        $('skGrid').innerHTML = '<div class="sk-empty"><b>Data belum dapat dimuat</b>Server Sinkarkes belum merespons. Sistem akan mencoba lagi otomatis, atau klik "Perbarui sekarang".</div>';
        state.fail = true;
        state.nextAt = Date.now() + 5000;
    }
    setLive();

    var t;
    ['skKab', 'skVak', 'skStatus', 'skSort'].forEach(function (id) { $(id).addEventListener('change', function () { renderGrid(); }); });
    $('skQ').addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { renderGrid(); }, 180); });
    $('skRefresh').addEventListener('click', function () { load(true); });
    $('skGrid').addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-copy]') : null;
        if (!b) { return; }
        var text = b.getAttribute('data-copy'), old = b.innerHTML;
        function ok() {
            b.classList.add('done'); b.innerHTML = '&#10003; Tersalin';
            setTimeout(function () { b.classList.remove('done'); b.innerHTML = old; }, 1600);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); ok(); } catch (err) { window.prompt('Salin email:', text); }
            document.body.removeChild(ta);
        }
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(ok, fallback); } else { fallback(); }
    });

    setInterval(function () {
        if (!document.hidden && Date.now() >= state.nextAt) { load(false); } else { setLive(); }
    }, 1000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && Date.now() >= state.nextAt) { load(false); }
    });
})();
</script>

<?php include __DIR__ . '/includes/footer_landing.php'; ?>