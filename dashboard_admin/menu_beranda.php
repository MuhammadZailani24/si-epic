<?php
if (!isset($koneksi)) {
    include __DIR__ . '/../config/koneksi.php';
}

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_faskes = intval($_GET['id']);
    $aksi = $_GET['aksi'];
    if ($aksi === 'verifikasi') {
        mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = 'aktif' WHERE id_fasyankes = '$id_faskes'");
        header("Location: index.php?menu=beranda&status=sukses"); exit;
    } elseif ($aksi === 'tolak') {
        mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = 'tidak_aktif' WHERE id_fasyankes = '$id_faskes'");
        header("Location: index.php?menu=beranda&status=sukses"); exit;
    }
}

$kab_query = mysqli_query($koneksi, "SELECT id_kabupaten, nama_kabupaten FROM kabupaten_kota ORDER BY id_kabupaten ASC");
$label_grafik = []; $data_grafik = [];

while($k = mysqli_fetch_assoc($kab_query)) {
    $label_grafik[] = str_replace(['Kabupaten ', 'Kota '], '', $k['nama_kabupaten']);
    $id_kab = $k['id_kabupaten'];
    $cek_log = mysqli_query($koneksi, "SELECT COUNT(l.id_log) as total FROM log_aktivitas l JOIN fasyankes f ON l.id_fasyankes = f.id_fasyankes WHERE f.id_kabupaten = '$id_kab'");
    $tot_log = mysqli_fetch_assoc($cek_log)['total'];
    if ($tot_log > 0) { $data_grafik[] = min(100, ($tot_log * 10)); } else { $data_grafik[] = 0; }
}

