<?php
include __DIR__ . '/../config/koneksi.php';

$query_berita = mysqli_query($koneksi, "SELECT b.*, u.username AS penulis FROM berita_fasyankes b LEFT JOIN users u ON b.id_penulis = u.id_user ORDER BY b.created_at DESC");
?>

<style>
/* ===== BERITA BKK ===== */
.bk-news {
    display: grid; gap: 24px; margin-top: 20px; width: 100%;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 360px), 1fr));
    align-items: stretch;
}

.bk-card {
    display: flex; flex-direction: column; height: 100%;
    background: var(--surface-solid, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 18px;
    box-shadow: 0 2px 6px rgba(15,23,42,.04), 0 12px 32px rgba(15,23,42,.05);
    overflow: hidden;
}

.bk-head { padding: 20px 22px 14px; }
.bk-title {
    margin: 0 0 12px; font-size: 18px; font-weight: 800; line-height: 1.4; letter-spacing: -.01em;
    color: var(--text-main, #0f172a);
    height: 2.8em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.bk-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; font-size: 12.5px; color: var(--text-muted, #64748b); }
.bk-badge { background: rgba(16,185,129,.12); color: #059669; padding: 4px 11px; border-radius: 999px; font-weight: 700; font-size: 12px; }
.bk-meta b { color: var(--text-main, #1e293b); font-weight: 600; }
.bk-dot { width: 3px; height: 3px; border-radius: 50%; background: currentColor; opacity: .5; }

/* Wrapper Media (Video / Galeri Foto) */
.bk-media { position: relative; height: 240px; flex: none; background: #000; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
.bk-nophoto {
    height: 240px; display: flex; align-items: center; justify-content: center; font-size: 42px;
    background: linear-gradient(135deg, #ecfdf5, #e0f2fe); opacity: .9;
}

/* Pemutar Video HTML5 */
.bk-video-player { width: 100%; height: 100%; object-fit: contain; display: block; }

/* Galeri Foto Slider */
.bk-track {
    display: flex; height: 100%; overflow-x: auto; scroll-snap-type: x mandatory;
    scrollbar-width: none; -ms-overflow-style: none; scroll-behavior: smooth;
}
.bk-track::-webkit-scrollbar { display: none; }
.bk-slide { position: relative; flex: 0 0 100%; height: 100%; scroll-snap-align: center; overflow: hidden; cursor: zoom-in; }
.bk-slide-bg {
    position: absolute; inset: -30px; background-size: cover; background-position: center;
    filter: blur(28px) brightness(.7) saturate(1.2); transform: scale(1.1);
}
.bk-slide img { position: relative; z-index: 1; display: block; width: 100%; height: 100%; object-fit: contain; }

.bk-nav {
    position: absolute; top: 50%; transform: translateY(-50%); z-index: 5;
    width: 40px; height: 40px; border: 0; border-radius: 50%; cursor: pointer;
    background: rgba(255,255,255,.92); color: #0f172a; font-size: 15px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 14px rgba(0,0,0,.25); transition: background .2s, transform .2s;
}
.bk-nav:hover { background: #fff; transform: translateY(-50%) scale(1.08); }
.bk-nav.prev { left: 12px; }
.bk-nav.next { right: 12px; }
.bk-count {
    position: absolute; top: 12px; right: 12px; z-index: 5;
    background: rgba(15,23,42,.65); color: #fff; font-size: 12px; font-weight: 700;
    padding: 5px 12px; border-radius: 999px; backdrop-filter: blur(6px);
}
.bk-dots { position: absolute; bottom: 12px; left: 50%; transform: translateX(-50%); z-index: 5; display: flex; gap: 6px; }
.bk-dots span { width: 7px; height: 7px; border-radius: 50%; background: rgba(255,255,255,.5); transition: all .25s; }
.bk-dots span.active { width: 22px; border-radius: 4px; background: #fff; }

/* Isi Teks */
.bk-body-wrap { flex: 1; display: flex; flex-direction: column; padding: 18px 22px 20px; }
.bk-body {
    font-size: 14px; line-height: 1.7; color: var(--text-dark, #334155); overflow-wrap: anywhere;
    display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden;
    min-height: 6.8em;
}
.bk-more {
    margin-top: auto; align-self: flex-start; padding: 8px 18px; border-radius: 999px; cursor: pointer;
    border: 1px solid var(--border, #e2e8f0); background: transparent;
    color: #059669; font-weight: 700; font-size: 13px; transition: background .2s;
}
.bk-body + .bk-more { margin-top: 14px; }
.bk-more:hover { background: rgba(16,185,129,.08); }

/* Modal & Lightbox */
.bk-lightbox { position: fixed; inset: 0; z-index: 9999; background: rgba(2,6,23,.92); display: none; align-items: center; justify-content: center; padding: 24px; }
.bk-lightbox.open { display: flex; }
.bk-lightbox img { max-width: 100%; max-height: 100%; border-radius: 8px; box-shadow: 0 20px 60px rgba(0,0,0,.5); }
.bk-close { position: absolute; top: 18px; right: 22px; width: 42px; height: 42px; border: 0; border-radius: 50%; background: rgba(255,255,255,.15); color: #fff; font-size: 22px; cursor: pointer; z-index: 2; }
.bk-close:hover { background: rgba(255,255,255,.28); }

.bk-modal { position: fixed; inset: 0; z-index: 9998; background: rgba(2,6,23,.6); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px; }
.bk-modal.open { display: flex; }
.bk-modal-box { position: relative; width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; background: var(--surface-solid, #fff); border-radius: 18px; padding: 28px; box-shadow: 0 24px 70px rgba(0,0,0,.35); }
.bk-modal-box h4 { margin: 0 36px 12px 0; font-size: 21px; font-weight: 800; line-height: 1.35; color: var(--text-main, #0f172a); }
.bk-modal-x { position: absolute; top: 16px; right: 16px; width: 34px; height: 34px; border: 0; border-radius: 50%; background: rgba(100,116,139,.15); color: #334155; font-size: 20px; cursor: pointer; }
.bk-modal-photos { display: grid; gap: 12px; margin: 18px 0; }
.bk-modal-photos img { width: 100%; border-radius: 12px; cursor: zoom-in; display: block; }
.bk-modal-photos video { width: 100%; border-radius: 12px; display: block; outline: none; background: #000; }
.bk-modal-text { font-size: 15px; line-height: 1.8; color: var(--text-dark, #334155); overflow-wrap: anywhere; }

@media (max-width: 600px) { .bk-media, .bk-nophoto { height: 220px; } .bk-modal-box { padding: 22px 18px; } }
</style>

<div class="card-box" style="border-left: 6px solid var(--color-teal); margin-bottom: 30px;">
    <h2 style="color: var(--color-teal); margin-bottom: 5px;">Selamat Datang di Portal Fasyankes SI-EPIC</h2>
    <p style="color: var(--text-muted); margin: 0; font-size: 14px;">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
</div>

<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
    <span style="font-size: 24px;">📰</span>
    <h3 style="margin: 0; color: var(--text-main);">Pengumuman & Berita Terbaru</h3>
</div>

<div class="bk-news">
    <?php if ($query_berita && mysqli_num_rows($query_berita) > 0): ?>
        <?php while ($b = mysqli_fetch_assoc($query_berita)): 
            $has_video = !empty($b['video']);
            $fotos = !empty($b['foto']) ? json_decode($b['foto'], true) : [];
            $has_foto = (is_array($fotos) && count($fotos) > 0);
            
            // Simpan path video ke atribut data agar bisa diputar di Modal
            $video_url = $has_video ? '../uploads/berita/' . rawurlencode($b['video']) : '';
        ?>
            <!-- SIMPAN DATA FOTO SECARA GLOBAL DI CARD (Bukan di .hidden-photos atau .bk-slide terpisah) -->
            <article class="bk-card" data-video="<?php echo htmlspecialchars($video_url); ?>" data-photos='<?php echo htmlspecialchars(json_encode($fotos)); ?>'>

                <header class="bk-head">
                    <h4 class="bk-title"><?php echo htmlspecialchars($b['judul_berita']); ?></h4>
                    <div class="bk-meta">
                        <span class="bk-badge">Info BKK</span>
                        <span>Oleh <b><?php echo htmlspecialchars($b['penulis'] ?? 'Admin'); ?></b></span>
                        <span class="bk-dot"></span>
                        <time><?php echo date('d M Y, H:i', strtotime($b['created_at'])); ?></time>
                    </div>
                </header>

                <?php if ($has_video): ?>
                    <!-- PEMUTAR VIDEO (Ditampilkan Paling Awal Jika Ada) -->
                    <div class="bk-media">
                        <video controls class="bk-video-player" preload="metadata">
                            <source src="<?php echo htmlspecialchars($video_url); ?>" type="video/mp4">
                            Browser Anda tidak mendukung HTML5 video.
                        </video>
                    </div>
                <?php elseif ($has_foto): ?>
                    <!-- SLIDER FOTO -->
                    <div class="bk-media bk-gallery" data-total="<?php echo count($fotos); ?>">
                        <?php if (count($fotos) > 1): ?>
                            <button type="button" class="bk-nav prev" aria-label="Foto sebelumnya">&#10094;</button>
                            <button type="button" class="bk-nav next" aria-label="Foto berikutnya">&#10095;</button>
                            <div class="bk-count">1 / <?php echo count($fotos); ?></div>
                            <div class="bk-dots">
                                <?php for ($i = 0; $i < count($fotos); $i++): ?><span class="<?php echo $i === 0 ? 'active' : ''; ?>"></span><?php endfor; ?>
                            </div>
                        <?php endif; ?>

                        <div class="bk-track">
                            <?php foreach ($fotos as $foto):
                                $src = '../uploads/berita/' . rawurlencode($foto); ?>
                                <div class="bk-slide" data-full="<?php echo htmlspecialchars($src); ?>">
                                    <div class="bk-slide-bg" style="background-image:url('<?php echo htmlspecialchars($src); ?>')"></div>
                                    <img src="<?php echo htmlspecialchars($src); ?>" alt="Lampiran" loading="lazy">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bk-nophoto" aria-hidden="true">📰</div>
                <?php endif; ?>

                <div class="bk-body-wrap">
                    <div class="bk-body"><?php echo nl2br(htmlspecialchars($b['isi_berita'])); ?></div>
                    <button type="button" class="bk-more">Baca selengkapnya</button>
                </div>

            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card-box" style="grid-column: 1 / -1; text-align: center; padding: 40px 20px;">
            <div style="font-size: 40px; margin-bottom: 10px; opacity: .5;">📭</div>
            <h4 style="color: var(--text-dark); margin-bottom: 5px;">Belum Ada Berita</h4>
            <p style="color: var(--text-muted); margin: 0; font-size: 14px;">Belum ada pengumuman yang diterbitkan.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal baca selengkapnya -->
<div class="bk-modal" id="bkModal" role="dialog" aria-modal="true" aria-label="Detail berita">
    <div class="bk-modal-box">
        <button type="button" class="bk-modal-x" aria-label="Tutup">&times;</button>
        <h4></h4>
        <div class="bk-meta"></div>
        <div class="bk-modal-photos"></div>
        <div class="bk-modal-text"></div>
    </div>
</div>

<!-- Lightbox foto -->
<div class="bk-lightbox" id="bkLightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
    <button type="button" class="bk-close" aria-label="Tutup">&times;</button>
    <img src="" alt="Pratinjau foto">
</div>

<script>
(function () {
    /* ---------- Galeri ---------- */
    document.querySelectorAll('.bk-gallery').forEach(function (g) {
        var track = g.querySelector('.bk-track');
        var total = parseInt(g.dataset.total, 10);
        var count = g.querySelector('.bk-count');
        var dots  = g.querySelectorAll('.bk-dots span');

        function current() { return Math.min(total - 1, Math.max(0, Math.round(track.scrollLeft / track.clientWidth))); }
        function update() {
            var i = current();
            if (count) count.textContent = (i + 1) + ' / ' + total;
            dots.forEach(function (d, n) { d.classList.toggle('active', n === i); });
        }
        function go(i) { track.scrollTo({ left: Math.max(0, Math.min(total - 1, i)) * track.clientWidth, behavior: 'smooth' }); }

        track.addEventListener('scroll', update, { passive: true });
        var prev = g.querySelector('.prev'), next = g.querySelector('.next');
        if (prev) prev.addEventListener('click', function (e) { e.stopPropagation(); go(current() - 1); });
        if (next) next.addEventListener('click', function (e) { e.stopPropagation(); go(current() + 1); });
    });

    /* ---------- Lightbox foto ---------- */
    var lb = document.getElementById('bkLightbox');
    var lbImg = lb.querySelector('img');
    function openLb(src) { lbImg.src = src; lb.classList.add('open'); document.body.style.overflow = 'hidden'; }
    function closeLb() { lb.classList.remove('open'); lbImg.src = ''; document.body.style.overflow = modal.classList.contains('open') ? 'hidden' : ''; }
    
    // Bind click ke slider langsung (jika bukan di dalam modal)
    document.querySelectorAll('.bk-slide').forEach(function (s) {
        s.addEventListener('click', function () { openLb(s.dataset.full); });
    });
    lb.addEventListener('click', function (e) { if (e.target !== lbImg) closeLb(); });

    /* ---------- Modal baca selengkapnya ---------- */
    var modal = document.getElementById('bkModal');
    var box = modal.querySelector('.bk-modal-box');
    
    function closeModal() { 
        modal.classList.remove('open'); 
        document.body.style.overflow = ''; 
        // Stop video jika sedang berjalan saat modal ditutup
        var activeVideo = box.querySelector('video');
        if (activeVideo) {
            activeVideo.pause();
            activeVideo.removeAttribute('src'); // Paksa stop penuh
            activeVideo.load();
        }
    }

    document.querySelectorAll('.bk-card').forEach(function (card) {
        var btn = card.querySelector('.bk-more');
        btn.addEventListener('click', function () {
            box.querySelector('h4').textContent = card.querySelector('.bk-title').textContent;
            box.querySelector('.bk-meta').innerHTML = card.querySelector('.bk-meta').innerHTML;
            box.querySelector('.bk-modal-text').innerHTML = card.querySelector('.bk-body').innerHTML;

            var photos = box.querySelector('.bk-modal-photos');
            photos.innerHTML = ''; // Reset isi modal
            
            // 1. Tambahkan Video jika ada (dengan kontrol dan volume utuh)
            var videoSrc = card.getAttribute('data-video');
            if (videoSrc && videoSrc.trim() !== '') {
                var vid = document.createElement('video');
                vid.src = videoSrc;
                vid.controls = true; // Wajib agar suara/volume bisa diatur
                vid.autoplay = false; 
                vid.playsInline = true;
                photos.appendChild(vid);
            }
            
            // 2. Tambahkan Foto dengan mengambil data JSON dari atribut 'data-photos'
            var photosData = card.getAttribute('data-photos');
            if (photosData && photosData !== '[]') {
                try {
                    var parsedPhotos = JSON.parse(photosData);
                    parsedPhotos.forEach(function(foto) {
                        var imgSrc = '../uploads/berita/' + encodeURIComponent(foto);
                        var im = document.createElement('img');
                        im.src = imgSrc; 
                        im.loading = 'lazy';
                        im.addEventListener('click', function () { openLb(imgSrc); });
                        photos.appendChild(im);
                    });
                } catch(e) {
                    console.error("Gagal memproses foto", e);
                }
            }

            modal.classList.add('open');
            document.body.style.overflow = 'hidden';
            box.scrollTop = 0;
        });
    });
    
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    box.querySelector('.bk-modal-x').addEventListener('click', closeModal);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (lb.classList.contains('open')) closeLb(); else closeModal();
    });
})();
</script>