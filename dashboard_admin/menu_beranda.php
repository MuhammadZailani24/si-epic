<?php
if (!isset($koneksi)) {
    include __DIR__ . '/../config/koneksi.php';
}

date_default_timezone_set('Asia/Makassar');
$role_aktif = $_SESSION['role'] ?? 'admin';

// =========================================================================
// HELPER AMAN ANTI-FATAL ERROR UNTUK MARIADB / PHP 8+
// =========================================================================
if (!function_exists('safeQueryBeranda')) {
    function safeQueryBeranda($koneksi, $sql) {
        if (!$koneksi) return false;
        try {
            return @mysqli_query($koneksi, $sql);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('getTableColsBeranda')) {
    function getTableColsBeranda($koneksi, $table) {
        $cek = safeQueryBeranda($koneksi, "SHOW TABLES LIKE '" . mysqli_real_escape_string($koneksi, $table) . "'");
        if (!$cek || mysqli_num_rows($cek) === 0) {
            return [];
        }
        $cols = [];
        $q = safeQueryBeranda($koneksi, "SHOW COLUMNS FROM `$table`");
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                $cols[] = $r['Field'];
            }
        }
        return $cols;
    }
}

if (!function_exists('pickColBeranda')) {
    function pickColBeranda($cols, $candidates) {
        foreach ($candidates as $c) {
            if (in_array($c, $cols, true)) {
                return $c;
            }
        }
        return null;
    }
}

// =========================================================================
// AUTO-PATCH DATABASE: Tambah kolom target_url & ref_id pada log_aktivitas
// =========================================================================
$log_cols = getTableColsBeranda($koneksi, 'log_aktivitas');
if (!empty($log_cols)) {
    if (!in_array('target_url', $log_cols, true)) {
        safeQueryBeranda($koneksi, "ALTER TABLE log_aktivitas ADD COLUMN target_url VARCHAR(255) NULL AFTER keterangan");
    }
    if (!in_array('ref_id', $log_cols, true)) {
        safeQueryBeranda($koneksi, "ALTER TABLE log_aktivitas ADD COLUMN ref_id INT(11) NULL AFTER target_url");
    }
}

// =========================================================================
// DATA GRAFIK STATISTIK KEDISIPLINAN FASYANKES (TETAP SEPERTI SEMULA)
// =========================================================================
$label_grafik = [];
$data_grafik  = [];

$kab_query = safeQueryBeranda($koneksi, "SELECT id_kabupaten, nama_kabupaten FROM kabupaten_kota ORDER BY id_kabupaten ASC");
if ($kab_query) {
    while ($k = mysqli_fetch_assoc($kab_query)) {
        $label_grafik[] = str_replace(['Kabupaten ', 'Kota '], '', $k['nama_kabupaten']);
        $id_kab = intval($k['id_kabupaten']);
        $cek_log = safeQueryBeranda($koneksi, "SELECT COUNT(l.id_log) as total FROM log_aktivitas l JOIN fasyankes f ON l.id_fasyankes = f.id_fasyankes WHERE f.id_kabupaten = '$id_kab'");
        $tot_log = ($cek_log && ($row_log = mysqli_fetch_assoc($cek_log))) ? intval($row_log['total']) : 0;
        if ($tot_log > 0) {
            $data_grafik[] = min(100, ($tot_log * 10));
        } else {
            $data_grafik[] = 0;
        }
    }
}

$json_labels = json_encode($label_grafik, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE) ?: '[]';
$json_data   = json_encode($data_grafik, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE) ?: '[]';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.log-activity-link {
    display: block;
    text-decoration: none;
    color: inherit;
    padding: 15px 18px;
    background: var(--surface-solid);
    border-radius: 12px;
    border: 1px solid var(--border);
    border-left: 4px solid var(--primary);
    box-shadow: var(--shadow-sm);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
    cursor: pointer;
}
.log-activity-link:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary);
    background: var(--primary-soft);
}
.log-activity-cta {
    margin-left: auto;
    font-size: 12px;
    font-weight: 700;
    color: var(--primary-text);
    white-space: nowrap;
}
</style>

<!-- KARTU STATISTIK KEPATUHAN -->
<div class="card-box" style="border-top: 4px solid var(--primary); margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px;">
        <h2 style="color: var(--text-main); margin: 0;">Statistik Kedisiplinan Fasyankes</h2>
        <span class="badge-aktif" style="font-size: 11px;"><span class="status-dot"></span> Sinkron Data Real</span>
    </div>
    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
        Tingkat kepatuhan upload laporan bulanan dan update data harian per wilayah kabupaten/kota di Kalimantan Selatan (%).
    </p>
    <div style="position: relative; height: 340px; width: 100%;">
        <canvas id="kepatuhanChart"></canvas>
    </div>
