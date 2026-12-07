<?php
require_once __DIR__.'/../config/perpanjangan.php';
pp_patch($koneksi);
$canProcess=in_array($_SESSION['role']??'',['admin','super_admin'],true);
$err='';$notice=$_SESSION['pp_admin_flash']??'';unset($_SESSION['pp_admin_flash']);$validPeriod=true;
try{$period=pp_period($_GET);}catch(Throwable $e){$period=['custom','',''];$validPeriod=false;$err=$e->getMessage();}
[$p,$start,$end]=$period;
$query=http_build_query(['periode'=>$p,'mulai'=>$start,'sampai'=>$end]);
$url='index.php?menu=permohonan&kategori=perpanjangan&'.$query;
$id=(int)($_GET['proses_id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'&&!$_POST)$err='Unggahan tidak diterima. Periksa batas ukuran total file pada server.';
if(isset($_POST['izin_aksi'])){
    $id=(int)($_POST['pp_id']??0);
    try{
        epic_admin();epic_cek_csrf();
        if($_POST['izin_aksi']==='retry_email'){
            $event=(int)($_POST['id_riwayat']??0);
            $check=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT id_riwayat FROM riwayat_perpanjangan WHERE id_riwayat=$event AND id_pengajuan=$id"));
            if(!$check)throw new RuntimeException('Riwayat tidak ditemukan.');
        }else $event=pp_process($koneksi,$_POST,$_FILES);
        try{$ok=pp_mail($koneksi,$event);}catch(Throwable $e){$ok=false;}
        $notice='Data tersimpan. '.($ok?'Email berhasil dikirim.':'Email belum terkirim. Gunakan Kirim Ulang Email pada riwayat.');
        if(!headers_sent()){$_SESSION['pp_admin_flash']=$notice;header('Location: '.$url.'&proses_id='.$id,true,303);exit;}
    }catch(Throwable $e){$err=$e instanceof mysqli_sql_exception?'Gagal menyimpan perubahan. Silakan coba kembali.':$e->getMessage();}
}
$list=$validPeriod?pp_list($koneksi,$period):[];
$detail=$id?pp_row($koneksi,$id):null;
?>
<div class="epic-ui"><div class="epic-back"><a href="index.php?menu=permohonan" class="epic-btn epic-secondary">← Kembali</a></div>
<div class="card-box" style="border-top:4px solid var(--color-orange)">
<h3>Permohonan Perpanjangan Masa Aktif</h3>
<p style="margin:8px 0 16px">Pemeriksaan berkas, jadwal verifikasi, hasil dan penerbitan izin.</p>
<?php if($err): ?><div class="alert-error"><?=epic_h($err)?></div><?php endif;?>
<?php if($notice): ?><div class="alert-success"><?=epic_h($notice)?></div><?php endif;?>
<form method="get" class="epic-filter">
<input type="hidden" name="menu" value="permohonan"><input type="hidden" name="kategori" value="perpanjangan">
<div class="form-group-admin epic-filter-main"><label for="pp_period">Periode pengajuan</label><select name="periode" id="pp_period" onchange="ppFilter()"><?php foreach(['semua'=>'Semua waktu','hari'=>'Hari ini','bulan'=>'Bulan ini','tahun'=>'Tahun ini','custom'=>'Custom'] as $v=>$label):?><option value="<?=$v?>" <?=$p===$v?'selected':''?>><?=$label?></option><?php endforeach;?></select></div>
<div id="pp_custom" class="epic-filter-dates" <?=$p!=='custom'?'hidden':''?>><div class="form-group-admin"><label for="pp_mulai">Dari</label><input type="date" id="pp_mulai" name="mulai" value="<?=epic_h($start)?>"></div><div class="form-group-admin"><label for="pp_sampai">Sampai</label><input type="date" id="pp_sampai" name="sampai" value="<?=epic_h($end)?>"></div></div>
<div class="epic-actions epic-filter-actions"><button class="epic-btn" type="submit">Terapkan Filter</button>
<a class="epic-btn epic-secondary" href="index.php?menu=permohonan&kategori=perpanjangan">Reset</a></div>
</form>
<div class="epic-toolbar"><b><?=count($list)?> pengajuan</b>
<?php if($validPeriod):?><div class="epic-actions"><a class="epic-btn epic-pdf" href="export_perpanjangan.php?format=pdf&amp;<?=epic_h($query)?>">↓ Export PDF</a>
<a class="epic-btn epic-excel" href="export_perpanjangan.php?format=xlsx&amp;<?=epic_h($query)?>">↓ Export Excel</a></div><?php endif;?>
</div>
<?php if($detail):
$st=pp_status($detail['status_permohonan']);$tgl=json_decode($detail['tanggal_verifikasi']??'[]',true)?:[];$petugas=json_decode($detail['petugas_verifikasi']??'[]',true)?:[];$berkas_perbaikan=pp_docs($koneksi,$id,true);
?>
    <div class="epic-detail" style="padding:20px;border:1px solid var(--border-strong);border-left:5px solid var(--color-orange);border-radius:10px;margin-bottom:25px">
        <h4><?=epic_h($detail['nama_fasyankes'])?> — <?=epic_h(pp_code($detail))?></h4>
        <p style="margin:10px 0"><b>Status:</b> <?=epic_h(pp_label($detail['status_permohonan']))?><br>Email: <?=epic_h(pp_email($detail))?></p>
        <p><b>No. surat permohonan:</b> <?=epic_h($detail['nomor_surat'])?> | <b>Diajukan:</b> <?=epic_h($detail['created_at'])?> WITA</p>
        <p><b>Izin akun saat ini:</b> <?=epic_h($detail['nomor_akun'])?> · berlaku sampai <?=epic_h($detail['masa_akun'])?></p>
        <?php /* Document actions aligned in rows. */ ?><div class="epic-file-list"><?php foreach(['file_surat'=>'Surat permohonan','file_lampiran'=>'Lampiran','file_izin_terbit'=>'Izin perpanjangan'] as $key=>$label): ?><div class="epic-file-row"><b class="epic-file-label"><?=$label?></b><span class="epic-actions epic-file-actions"><?=pp_file_links($id,$key,$detail[$key])?></span></div><?php endforeach;?></div>
        <?php if($detail['alasan_penolakan']): ?><p><b>Alasan penolakan:</b> <?=nl2br(epic_h($detail['alasan_penolakan']))?></p><?php endif;?>
        <?php if($tgl): ?><p><b>Jadwal:</b> <?=epic_h(implode(', ',$tgl))?><br><b>Petugas:</b> <?=epic_h(implode(', ',$petugas))?></p><?php endif;?>
        <?php if($detail['catatan_verifikasi']): ?><p><b>Catatan verifikasi:</b> <?=nl2br(epic_h($detail['catatan_verifikasi']))?></p><?php endif;?>
        <?php if($berkas_perbaikan): ?>
        <div style="margin:18px 0;padding:14px;border:1px solid var(--border-strong);border-radius:8px">
            <h4>Daftar & Histori Berkas Perbaikan</h4>
            <div class="table-responsive"><table class="epic-table-files"><thead><tr><th>Putaran</th><th>Nama Berkas</th><th>Status</th><th>File</th></tr></thead><tbody>
            <?php foreach($berkas_perbaikan as $b): ?>
            <tr><td><?= (int)$b['putaran'] ?></td><td><?=epic_h($b['nama_berkas'])?></td>
                <td><?=$b['file_tersimpan']?'Sudah diunggah':'Belum diunggah'?><?php if($b['uploaded_at']): ?><br><small><?=epic_h($b['uploaded_at'])?></small><?php endif;?></td>
                <td><?php if($b['file_tersimpan']): ?><span class="epic-actions epic-file-actions"><?=pp_file_links($id,'perbaikan',$b['file_tersimpan'],$b['id_berkas'])?></span><small class="epic-file-name"><?=epic_h($b['nama_file_asli'])?></small><?php else: ?>—<?php endif;?></td></tr>
            <?php endforeach;?></tbody></table></div>
        </div>
        <?php endif;?>
        <?php if($st==='ditunda'): ?>
            <p style="margin:12px 0">Menunggu pemohon mengunggah seluruh berkas melalui akun SI-EPIC. Jika daftar perlu diperbarui, kirim permintaan perbaikan baru di bawah.</p>
        <?php endif;?>
        <?php if($canProcess && in_array($st,['diproses','menunggu_jadwal','perbaikan_dikirim','menunggu_verifikasi'],true) || ($canProcess && $st==='diterima' && $detail['file_izin_terbit'])): ?>
        <form action="<?=epic_h($url.'&proses_id='.$id)?>" method="post" enctype="multipart/form-data" style="margin-top:15px">
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
            <input type="hidden" name="pp_id" value="<?=$id?>">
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
                <div id="blok_catatan" class="form-group-admin" hidden><label>Kekurangan / ketidaksesuaian hasil verifikasi</label><textarea id="catatan" name="catatan" rows="4"></textarea><label style="margin-top:12px">Nama berkas yang perlu dilengkapi (satu baris per berkas, maksimal 10)</label><textarea id="daftar_berkas" name="daftar_berkas" rows="5" placeholder="Surat izin operasional&#10;Sertifikat pelatihan&#10;SOP pelayanan"></textarea><small>Pemohon wajib mengunggah satu file untuk setiap nama berkas melalui akun SI-EPIC.</small></div>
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
        <?php if($canProcess && in_array($st,['ditunda','perbaikan_dikirim'],true)): ?>
        <form action="<?=epic_h($url.'&proses_id='.$id)?>" method="post" style="margin-top:20px;padding:16px;border:1px solid var(--border-strong);border-radius:8px">
            <h4><?=$st==='ditunda'?'Buat / Perbarui Daftar Kekurangan':'Minta Perbaikan Berkas Kembali'?></h4>
            <p>Daftar baru akan menjadi permintaan aktif; berkas dari putaran sebelumnya tetap disimpan di histori.</p>
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
            <input type="hidden" name="pp_id" value="<?=$id?>">
            <input type="hidden" name="status_awal" value="<?=epic_h($st)?>">
            <input type="hidden" name="izin_aksi" value="minta_perbaikan">
            <input type="hidden" name="putaran_awal" value="<?=$berkas_perbaikan?(int)$berkas_perbaikan[0]['putaran']:0?>">
            <div class="form-group-admin"><label>Catatan kekurangan</label><textarea name="catatan" rows="3" required><?=epic_h($st==='ditunda'?($detail['catatan_verifikasi']??''):'')?></textarea></div>
            <div class="form-group-admin"><label>Nama dokumen (satu baris per berkas, maksimal 10)</label><textarea name="daftar_berkas" rows="5" required placeholder="Surat izin operasional&#10;Sertifikat pelatihan"><?=epic_h($st==='ditunda'&&$berkas_perbaikan?implode("\n",array_column(array_filter($berkas_perbaikan,function($b)use($berkas_perbaikan){return $b['putaran']===$berkas_perbaikan[0]['putaran'];}),'nama_berkas')):'')?></textarea></div>
            <div class="epic-actions epic-footer"><button class="epic-btn" type="submit">Kirim Permintaan Perbaikan</button></div>
        </form>
        <?php endif;?>
        <h4 style="margin-top:25px">Riwayat Perubahan & Email</h4>
        <?php $hist=pp_history($koneksi,$id); ?>
        <?php if(!$hist): ?><p>Belum ada riwayat baru untuk pengajuan lama ini.</p><?php endif;?>
        <?php foreach($hist as $h): ?>
            <div style="padding:10px;border-bottom:1px solid var(--border)">
                <b><?=epic_h(pp_label($h['status']))?></b> <small><?=epic_h($h['created_at'])?> WITA</small>
                <p><?=nl2br(epic_h($h['rincian']))?></p>
                <div class="epic-email-row"><small>Email: <?=epic_h(['sent'=>'Terkirim','failed'=>'Gagal','pending'=>'Menunggu','sending'=>'Sedang dikirim'][$h['email_status']]??$h['email_status'])?></small>
                <?php if($canProcess && $h['email_status']!=='sent'): ?><form method="post" action="<?=epic_h($url.'&proses_id='.$id)?>" class="epic-actions">
                    <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>"><input type="hidden" name="pp_id" value="<?=$id?>"><input type="hidden" name="id_riwayat" value="<?=$h['id_riwayat']?>"><button class="epic-btn epic-secondary epic-small" name="izin_aksi" value="retry_email">Kirim Ulang Email</button>
                </form><?php endif;?></div>
            </div>
        <?php endforeach;?>
    </div>

<?php endif;?>
<div class="table-responsive"><table class="epic-table"><thead><tr><th>Tanggal Pengajuan</th><th>Kode Tracking / Fasyankes</th><th>No. Surat</th><th>Jadwal / Izin Terbit</th><th>Status</th><th class="epic-col-action">Aksi</th></tr></thead><tbody>
<?php foreach($list as $r): $st=pp_status($r['status_permohonan']);$pid=(int)$r['pp_id'];$hl=$pid===$highlight_id||($faskes_focus&&(int)$r['id_fasyankes']===$faskes_focus); ?>
<tr <?=$hl?'style="background:rgba(245,158,11,.14)"':''?>><td><?=epic_h($r['created_at'])?></td><td><b><?=epic_h($r['nama_fasyankes'])?></b><br><small><?=epic_h(pp_code($r))?></small></td><td><?=epic_h($r['nomor_surat'])?></td><td><?=epic_h(implode(', ',json_decode($r['tanggal_verifikasi']??'[]',true)?:[]))?><br><?=epic_h($r['nomor_surat_izin']??'')?> <?=epic_h($r['masa_kadaluarsa_izin']??'')?></td><td><span class="<?=$st==='diterima'?'badge-aktif':(in_array($st,['ditolak','ditunda'],true)?'badge-nonaktif':'badge-pending')?> epic-status"><?=epic_h(pp_label($r['status_permohonan']))?></span></td><td class="epic-col-action"><a class="epic-btn epic-process epic-small" href="<?=epic_h($url.'&proses_id='.$pid)?>"><?=epic_h(!$canProcess?'Lihat Detail':(['diproses'=>'Periksa Berkas','menunggu_jadwal'=>'Input Jadwal','menunggu_verifikasi'=>'Input Hasil','ditunda'=>'Daftar Perbaikan','perbaikan_dikirim'=>'Periksa Perbaikan','diterima'=>'Lihat / Edit Izin','ditolak'=>'Riwayat'][$st]??'Detail'))?></a></td></tr>
<?php endforeach;?>
<?php if(!$list):?><tr><td colspan="6" style="padding:20px;text-align:center">Tidak ada pengajuan untuk periode ini.</td></tr><?php endif;?>
</tbody></table></div></div></div>
<script>
function ppFilter(){const c=document.getElementById('pp_custom'),active=document.getElementById('pp_period').value==='custom';c.hidden=!active;c.querySelectorAll('input').forEach(x=>{x.required=active;x.disabled=!active;});}ppFilter();
</script>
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
