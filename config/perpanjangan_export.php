<?php
// Ekspor mandiri: PDF dan XLSX asli tanpa Composer maupun layanan eksternal.
function pp_report_rows($list){
    $rows=[];
    foreach($list as $r)$rows[]=[
        $r['created_at'],pp_code($r),$r['nama_fasyankes'],$r['nomor_surat'],pp_label($r['status_permohonan']),
        implode(', ',json_decode($r['tanggal_verifikasi']??'[]',true)?:[]),
        implode(', ',json_decode($r['petugas_verifikasi']??'[]',true)?:[]),
        $r['nomor_surat_izin']??'',$r['masa_kadaluarsa_izin']??'',$r['alasan_penolakan']?:($r['catatan_verifikasi']??''),$r['diproses_oleh']??''
    ];
    return $rows;
}
function pp_report_headers(){return ['Waktu Pengajuan (WITA)','Kode Tracking','Fasyankes','No. Surat Permohonan','Status','Tanggal Verifikasi','Petugas Verifikasi','No. Izin Terbit','Masa Berlaku','Catatan','Diproses Oleh'];}
function pp_xml($s){return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',(string)$s)??'',ENT_QUOTES|ENT_XML1,'UTF-8');}
// Store ZIP entries directly so installations without ZipArchive can export XLSX.
function pp_zip($files){
    $local='';$central='';$offset=0;$count=0;
    foreach($files as $name=>$data){
        $size=strlen($data);$crc=crc32($data);$len=strlen($name);
        $entry=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$size,$size,$len,0).$name.$data;
        $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$size,$size,$len,0,0,0,0,0,$offset).$name;
        $local.=$entry;$offset+=strlen($entry);$count++;
    }
    return $local.$central.pack('VvvvvVVv',0x06054b50,0,0,$count,$count,strlen($central),strlen($local),0);
}
function pp_xlsx($rows,$period){
    $all=[['LAPORAN PERPANJANGAN MASA AKTIF — SI-EPIC'],[$period],pp_report_headers()];foreach($rows as $r)$all[]=$r;
    $sheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
    foreach([23,23,35,26,48,28,44,26,18,55,22] as $i=>$width)$sheet.='<col min="'.($i+1).'" max="'.($i+1).'" width="'.$width.'" customWidth="1"/>';
    $sheet.='</cols><sheetData>';
    foreach($all as $i=>$row){$n=$i+1;$sheet.='<row r="'.$n.'">';foreach($row as $j=>$val){$ref=chr(65+$j).$n;$sheet.='<c r="'.$ref.'" t="inlineStr" s="'.($i===2?1:0).'"><is><t xml:space="preserve">'.pp_xml($val).'</t></is></c>';}$sheet.='</row>';}
    $sheet.='</sheetData><autoFilter ref="A3:K'.count($all).'"/><mergeCells count="2"><mergeCell ref="A1:K1"/><mergeCell ref="A2:K2"/></mergeCells></worksheet>';
    $ct='<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
    $rel='http://schemas.openxmlformats.org/officeDocument/2006/relationships/';$ns='http://schemas.openxmlformats.org/package/2006/relationships';
    $styles='<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0D9488"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    return pp_zip(['[Content_Types].xml'=>$ct,'_rels/.rels'=>'<Relationships xmlns="'.$ns.'"><Relationship Id="rId1" Type="'.$rel.'officeDocument" Target="xl/workbook.xml"/></Relationships>','xl/workbook.xml'=>'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Perpanjangan" sheetId="1" r:id="rId1"/></sheets></workbook>','xl/_rels/workbook.xml.rels'=>'<Relationships xmlns="'.$ns.'"><Relationship Id="rId1" Type="'.$rel.'worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'styles" Target="styles.xml"/></Relationships>','xl/styles.xml'=>$styles,'xl/worksheets/sheet1.xml'=>$sheet]);
}
function pp_pdf_text($s){
    $s=str_replace(["\r","\n","\t"],' ',(string)$s);
    $converted=function_exists('iconv')?@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s):false;
    $s=$converted!==false?$converted:preg_replace('/[^\x20-\x7e]/','?',$s);
    return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);
}
function pp_pdf_line($s,$x,$y,$size=9,$bold=false){return "BT /".($bold?'F2':'F1')." $size Tf 1 0 0 1 $x $y Tm (".pp_pdf_text($s).") Tj ET\n";}
function pp_pdf_wrap($txt,$width){
    $chars=preg_split('//u',(string)$txt,-1,PREG_SPLIT_NO_EMPTY)?:[];
    $line='';$lines=[];$used=0;
    foreach($chars as $ch){
        $w=preg_match('/[MW@%]/',$ch)?7.8:(preg_match('/[ilI1.,:;!\' ]/',$ch)?2.9:(preg_match('/[A-Z0-9]/',$ch)?5.8:4.9));
        if($used+$w>$width&&$line!==''){$lines[]=rtrim($line);$line='';$used=0;}
        $line.=$ch;$used+=$w;
    }
    $lines[]=rtrim($line);return $lines;
}
function pp_pdf($rows,$period){
    // 842 x 595 (A4 landscape), wrapped rows and repeating table headers.
    $labels=['Waktu / Tracking','Fasyankes','Surat Permohonan','Status','Jadwal / Petugas','Izin / Masa Berlaku','Catatan / Admin'];
    // Match the label order to the actual cells and give long status enough width.
    $widths=[104,104,92,132,140,108,114]; // total 794
    $pages=[];$content='';$y=0;$page=0;
    $newpage=function()use(&$pages,&$content,&$y,&$page,$period,$widths,$labels,$rows){
        if($content!=='')$pages[]=$content;
        $page++;$content=pp_pdf_line('SI-EPIC | LAPORAN PERPANJANGAN MASA AKTIF',24,566,15,true).pp_pdf_line($period.' | Total: '.count($rows).' pengajuan',24,548,10).pp_pdf_line('Balai Kekarantinaan Kesehatan Banjarmasin',24,534,9);
        $content.="0.88 0.95 0.94 rg 24 500 794 25 re f 0 0 0 rg\n";$x=24;
        foreach($labels as $i=>$l){$content.=pp_pdf_line($l,$x+4,509,8,true);$x+=$widths[$i];}
        $content.=pp_pdf_line('Halaman '.$page,24,20,9);$y=500;
    };
    $newpage();
    foreach($rows as $r){
        $cells=[$r[0]."\n".$r[1],$r[2],$r[3],$r[4],$r[5]."\n".$r[6],$r[7]."\n".$r[8],$r[9]."\n".$r[10]];
        $lines=[];
        foreach($cells as $i=>$cell){$arr=[];foreach(preg_split('/\R/u',(string)$cell)?:[''] as $part){$clean=preg_replace('/\s+/u',' ',trim($part));foreach(pp_pdf_wrap($clean,$widths[$i]-8) as $line)$arr[]=$line;}$lines[]=$arr?:[''];}
        $max=max(array_map('count',$lines));$off=0;
        while($off<$max){
            if($y<65)$newpage();
            $n=min($max-$off,max(1,(int)floor(($y-40-8)/11)));
            if($off===0&&$max*11+8<=460&&$max*11+8>$y-40){$newpage();continue;}
            $height=$n*11+8;$x=24;
            foreach($lines as $j=>$col){foreach(array_slice($col,$off,$n) as $k=>$line)$content.=pp_pdf_line($line,$x+4,$y-12-$k*11,8);$x+=$widths[$j];}
            $y-=$height;$content.="0.75 G 0.4 w 24 $y m 818 $y l S 0 G\n";$off+=$n;
        }
    }
    if(!$rows)$content.=pp_pdf_line('Tidak ada data pada periode ini.',30,478,10);
    $pages[]=$content;$objs=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
    $kids=[];foreach($pages as $i=>$stream){$pid=5+$i*2;$sid=$pid+1;$kids[]="$pid 0 R";$objs[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $sid 0 R >>";$objs[$sid]='<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";}
    $objs[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($kids).' >>';ksort($objs);
    $out="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offset=[0];foreach($objs as $id=>$obj){$offset[$id]=strlen($out);$out.="$id 0 obj\n$obj\nendobj\n";}
    $xref=strlen($out);$out.="xref\n0 ".count($offset)."\n0000000000 65535 f \n";foreach(array_slice($offset,1) as $o)$out.=sprintf("%010d 00000 n \n",$o);
    return $out.'trailer << /Size '.count($offset)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