</div>

<script>
(function() {
    function renderKepatuhanChart() {
        const canvas = document.getElementById('kepatuhanChart');
        if (!canvas || typeof Chart === 'undefined') return;
        const ctx = canvas.getContext('2d');

        const persenDiDalamBar = {
            id: 'persenDiDalamBar',
            afterDatasetsDraw(chart) {
                const { ctx, data } = chart;
                ctx.save();
                data.datasets[0].data.forEach((datapoint, index) => {
                    const meta = chart.getDatasetMeta(0);
                    const bar = meta.data[index];
                    if (!bar) return;

                    const text = datapoint + '%';
                    ctx.font = 'bold 13px "Figtree", sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    const x = bar.x;
                    const y = bar.y;
                    const base = bar.base;
                    const barHeight = base - y;

                    if (barHeight > 25) {
                        ctx.fillStyle = 'white';
                        ctx.fillText(text, x, y + 15);
                    } else {
                        ctx.fillStyle = '#6b6d94';
                        ctx.fillText(text, x, y - 10);
                    }
                });
                ctx.restore();
            }
        };

        const gradientBar = ctx.createLinearGradient(0, 0, 0, 320);
        gradientBar.addColorStop(0, 'rgba(91, 94, 240, 0.9)');
        gradientBar.addColorStop(1, 'rgba(138, 108, 242, 0.3)');

        const rootStyles = getComputedStyle(document.documentElement);
        const colorTextMuted = rootStyles.getPropertyValue('--text-muted').trim() || '#6b6d94';

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo $json_labels; ?>,
                datasets: [{
                    label: 'Tingkat Kedisiplinan (%)',
                    data: <?php echo $json_data; ?>,
                    backgroundColor: gradientBar,
                    borderColor: '#5b5ef0',
                    borderWidth: 2,
                    borderRadius: 10,
                    borderSkipped: false,
                    barThickness: 'flex',
                    maxBarThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100, ticks: { display: false }, grid: { display: false }, border: { display: false } },
                    x: { ticks: { color: colorTextMuted, font: { family: "'Figtree', sans-serif", weight: '700', size: 12 } }, grid: { display: false }, border: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: 'rgba(30, 30, 56, 0.95)', titleFont: { family: "'Figtree', sans-serif", size: 13 }, bodyFont: { family: "'Figtree', sans-serif", size: 15, weight: 'bold' }, padding: 14, cornerRadius: 10, boxPadding: 6 }
                },
                animation: { duration: 1000, easing: 'easeInOutQuart' }
            },
            plugins: [persenDiDalamBar]
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderKepatuhanChart);
    } else {
        renderKepatuhanChart();
    }
})();
</script>

