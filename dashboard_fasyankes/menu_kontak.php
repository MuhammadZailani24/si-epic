<?php
include __DIR__ . '/../config/koneksi.php';

// Ambil data kontak dari database
$q_kontak = mysqli_query($koneksi, "SELECT * FROM pengaturan_kontak WHERE id_kontak = 1");
$d_kontak = mysqli_fetch_assoc($q_kontak);
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2 style="color: var(--text-main);">Hubungi Kami & Lokasi</h2>
    <p style="color: var(--text-muted); margin-top: 5px;">Informasi alamat, lokasi peta, dan layanan kontak resmi Balai Kekarantinaan Kesehatan Kelas I Banjarmasin.</p>
</div>

<!-- =====================================================
     KARTU 1: LOKASI & GOOGLE MAPS
     ===================================================== -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan); padding: 30px; margin-bottom: 25px;">
    <div style="display: flex; align-items: center; margin-bottom: 20px;">
        <div style="font-size: 40px; margin-right: 20px; background: var(--primary-soft); padding: 12px; border-radius: 16px;">🗺️</div>
        <div>
            <h3 style="color: var(--text-main); margin-bottom: 5px; font-size: 20px;">Lokasi Kami</h3>
            <p style="color: var(--text-muted); font-size: 14px; line-height: 1.5; margin: 0; max-width: 600px;">
                <?php echo nl2br(htmlspecialchars($d_kontak['alamat'] ?? '')); ?>
            </p>
        </div>
    </div>
    
    <!-- Render Iframe Google Maps -->
    <?php if(!empty($d_kontak['maps_embed'])): ?>
    <div style="width: 100%; height: 350px; border-radius: 12px; overflow: hidden; border: 1px solid var(--border-strong); box-shadow: var(--shadow-sm);">
        <?php 
            // Memodifikasi atribut width & height dari iframe admin agar responsive 100%
            $iframe = $d_kontak['maps_embed'];
            $iframe = preg_replace('/width="\d+"/', 'width="100%"', $iframe);
            $iframe = preg_replace('/height="\d+"/', 'height="100%"', $iframe);
            echo $iframe; 
        ?>
    </div>
    <?php else: ?>
        <div style="width: 100%; padding: 40px; background: var(--surface-2); text-align: center; border-radius: 12px; border: 2px dashed var(--border-strong); color: var(--text-muted);">
            📍 Peta lokasi Google Maps belum ditambahkan oleh Admin.
        </div>
    <?php endif; ?>
</div>

<!-- =====================================================
     KARTU 2: INFORMASI KONTAK DIGITAL & WHATSAPP
     ===================================================== -->
<div class="grid-cards" style="align-items: stretch; margin-top: 0;">
    
    <!-- Bagian Info Umum -->
    <div class="card-box" style="border-top: 4px solid var(--color-orange); margin-bottom: 0; padding: 30px;">
        <h3 style="color: var(--text-main); margin-bottom: 25px; border-bottom: 1px solid var(--border-strong); padding-bottom: 10px;">Saluran Informasi Resmi</h3>
        
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
            <div style="font-size: 26px; margin-right: 15px; background: var(--surface-2); padding: 10px; border-radius: 12px; border: 1px solid var(--border-strong);">📞</div>
            <div>
                <div style="color: var(--text-muted); font-size: 13px; font-weight: 600;">Telepon Kantor</div>
                <div style="color: var(--text-main); font-weight: 800; font-size: 16px;"><?php echo htmlspecialchars($d_kontak['telepon'] ?? ''); ?></div>
            </div>
        </div>
        
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
            <div style="font-size: 26px; margin-right: 15px; background: var(--surface-2); padding: 10px; border-radius: 12px; border: 1px solid var(--border-strong);">📧</div>
            <div>
                <div style="color: var(--text-muted); font-size: 13px; font-weight: 600;">Email Pelayanan</div>
                <div style="color: var(--text-main); font-weight: 800; font-size: 15px;"><?php echo htmlspecialchars($d_kontak['email'] ?? ''); ?></div>
            </div>
        </div>

        <div style="display: flex; align-items: center; margin-top: 30px; padding-top: 15px; border-top: 1px dashed var(--border-strong);">
            <div style="font-size: 26px; margin-right: 15px; background: var(--surface-2); padding: 10px; border-radius: 12px; border: 1px solid var(--border-strong);">🕒</div>
            <div>
                <div style="color: var(--text-muted); font-size: 13px; font-weight: 600;">Jam Operasional</div>
                <div style="color: var(--primary); font-weight: 800; font-size: 15px;"><?php echo htmlspecialchars($d_kontak['jam_operasional'] ?? ''); ?></div>
            </div>
        </div>
    </div>

    <!-- Bagian Layanan WhatsApp -->
    <div class="card-box" style="border-top: 4px solid #10b981; margin-bottom: 0; padding: 30px; background: rgba(16, 185, 129, 0.03);">
        <h3 style="color: var(--text-main); margin-bottom: 25px; border-bottom: 1px solid rgba(16, 185, 129, 0.2); padding-bottom: 10px;">Layanan Chat WhatsApp</h3>
        
        <!-- WA 1 Dinamis -->
        <div style="background: var(--surface-solid); border: 1px solid var(--border-strong); padding: 15px; border-radius: 12px; margin-bottom: 15px; box-shadow: var(--shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <div>
                    <div style="color: var(--color-orange); font-size: 12px; font-weight: 800; text-transform: uppercase;">
                        <?php echo htmlspecialchars($d_kontak['label_wa_1'] ?? 'Urusan Fasyankes'); ?>
                    </div>
                    <div style="color: var(--text-main); font-weight: 800; font-size: 16px;">+<?php echo htmlspecialchars($d_kontak['whatsapp'] ?? ''); ?></div>
                </div>
                <div style="font-size: 28px;">💬</div>
            </div>
            <a href="https://wa.me/<?php echo htmlspecialchars($d_kontak['whatsapp'] ?? ''); ?>" target="_blank" class="btn-submit-admin" style="background: #10b981; text-decoration: none; display: block; text-align: center; padding: 10px; font-size: 14px;">
                Mulai Chat (WA 1)
            </a>
        </div>

        <!-- WA 2 Dinamis -->
        <div style="background: var(--surface-solid); border: 1px solid var(--border-strong); padding: 15px; border-radius: 12px; box-shadow: var(--shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <div>
                    <div style="color: var(--color-teal); font-size: 12px; font-weight: 800; text-transform: uppercase;">
                        <?php echo htmlspecialchars($d_kontak['label_wa_2'] ?? 'Urusan Umum / Lainnya'); ?>
                    </div>
                    <div style="color: var(--text-main); font-weight: 800; font-size: 16px;">+<?php echo htmlspecialchars($d_kontak['whatsapp_2'] ?? ''); ?></div>
                </div>
                <div style="font-size: 28px;">📱</div>
            </div>
            <a href="https://wa.me/<?php echo htmlspecialchars($d_kontak['whatsapp_2'] ?? ''); ?>" target="_blank" class="btn-submit-admin" style="background: #0ea5e9; text-decoration: none; display: block; text-align: center; padding: 10px; font-size: 14px;">
                Mulai Chat (WA 2)
            </a>
        </div>
    </div>

</div>