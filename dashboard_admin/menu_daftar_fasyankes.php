<?php
if (!isset($koneksi)) {
    include __DIR__ . '/../config/koneksi.php';
}

if (!function_exists('getLogoExportSrc')) {
    function getLogoExportSrc($relative_path, $for_excel = false) {
        $full_path = __DIR__ . '/' . $relative_path;
        if (!file_exists($full_path)) {
            return '';
        }
        $ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
        if ($ext === 'webp') {
            if (function_exists('imagecreatefromwebp')) {
                $im = @imagecreatefromwebp($full_path);
                if ($im) {
                    ob_start();
                    imagepng($im);
                    $png_data = ob_get_clean();
                    imagedestroy($im);
                    if ($png_data) {
                        return 'data:image/png;base64,' . base64_encode($png_data);
                    }
                }
            }
            if ($for_excel) {
                return '';
            }
            $raw = @file_get_contents($full_path);
            return $raw ? 'data:image/webp;base64,' . base64_encode($raw) : $relative_path;
        }
        $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';
        $raw  = @file_get_contents($full_path);
        return $raw ? 'data:' . $mime . ';base64,' . base64_encode($raw) : $relative_path;
    }
}

// =========================================================================
// PROSES EKSPOR DATA DAFTAR FASYANKES (EXCEL & PDF - BERSIH TANPA HEADER DASHBOARD)
// =========================================================================
if (isset($_GET['export']) && in_array($_GET['export'], ['excel', 'pdf'])) {

    $mode         = $_GET['export'];
    $is_excel     = ($mode === 'excel');
    $kab_param    = isset($_GET['kab']) ? trim($_GET['kab']) : 'all';
    $filter_sql   = "";
    $nama_wilayah = "Semua Kabupaten / Kota";

    if ($kab_param !== 'all' && $kab_param !== '') {
        $id_k = intval($kab_param);
        $filter_sql = " WHERE f.id_kabupaten = '$id_k'";
        $qk = mysqli_query($koneksi, "SELECT nama_kabupaten FROM kabupaten_kota WHERE id_kabupaten = '$id_k' LIMIT 1");
        if ($qk && ($dk = mysqli_fetch_assoc($qk))) {
            $nama_wilayah = $dk['nama_kabupaten'];
        }
    }

    // Ambil data pembaruan kelengkapan terakhir untuk setiap fasyankes
    $latest_updates = [];
    $q_upd_all = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes ORDER BY id_update DESC");
    if ($q_upd_all) {
        while ($u_row = mysqli_fetch_assoc($q_upd_all)) {
            $idf_key = intval($u_row['id_fasyankes']);
            if (!isset($latest_updates[$idf_key])) {
                $latest_updates[$idf_key] = $u_row;
            }
        }
    }

    $q_exp = mysqli_query($koneksi, "
        SELECT f.*, k.nama_kabupaten, u.username
        FROM fasyankes f
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        LEFT JOIN users u ON f.id_user = u.id_user
        $filter_sql
        ORDER BY k.nama_kabupaten ASC, f.nama_fasyankes ASC
    ");

    if (!$q_exp) {
        echo '<script type="application/json" id="si-epic-export-payload">{"error":"Gagal mengambil data laporan."}</script>';
        exit;
    }

    $bulan_indo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl_sekarang = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

    $logo_kiri  = getLogoExportSrc('../assets/img/logo_bkk.webp', $is_excel);
    $logo_kanan = getLogoExportSrc('../assets/img/logo_karantina.webp', $is_excel);

    $export_title = 'DAFTAR FASYANKES TERDAFTAR LAYANAN VAKSINASI & ICV';
    $export_prefix = 'Daftar_Fasyankes';
    $export_headers = ['NO', 'NAMA FASYANKES', 'WILAYAH (KAB/KOTA)', 'ALAMAT', 'PIMPINAN', 'NO. SURAT IZIN', 'MASA BERLAKU', 'UPDATE TERAKHIR', 'STATUS'];
    $export_widths = [6, 26, 18, 32, 20, 19, 15, 15, 13];
    $export_center = [0, 6, 7, 8];
    $export_bold = 1;
    $export_empty = 'Tidak ada data Fasyankes terdaftar pada wilayah ini.';
    $export_rows = [];

    $td_base = "border: 1px solid #000000; padding: 6px 7px; vertical-align: middle; color: #000000;";
    $th_base = "border: 1px solid #000000; padding: 8px 6px; background-color: #e9ecef; font-weight: bold; text-align: center; vertical-align: middle; color: #000000;";

    $html_body = "
    <div class=\"print-container\" style=\"font-family: 'Times New Roman', Times, serif; color: #000000; width: 100%;\">
        <table class=\"kop-table\" width=\"100%\" cellpadding=\"4\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; border: none; border-bottom: 4px double #000000; margin-bottom: 16px;\">
            <tr>
                <td width=\"16%\" align=\"center\" valign=\"middle\" style=\"border: none; padding-bottom: 10px;\">" .
                    (!empty($logo_kiri) ? "<img src=\"{$logo_kiri}\" height=\"58\" style=\"height: 58px; width: auto; max-width: 135px;\" alt=\"Logo Kemenkes\">" : "") . "
                </td>
                <td width=\"68%\" align=\"center\" valign=\"middle\" style=\"border: none; line-height: 1.25; padding-bottom: 10px;\">
                    <div style=\"font-size: 13.5pt; font-weight: normal;\">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
                    <div style=\"font-size: 15pt; font-weight: bold; margin-top: 2px;\">BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</div>
                    <div style=\"font-size: 9.5pt; margin-top: 4px;\">Jl. Belitung Darat No. 118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</div>
                    <div style=\"font-size: 9.5pt; margin-top: 2px;\">Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</div>
                </td>
                <td width=\"16%\" align=\"center\" valign=\"middle\" style=\"border: none; padding-bottom: 10px;\">" .
                    (!empty($logo_kanan) ? "<img src=\"{$logo_kanan}\" height=\"62\" style=\"height: 62px; width: auto; max-width: 80px;\" alt=\"Logo BKK\">" : "") . "
                </td>
            </tr>
        </table>

        <div class=\"report-title\" style=\"text-align: center; margin-bottom: 14px;\">
            <div style=\"font-size: 12.5pt; font-weight: bold; text-decoration: underline;\">DAFTAR FASYANKES TERDAFTAR LAYANAN VAKSINASI &amp; ICV</div>
            <div style=\"font-size: 10.5pt; margin-top: 3px;\">Wilayah: <b>" . htmlspecialchars($nama_wilayah) . "</b></div>
        </div>

        <table class=\"report-table\" cellpadding=\"6\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; font-size: 9.5pt; color: #000000; border: 1px solid #000000;\">
            <colgroup><col style=\"width: 4%;\"><col style=\"width: 17%;\"><col style=\"width: 12%;\"><col style=\"width: 18%;\"><col style=\"width: 12%;\"><col style=\"width: 10%;\"><col style=\"width: 10%;\"><col style=\"width: 9%;\"><col style=\"width: 8%;\"></colgroup>
            <thead>
                <tr>
                    <th style=\"{$th_base} width: 4%;\">NO</th>
                    <th style=\"{$th_base} width: 17%;\">NAMA FASYANKES</th>
                    <th style=\"{$th_base} width: 12%;\">WILAYAH (KAB/KOTA)</th>
                    <th style=\"{$th_base} width: 18%;\">ALAMAT</th>
                    <th style=\"{$th_base} width: 12%;\">PIMPINAN</th>
                    <th style=\"{$th_base} width: 10%;\">NO. SURAT IZIN</th>
                    <th style=\"{$th_base} width: 10%;\">MASA BERLAKU</th>
                    <th style=\"{$th_base} width: 9%;\">UPDATE TERAKHIR</th>
                    <th style=\"{$th_base} width: 8%;\">STATUS</th>
                </tr>
            </thead>
            <tbody>";

    if ($q_exp && mysqli_num_rows($q_exp) > 0) {
        $n = 1;
        while ($r = mysqli_fetch_assoc($q_exp)) {
            $idf = intval($r['id_fasyankes']);
            $upd = $latest_updates[$idf] ?? [];

            $nama_faskes = htmlspecialchars(trim($r['nama_fasyankes'] ?? '') !== '' ? $r['nama_fasyankes'] : '-');
            $wilayah_txt = htmlspecialchars(trim($r['nama_kabupaten'] ?? '') !== '' ? $r['nama_kabupaten'] : '-');
            $alamat_raw  = !empty(trim($upd['alamat_lengkap'] ?? '')) ? $upd['alamat_lengkap'] : ($r['alamat'] ?? ($r['alamat_fasyankes'] ?? '-'));
            $alamat_txt  = htmlspecialchars(trim($alamat_raw) !== '' ? $alamat_raw : '-');
            $pimp_raw    = !empty(trim($upd['nama_pimpinan'] ?? '')) ? $upd['nama_pimpinan'] : ($r['nama_pimpinan'] ?? '-');
            $pimp_txt    = htmlspecialchars(trim($pimp_raw) !== '' ? $pimp_raw : '-');
            $no_izin_txt = htmlspecialchars(trim($r['no_surat_izin'] ?? '') !== '' ? $r['no_surat_izin'] : '-');

            if (!empty($r['masa_berlaku_izin']) && $r['masa_berlaku_izin'] !== '0000-00-00') {
                $m_idx    = (int)date('m', strtotime($r['masa_berlaku_izin']));
                $tgl_izin = date('d', strtotime($r['masa_berlaku_izin'])) . ' ' . $bulan_indo[$m_idx] . ' ' . date('Y', strtotime($r['masa_berlaku_izin']));
            } else {
                $tgl_izin = '-';
            }

            if (!empty($upd['created_at'])) {
                $m_upd   = (int)date('m', strtotime($upd['created_at']));
                $tgl_upd = date('d', strtotime($upd['created_at'])) . ' ' . $bulan_indo[$m_upd] . ' ' . date('Y', strtotime($upd['created_at']));
            } else {
                $tgl_upd = 'Belum update';
            }

            $status_raw = trim($r['status_aktif'] ?? '');
            if ($status_raw === 'aktif') {
                $status_txt = 'AKTIF';
            } elseif ($status_raw === 'menunggu_verifikasi') {
                $status_txt = 'MENUNGGU';
            } else {
                $status_txt = 'TIDAK AKTIF';
            }

            $export_rows[] = [$n, $nama_faskes, $wilayah_txt, $alamat_txt, $pimp_txt, $no_izin_txt, $tgl_izin, $tgl_upd, $status_txt];

            $html_body .= "
                <tr>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\">{$n}</td>
                    <td style=\"{$td_base}\"><b>{$nama_faskes}</b></td>
                    <td style=\"{$td_base}\">{$wilayah_txt}</td>
                    <td style=\"{$td_base}\">{$alamat_txt}</td>
                    <td style=\"{$td_base}\">{$pimp_txt}</td>
                    <td style=\"{$td_base} mso-number-format:'\@';\">{$no_izin_txt}</td>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\">{$tgl_izin}</td>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\">{$tgl_upd}</td>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\"><b>{$status_txt}</b></td>
                </tr>";
            $n++;
        }
    } else {
        $html_body .= "
            <tr>
                <td colspan=\"9\" align=\"center\" style=\"{$td_base} text-align: center; padding: 16px;\">Tidak ada data Fasyankes terdaftar pada wilayah ini.</td>
            </tr>";
    }

    $html_body .= "
            </tbody>
        </table>

        <div class=\"ttd-wrapper\" style=\"width: 100%; margin-top: 26px; page-break-inside: avoid; break-inside: avoid;\">
            <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; border: none;\">
                <tr>
                    <td width=\"65%\" style=\"border: none;\"></td>
                    <td width=\"35%\" align=\"center\" style=\"border: none; text-align: center; font-size: 10.5pt; line-height: 1.4;\">
                        Banjarmasin, {$tgl_sekarang}<br>
                        <b>BKK Kelas I Banjarmasin</b>
                        <br><br><br><br>
                        <u><b>Tim Kerja 4</b></u>
                    </td>
                </tr>
            </table>
        </div>
    </div>";

    // Dokumen ekspor dipisahkan dari dashboard melalui payload JSON inert.
    // XLSX asli (Office Open XML), tanpa Composer atau ekstensi ZipArchive.
    if ($is_excel) {
        $xml = static function ($value) {
            $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value) ?? '';
            return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $plain = static function ($value) {
            return html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", (string)$value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        };
        $cell = static function ($ref, $value, $style = 0, $number = false) use ($xml) {
            if ($number) return '<c r="' . $ref . '" s="' . $style . '"><v>' . (int)$value . '</v></c>';
            return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $xml($value) . '</t></is></c>';
        };
        $row = static function ($index, $height, $cells) {
            return '<row r="' . $index . '" ht="' . $height . '" customHeight="1">' . $cells . '</row>';
        };
        $decl = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $cols = '';
        foreach ($export_widths as $i => $width) {
            $j = $i + 1;
            $cols .= '<col min="' . $j . '" max="' . $j . '" width="' . $width . '" customWidth="1"/>';
        }
        $sheet_rows = $row(1, 22, $cell('C1', 'KEMENTERIAN KESEHATAN REPUBLIK INDONESIA', 5));
        $sheet_rows .= $row(2, 30, $cell('C2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN', 6));
        $sheet_rows .= $row(3, 25, $cell('C3', 'Jl. Belitung Darat No. 118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan', 5));
        $sheet_rows .= $row(4, 23, $cell('C4', 'Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id', 5));
        $sheet_rows .= $row(5, 8, '');
        $sheet_rows .= $row(6, 27, $cell('A6', $export_title, 6));
        $sheet_rows .= $row(7, 21, $cell('A7', 'Wilayah: ' . $nama_wilayah, 5));
        $sheet_rows .= $row(8, 8, '');
        $header_cells = '';
        foreach ($export_headers as $i => $heading) {
            $header_cells .= $cell(chr(65 + $i) . '9', $heading, 1);
        }
        $sheet_rows .= $row(9, 32, $header_cells);
        $merges = ['A1:B4', 'C1:G1', 'C2:G2', 'C3:G3', 'C4:G4', 'H1:I4', 'A6:I6', 'A7:I7'];
        $rnum = 10;
        foreach ($export_rows as $values) {
            $cells = '';
            $max_lines = 1;
            foreach ($values as $i => $value) {
                $value = $plain($value);
                $style = in_array($i, $export_center, true) ? 3 : 2;
                if ($i === $export_bold) $style = 4;
                $cells .= $cell(chr(65 + $i) . $rnum, $value, $style, $i === 0);
                $lines = 0;
                foreach (explode("\n", $value) as $part) {
                    $count = preg_match_all('/./us', $part, $unused);
                    $lines += max(1, (int)ceil(($count === false ? strlen($part) : $count) / max(1, $export_widths[$i] * 0.78 - 1)));
                }
                $max_lines = max($max_lines, $lines);
            }
            $sheet_rows .= $row($rnum++, min(409, max(25, 15 * $max_lines + 12)), $cells);
        }
        if (!$export_rows) {
            $sheet_rows .= $row($rnum, 28, $cell('A' . $rnum, $export_empty, 3));
            $merges[] = 'A' . $rnum . ':I' . $rnum;
            $rnum++;
        }
        $sheet_rows .= $row($rnum++, 12, '');
        foreach (['Banjarmasin, ' . $tgl_sekarang, 'BKK Kelas I Banjarmasin', '', '', 'Tim Kerja 4'] as $i => $line) {
            $sheet_rows .= $row($rnum, $i === 2 || $i === 3 ? 20 : 23, $cell('G' . $rnum, $line, $i === 1 || $i === 4 ? 6 : 5));
            $merges[] = 'G' . $rnum . ':I' . $rnum;
            $rnum++;
        }
        $last = $rnum - 1;
        $merge_xml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $range) $merge_xml .= '<mergeCell ref="' . $range . '"/>';
        $merge_xml .= '</mergeCells>';

        $files = [];
        $image_types = '';
        $drawing_refs = '';
        $anchors = '';
        foreach ([$logo_kiri, $logo_kanan] as $i => $logo) {
            if (!preg_match('~^data:image/(png|jpeg);base64,(.+)$~s', $logo, $m)) continue;
            $raw = base64_decode($m[2], true);
            if ($raw === false) continue;
            $ext = $m[1] === 'jpeg' ? 'jpg' : 'png';
            $id = $i + 1;
            $files['xl/media/logo' . $id . '.' . $ext] = $raw;
            $image_types .= '<Default Extension="' . $ext . '" ContentType="image/' . $m[1] . '"/>';
            $drawing_refs .= '<Relationship Id="rId' . $id . '" Type="' . $rel . '/image" Target="../media/logo' . $id . '.' . $ext . '"/>';
            $size = function_exists('getimagesizefromstring') ? @getimagesizefromstring($raw) : false;
            $w = 100; $h = 62;
            if ($size && $size[0] > 0 && $size[1] > 0) {
                $ratio = min(110 / $size[0], 65 / $size[1]);
                $w = max(1, (int)round($size[0] * $ratio));
                $h = max(1, (int)round($size[1] * $ratio));
            }
            $col = $i === 0 ? 0 : 7;
            $cx = $w * 9525; $cy = $h * 9525;
            $anchors .= '<xdr:oneCellAnchor><xdr:from><xdr:col>' . $col . '</xdr:col><xdr:colOff>95250</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>152400</xdr:rowOff></xdr:from><xdr:ext cx="' . $cx . '" cy="' . $cy . '"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="' . $id . '" name="Logo ' . $id . '"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId' . $id . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
        }
        $drawing_type = '';
        $drawing_tag = '';
        if ($anchors !== '') {
            $files['xl/drawings/drawing1.xml'] = $decl . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="' . $rel . '">' . $anchors . '</xdr:wsDr>';
            $files['xl/drawings/_rels/drawing1.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '">' . $drawing_refs . '</Relationships>';
            $files['xl/worksheets/_rels/sheet1.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
            $drawing_type = '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            $drawing_tag = '<drawing r:id="rId1"/>';
        }
        // Hindari deklarasi tipe gambar ganda bila kedua logo memiliki format sama.
        preg_match_all('~<Default [^>]+/>~', $image_types, $types);
        $image_types = implode('', array_unique($types[0]));
        $files['[Content_Types].xml'] = $decl . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>' . $image_types . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $drawing_type . '</Types>';
        $files['_rels/.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $files['xl/workbook.xml'] = $decl . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Area" localSheetId="0">Laporan!$A$1:$I$' . $last . '</definedName><definedName name="_xlnm.Print_Titles" localSheetId="0">Laporan!$9:$9</definedName></definedNames></workbook>';
        $files['xl/_rels/workbook.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>';
        $files['xl/styles.xml'] = $decl . '<styleSheet xmlns="' . $ns . '"><fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><b/><sz val="13"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE9ECEF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="7"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="49" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $files['xl/worksheets/sheet1.xml'] = $decl . '<worksheet xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:I' . $last . '"/><sheetViews><sheetView showGridLines="0" workbookViewId="0"/></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>' . $cols . '</cols><sheetData>' . $sheet_rows . '</sheetData>' . $merge_xml . '<printOptions horizontalCentered="1"/><pageMargins left="0.31" right="0.31" top="0.39" bottom="0.47" header="0.15" footer="0.2"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/><headerFooter><oddFooter>&amp;CHalaman &amp;P / &amp;N</oddFooter></headerFooter>' . $drawing_tag . '</worksheet>';
        // ZIP metode store: kompatibel dengan XAMPP walau ekstensi ZIP tidak aktif.
        $zip = ''; $central = ''; $offset = 0;
        $dos_time = ((int)date('G') << 11) | ((int)date('i') << 5) | ((int)date('s') >> 1);
        $dos_date = ((max(1980, (int)date('Y')) - 1980) << 9) | ((int)date('n') << 5) | (int)date('j');
        foreach ($files as $name => $data) {
            $len = strlen($data); $nl = strlen($name); $crc = crc32($data);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dos_time, $dos_date, $crc, $len, $len, $nl, 0) . $name . $data;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dos_time, $dos_date, $crc, $len, $len, $nl, 0, 0, 0, 0, 0, $offset) . $name;
            $zip .= $local; $offset += strlen($local);
        }
        $zip .= $central . pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($central), $offset, 0);
        $filename = $export_prefix . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $nama_wilayah) . '_' . date('Ymd') . '.xlsx';
        $payload = ['type' => 'excel', 'filename' => $filename, 'content' => base64_encode($zip)];
    } else {
        // Lebar area A4 landscape = 297mm - 2 x 10mm = 277mm.
        // Tabel mengalir secara native, dengan judul kolom berulang pada setiap halaman.
        $title = htmlspecialchars($export_title, ENT_QUOTES, 'UTF-8');
        $full_pdf_doc = <<<HTML
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>{$title}</title>
<style>
@page { size: A4 landscape; margin: 10mm 10mm 12mm; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: 'Times New Roman', Times, serif; }
body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.print-container { width: 100%; max-width: 277mm; margin: 0 auto; }
.kop-table { table-layout: fixed; break-inside: avoid; page-break-inside: avoid; break-after: avoid; }
.report-title { break-inside: avoid; page-break-inside: avoid; break-after: avoid; page-break-after: avoid; }
table.report-table { table-layout: fixed; width: 100%; border-collapse: collapse; break-inside: auto; page-break-inside: auto; font-size: 9pt !important; }
.report-table thead { display: table-header-group; break-inside: avoid; page-break-inside: avoid; }
.report-table tbody { display: table-row-group; }
.report-table tr { break-inside: avoid; page-break-inside: avoid; }
.report-table th, .report-table td { border: 1px solid #000; padding: 4px 5px !important; white-space: normal !important; overflow-wrap: anywhere; word-break: normal; vertical-align: middle; line-height: 1.25; }
.report-table th { background: #e9ecef !important; font-size: 9pt; }
.ttd-wrapper { break-inside: avoid; page-break-inside: avoid; margin-top: 16px !important; }
.print-actions { text-align: center; padding: 10px; font-family: Arial, sans-serif; }
.print-actions button { padding: 9px 18px; cursor: pointer; }
@media screen { body { padding: 12px; } }
@media print { .print-actions { display: none !important; } .print-container { max-width: none; } }
</style></head><body>
<div class="print-actions"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
{$html_body}
<script>
window.addEventListener('load', function () {
    var ready = document.fonts ? document.fonts.ready : Promise.resolve();
    ready.then(function () { setTimeout(function () { window.focus(); window.print(); }, 100); });
}, {once: true});
</script></body></html>
HTML;
        $payload = ['type' => 'pdf', 'content' => $full_pdf_doc];
    }
    echo '<script type="application/json" id="si-epic-export-payload">' . json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
    exit;
}

$detail_id = isset($_GET['detail_id']) ? intval($_GET['detail_id']) : 0;

if ($detail_id > 0):
    // =========================================================================
    // TAMPILAN DETAIL LENGKAP DATA TERAKHIR FASYANKES
    // =========================================================================
    $q_faskes = mysqli_query($koneksi, "
        SELECT f.*, k.nama_kabupaten, u.username, u.status_akun
        FROM fasyankes f
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        LEFT JOIN users u ON f.id_user = u.id_user
        WHERE f.id_fasyankes = '$detail_id'
        LIMIT 1
    ");
    $faskes = ($q_faskes && mysqli_num_rows($q_faskes) > 0) ? mysqli_fetch_assoc($q_faskes) : null;

    $last_data = null;
    if ($faskes) {
        $q_last_acc = mysqli_query($koneksi, "
            SELECT * FROM update_data_fasyankes 
            WHERE id_fasyankes = '$detail_id' AND (status_verifikasi = 'disetujui' OR status_verifikasi IS NULL OR status_verifikasi = '')
            ORDER BY id_update DESC LIMIT 1
        ");
        if ($q_last_acc && mysqli_num_rows($q_last_acc) > 0) {
            $last_data = mysqli_fetch_assoc($q_last_acc);
        } else {
            $q_last_any = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_fasyankes = '$detail_id' ORDER BY id_update DESC LIMIT 1");
            if ($q_last_any && mysqli_num_rows($q_last_any) > 0) {
                $last_data = mysqli_fetch_assoc($q_last_any);
            }
        }
    }
?>
    <a href="index.php?menu=daftar_fasyankes" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali ke Daftar Fasyankes</a>

    <?php if ($faskes): ?>
    <div class="card-box">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin-bottom: 4px; color: var(--color-cyan);"><?php echo htmlspecialchars($faskes['nama_fasyankes']); ?></h2>
                <p style="color: var(--text-muted); margin: 0; font-size: 14px;">
                    Wilayah: <b><?php echo htmlspecialchars($faskes['nama_kabupaten'] ?? '-'); ?></b> | Username: <b><?php echo htmlspecialchars($faskes['username'] ?? '-'); ?></b>
                </p>
            </div>
            <div style="text-align: right;">
                <?php if ($faskes['status_aktif'] === 'aktif'): ?>
                    <span class="badge-aktif">FASYANKES AKTIF</span>
                <?php elseif ($faskes['status_aktif'] === 'menunggu_verifikasi'): ?>
                    <span class="badge-pending">MENUNGGU VERIFIKASI</span>
                <?php else: ?>
                    <span class="badge-nonaktif">TIDAK AKTIF</span>
                <?php endif; ?>

                <?php if ($last_data): ?>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">
                        Pembaruan Terakhir: <b><?php echo date('d F Y, H:i', strtotime($last_data['created_at'])); ?> WITA</b>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$last_data): ?>
            <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px;">
                Fasyankes ini belum pernah mengirimkan formulir <b>Update Data Kelengkapan</b>. Data di bawah ini menampilkan data registrasi awal.
            </div>
        <?php elseif (($last_data['status_verifikasi'] ?? 'disetujui') === 'menunggu'): ?>
            <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px;">
                Catatan: Pembaruan data terbaru fasyankes ini masih berstatus <b>Menunggu Persetujuan Admin</b>.
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <!-- PROFIL FASYANKES -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-cyan);">PROFIL & IZIN OPERASIONAL FASYANKES</td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee; width: 35%;">Nama Klinik / Rumah Sakit</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight: bold;"><?php echo htmlspecialchars($faskes['nama_fasyankes']); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Lokasi (Kabupaten/Kota)</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($faskes['nama_kabupaten'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Alamat Lengkap Fasyankes</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($last_data['alamat_lengkap']) ? nl2br(htmlspecialchars($last_data['alamat_lengkap'])) : (!empty($faskes['alamat']) ? nl2br(htmlspecialchars($faskes['alamat'])) : '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Email Klinik / RS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['email_klinik'] ?? ($faskes['email'] ?? '-')); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nomor Surat Izin Operasional</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($faskes['no_surat_izin'] ?? '-'); ?></td></tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin Fasyankes</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee; font-weight: bold;">
                        <?php echo (!empty($faskes['masa_berlaku_izin']) && $faskes['masa_berlaku_izin'] !== '0000-00-00') ? date('d F Y', strtotime($faskes['masa_berlaku_izin'])) : '-'; ?>
                    </td>
                </tr>

                <!-- DATA PIMPINAN -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-teal); border-top: 2px solid #fff;">DATA PEMILIK / PIMPINAN</td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['nama_pimpinan'] ?? ($faskes['nama_pimpinan'] ?? '-')); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nomor Handphone Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['no_hp_pimpinan'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin OSS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo (!empty($last_data['masa_berlaku_izin_oss']) && $last_data['masa_berlaku_izin_oss'] !== '0000-00-00') ? htmlspecialchars($last_data['masa_berlaku_izin_oss']) : '-'; ?></td></tr>

                <!-- DATA DOKTER VAKSINATOR -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-orange); border-top: 2px solid #fff;">DATA DOKTER VAKSINATOR</td></tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 1</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <b><?php echo !empty($last_data['nama_dok_1']) ? htmlspecialchars($last_data['nama_dok_1']) : '-'; ?></b><br>
                        SIP: <?php echo $last_data['sip_dok_1'] ?? '-'; ?> | Vaccinology: <?php echo $last_data['vacc_dok_1'] ?? '-'; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 2</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <b><?php echo !empty($last_data['nama_dok_2']) ? htmlspecialchars($last_data['nama_dok_2']) : '-'; ?></b><br>
                        SIP: <?php echo !empty($last_data['sip_dok_2']) ? $last_data['sip_dok_2'] : '-'; ?> | Vaccinology: <?php echo !empty($last_data['vacc_dok_2']) ? $last_data['vacc_dok_2'] : '-'; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 3</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <b><?php echo !empty($last_data['nama_dok_3']) ? htmlspecialchars($last_data['nama_dok_3']) : '-'; ?></b><br>
                        SIP: <?php echo !empty($last_data['sip_dok_3']) ? $last_data['sip_dok_3'] : '-'; ?> | Vaccinology: <?php echo !empty($last_data['vacc_dok_3']) ? $last_data['vacc_dok_3'] : '-'; ?>
                    </td>
                </tr>

                <!-- ADMIN & PERWAKILAN GRUP -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #db2777; border-top: 2px solid #fff;">ADMIN & PERWAKILAN GRUP</td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Admin Utama</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['nama_admin'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Admin Utama</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['no_hp_admin'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Admin Tambahan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($last_data['nama_admin_2']) ? htmlspecialchars($last_data['nama_admin_2']) : '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Admin Tambahan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($last_data['no_hp_admin_2']) ? htmlspecialchars($last_data['no_hp_admin_2']) : '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masuk Grup ICV?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['grup_perwakilan'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Belum Masuk Grup</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($last_data['no_hp_perwakilan']) ? htmlspecialchars($last_data['no_hp_perwakilan']) : '-'; ?></td></tr>

                <!-- LEGALITAS, LIMBAH & BKK -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #7c3aed; border-top: 2px solid #fff;">LEGALITAS, LIMBAH B3 & BKK</td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">PT Pengelola Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['pihak_ketiga_limbah'] ?? '-'); ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $last_data['masa_berlaku_limbah'] ?? '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Permohonan BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $last_data['tgl_surat_permohonan_bkk'] ?? '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Verifikasi BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $last_data['tgl_verifikasi_bkk'] ?? '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl TTD MOU BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $last_data['tgl_ttd_mou'] ?? '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight: bold; color: var(--color-teal);"><?php echo $last_data['tgl_berlaku_izin_bkk'] ?? '-'; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Ada Penolakan?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($last_data['ada_penolakan'] ?? '-'); ?> <?php if (($last_data['ada_penolakan'] ?? '') == 'Ya') echo "(" . htmlspecialchars($last_data['tgl_surat_penolakan']) . ")"; ?></td></tr>
                <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Kerjasama Apotik</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($last_data['masa_berlaku_kerjasama_apotik']) ? $last_data['masa_berlaku_kerjasama_apotik'] : '-'; ?></td></tr>

                <!-- BERKAS & DOKUMEN PENDUKUNG -->
                <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #0284c7; border-top: 2px solid #fff;">BERKAS & DOKUMEN PENDUKUNG</td></tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Berkas Izin Vaksinasi & ICV BKK</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <?php if (!empty($last_data['file_izin_bkk'])): ?>
                            <a href="../uploads/permohonan/<?php echo rawurlencode($last_data['file_izin_bkk']); ?>" target="_blank" style="background: var(--color-cyan); color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px;">Lihat / Unduh Dokumen</a>
                        <?php else: ?>
                            <span style="color: #64748b;">Tidak ada file dilampirkan</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Surat Permohonan Perubahan Data</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <?php if (!empty($last_data['file_surat_perubahan'])): ?>
                            <a href="../uploads/permohonan/<?php echo rawurlencode($last_data['file_surat_perubahan']); ?>" target="_blank" style="background: #4f46e5; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px;">Lihat / Unduh Surat</a>
                        <?php else: ?>
                            <span style="color: #64748b;">Tidak ada file dilampirkan</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">Lampiran Perubahan Data</td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                        <?php if (!empty($last_data['file_lampiran_perubahan'])): ?>
                            <a href="../uploads/permohonan/<?php echo rawurlencode($last_data['file_lampiran_perubahan']); ?>" target="_blank" style="background: #0d9488; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px;">Lihat / Unduh Lampiran</a>
                        <?php else: ?>
                            <span style="color: #64748b;">Tidak ada file dilampirkan</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <?php else: ?>
        <div class="card-box"><p>Data Fasyankes tidak ditemukan.</p></div>
    <?php endif; ?>

<?php else: ?>
    <!-- =========================================================================
         TABEL DAFTAR SELURUH FASYANKES TERDAFTAR
         ========================================================================= -->
    <?php
    $q_kab_list = mysqli_query($koneksi, "SELECT * FROM kabupaten_kota ORDER BY nama_kabupaten ASC");
    $kab_items  = [];
    if ($q_kab_list) {
        while ($kw = mysqli_fetch_assoc($q_kab_list)) {
            $kab_items[] = $kw;
        }
    }

    $q_all_faskes = mysqli_query($koneksi, "
        SELECT f.*, k.nama_kabupaten, u.username,
               (SELECT created_at FROM update_data_fasyankes ud WHERE ud.id_fasyankes = f.id_fasyankes ORDER BY ud.id_update DESC LIMIT 1) as last_update_at
        FROM fasyankes f
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        LEFT JOIN users u ON f.id_user = u.id_user
        ORDER BY k.nama_kabupaten ASC, f.nama_fasyankes ASC
    ");
    ?>

    <div class="card-box" style="border-left: 6px solid var(--color-cyan);">
        <h2>Daftar Fasyankes Terdaftar</h2>
        <p style="color: var(--text-light); margin-top: 5px;">Direktori seluruh Fasyankes yang terdaftar pada sistem SI-EPIC BKK Kelas I Banjarmasin beserta data pembaruan kelengkapan terakhirnya.</p>
    </div>

    <div class="card-box" style="border-top: 4px solid var(--color-teal);">
        <!-- BARIS 1: JUDUL SEKSI & TOMBOL UNDUH EXCEL / PDF -->
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: var(--text-main);">Rekapitulasi &amp; Unduh Daftar Fasyankes</h3>
                <p style="margin: 3px 0 0 0; font-size: 12.5px; color: var(--text-muted);">Pilih wilayah Kabupaten/Kota pada filter di bawah untuk menyaring tabel sekaligus menentukan cakupan unduhan Excel / PDF.</p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                <button type="button" onclick="exportDaftarFaskes('excel')" class="btn-aksi" style="background: #10b981; color: white; border: none; cursor: pointer; padding: 10px 16px; border-radius: 8px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; width: auto;">
                    &#128229; Unduh Excel
                </button>
                <button type="button" onclick="exportDaftarFaskes('pdf')" class="btn-aksi" style="background: #f43f5e; color: white; border: none; cursor: pointer; padding: 10px 16px; border-radius: 8px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; width: auto;">
                    &#128196; Unduh PDF
                </button>
            </div>
        </div>

        <!-- BARIS 2: PENCARIAN & FILTER SATU BARIS RAPI -->
        <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center; margin-bottom: 18px;">
            <input type="text" id="searchDaftarFaskes" placeholder="&#128269; Cari Nama Fasyankes, Pimpinan, No. Izin, atau Wilayah..." style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; flex: 1 1 300px; max-width: 440px; width: auto; background: var(--surface-2); margin: 0;">
            
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <select id="filterWilayahDaftar" style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2); width: auto; min-width: 215px; margin: 0;">
                    <option value="" data-id="all">Semua Kabupaten / Kota</option>
                    <?php foreach ($kab_items as $kw): ?>
                        <option value="<?php echo htmlspecialchars(strtolower($kw['nama_kabupaten'])); ?>" data-id="<?php echo intval($kw['id_kabupaten']); ?>">
                            <?php echo htmlspecialchars($kw['nama_kabupaten']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select id="filterStatusDaftar" style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2); width: auto; min-width: 170px; margin: 0;">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="menunggu">Menunggu Verifikasi</option>
                    <option value="tidak aktif">Tidak Aktif</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table id="tableDaftarFaskes">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Fasyankes</th>
                        <th>Wilayah (Kab/Kota)</th>
                        <th>Pimpinan</th>
                        <th>No. Surat Izin & Berlaku</th>
                        <th>Update Data Terakhir</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($q_all_faskes && mysqli_num_rows($q_all_faskes) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($q_all_faskes)): 
                            $st_txt = ($row['status_aktif'] === 'aktif') ? 'aktif' : (($row['status_aktif'] === 'menunggu_verifikasi') ? 'menunggu' : 'tidak aktif');
                        ?>
                        <tr class="tr-daftar-faskes" data-wilayah="<?php echo htmlspecialchars(strtolower($row['nama_kabupaten'] ?? '')); ?>" data-status="<?php echo $st_txt; ?>">
                            <td><?php echo $no++; ?></td>
                            <td>
                                <div style="font-weight: 800; color: var(--text-main);"><?php echo htmlspecialchars($row['nama_fasyankes']); ?></div>
                                <div style="font-size: 12px; color: var(--text-muted);">User: <?php echo htmlspecialchars($row['username'] ?? '-'); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($row['nama_kabupaten'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_pimpinan'] ?? '-'); ?></td>
                            <td>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($row['no_surat_izin'] ?? '-'); ?></div>
                                <div style="font-size: 12px; color: var(--text-muted);">
                                    Exp: <?php echo (!empty($row['masa_berlaku_izin']) && $row['masa_berlaku_izin'] !== '0000-00-00') ? date('d M Y', strtotime($row['masa_berlaku_izin'])) : '-'; ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($row['last_update_at'])): ?>
                                    <span style="font-size: 12.5px; font-weight: 700; color: var(--color-teal);">
                                        <?php echo date('d M Y, H:i', strtotime($row['last_update_at'])); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: var(--text-muted); font-style: italic;">Belum pernah update</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($row['status_aktif'] === 'aktif'): ?>
                                    <span class="badge-aktif">AKTIF</span>
                                <?php elseif ($row['status_aktif'] === 'menunggu_verifikasi'): ?>
                                    <span class="badge-pending">MENUNGGU</span>
                                <?php else: ?>
                                    <span class="badge-nonaktif">TIDAK AKTIF</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <a href="index.php?menu=daftar_fasyankes&detail_id=<?php echo intval($row['id_fasyankes']); ?>" class="btn-aksi" style="background: var(--color-cyan); color: white; padding: 8px 14px; font-size: 12.5px;">
                                    Lihat Detail &rarr;
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 24px; color: var(--text-muted);">Belum ada Fasyankes yang terdaftar.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function exportDaftarFaskes(tipe) {
        var filterWil = document.getElementById('filterWilayahDaftar');
        var kabId = 'all';
        if (filterWil && filterWil.selectedIndex >= 0) {
            var selectedOpt = filterWil.options[filterWil.selectedIndex];
            kabId = selectedOpt ? (selectedOpt.getAttribute('data-id') || 'all') : 'all';
        }
        var url = "index.php?menu=daftar_fasyankes&export=" + encodeURIComponent(tipe) + "&kab=" + encodeURIComponent(kabId);
        // Buka tab cetak saat klik (mencegah popup blocker), lalu ambil payload
        // dari rute admin yang sudah ada. Dashboard tidak disalin ke tab cetak.
        var popup = tipe === 'pdf' ? window.open('', '_blank') : null;
        if (tipe === 'pdf' && !popup) {
            alert('Izinkan pop-up browser untuk membuka laporan PDF.');
            return;
        }
        if (popup) {
            popup.document.title = 'Menyiapkan laporan';
            popup.document.body.textContent = 'Menyiapkan laporan cetak...';
        }
        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text();
            })
            .then(function (html) {
                var match = html.match(/<script type="application\/json" id="si-epic-export-payload">([\s\S]*?)<\/script>/);
                if (!match) throw new Error('Respons ekspor tidak ditemukan. Periksa sesi login.');
                var data = JSON.parse(match[1]);
                if (data.error) throw new Error(data.error);
                if (data.type !== tipe || typeof data.content !== 'string') throw new Error('Data ekspor tidak valid.');
                if (tipe === 'pdf') {
                    if (popup.closed) return;
                    popup.document.open();
                    popup.document.write(data.content);
                    popup.document.close();
                } else {
                    var binary = atob(data.content);
                    var bytes = new Uint8Array(binary.length);
                    for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                    var blob = new Blob([bytes], {type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
                    var href = URL.createObjectURL(blob);
                    var link = document.createElement('a');
                    link.href = href;
                    link.download = data.filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(function () { URL.revokeObjectURL(href); }, 30000);
                }
            })
            .catch(function (error) {
                if (popup && !popup.closed) popup.close();
                alert('Ekspor gagal: ' + error.message);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var searchInput = document.getElementById('searchDaftarFaskes');
        var filterWil   = document.getElementById('filterWilayahDaftar');
        var filterStat  = document.getElementById('filterStatusDaftar');
        var rows        = document.querySelectorAll('#tableDaftarFaskes .tr-daftar-faskes');

        function applyFilterDaftar() {
            var kw   = (searchInput ? searchInput.value : '').toLowerCase();
            var wil  = (filterWil ? filterWil.value : '').toLowerCase();
            var stat = (filterStat ? filterStat.value : '').toLowerCase();

            rows.forEach(function (row) {
                var textMatch = row.textContent.toLowerCase().includes(kw);
                var wilMatch  = (wil === '' || row.getAttribute('data-wilayah') === wil);
                var statMatch = (stat === '' || row.getAttribute('data-status') === stat);
                row.style.display = (textMatch && wilMatch && statMatch) ? '' : 'none';
            });
        }

        if (searchInput) searchInput.addEventListener('keyup', applyFilterDaftar);
        if (filterWil)   filterWil.addEventListener('change', applyFilterDaftar);
        if (filterStat)  filterStat.addEventListener('change', applyFilterDaftar);
    });
    </script>
<?php endif; ?>