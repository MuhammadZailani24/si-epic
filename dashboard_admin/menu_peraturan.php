<?php
require_once __DIR__.'/dokumen_manager.php';
$pesan_notif='';
$kategori_pilih=$_GET['kategori']??'';
$peraturan_list = [
    "Vaksinasi Internasional (Kemenkes)",
    "Vaksinasi Internasional (Arab Saudi)",
    "Penerbitan ICV / e-ICV",
    "Vaksinasi Internasional Kondisi Khusus",
    "Tarif Pelayanan Vaksinasi dan Penerbitan ICV",
    "Peraturan Pembiayaan",
    "Peraturan Lainnya"
];

if(!in_array($kategori_pilih,$peraturan_list,true)) $kategori_pilih='';
?>
<div class="card-box" style="border-left: 6px solid var(--color-lime);">
    <h2>Kelola Peraturan Perundang-undangan</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pilih kategori card di bawah untuk mengelola dan mengatur urutan dokumen regulasi.</p>
</div>

<?php echo $pesan_notif; ?>

<?php if (empty($kategori_pilih)): ?>
    <!-- TAMPILAN CARD KATEGORI DI ADMIN (SAMA SEPERTI DI USER) -->
    <div class="grid-cards">
        <?php foreach($peraturan_list as $p): 
            $q_count = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM dokumen_publik WHERE kategori = '" . mysqli_real_escape_string($koneksi, $p) . "'");
            $d_count = mysqli_fetch_assoc($q_count);
            $jumlah_file = $d_count['jml'];
        ?>
        <div class="sub-card" style="border-top-color: var(--color-lime); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; margin-bottom: 8px; color: #333;"><?php echo $p; ?></h4>
                <p style="font-size: 13px; color: var(--text-light); margin-bottom: 15px;">Kelola dokumen regulasi. (<b style="color: var(--color-teal);"><?php echo $jumlah_file; ?> File Terunggah</b>)</p>
            </div>
            <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($p); ?>" class="btn-action" style="background: var(--color-lime); color: #333; text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; display: block;">Kelola Kategori &rarr;</a>
        </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
<a href="index.php?menu=peraturan" class="btn-aksi">← Kembali ke Semua Kategori</a>
<?php epic_kelola_dokumen($koneksi,$kategori_pilih,'Kelola Peraturan: '.$kategori_pilih,'index.php?menu=peraturan&kategori='.urlencode($kategori_pilih),['pdf']); ?>
<?php endif; ?>