$aktivitas_query = mysqli_query($koneksi, "
    SELECT l.*, f.nama_fasyankes, k.nama_kabupaten 
    FROM log_aktivitas l 
    JOIN fasyankes f ON l.id_fasyankes = f.id_fasyankes 
    JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
    ORDER BY l.created_at DESC LIMIT 7
");

// AMBIL DATA PERMOHONAN AKUN BARU DAN COCOKKAN DENGAN TABEL PENGAJUAN (JOIN)
$fasyankes_pending = mysqli_query($koneksi, "
    SELECT f.*, k.nama_kabupaten, pib.id_pengajuan as izin_valid 
    FROM fasyankes f 
    JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
    LEFT JOIN pengajuan_izin_baru pib ON f.no_surat_izin = pib.nomor_surat_izin AND f.masa_berlaku_izin = pib.masa_kadaluarsa_izin AND pib.status_pengajuan = 'diterima'
    WHERE f.status_aktif = 'menunggu_verifikasi' 
    ORDER BY f.created_at ASC
");
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php if(isset($_GET['status']) && $_GET['status'] == 'sukses'): ?>
    <div class='alert-success'>
        <i class="fas fa-check-circle" style="margin-right: 8px;"></i> Aksi berhasil! Status akun Fasyankes telah diperbarui.
    </div>
<?php endif; ?>

<!-- KARTU STATISTIK KEPATUHAN -->
<div class="card-box" style="border-top: 4px solid var(--primary); margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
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

<!-- KARTU AKTIVITAS TERBARU -->
<div class="card-box" style="border-top: 4px solid var(--color-orange); margin-bottom: 24px;">
    <h3 style="margin-bottom: 20px; color: var(--text-main);"><i class="fas fa-history" style="margin-right: 8px; color: var(--color-orange);"></i> Log Aktivitas Fasyankes Terbaru</h3>
    <div style="display: flex; flex-direction: column; gap: 12px;">
        <?php if(mysqli_num_rows($aktivitas_query) > 0): ?>
            <?php while($act = mysqli_fetch_assoc($aktivitas_query)): ?>
            <div style="padding: 15px 18px; background: var(--surface-solid); border-radius: 12px; border-left: 4px solid var(--primary); box-shadow: var(--shadow-sm); border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <strong style="color: var(--text-main); font-size: 14px;">
                        <?php echo htmlspecialchars($act['nama_fasyankes']); ?> 
                        <span style="font-weight: 500; color: var(--text-muted);">(&nbsp;<?php echo htmlspecialchars($act['nama_kabupaten']); ?>&nbsp;)</span>
                    </strong>
                    <span style="font-size: 12px; color: var(--primary); font-weight: 800; background: var(--primary-soft); padding: 4px 10px; border-radius: 20px;">
                        <?php echo date('d M Y, H:i', strtotime($act['created_at'])); ?>
                    </span>
                </div>
                <div style="font-size: 13px; color: var(--text-dark); display: flex; align-items: center; gap: 10px;">
                    <span style="background: var(--color-teal); color: white; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                        <?php echo htmlspecialchars($act['jenis_aktivitas']); ?>
                    </span>
                    <?php echo htmlspecialchars($act['keterangan']); ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; background: var(--surface-2); border-radius: 12px; color: var(--text-muted);">
                Belum ada aktivitas tercatat di sistem.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- KARTU PERMOHONAN AKUN BARU -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan);">
    <h3 style="margin-bottom: 5px; color: var(--text-main);"><i class="fas fa-user-clock" style="margin-right: 8px; color: var(--color-cyan);"></i> Permohonan Pembuatan Akun Fasyankes Baru</h3>
    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
        Verifikasi kecocokan data izin operasional sebelum menyetujui akses akun.
    </p>

    <?php if(mysqli_num_rows($fasyankes_pending) > 0): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Data Fasyankes & Pimpinan</th>
                    <th>Lokasi (Kab/Kota)</th>
                    <th>Detail Surat Izin Operasional</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php while($f = mysqli_fetch_assoc($fasyankes_pending)): ?>
                <tr>
                    <td>
                        <div style="font-weight: 800; color: var(--text-main); font-size: 15px; margin-bottom: 4px;">
                            <?php echo htmlspecialchars($f['nama_fasyankes']); ?>
                        </div>
                        <div style="font-size: 13px; color: var(--text-muted); font-weight: 600;">
                            Pimpinan: <span style="color: var(--text-dark);"><?php echo htmlspecialchars($f['nama_pimpinan'] ?? 'Belum ada data'); ?></span>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight: 700; color: var(--text-dark); font-size: 14px;">
                            <?php echo htmlspecialchars($f['nama_kabupaten']); ?>
                        </div>
                    </td>
                    
                    <!-- BAGIAN DETAIL SURAT IZIN DENGAN KETERANGAN -->
                    <td>
                        <div style="font-weight: 700; color: var(--text-dark); font-size: 14px; margin-bottom: 4px;">
                            No. <?php echo htmlspecialchars($f['no_surat_izin']); ?>
                        </div>
                        <div style="font-size: 12px; color: var(--rose-strong); font-weight: 800; margin-bottom: 8px;">
                            Exp: 
                            <?php 
                                $exp_date = isset($f['masa_berlaku_izin']) ? $f['masa_berlaku_izin'] : null;
                                echo ($exp_date && $exp_date != '0000-00-00') ? date('d F Y', strtotime($exp_date)) : 'Data Tanggal Tidak Tersedia';
                            ?>
                        </div>
                        
                        <!-- Keterangan Sinkronisasi Izin -->
                        <?php if(!empty($f['izin_valid'])): ?>
                            <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; border: 1px solid rgba(16, 185, 129, 0.2);">
                                ✅ Fasyankes sudah di beri izin (Data Sinkron)
                            </div>
                        <?php else: ?>
                            <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; border: 1px solid rgba(239, 68, 68, 0.2);">
                                ⚠️ Data izin tidak cocok / belum disetujui
                            </div>
                        <?php endif; ?>
                    </td>

                    <td style="text-align: center;">
                        <span class="badge-pending" style="display: inline-block;">MENUNGGU</span>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <a href="index.php?menu=beranda&aksi=verifikasi&id=<?php echo $f['id_fasyankes']; ?>" class="btn-aksi btn-acc" style="padding: 10px 16px; font-size: 12px;" onclick="return confirm('Apakah Anda yakin data ini valid dan ingin menyetujui akun ini?');">
                                Setujui
                            </a>
                            <a href="index.php?menu=beranda&aksi=tolak&id=<?php echo $f['id_fasyankes']; ?>" class="btn-aksi btn-rej" style="padding: 10px 16px; font-size: 12px;" onclick="return confirm('Yakin ingin menolak permohonan akun fasyankes ini?');">
                                Tolak
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px 20px; background: var(--surface-2); border-radius: 12px; border: 2px dashed var(--border-strong);">
            <div style="font-size: 40px; margin-bottom: 10px;">🛡️</div>
            <h4 style="color: var(--text-dark); margin-bottom: 5px;">Data Aman</h4>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Tidak ada permohonan akun fasyankes baru saat ini.</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('kepatuhanChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const persenDiDalamBar = {
        id: 'persenDiDalamBar',
        afterDatasetsDraw(chart, args, pluginOptions) {
            const { ctx, data } = chart;
            ctx.save();
            data.datasets[0].data.forEach((datapoint, index) => {
                const meta = chart.getDatasetMeta(0);
                const bar = meta.data[index];
                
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
            labels: <?php echo json_encode($label_grafik); ?>,
            datasets: [{
                label: 'Tingkat Kedisiplinan (%)', 
                data: <?php echo json_encode($data_grafik); ?>,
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
});
</script>