<?php
// =========================================================================
// HELPER RESOLVER BADGE, KETERANGAN, & LINK TUJUAN SETIAP AKTIVITAS
// =========================================================================
if (!function_exists('resolveLogActivity')) {
    function resolveLogActivity($koneksi, $act, $role_aktif = 'admin') {
        $jenis      = trim($act['jenis_aktivitas'] ?? '');
        $jenis_low  = strtolower($jenis);
        $ket_low    = strtolower(trim($act['keterangan'] ?? ''));
        $id_faskes  = intval($act['id_fasyankes'] ?? 0);
        $ref_id     = intval($act['ref_id'] ?? 0);
        $target_url = trim($act['target_url'] ?? '');

        $label_badge = $jenis !== '' ? $jenis : 'Aktivitas';
        $badge_bg    = 'var(--color-teal)';
        $cta_text    = 'Lihat Detail →';
        $cat_key     = 'lainnya';

        if (strpos($jenis_low, 'izin baru') !== false || strpos($jenis_low, 'izin_baru') !== false || strpos($ket_low, 'izin baru') !== false) {
            $cat_key     = 'izin_baru';
            $label_badge = 'Pengajuan Izin Baru';
            $badge_bg    = '#7c3aed';
            $cta_text    = 'Buka Pengajuan Izin Baru →';
            if ($target_url === '') {
                $target_url = ($role_aktif !== 'arsiparis')
                    ? "index.php?menu=izin_baru" . ($ref_id > 0 ? "&highlight_id=" . $ref_id : "")
                    : "index.php?menu=permohonan";
            }
        } elseif (strpos($jenis_low, 'akun') !== false || strpos($jenis_low, 'daftar') !== false || strpos($jenis_low, 'registrasi') !== false) {
            $cat_key     = 'akun_baru';
            $label_badge = 'Pengajuan Akun Baru';
            $badge_bg    = '#db2777';
            if ($target_url === '') {
                if ($role_aktif === 'super_admin') {
                    $target_url = "index.php?menu=atur_pengguna";
                    $cta_text   = 'Verifikasi Akun Baru →';
                } else {
                    $target_url = $id_faskes > 0 ? "index.php?menu=daftar_fasyankes&detail_id=" . $id_faskes : "index.php?menu=daftar_fasyankes";
                    $cta_text   = 'Lihat Profil Fasyankes →';
                }
            } else {
                $cta_text = ($role_aktif === 'super_admin') ? 'Verifikasi Akun Baru →' : 'Lihat Profil Fasyankes →';
            }
        } elseif (strpos($jenis_low, 'laporan') !== false) {
            $cat_key     = 'laporan';
            $label_badge = 'Upload Laporan';
            $badge_bg    = '#0d9488';
            $cta_text    = 'Buka Laporan Bulanan →';
            if ($target_url === '') {
                $target_url = "index.php?menu=laporan" . ($id_faskes > 0 ? "&faskes_id=" . $id_faskes : "") . ($ref_id > 0 ? "&highlight_id=" . $ref_id : "");
            }
        } elseif (strpos($jenis_low, 'stok') !== false) {
            $cat_key     = 'stok';
            $label_badge = 'Update Stok ICV';
            $badge_bg    = '#16a34a';
            $cta_text    = 'Buka Data Stok ICV →';
            if ($target_url === '') {
                $target_url = "index.php?menu=permohonan&kategori=stok" . ($id_faskes > 0 ? "&faskes_id=" . $id_faskes : "") . ($ref_id > 0 ? "&highlight_id=" . $ref_id : "");
            }
        } elseif (strpos($jenis_low, 'profil') !== false || strpos($jenis_low, 'update') !== false || strpos($jenis_low, 'kelengkapan') !== false) {
            $cat_key     = 'profil';
            $label_badge = 'Update Data Profil';
            $badge_bg    = '#0284c7';
            $cta_text    = 'Buka Detail Perubahan →';
            if ($target_url === '') {
                if ($ref_id > 0) {
                    $target_url = "index.php?menu=permohonan&kategori=detail_update&detail_id=" . $ref_id;
                } elseif ($id_faskes > 0) {
                    $tgl_log = mysqli_real_escape_string($koneksi, $act['created_at'] ?? '');
                    $q_u = safeQueryBeranda($koneksi, "SELECT id_update FROM update_data_fasyankes WHERE id_fasyankes = '$id_faskes' ORDER BY ABS(TIMESTAMPDIFF(SECOND, created_at, '$tgl_log')) ASC, id_update DESC LIMIT 1");
                    if ($q_u && mysqli_num_rows($q_u) > 0) {
                        $du = mysqli_fetch_assoc($q_u);
                        $target_url = "index.php?menu=permohonan&kategori=detail_update&detail_id=" . intval($du['id_update']);
                    } else {
                        $target_url = "index.php?menu=permohonan&kategori=update_data&faskes_id=" . $id_faskes;
                    }
                } else {
                    $target_url = "index.php?menu=permohonan";
                }
            }
        } elseif (strpos($jenis_low, 'perpanjangan') !== false) {
            $cat_key     = 'perpanjangan';
            $label_badge = 'Permohonan Perpanjangan';
            $badge_bg    = '#d97706';
            $cta_text    = 'Buka Permohonan Perpanjangan →';
            if ($target_url === '') {
                $target_url = "index.php?menu=permohonan&kategori=perpanjangan" . ($id_faskes > 0 ? "&faskes_id=" . $id_faskes : "") . ($ref_id > 0 ? "&highlight_id=" . $ref_id : "");
            }
        } else {
            if ($target_url === '') {
                $target_url = $id_faskes > 0 ? "index.php?menu=daftar_fasyankes&detail_id=" . $id_faskes : "index.php?menu=daftar_fasyankes";
            }
            $cta_text = 'Lihat Profil Fasyankes →';
        }

        return [
            'cat_key'  => $cat_key,
            'url'      => $target_url,
            'badge'    => $label_badge,
            'badge_bg' => $badge_bg,
            'cta'      => $cta_text,
        ];
    }
}

