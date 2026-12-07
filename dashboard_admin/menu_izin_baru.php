<?php
require_once __DIR__.'/dokumen_manager.php';
require_once __DIR__.'/../config/izin_proses.php';
epic_admin();
$url='index.php?menu=izin_baru';
$pesan_notif='';
if(isset($_POST['izin_aksi'])) {
    try {
        if($_POST['izin_aksi']==='retry_email') {
            epic_cek_csrf();
            $event=(int)($_POST['id_riwayat']??0);
        } else $event=epic_proses_izin($koneksi,$_POST,$_FILES);
        $ok=epic_kirim_riwayat($koneksi,$event);
        $pesan_notif='<div class="alert-success">Data tersimpan. '.($ok?'Email pemberitahuan berhasil dikirim.':'Email belum terkirim; gunakan tombol Kirim Ulang Email pada riwayat.').'</div>';
    } catch(Throwable $e) { $pesan_notif='<div class="alert-error">'.epic_h($e instanceof mysqli_sql_exception?'Gagal menyimpan perubahan.':$e->getMessage()).'</div>'; }
}
?>
<div class="epic-ui"><div class="card-box" style="border-left:6px solid var(--color-cyan)">
    <h2>Layanan Publik & Pengajuan Izin Baru</h2>
    <p style="color:var(--text-muted);margin-top:5px">Kelola Juknis landing page dan proses pemeriksaan, jadwal, serta hasil verifikasi Fasyankes.</p>
