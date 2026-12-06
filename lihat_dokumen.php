<?php
session_start();
require __DIR__.'/config/koneksi.php';
$id=(int)($_GET['id']??0);
$r=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM dokumen_publik WHERE id_dokumen=$id"));
if(!$r){http_response_code(404);exit('Dokumen tidak ditemukan.');}
$role=$_SESSION['role']??'';
if($r['kategori']!=='juknis_landing'&&!in_array($role,['admin','super_admin','fasyankes'],true)){http_response_code(403);exit('Akses tidak diizinkan.');}
if($role==='fasyankes'&&$r['kategori']!=='juknis_landing'){
    $uid=(int)$_SESSION['id_user'];
    $u=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT u.status_akun,f.masa_berlaku_izin FROM users u LEFT JOIN fasyankes f ON u.id_user=f.id_user WHERE u.id_user=$uid"));
    if(!$u||$u['status_akun']==='dibekukan'||epic_izin_habis($u['masa_berlaku_izin'])){http_response_code(403);exit('Akses dibatasi.');}
}
$file=basename($r['nama_file']); $path=__DIR__.'/uploads/'.$file;
if(!is_file($path)){http_response_code(404);exit('File dokumen tidak ditemukan.');}
$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
if($ext==='pdf'){
    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header("Content-Disposition: inline; filename*=UTF-8''".rawurlencode($file));
    header('Content-Length: '.filesize($path));
    readfile($path); exit;
}
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data: blob:; connect-src 'self'; object-src 'none'; frame-src 'none'; base-uri 'none'");
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=epic_h($r['judul_dokumen'])?></title>
<style>body{font:15px Arial,sans-serif;margin:0;background:#eef2f5;color:#213547}header{background:#0d9488;color:white;padding:18px 24px;display:flex;gap:12px;flex-wrap:wrap;justify-content:space-between;align-items:center}header a{color:white;border:1px solid white;padding:8px 14px;border-radius:6px;text-decoration:none}main{background:white;margin:24px auto;max-width:1000px;padding:16px;box-shadow:0 2px 12px #0001;overflow:auto}#preview>table{border-collapse:collapse;width:100%}#preview>table td,#preview>table th{border:1px solid #9ca3af;padding:6px;vertical-align:top}#preview>p{white-space:pre-wrap;line-height:1.5}img{max-width:100%}small{display:block;color:#64748b;margin:16px 0}</style></head>
<body><header><strong><?=epic_h($r['judul_dokumen'])?></strong><a href="uploads/<?=rawurlencode($file)?>" download>Unduh File Asli</a></header>
<main><small>Pratinjau dokumen Word. Tata letak dapat sedikit berbeda dari Microsoft Word; file asli tetap tersedia untuk diunduh.</small>
<div id="preview">Memuat pratinjau…</div></main>
<?php if($ext==='docx'): ?>
<script src="assets/js/dokumen-preview/jszip.min.js"></script>
<script src="assets/js/dokumen-preview/docx-preview.min.js"></script>
<script>
// Baca paket Word OOXML langsung di browser. Tidak mengunggah ke layanan eksternal.
(async()=>{
 const out=document.getElementById('preview');
 try {
  const res=await fetch(<?=json_encode('uploads/'.rawurlencode($file),JSON_HEX_TAG|JSON_HEX_AMP)?>);if(!res.ok)throw Error();
  const a=await res.arrayBuffer();
  if(window.docx && typeof window.docx.renderAsync==='function'){
   try {
    out.replaceChildren();
    await window.docx.renderAsync(a,out,null,{inWrapper:true,ignoreWidth:false,ignoreHeight:false,breakPages:true,useBase64URL:true,renderAltChunks:false});
    return;
   } catch(e) { out.replaceChildren(); }
  }
  const v=new DataView(a), bytes=new Uint8Array(a), dec=new TextDecoder();
  let end=a.byteLength-22;while(end>=Math.max(0,a.byteLength-65557)&&v.getUint32(end,true)!==0x06054b50)end--;if(end<0||v.getUint32(end,true)!==0x06054b50)throw Error();
  let off=v.getUint32(end+16,true),count=v.getUint16(end+10,true),xml;
  for(let i=0;i<count;i++){
   if(v.getUint32(off,true)!==0x02014b50)throw Error();
   const n=v.getUint16(off+28,true),e=v.getUint16(off+30,true),c=v.getUint16(off+32,true);
   if(dec.decode(bytes.slice(off+46,off+46+n))==='word/document.xml'){
    const size=v.getUint32(off+20,true),uncompressed=v.getUint32(off+24,true),method=v.getUint16(off+10,true),local=v.getUint32(off+42,true);
    if(uncompressed>15000000)throw Error();
    const start=local+30+v.getUint16(local+26,true)+v.getUint16(local+28,true), data=bytes.slice(start,start+size);
    xml=method===0?dec.decode(data):method===8?await new Response(new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).text():null;break;
   }off+=46+n+e+c;
  }
  if(!xml)throw Error();
  const doc=new DOMParser().parseFromString(xml,'application/xml'),ns='http://schemas.openxmlformats.org/wordprocessingml/2006/main';
  const body=doc.getElementsByTagNameNS(ns,'body')[0];if(!body)throw Error();
  const render=(node)=>{
   if(node.namespaceURI!==ns)return null;
   const tags={p:'p',tbl:'table',tr:'tr',tc:'td',r:'span',t:'span',br:'br',tab:'span',hyperlink:'span',sdt:'div',sdtContent:'div'};
   const tag=tags[node.localName];if(!tag)return null;
   const el=document.createElement(tag);
   if(node.localName==='t')el.textContent=node.textContent;
   else if(node.localName==='tab')el.textContent='    ';
   else for(const child of node.children){const r=render(child);if(r)el.append(r);}
   if(node.localName==='r'){const p=node.getElementsByTagNameNS(ns,'rPr')[0];if(p){if(p.getElementsByTagNameNS(ns,'b').length)el.style.fontWeight='bold';if(p.getElementsByTagNameNS(ns,'i').length)el.style.fontStyle='italic';}}
   if(node.localName==='p'&&!el.textContent)el.append(document.createElement('br'));
   return el;
  };
  out.replaceChildren();for(const child of body.children){const el=render(child);if(el)out.append(el);}
  if(!out.textContent.trim())out.textContent='Dokumen tidak memiliki teks yang dapat ditampilkan dalam pratinjau.';
 }catch(e){out.textContent='Pratinjau tidak dapat dibaca. Gunakan browser terbaru atau unduh file asli.';}
})();
</script>
<?php else: ?>
<script>document.getElementById('preview').textContent='Format Word lama (.doc) tidak dapat ditampilkan langsung oleh browser. Gunakan file DOCX atau PDF untuk pratinjau, atau unduh file asli.';</script>
<?php endif;?>
</body></html>