// =========================================================================
// AGREGASI SELURUH AKTIVITAS FASYANKES (LOG + IZIN BARU + AKUN BARU + DLL)
// =========================================================================
$daftar_aktivitas = [];
$seen_keys        = [];

$pushAktivitas = function($row_act, $dedup_keys = []) use (&$daftar_aktivitas, &$seen_keys, $koneksi, $role_aktif) {
    foreach ($dedup_keys as $dk) {
        if ($dk !== '' && isset($seen_keys[$dk])) {
            return;
        }
    }
    foreach ($dedup_keys as $dk) {
        if ($dk !== '') {
            $seen_keys[$dk] = true;
        }
    }

    $ts = !empty($row_act['created_at']) ? strtotime($row_act['created_at']) : 0;
    if (!$ts) $ts = 0;

    $resolved = resolveLogActivity($koneksi, $row_act, $role_aktif);
    $row_act['timestamp'] = $ts;
    $row_act['resolved']  = $resolved;

    $daftar_aktivitas[] = $row_act;
};

// 1. Dari tabel log_aktivitas
if (!empty($log_cols)) {
    $q_log = safeQueryBeranda($koneksi, "
        SELECT l.*, f.nama_fasyankes, k.nama_kabupaten
        FROM log_aktivitas l
        LEFT JOIN fasyankes f ON l.id_fasyankes = f.id_fasyankes
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY l.created_at DESC, l.id_log DESC
        LIMIT 25
    ");
    if ($q_log) {
        while ($act = mysqli_fetch_assoc($q_log)) {
            $res_tmp = resolveLogActivity($koneksi, $act, $role_aktif);
            $cat_k   = $res_tmp['cat_key'];
            $idf     = intval($act['id_fasyankes'] ?? 0);
            $ref     = intval($act['ref_id'] ?? 0);
            $tgl_key = !empty($act['created_at']) ? date('Y-m-d H:i', strtotime($act['created_at'])) : '';

            $act['nama_fasyankes'] = !empty($act['nama_fasyankes']) ? $act['nama_fasyankes'] : 'Pemohon Fasyankes';
            $act['nama_kabupaten'] = !empty($act['nama_kabupaten']) ? $act['nama_kabupaten'] : 'Wilayah Kalimantan Selatan';

            $keys = [
                $cat_k . '|faskes:' . $idf . '|time:' . $tgl_key,
                $ref > 0 ? ($cat_k . '|ref:' . $ref) : ''
            ];
            $pushAktivitas($act, $keys);
        }
    }
}

// 2. Dari tabel pengajuan_izin_baru (Pengajuan Izin Baru)
$cols_izin = getTableColsBeranda($koneksi, 'pengajuan_izin_baru');
if (!empty($cols_izin)) {
    $c_id_iz   = pickColBeranda($cols_izin, ['id_pengajuan', 'id']);
    $c_nama_iz = pickColBeranda($cols_izin, ['nama_fasyankes', 'nama_klinik', 'nama_instansi', 'nama_pemohon']);
    $c_srt_iz  = pickColBeranda($cols_izin, ['nomor_surat_izin', 'no_surat_izin', 'nomor_surat', 'no_permohonan']);
    $c_kab_iz  = pickColBeranda($cols_izin, ['id_kabupaten', 'kabupaten_kota', 'wilayah']);
    $c_st_iz   = pickColBeranda($cols_izin, ['status_pengajuan', 'status']);
    $c_w_iz    = pickColBeranda($cols_izin, ['created_at', 'tanggal_pengajuan', 'tgl_pengajuan', 'tanggal', 'tgl_input']);

    $order_iz    = $c_w_iz ? "p.`$c_w_iz` DESC" : ($c_id_iz ? "p.`$c_id_iz` DESC" : "1 DESC");
    $join_kab_iz = ($c_kab_iz === 'id_kabupaten') ? "LEFT JOIN kabupaten_kota k ON p.id_kabupaten = k.id_kabupaten" : "";
    $sel_kab_iz  = ($c_kab_iz === 'id_kabupaten') ? ", k.nama_kabupaten AS kab_join" : "";

    $q_iz = safeQueryBeranda($koneksi, "SELECT p.* $sel_kab_iz FROM pengajuan_izin_baru p $join_kab_iz ORDER BY $order_iz LIMIT 20");
    if ($q_iz) {
        while ($r = mysqli_fetch_assoc($q_iz)) {
            $id_p   = $c_id_iz ? intval($r[$c_id_iz]) : 0;
            $nama_f = ($c_nama_iz && !empty($r[$c_nama_iz])) ? $r[$c_nama_iz] : 'Fasyankes Pemohon';
            $no_srt = ($c_srt_iz && !empty($r[$c_srt_iz])) ? $r[$c_srt_iz] : '-';
            $st_raw = strtolower(trim($c_st_iz ? ($r[$c_st_iz] ?? 'menunggu') : 'menunggu'));
            $w_raw  = $c_w_iz ? ($r[$c_w_iz] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            if (!empty($r['kab_join'])) {
                $wil = $r['kab_join'];
            } elseif ($c_kab_iz && $c_kab_iz !== 'id_kabupaten' && !empty($r[$c_kab_iz])) {
                $wil = $r[$c_kab_iz];
            } else {
                $wil = 'Pengajuan Publik';
            }

            if (in_array($st_raw, ['diterima', 'disetujui', 'aktif', 'terbit'])) {
                $ket_st = "Izin Baru Disetujui — No. Surat: {$no_srt}";
            } elseif (in_array($st_raw, ['ditolak', 'tolak'])) {
                $ket_st = "Pengajuan Izin Baru Ditolak — No. Surat: {$no_srt}";
            } else {
                $ket_st = "Mengajukan Permohonan Izin Baru (Menunggu Verifikasi Admin) — No. Surat: {$no_srt}";
            }

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => 0,
                'ref_id'          => $id_p,
                'nama_fasyankes'  => $nama_f,
                'nama_kabupaten'  => $wil,
                'jenis_aktivitas' => 'Pengajuan Izin Baru',
                'keterangan'      => $ket_st,
                'target_url'      => ($role_aktif !== 'arsiparis') ? "index.php?menu=izin_baru" : "index.php?menu=permohonan",
                'created_at'      => $w_raw,
            ], [
                'izin_baru|ref:' . $id_p,
                'izin_baru|nama:' . strtolower(trim($nama_f)) . '|time:' . $tgl_k
            ]);
        }
    }
}