</div>
<?php echo $pesan_notif; epic_kelola_dokumen($koneksi,'juknis_landing','Kelola Petunjuk Teknis (Landing Page)',$url); ?>
<div class="card-box" style="border-top:4px solid var(--color-orange)">
    <h3 style="margin-bottom:15px">Daftar Pengajuan Izin Fasyankes Baru</h3>
    <?php
    $id=(int)($_GET['proses_id']??0);
    if(isset($_POST['id_pengajuan'])) $id=(int)$_POST['id_pengajuan'];
    $detail=$id?mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM pengajuan_izin_baru WHERE id_pengajuan=$id")):null;
    if($detail):
        $st=$detail['status_pengajuan'];
        $tgl=json_decode($detail['tanggal_verifikasi']??'[]',true)?:[];
        $petugas=json_decode($detail['petugas_verifikasi']??'[]',true)?:[];
        $berkas_perbaikan=epic_berkas_perbaikan($koneksi,$id,true);
    ?>
    <div class="epic-detail" style="padding:20px;border:1px solid var(--border-strong);border-left:5px solid var(--color-orange);border-radius:10px;margin-bottom:25px">
        <h4><?=epic_h($detail['nama_instansi'])?> — <?=epic_h($detail['kode_tracking'])?></h4>
        <p style="margin:10px 0"><b>Status:</b> <?=epic_h(epic_status_izin($st))?><br>Email: <?=epic_h($detail['kontak'])?></p>
        <?php if($tgl): ?><p><b>Jadwal:</b> <?=epic_h(implode(', ',$tgl))?><br><b>Petugas:</b> <?=epic_h(implode(', ',$petugas))?></p><?php endif;?>
        <?php if($detail['catatan_verifikasi']): ?><p><b>Catatan verifikasi:</b> <?=nl2br(epic_h($detail['catatan_verifikasi']))?></p><?php endif;?>
        <?php if($berkas_perbaikan): ?>
        <div style="margin:18px 0;padding:14px;border:1px solid var(--border-strong);border-radius:8px">
            <h4>Daftar & Histori Berkas Perbaikan</h4>
            <div class="table-responsive"><table class="epic-table-files"><thead><tr><th>Putaran</th><th>Nama Berkas</th><th>Status</th><th>File</th></tr></thead><tbody>
            <?php foreach($berkas_perbaikan as $b): ?>
            <tr><td><?= (int)$b['putaran'] ?></td><td><?=epic_h($b['nama_berkas'])?></td>
                <td><?=$b['file_tersimpan']?'Sudah diunggah':'Belum diunggah'?><?php if($b['uploaded_at']): ?><br><small><?=epic_h($b['uploaded_at'])?></small><?php endif;?></td>
                <td><?php if($b['file_tersimpan']): ?><span class="epic-actions epic-file-actions"><a class="epic-btn epic-view" href="unduh_perbaikan.php?id=<?=(int)$b['id_berkas']?>&amp;mode=lihat" target="_blank" rel="noopener noreferrer">Lihat Berkas</a> <a class="epic-btn epic-download" href="unduh_perbaikan.php?id=<?=(int)$b['id_berkas']?>">Unduh Berkas</a></span><small class="epic-file-name"><?=epic_h($b['nama_file_asli'])?></small><?php else: ?>—<?php endif;?></td></tr>
            <?php endforeach;?></tbody></table></div>
        </div>
        <?php endif;?>
        <?php if($st==='ditunda'): ?>
            <p style="margin:12px 0">Menunggu pemohon mengunggah seluruh berkas melalui kode tracking. Jika daftar perlu diperbarui, kirim permintaan perbaikan baru di bawah.</p>
        <?php endif;?>
        <?php if(!in_array($st,['ditolak','ditunda'],true)): ?>
        <form action="<?=epic_h($url.'&proses_id='.$id)?>" method="post" enctype="multipart/form-data" style="margin-top:15px">
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
            <input type="hidden" name="id_pengajuan" value="<?=$id?>">
            <input type="hidden" name="status_awal" value="<?=epic_h($st)?>">
            <?php if($st==='diproses'): ?>
                <h4>Tahap 1 — Pemeriksaan Berkas</h4>
                <div class="form-group-admin"><label>Keputusan berkas</label>
                    <select name="izin_aksi" required id="keputusan" onchange="epicToggle()"><option value="">Pilih keputusan</option><option value="berkas_terima">Berkas diterima</option><option value="berkas_tolak">Berkas ditolak</option></select>
                </div>
                <div class="form-group-admin" id="blok_alasan" hidden><label>Alasan penolakan</label><textarea name="alasan" rows="4" id="alasan"></textarea><small>Pemohon akan diminta mengajukan ulang.</small></div>
            <?php elseif(in_array($st,['menunggu_jadwal','perbaikan_dikirim'],true)): ?>
                <h4><?=$st==='perbaikan_dikirim'?'Berkas Perbaikan Diterima — Periksa Sebelum Menjadwalkan Verifikasi Ulang (Zoom)':'Tahap 2 — Jadwal Pelaksanaan Verifikasi'?></h4>
                <input type="hidden" name="izin_aksi" value="jadwal">
                <div class="form-group-admin"><label>Tanggal verifikasi (satu hari atau beberapa tanggal)</label>
                    <div id="tanggal_list"><div class="epic-date-row"><input type="date" name="tanggal_verifikasi[]" required></div></div>
                    <button type="button" class="epic-btn epic-secondary" onclick="epicTambahTanggal()">+ Tambah tanggal</button>
                </div>
                <div class="epic-form-grid"><?php for($i=1;$i<=4;$i++): ?><div class="form-group-admin"><label>Nama petugas <?=$i?></label><input name="petugas_verifikasi[]" type="text" required maxlength="200"></div><?php endfor;?></div>
            <?php elseif($st==='menunggu_verifikasi'||$st==='diterima'): ?>
                <h4><?=$st==='diterima'?'Edit Surat Izin Terbit':'Tahap 3 — Hasil Pelaksanaan Verifikasi'?></h4>
                <?php if($st==='menunggu_verifikasi'): ?>
                <div class="form-group-admin"><label>Hasil verifikasi</label><select id="keputusan" name="izin_aksi" required onchange="epicToggle()"><option value="">Pilih hasil</option><option value="hasil_terbit">Telah memenuhi persyaratan dan dapat diterbitkan izin</option><option value="hasil_tunda">Tidak memenuhi persyaratan dan penerbitan izin ditunda</option></select></div>
                <div id="blok_catatan" class="form-group-admin" hidden><label>Kekurangan / ketidaksesuaian hasil verifikasi</label><textarea id="catatan" name="catatan" rows="4"></textarea><label style="margin-top:12px">Nama berkas yang perlu dilengkapi (satu baris per berkas, maksimal 10)</label><textarea id="daftar_berkas" name="daftar_berkas" rows="5" placeholder="Surat izin operasional&#10;Sertifikat pelatihan&#10;SOP pelayanan"></textarea><small>Pemohon wajib mengunggah satu file untuk setiap nama berkas melalui kode tracking.</small></div>
                <?php else: ?><input type="hidden" name="izin_aksi" value="edit_izin"><?php endif;?>
                <div id="blok_terbit" <?=$st==='menunggu_verifikasi'?'hidden':''?>>
                    <?php if($st==='menunggu_verifikasi'): ?>
                    <div class="form-group-admin"><label>Nomor Surat Izin</label><input id="nomor" name="nomor_surat_izin" type="text" maxlength="100" value="<?=epic_h($detail['nomor_surat_izin'])?>" <?=$st==='diterima'?'required':''?>></div>
                    <div class="form-group-admin"><label>Masa berlaku izin (tanggal terakhir masih aktif)</label><input id="exp" type="date" name="masa_kadaluarsa_izin" value="<?=epic_h($detail['masa_kadaluarsa_izin'])?>" <?=$st==='diterima'?'required':''?>></div>
                    <?php else: ?><p>Nomor surat: <?=epic_h($detail['nomor_surat_izin']??'-')?> | Masa berlaku: <?=epic_h($detail['masa_kadaluarsa_izin']??'-')?> (tidak diubah)</p><?php endif;?>
                    <div class="form-group-admin"><label><?=$st==='diterima'?'Ganti file surat izin resmi (PDF)':'Surat izin resmi (PDF)'?></label><input id="file_pdf" type="file" name="file_izin_terbit" accept=".pdf" <?=$st==='diterima'?'required':''?>></div>
                </div>
            <?php endif;?>
            <div class="epic-actions epic-footer"><button class="epic-btn" type="submit">Simpan & Kirim Notifikasi</button>
            <a class="epic-btn epic-secondary" href="<?=$url?>">Tutup</a></div>
        </form>
        <?php endif;?>
        <?php if(in_array($st,['ditunda','perbaikan_dikirim'],true)): ?>
        <form action="<?=epic_h($url.'&proses_id='.$id)?>" method="post" style="margin-top:20px;padding:16px;border:1px solid var(--border-strong);border-radius:8px">
            <h4><?=$st==='ditunda'?'Buat / Perbarui Daftar Kekurangan':'Minta Perbaikan Berkas Kembali'?></h4>
            <p>Daftar baru akan menjadi permintaan aktif; berkas dari putaran sebelumnya tetap disimpan di histori.</p>
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
            <input type="hidden" name="id_pengajuan" value="<?=$id?>">
            <input type="hidden" name="status_awal" value="<?=epic_h($st)?>">
            <input type="hidden" name="izin_aksi" value="minta_perbaikan">
            <input type="hidden" name="putaran_awal" value="<?=$berkas_perbaikan?(int)$berkas_perbaikan[0]['putaran']:0?>">
            <div class="form-group-admin"><label>Catatan kekurangan</label><textarea name="catatan" rows="3" required><?=epic_h($st==='ditunda'?($detail['catatan_verifikasi']??''):'')?></textarea></div>
            <div class="form-group-admin"><label>Nama dokumen (satu baris per berkas, maksimal 10)</label><textarea name="daftar_berkas" rows="5" required placeholder="Surat izin operasional&#10;Sertifikat pelatihan"><?=epic_h($st==='ditunda'&&$berkas_perbaikan?implode("\n",array_column(array_filter($berkas_perbaikan,function($b)use($berkas_perbaikan){return $b['putaran']===$berkas_perbaikan[0]['putaran'];}),'nama_berkas')):'')?></textarea></div>
            <div class="epic-actions epic-footer"><button class="epic-btn" type="submit">Kirim Permintaan Perbaikan</button></div>
        </form>
        <?php endif;?>
        <h4 style="margin-top:25px">Riwayat Perubahan & Email</h4>
        <?php $hist=mysqli_query($koneksi,"SELECT * FROM riwayat_izin_baru WHERE id_pengajuan=$id ORDER BY id_riwayat DESC"); ?>
        <?php if(!mysqli_num_rows($hist)): ?><p>Belum ada riwayat baru untuk pengajuan lama ini.</p><?php endif;?>
        <?php while($h=mysqli_fetch_assoc($hist)): ?>
            <div style="padding:10px;border-bottom:1px solid var(--border)">
                <b><?=epic_h(epic_status_izin($h['status']))?></b> <small><?=epic_h($h['created_at'])?> WITA</small>
                <p><?=nl2br(epic_h($h['rincian']))?></p>
                <div class="epic-email-row"><small>Email: <?=epic_h(['sent'=>'Terkirim','failed'=>'Gagal','pending'=>'Menunggu','sending'=>'Sedang dikirim'][$h['email_status']]??$h['email_status'])?></small>
                <?php if($h['email_status']!=='sent'): ?><form method="post" action="<?=epic_h($url.'&proses_id='.$id)?>" class="epic-actions">
                    <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>"><input type="hidden" name="id_riwayat" value="<?=$h['id_riwayat']?>"><button class="epic-btn epic-secondary epic-small" name="izin_aksi" value="retry_email">Kirim Ulang Email</button>
                </form><?php endif;?></div>
            </div>
        <?php endwhile;?>
    </div>
    <?php endif;?>
    <div class="table-responsive"><table class="epic-table"><thead><tr><th>Kode Tracking</th><th>Pemohon & Instansi</th><th>No. Surat & Exp</th><th>Berkas</th><th>Status</th><th class="epic-col-action">Aksi</th></tr></thead><tbody>
    <?php $list=mysqli_query($koneksi,"SELECT * FROM pengajuan_izin_baru ORDER BY created_at DESC,id_pengajuan DESC"); while($p=mysqli_fetch_assoc($list)): ?>
    <tr>
        <td><b><?=epic_h($p['kode_tracking'])?></b></td>
        <td><b><?=epic_h($p['nama_instansi'])?></b><br><small><?=epic_h($p['nama_pemohon'])?></small></td>
        <td><?=epic_h($p['nomor_surat_izin']??'-')?><br><small><?=epic_h($p['masa_kadaluarsa_izin']??'')?></small></td>
        <td><span class="epic-actions epic-compact"><?php foreach(['file_persyaratan'=>'Surat','lampiran_tambahan'=>'Lampiran','file_izin_terbit'=>'Izin Terbit'] as $key=>$label): if(!empty($p[$key])): ?><a class="epic-btn epic-view epic-small" href="../uploads/<?=rawurlencode($p[$key])?>" target="_blank" rel="noopener"><?=$label?></a> <?php endif; endforeach;?></span></td>
        <td><span class="<?=$p['status_pengajuan']==='diterima'?'badge-aktif':(in_array($p['status_pengajuan'],['ditolak','ditunda'],true)?'badge-nonaktif':'badge-pending')?> epic-status"><?=epic_h(epic_status_izin($p['status_pengajuan']))?></span></td>
        <td class="epic-col-action"><a class="epic-btn epic-process epic-small" href="<?=epic_h($url.'&proses_id='.$p['id_pengajuan'])?>"><?=epic_h(['diproses'=>'Periksa Berkas','menunggu_jadwal'=>'Input Jadwal','menunggu_verifikasi'=>'Input Hasil','ditunda'=>'Daftar Perbaikan','perbaikan_dikirim'=>'Periksa Berkas Perbaikan','diterima'=>'Edit / Riwayat','ditolak'=>'Riwayat'][$p['status_pengajuan']]??'Detail')?></a></td>
    </tr>
    <?php endwhile;?></tbody></table></div>
</div></div>
<script>
function epicToggle(){
    const k=document.getElementById('keputusan'); if(!k)return;
    for(const [blok,ids,aktif] of [['blok_alasan',['alasan'],k.value==='berkas_tolak'],['blok_catatan',['catatan','daftar_berkas'],k.value==='hasil_tunda'],['blok_terbit',['nomor','exp','file_pdf'],k.value==='hasil_terbit']]){
        const b=document.getElementById(blok); if(!b)continue; b.hidden=!aktif; b.style.display=aktif?'':'none'; for(const id of ids){const f=document.getElementById(id);f.required=aktif;f.disabled=!aktif;}
    }
}
function epicTambahTanggal(){
    const row=document.createElement('div'); row.className='epic-date-row';
    const inp=document.createElement('input'); inp.type='date'; inp.name='tanggal_verifikasi[]'; inp.required=true;
    const btn=document.createElement('button');btn.type='button';btn.className='epic-btn epic-danger';btn.textContent='Hapus';btn.onclick=()=>row.remove();row.append(inp,btn);document.getElementById('tanggal_list').append(row);
}
epicToggle();
</script>
