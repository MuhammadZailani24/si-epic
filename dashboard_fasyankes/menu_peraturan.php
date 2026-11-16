<?php
include __DIR__ . '/../config/koneksi.php';

$kategori_pilih = isset($_GET['kategori']) ? urldecode($_GET['kategori']) : '';

// Susunan Kategori Peraturan
$peraturan_list = [
    "Vaksinasi Internasional (Kemenkes)",
    "Vaksinasi Internasional (Arab Saudi)",
    "Penerbitan ICV / e-ICV",
    "Vaksinasi Internasional Kondisi Khusus",
    "Tarif Pelayanan Vaksinasi dan Penerbitan ICV",
    "Peraturan Pembiayaan",
    "Peraturan Lainnya"
];
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Peraturan Perundang-undangan</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Dasar hukum dan regulasi terkait karantina kesehatan serta vaksinasi internasional.</p>
</div>

<?php if (empty($kategori_pilih)): ?>
    <!-- TAMPILAN GRID CARD PERATURAN -->
    <div class="grid-cards">
        <?php foreach($peraturan_list as $p): 
            // Hitung jumlah file yang tersedia di kategori ini
            $q_count = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM dokumen_publik WHERE kategori = '" . mysqli_real_escape_string($koneksi, $p) . "'");
            $d_count = mysqli_fetch_assoc($q_count);
            $jumlah_file = $d_count['jml'];
        ?>
        <div class="sub-card" style="border-top-color: var(--color-lime); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; margin-bottom: 8px; color: #333;"><?php echo $p; ?></h4>
                <p style="font-size: 13px; color: var(--text-light); margin-bottom: 15px;">Kumpulan dokumen regulasi resmi pemerintah. (<b style="color: var(--color-teal);"><?php echo $jumlah_file; ?> File</b>)</p>
            </div>
            <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($p); ?>" class="btn-action" style="background: var(--color-teal); text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white; display: block;">Buka Kategori &rarr;</a>
        </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <!-- TAMPILAN DETAIL FILE DI DALAM KATEGORI YANG DIKLIK (DENGAN URUTAN YANG DISINKRONISASI) -->
    <a href="index.php?menu=peraturan" class="btn-action" style="background: #666; display: inline-block; margin-bottom: 20px; padding: 8px 16px; border-radius: 6px; text-decoration: none; color: white;">&larr; Kembali ke Daftar Kategori</a>

    <div class="card-box" style="border-top: 4px solid var(--color-teal);">
        <h3>Kategori: <?php echo htmlspecialchars($kategori_pilih); ?></h3>
        
        <?php
        // Ambil data file dengan mengikuti urutan yang sudah diatur Admin
        $kat_sql = mysqli_real_escape_string($koneksi, $kategori_pilih);
        $q_files = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = '$kat_sql' ORDER BY urutan ASC, created_at ASC");
        
        if (mysqli_num_rows($q_files) > 0):
        ?>
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr>
                    <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left; width: 60px;">No</th>
                    <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Judul Dokumen Peraturan</th>
                    <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Tanggal Upload</th>
                    <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; while($f = mysqli_fetch_assoc($q_files)): ?>
                <tr>
                    <!-- Menampilkan nomor / urutan -->
                    <td style="padding: 12px; border-bottom: 1px solid #eee; font-weight: bold; color: #555;">
                        <?php echo $no++; ?>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($f['judul_dokumen']); ?></b></td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($f['created_at'])); ?></td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                        <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" target="_blank" class="btn-action" style="background: #555; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Lihat</a>
                        <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" download class="btn-action" style="background: var(--color-teal); padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px;">Download</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="color: var(--text-light); text-align: center; padding: 30px 0;">Belum ada dokumen peraturan yang diunggah oleh Admin untuk kategori ini.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>