// 3. Dari tabel fasyankes (Pengajuan Akun Baru / Pendaftaran Fasyankes)
$cols_fk  = getTableColsBeranda($koneksi, 'fasyankes');
$cols_usr = getTableColsBeranda($koneksi, 'users');
if (!empty($cols_fk)) {
    $c_w_fk    = pickColBeranda($cols_fk, ['created_at', 'tanggal_daftar', 'tgl_daftar', 'updated_at']);
    $ord_fk    = $c_w_fk ? "f.`$c_w_fk` DESC" : "f.id_fasyankes DESC";
    $has_u_rel = (!empty($cols_usr) && in_array('id_user', $cols_fk, true) && in_array('id_user', $cols_usr, true) && in_array('username', $cols_usr, true));

    $sel_u  = $has_u_rel ? ", u.username" : "";
    $join_u = $has_u_rel ? "LEFT JOIN users u ON f.id_user = u.id_user" : "";

    $q_fk = safeQueryBeranda($koneksi, "
        SELECT f.* $sel_u, k.nama_kabupaten
        FROM fasyankes f
        $join_u
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY $ord_fk
        LIMIT 20
    ");
    if ($q_fk) {
        while ($r = mysqli_fetch_assoc($q_fk)) {
            $id_f   = intval($r['id_fasyankes']);
            $nama_f = !empty($r['nama_fasyankes']) ? $r['nama_fasyankes'] : 'Fasyankes Baru';
            $wil    = !empty($r['nama_kabupaten']) ? $r['nama_kabupaten'] : 'Kalimantan Selatan';
            $uname  = !empty($r['username']) ? $r['username'] : '-';
            $st_raw = strtolower(trim($r['status_aktif'] ?? 'menunggu_verifikasi'));
            $w_raw  = $c_w_fk ? ($r[$c_w_fk] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            if ($st_raw === 'menunggu_verifikasi') {
                $ket_akun = "Mengajukan Pendaftaran Akun Baru (Menunggu Verifikasi Super Admin)" . ($uname !== '-' ? " — Username: {$uname}" : "");
            } elseif ($st_raw === 'aktif') {
                $ket_akun = "Pendaftaran Akun Fasyankes Baru (Status: Aktif)" . ($uname !== '-' ? " — Username: {$uname}" : "");
            } else {
                $ket_akun = "Permohonan Akun Fasyankes Baru (Status: Tidak Aktif)" . ($uname !== '-' ? " — Username: {$uname}" : "");
            }

            $url_akun = ($role_aktif === 'super_admin')
                ? "index.php?menu=atur_pengguna"
                : "index.php?menu=daftar_fasyankes&detail_id=" . $id_f;

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => $id_f,
                'ref_id'          => $id_f,
                'nama_fasyankes'  => $nama_f,
                'nama_kabupaten'  => $wil,
                'jenis_aktivitas' => 'Pengajuan Akun Baru',
                'keterangan'      => $ket_akun,
                'target_url'      => $url_akun,
                'created_at'      => $w_raw,
            ], [
                'akun_baru|faskes:' . $id_f,
                'akun_baru|faskes:' . $id_f . '|time:' . $tgl_k
            ]);
        }
    }
}

