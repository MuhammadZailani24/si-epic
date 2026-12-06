<?php
require_once __DIR__."/izin_perbaikan.php";
// Semua perubahan status dan riwayat disimpan dalam satu transaksi.
function epic_proses_izin($db,$post,$files) {
    epic_admin(); epic_cek_csrf();
    $id=(int)($post['id_pengajuan']??0);
    $fileBaru=null; $dir=__DIR__.'/../uploads';
    mysqli_begin_transaction($db);
    try {
        $r=mysqli_fetch_assoc(mysqli_query($db,"SELECT * FROM pengajuan_izin_baru WHERE id_pengajuan=$id FOR UPDATE"));
        if(!$r || $r['status_pengajuan']!==($post['status_awal']??'')) throw new RuntimeException('Status sudah berubah atau data tidak ditemukan. Muat ulang halaman.');
        $awal=$r['status_pengajuan']; $aksi=$post['izin_aksi']??'';
        $status=$awal; $detail=''; $alasan=$r['alasan_penolakan']; $jadwal=$r['tanggal_verifikasi']; $petugas=$r['petugas_verifikasi']; $catatan=$r['catatan_verifikasi']; $nomor=$r['nomor_surat_izin']; $exp=$r['masa_kadaluarsa_izin']; $file=$r['file_izin_terbit'];
        if($awal==='diproses' && $aksi==='berkas_terima') {
            $status='menunggu_jadwal'; $alasan=null;
            $detail='Berkas pengajuan telah diterima. Mohon menunggu jadwal pelaksanaan verifikasi dari petugas.';
        } elseif($awal==='diproses' && $aksi==='berkas_tolak') {
            $alasan=trim($post['alasan']??'');
            if($alasan==='') throw new RuntimeException('Alasan penolakan wajib diisi.');
            $status='ditolak'; $detail="Berkas ditolak dengan alasan: ".$alasan."\nSilakan perbaiki berkas dan ajukan ulang melalui formulir Pengajuan Izin Baru.";
        } elseif(in_array($awal,['menunggu_jadwal','perbaikan_dikirim'],true) && $aksi==='jadwal') {
            $tgl=$post['tanggal_verifikasi']??[]; $nama=$post['petugas_verifikasi']??[];
            if(!is_array($tgl)||count($tgl)<1||!is_array($nama)||count($nama)!==4) throw new RuntimeException('Minimal satu tanggal dan empat nama petugas wajib diisi.');
            foreach($tgl as $t) if(!epic_tanggal_valid($t)) throw new RuntimeException('Tanggal verifikasi tidak valid.');
            $tgl=array_values(array_unique($tgl)); sort($tgl);
            $nama=array_map('trim',$nama);
            foreach($nama as $n) if($n===''||strlen($n)>200) throw new RuntimeException('Empat nama petugas wajib diisi.');
            $jadwal=json_encode($tgl,JSON_UNESCAPED_UNICODE); $petugas=json_encode($nama,JSON_UNESCAPED_UNICODE);
            $status='menunggu_verifikasi';
            $detail=($awal==='perbaikan_dikirim'?'Berkas perbaikan telah diperiksa. Jadwal verifikasi ulang melalui Zoom.':'Jadwal pelaksanaan verifikasi telah ditetapkan.')."\nTanggal: ".implode(', ',array_map(function($t){return date('d/m/Y',strtotime($t));},$tgl))."\nPetugas: ".implode(', ',$nama);
        } elseif(($awal==='menunggu_verifikasi' && $aksi==='hasil_tunda') || (in_array($awal,['ditunda','perbaikan_dikirim'],true) && $aksi==='minta_perbaikan')) {
            $catatan=trim($post['catatan']??'');
            if($catatan==='') throw new RuntimeException('Kekurangan persyaratan wajib diisi.');
            if($aksi==='minta_perbaikan') {
                $current=epic_berkas_perbaikan($db,$id);
                $round=$current?(int)$current[0]['putaran']:0;
                if($round!==(int)($post['putaran_awal']??-1)) throw new RuntimeException('Daftar perbaikan sudah berubah. Muat ulang halaman.');
            }
            $berkas=epic_buka_perbaikan($db,$id,$post['daftar_berkas']??'');
            $status='ditunda';
            $detail=($aksi==='hasil_tunda'?'Hasil verifikasi: tidak memenuhi persyaratan dan penerbitan izin ditunda.':'Admin meminta kelengkapan berkas perbaikan kembali.')
                ."\nKekurangan: ".$catatan."\nBerkas yang perlu diunggah:\n- ".implode("\n- ",$berkas)
                ."\nSilakan lengkapi dan unggah melalui kode tracking. Jika ada yang membingungkan, hubungi Admin. Setelah diperiksa, ikuti jadwal verifikasi ulang melalui Zoom.";
        } elseif(($awal==='menunggu_verifikasi' && $aksi==='hasil_terbit') || ($awal==='diterima' && $aksi==='edit_izin')) {
            if($aksi==='hasil_terbit') {
                $nomor=trim($post['nomor_surat_izin']??''); $exp=$post['masa_kadaluarsa_izin']??'';
                if($nomor===''||mb_strlen($nomor)>100||!epic_tanggal_valid($exp)) throw new RuntimeException('Nomor surat dan masa berlaku wajib valid.');
            }
            // Penggantian PDF izin terbit tidak mengubah nomor/tanggal yang sudah terhubung ke akun.
            $fileBaru=epic_upload($files['file_izin_terbit']??null,['pdf'],$dir,30*1024*1024); $file=$fileBaru;
            $status='diterima'; $alasan=null;
            $detail=($aksi==='edit_izin'?'Surat izin telah diperbarui.':'Hasil verifikasi telah memenuhi persyaratan dan izin telah diterbitkan.')."\nNomor surat: ".$nomor."\nBerlaku sampai dengan: ".($exp?date('d/m/Y',strtotime($exp)):'-')."\nSilakan unduh surat izin melalui halaman tracking.";
        } else throw new RuntimeException('Tahapan atau tindakan tidak valid.');
        $s=mysqli_prepare($db,'UPDATE pengajuan_izin_baru SET status_pengajuan=?,alasan_penolakan=?,tanggal_verifikasi=?,petugas_verifikasi=?,catatan_verifikasi=?,nomor_surat_izin=?,masa_kadaluarsa_izin=?,file_izin_terbit=? WHERE id_pengajuan=?');
        mysqli_stmt_bind_param($s,'ssssssssi',$status,$alasan,$jadwal,$petugas,$catatan,$nomor,$exp,$file,$id); if(!mysqli_stmt_execute($s)) throw new RuntimeException('Gagal menyimpan perubahan status.');
        $event=epic_riwayat($db,$id,$status,$detail,$r['kontak']);
        if(!mysqli_commit($db)) throw new RuntimeException('Gagal menyimpan transaksi.');
        return $event;
    } catch(Throwable $e) {
        mysqli_rollback($db);
        if($fileBaru) @unlink($dir.'/'.$fileBaru);
        throw $e;
    }
}
