<?php
require_once __DIR__.'/../config/perpanjangan.php';pp_patch($koneksi);
$list=pp_list($koneksi,['semua','',''],$id_user);$active=false;
foreach($list as $r)if(!in_array(pp_status($r['status_permohonan']),['diterima','ditolak'],true))$active=true;
$url='index.php?menu=permohonan&kategori=perpanjangan';
$selected=(int)($_GET['proses_id']??$_POST['pp_id']??0);
$trackingAsked=isset($_GET['tracking'])&&is_string($_GET['tracking']);
if($trackingAsked){$selected=0;foreach($list as $r)if(hash_equals(pp_code($r),$_GET['tracking']))$selected=(int)$r['pp_id'];}
if(!$trackingAsked&&!$selected&&$list)$selected=(int)$list[0]['pp_id'];
$chosen=$selected?pp_row($koneksi,$selected,$id_user):null;
?>
<div class="epic-ui"><div class="epic-back"><a href="index.php?menu=permohonan" class="epic-btn epic-secondary">← Kembali ke Pilihan Layanan</a></div>
<div class="card-box">
<h3 style="color:var(--color-orange)">Permohonan Perpanjangan Masa Aktif</h3>
<p style="margin:10px 0"><b>Izin saat ini:</b> <?=epic_h($faskes['no_surat_izin']??'-')?> | <b>Berlaku sampai:</b> <?=epic_h($faskes['masa_berlaku_izin']??'-')?></p>
<?php if($active):?><div class="alert-success">Masih ada permohonan aktif. Pantau proses dan unggah perbaikan pada riwayat di bawah.</div>
<?php else:?>
<form class="form-permohonan-rapih" action="<?=epic_h($url)?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
<div class="form-group"><label>Nomor surat permohonan *</label><input type="text" name="nomor_surat" required maxlength="100"></div>
<div class="form-group"><label>Tanggal surat *</label><input type="date" name="tanggal_surat" required value="<?=date('Y-m-d')?>"></div>
<div class="form-group"><label>Email untuk pemberitahuan status *</label><input type="email" name="email_pemohon" required maxlength="254" value="<?=epic_h($faskes['email']??'')?>"></div>
<div class="form-group"><label>Surat permohonan (PDF / JPG / PNG, maks. 30 MB)</label><input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png" required></div>
<div class="form-group"><label>Lampiran (PDF / ZIP / RAR / JPG / PNG, maks. 30 MB)</label><input type="file" name="file_lampiran" accept=".pdf,.zip,.rar,.jpg,.jpeg,.png" required></div>
<div class="epic-actions epic-footer"><button class="epic-btn epic-process" name="kirim_perpanjangan" value="1">Kirim Permohonan Perpanjangan</button></div>
</form>
<?php endif;?>
</div>
<div class="card-box"><h3>Riwayat & Tracking Perpanjangan</h3>
<?php if($trackingAsked&&!$chosen):?><div class="alert-error">Kode tracking tidak ditemukan pada akun Anda.</div><?php endif;?>
<p style="margin:8px 0">Setiap tahapan dapat dipantau di sini, termasuk saat izin lama telah habis.</p>
<div class="table-responsive"><table class="epic-table-user"><thead><tr><th>Tanggal Pengajuan</th><th>Kode Tracking / No. Surat</th><th>Status</th><th class="epic-col-action">Aksi</th></tr></thead><tbody>
<?php foreach($list as $r):$pid=(int)$r['pp_id'];?><tr><td><?=epic_h($r['created_at'])?></td><td><b><?=epic_h(pp_code($r))?></b><br><?=epic_h($r['nomor_surat'])?></td><td><?=epic_h(pp_label($r['status_permohonan']))?></td><td class="epic-col-action"><a class="epic-btn epic-view epic-small" href="<?=epic_h($url.'&proses_id='.$pid.'#pp_detail')?>">Lihat Detail</a></td></tr><?php endforeach;?>
<?php if(!$list):?><tr><td colspan="4">Belum ada permohonan perpanjangan.</td></tr><?php endif;?>
</tbody></table></div></div>
<?php if($chosen):$id=(int)$chosen['pp_id'];$st=pp_status($chosen['status_permohonan']);$docs=pp_docs($koneksi,$id);$history=pp_history($koneksi,$id);?>
<div class="card-box" id="pp_detail" style="border-left:5px solid #0d9488">
<h3>Detail Tracking: <?=epic_h(pp_code($chosen))?></h3>
<p style="margin:12px 0"><b>Status:</b> <?=epic_h(pp_label($chosen['status_permohonan']))?></p>
<p><b>No. surat permohonan:</b> <?=epic_h($chosen['nomor_surat'])?></p>
<div class="epic-file-list"><?php foreach(['file_surat'=>'Surat permohonan','file_lampiran'=>'Lampiran','file_izin_terbit'=>'Surat izin perpanjangan'] as $key=>$name):if($chosen[$key]):?><div class="epic-file-row"><b class="epic-file-label"><?=$name?></b><span class="epic-actions epic-file-actions"><?=pp_file_links($id,$key,$chosen[$key])?></span></div><?php endif;endforeach;?></div>
<?php if($st==='diterima'&&$chosen['nomor_surat_izin']):?><p><b>Nomor izin:</b> <?=epic_h($chosen['nomor_surat_izin'])?> | <b>Berlaku sampai:</b> <?=epic_h($chosen['masa_kadaluarsa_izin'])?></p><?php endif;?>
<?php if($chosen['alasan_penolakan']):?><p><b>Alasan penolakan:</b> <?=nl2br(epic_h($chosen['alasan_penolakan']))?>. Silakan ajukan ulang.</p><?php endif;?>
<?php $dates=json_decode($chosen['tanggal_verifikasi']??'[]',true)?:[];$staff=json_decode($chosen['petugas_verifikasi']??'[]',true)?:[];if($dates):?><p><b>Jadwal verifikasi:</b> <?=epic_h(implode(', ',$dates))?><br><b>Petugas:</b> <?=epic_h(implode(', ',$staff))?></p><?php endif;?>
<?php if($st==='ditunda'):?>
<div style="border:1px solid #f59e0b;border-radius:8px;padding:15px;margin:16px 0">
<h4>Lengkapi berkas perbaikan</h4><p><?=nl2br(epic_h($chosen['catatan_verifikasi']))?></p>
<p>Silakan lengkapi dan unggah seluruh berkas berikut. Jika ada yang membingungkan, hubungi Admin melalui <?=epic_h(epic_kontak_admin($koneksi))?>. Setelah diperiksa, ikuti verifikasi ulang melalui Zoom.</p>
<?php if($docs):?><form class="form-permohonan-rapih" action="<?=epic_h($url.'&proses_id='.$id.'#pp_detail')?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>"><input type="hidden" name="pp_id" value="<?=$id?>"><input type="hidden" name="putaran" value="<?=(int)$docs[0]['putaran']?>">
<?php foreach($docs as $b):?><div class="form-group"><label><?=epic_h($b['nama_berkas'])?> (PDF/JPG/PNG, maks. 10 MB)</label><input type="file" name="berkas_perbaikan[<?=(int)$b['id_berkas']?>]" required accept=".pdf,.jpg,.jpeg,.png"></div><?php endforeach;?>
<div class="epic-actions epic-footer"><button type="submit" name="kirim_perbaikan_pp" value="1" class="epic-btn epic-view">Kirim Semua Berkas Perbaikan</button></div></form>
<?php else:?><p>Admin belum menetapkan daftar berkas.</p><?php endif;?>
</div>
<?php endif;?>
<?php if($docs&&$st!=='ditunda'):?><h4 style="margin-top:14px">Berkas perbaikan terakhir</h4><div class="epic-file-list"><?php foreach($docs as $b):?><div class="epic-file-row"><span class="epic-file-label"><?=epic_h($b['nama_berkas'])?></span><span class="epic-actions epic-file-actions"><?=pp_file_links($id,'perbaikan',$b['file_tersimpan'],$b['id_berkas'])?></span></div><?php endforeach;?></div><?php endif;?>
<h4 style="margin-top:20px">Riwayat perubahan</h4>
<?php foreach($history as $h):?><div style="border-bottom:1px solid var(--border);padding:12px 0"><b><?=epic_h(pp_label($h['status']))?></b> <small><?=epic_h($h['created_at'])?> WITA</small><p><?=nl2br(epic_h($h['rincian']))?></p></div><?php endforeach;?>
<?php if(!$history):?><p>Riwayat sebelum pembaruan tidak tersedia; status lama tetap dipertahankan.</p><?php endif;?>
</div><?php endif;?>
</div>