// 4. Dari tabel update_data_fasyankes (Update Data Profil / Kelengkapan)
$cols_upd = getTableColsBeranda($koneksi, 'update_data_fasyankes');
if (!empty($cols_upd)) {
    $c_w_upd  = pickColBeranda($cols_upd, ['created_at', 'tgl_update', 'tanggal']);
    $c_st_upd = pickColBeranda($cols_upd, ['status_verifikasi', 'status']);
    $ord_upd  = $c_w_upd ? "u.`$c_w_upd` DESC" : "u.id_update DESC";

    $q_upd = safeQueryBeranda($koneksi, "
        SELECT u.*, f.nama_fasyankes, k.nama_kabupaten
        FROM update_data_fasyankes u
        JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY $ord_upd
        LIMIT 15
    ");
    if ($q_upd) {
        while ($r = mysqli_fetch_assoc($q_upd)) {
            $id_u   = intval($r['id_update']);
            $id_f   = intval($r['id_fasyankes']);
            $st_raw = strtolower(trim($c_st_upd ? ($r[$c_st_upd] ?? 'disetujui') : 'disetujui'));
            $w_raw  = $c_w_upd ? ($r[$c_w_upd] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            if ($st_raw === 'menunggu' || $st_raw === 'pending') {
                $ket_u = "Mengajukan Pembaruan Data Kelengkapan Fasyankes (Menunggu Approval Admin)";
            } elseif ($st_raw === 'ditolak') {
                $ket_u = "Pembaruan Data Kelengkapan Fasyankes (Ditolak Admin)";
            } else {
                $ket_u = "Pembaruan Data Kelengkapan Fasyankes (Disetujui)";
            }

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => $id_f,
                'ref_id'          => $id_u,
                'nama_fasyankes'  => $r['nama_fasyankes'],
                'nama_kabupaten'  => $r['nama_kabupaten'] ?? '-',
                'jenis_aktivitas' => 'Update Data Profil',
                'keterangan'      => $ket_u,
                'target_url'      => "index.php?menu=permohonan&kategori=detail_update&detail_id=" . $id_u,
                'created_at'      => $w_raw,
            ], [
                'profil|ref:' . $id_u,
                'profil|faskes:' . $id_f . '|time:' . $tgl_k
            ]);
        }
    }
}

// 5. Dari tabel permohonan_perpanjangan (Permohonan Perpanjangan Izin)
$cols_perp = getTableColsBeranda($koneksi, 'permohonan_perpanjangan');
if (!empty($cols_perp)) {
    $c_id_pp = pickColBeranda($cols_perp, ['id_perpanjangan', 'id_permohonan', 'id']);
    $c_w_pp  = pickColBeranda($cols_perp, ['created_at', 'tanggal_pengajuan', 'tgl_pengajuan', 'tanggal']);
    $c_st_pp = pickColBeranda($cols_perp, ['status_pengajuan', 'status_verifikasi', 'status']);
    $ord_pp  = $c_w_pp ? "p.`$c_w_pp` DESC" : ($c_id_pp ? "p.`$c_id_pp` DESC" : "1 DESC");

    $q_pp = safeQueryBeranda($koneksi, "
        SELECT p.*, f.nama_fasyankes, k.nama_kabupaten
        FROM permohonan_perpanjangan p
        JOIN fasyankes f ON p.id_fasyankes = f.id_fasyankes
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY $ord_pp
        LIMIT 15
    ");
    if ($q_pp) {
        while ($r = mysqli_fetch_assoc($q_pp)) {
            $id_pp  = $c_id_pp ? intval($r[$c_id_pp]) : 0;
            $id_f   = intval($r['id_fasyankes']);
            $st_raw = strtolower(trim($c_st_pp ? ($r[$c_st_pp] ?? 'menunggu') : 'menunggu'));
            $w_raw  = $c_w_pp ? ($r[$c_w_pp] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            $ket_pp = in_array($st_raw, ['disetujui', 'diterima'])
                ? "Permohonan Perpanjangan Izin Layanan Vaksinasi & ICV (Disetujui)"
                : "Mengajukan Permohonan Perpanjangan Izin Layanan Vaksinasi & ICV";

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => $id_f,
                'ref_id'          => $id_pp,
                'nama_fasyankes'  => $r['nama_fasyankes'],
                'nama_kabupaten'  => $r['nama_kabupaten'] ?? '-',
                'jenis_aktivitas' => 'Permohonan Perpanjangan',
                'keterangan'      => $ket_pp,
                'target_url'      => "index.php?menu=permohonan&kategori=perpanjangan&faskes_id=" . $id_f . ($id_pp > 0 ? "&highlight_id=" . $id_pp : ""),
                'created_at'      => $w_raw,
            ], [
                'perpanjangan|ref:' . $id_pp,
                'perpanjangan|faskes:' . $id_f . '|time:' . $tgl_k
            ]);
        }
    }
}

// 6. Dari tabel laporan_bulanan (Upload Laporan Bulanan)
$cols_lap = getTableColsBeranda($koneksi, 'laporan_bulanan');
if (!empty($cols_lap)) {
    $c_id_lp = pickColBeranda($cols_lap, ['id_laporan', 'id']);
    $c_w_lp  = pickColBeranda($cols_lap, ['created_at', 'tanggal_kirim', 'tgl_upload', 'tanggal']);
    $c_bln   = pickColBeranda($cols_lap, ['bulan', 'periode_bulan']);
    $c_thn   = pickColBeranda($cols_lap, ['tahun', 'periode_tahun']);
    $ord_lp  = $c_w_lp ? "l.`$c_w_lp` DESC" : ($c_id_lp ? "l.`$c_id_lp` DESC" : "1 DESC");

    $q_lp = safeQueryBeranda($koneksi, "
        SELECT l.*, f.nama_fasyankes, k.nama_kabupaten
        FROM laporan_bulanan l
        JOIN fasyankes f ON l.id_fasyankes = f.id_fasyankes
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY $ord_lp
        LIMIT 15
    ");
    if ($q_lp) {
        while ($r = mysqli_fetch_assoc($q_lp)) {
            $id_lp   = $c_id_lp ? intval($r[$c_id_lp]) : 0;
            $id_f    = intval($r['id_fasyankes']);
            $periode = trim(($c_bln ? ($r[$c_bln] ?? '') : '') . ' ' . ($c_thn ? ($r[$c_thn] ?? '') : ''));
            $ket_lp  = $periode !== '' ? "Mengirim Laporan Bulanan periode {$periode}" : "Mengirim Laporan Bulanan Vaksinasi & ICV";
            $w_raw   = $c_w_lp ? ($r[$c_w_lp] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => $id_f,
                'ref_id'          => $id_lp,
                'nama_fasyankes'  => $r['nama_fasyankes'],
                'nama_kabupaten'  => $r['nama_kabupaten'] ?? '-',
                'jenis_aktivitas' => 'Upload Laporan',
                'keterangan'      => $ket_lp,
                'target_url'      => "index.php?menu=laporan&faskes_id=" . $id_f . ($id_lp > 0 ? "&highlight_id=" . $id_lp : ""),
                'created_at'      => $w_raw,
            ], [
                'laporan|ref:' . $id_lp,
                'laporan|faskes:' . $id_f . '|time:' . $tgl_k
            ]);
        }
    }
}

// 7. Dari tabel stok_icv_harian (Update Stok ICV Harian)
$cols_stk = getTableColsBeranda($koneksi, 'stok_icv_harian');
if (!empty($cols_stk)) {
    $c_id_sk = pickColBeranda($cols_stk, ['id_stok', 'id']);
    $c_w_sk  = pickColBeranda($cols_stk, ['created_at', 'tanggal_input', 'tanggal', 'updated_at']);
    $c_sisa  = pickColBeranda($cols_stk, ['sisa_stok', 'stok_akhir', 'jumlah_stok', 'stok_tersedia']);
    $c_pakai = pickColBeranda($cols_stk, ['terpakai', 'jumlah_pakai', 'icv_terpakai']);
    $ord_sk  = $c_w_sk ? "s.`$c_w_sk` DESC" : ($c_id_sk ? "s.`$c_id_sk` DESC" : "1 DESC");

    $q_sk = safeQueryBeranda($koneksi, "
        SELECT s.*, f.nama_fasyankes, k.nama_kabupaten
        FROM stok_icv_harian s
        JOIN fasyankes f ON s.id_fasyankes = f.id_fasyankes
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        ORDER BY $ord_sk
        LIMIT 15
    ");
    if ($q_sk) {
        while ($r = mysqli_fetch_assoc($q_sk)) {
            $id_sk = $c_id_sk ? intval($r[$c_id_sk]) : 0;
            $id_f  = intval($r['id_fasyankes']);
            $w_raw = $c_w_sk ? ($r[$c_w_sk] ?? date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');

            $detail_sk = [];
            if ($c_pakai && isset($r[$c_pakai])) $detail_sk[] = "Terpakai: " . $r[$c_pakai];
            if ($c_sisa && isset($r[$c_sisa]))   $detail_sk[] = "Sisa Stok: " . $r[$c_sisa];
            $ket_sk = !empty($detail_sk)
                ? "Memperbarui Data Stok ICV Harian (" . implode(', ', $detail_sk) . ")"
                : "Memperbarui Data Stok ICV Harian";

            $tgl_k = !empty($w_raw) ? date('Y-m-d H:i', strtotime($w_raw)) : '';
            $pushAktivitas([
                'id_fasyankes'    => $id_f,
                'ref_id'          => $id_sk,
                'nama_fasyankes'  => $r['nama_fasyankes'],
                'nama_kabupaten'  => $r['nama_kabupaten'] ?? '-',
                'jenis_aktivitas' => 'Update Stok ICV',
                'keterangan'      => $ket_sk,
                'target_url'      => "index.php?menu=permohonan&kategori=stok&faskes_id=" . $id_f . ($id_sk > 0 ? "&highlight_id=" . $id_sk : ""),
                'created_at'      => $w_raw,
            ], [
                'stok|ref:' . $id_sk,
                'stok|faskes:' . $id_f . '|time:' . $tgl_k
            ]);
        }
    }
}

usort($daftar_aktivitas, function($a, $b) {
    return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
});
$daftar_aktivitas = array_slice($daftar_aktivitas, 0, 15);
?>

<!-- KARTU AKTIVITAS TERBARU (DAPAT DIKLIK LANGSUNG MENUJU DATA TERKAIT) -->
<div class="card-box" style="border-top: 4px solid var(--color-orange); margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
        <h3 style="margin: 0; color: var(--text-main);">Log Aktivitas Fasyankes Terbaru</h3>
        <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">Klik aktivitas untuk langsung membuka data terkait</span>
    </div>
    <p style="color: var(--text-muted); font-size: 13.5px; margin-bottom: 18px;">
        Rekaman aktivitas pengajuan izin baru, pendaftaran akun baru, pengiriman laporan bulanan, pembaruan data profil, update stok ICV, dan permohonan perpanjangan izin.
    </p>

    <div style="display: flex; flex-direction: column; gap: 12px;">
        <?php if (!empty($daftar_aktivitas)): ?>
            <?php foreach ($daftar_aktivitas as $act): 
                $resolved = $act['resolved'];
            ?>
            <a href="<?php echo htmlspecialchars($resolved['url']); ?>" class="log-activity-link" style="border-left-color: <?php echo $resolved['badge_bg']; ?>;" title="Klik untuk menuju detail aktivitas ini">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                    <strong style="color: var(--text-main); font-size: 14.5px;">
                        <?php echo htmlspecialchars($act['nama_fasyankes']); ?> 
                        <span style="font-weight: 500; color: var(--text-muted);">(&nbsp;<?php echo htmlspecialchars($act['nama_kabupaten']); ?>&nbsp;)</span>
                    </strong>
                    <span style="font-size: 12px; color: var(--primary-text); font-weight: 800; background: var(--primary-soft); padding: 4px 10px; border-radius: 20px;">
                        <?php echo (!empty($act['created_at']) && $act['created_at'] !== '0000-00-00 00:00:00') ? date('d M Y, H:i', strtotime($act['created_at'])) . ' WITA' : 'Baru Tercatat'; ?>
                    </span>
                </div>
                <div style="font-size: 13.5px; color: var(--text-dark); display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span style="background: <?php echo $resolved['badge_bg']; ?>; color: white; padding: 3px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
                        <?php echo htmlspecialchars($resolved['badge']); ?>
                    </span>
                    <span style="flex: 1; min-width: 200px;"><?php echo htmlspecialchars($act['keterangan']); ?></span>
                    <span class="log-activity-cta"><?php echo htmlspecialchars($resolved['cta']); ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 24px; background: var(--surface-2); border-radius: 12px; color: var(--text-muted);">
                Belum ada aktivitas tercatat di sistem.
            </div>
        <?php endif; ?>
    </div>
</div>