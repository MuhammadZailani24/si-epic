<!-- =========================================================
     JUDUL HALAMAN
     ========================================================= -->
<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Helpdesk, FAQ & AI Asisten</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pusat bantuan, tanya jawab lengkap (FAQ 1-12), dan dukungan interaktif AI seputar penggunaan aplikasi SI-EPIC.</p>
</div>

<!-- =========================================================
     GRID LAYOUT: KIRI (FAQ LENGKAP 1-12) & KANAN (AI CHAT KILAT)
     ========================================================= -->
<div class="helpdesk-grid">
    
    <!-- KIRI: FAQ STATIS LENGKAP 1 SAMPAI 12 -->
    <div class="card-box faq-section" style="margin-bottom: 0; max-height: 580px; overflow-y: auto;">
        <h3 style="margin-bottom: 15px;">Pertanyaan yang Sering Diajukan (FAQ)</h3>
        
        <div class="faq-accordion">
            
            <!-- Item 1 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>1. Apakah semua Fasyankes boleh menerbitkan ICV/eICV?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Tidak semua Fasyankes (Rumah Sakit atau Klinik) dapat menerbitkan ICV/eICV hanya setelah mendapatkan rekomendasi resmi dari Kementerian Kesehatan RI melalui koordinasi dengan Balai Kekarantinaan Kesehatan (BKK) setempat. Sesuai Permenkes Nomor 23 Tahun 2018, Fasyankes yang dapat mengajukan izin hanya Rumah Sakit dan Klinik, sedangkan Praktik Mandiri Dokter maupun puskesmas tidak dapat mengajukan.</p>
                </div>
            </div>

            <!-- Item 2 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>2. Apa syarat utama bagi Fasyankes untuk mengajukan izin?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Secara garis besar, Fasyankes harus memenuhi standar berikut:</p>
                    <ul style="margin-left: 15px; margin-top: 5px;">
                        <li><b>Legalitas:</b> Memiliki Izin Operasional Fasyankes yang masih berlaku dan NIB.</li>
                        <li><b>SDM:</b> Memiliki tenaga medis (Dokter) dan tenaga pelaksana (Perawat/Bidan) yang memiliki SIP aktif dan telah mengikuti pelatihan vaksinasi internasional.</li>
                        <li><b>Sarana Prasarana:</b> Memiliki peralatan <i>Cold Chain</i> (rantai dingin) yang standar untuk menjaga kualitas vaksin.</li>
                        <li><b>Sistem:</b> Terkoneksi dengan sistem informasi kesehatan nasional (SatuSehat/Sinkarkes).</li>
                    </ul>
                </div>
            </div>

            <!-- Item 3 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>3. Bagaimana alur pengajuan izin penyelenggaraan vaksinasi internasional?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b></p>
                    <ol style="margin-left: 15px; margin-top: 5px;">
                        <li><b>Pengajuan Permohonan:</b> Fasyankes mengajukan permohonan daring melalui aplikasi Sinkarkes.</li>
                        <li><b>Verifikasi Dokumen:</b> Tim BKK Kelas I Banjarmasin memverifikasi kelengkapan dokumen administrasi.</li>
                        <li><b>Verifikasi Lapangan:</b> Tim Kerja IV melakukan kunjungan fisik untuk mengecek kelayakan sarana (Cold Chain dan prosedur).</li>
                        <li><b>Rekomendasi:</b> Jika layak, BKK memberikan rekomendasi kepada Kementerian Kesehatan.</li>
                        <li><b>Penerbitan Akun:</b> Fasyankes diberikan hak akses untuk menginput data ke sistem eICV.</li>
                    </ol>
                </div>
            </div>

            <!-- Item 4 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>4. Apakah ada biaya dalam proses pengurusan izin ini?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Proses verifikasi dan pemberian rekomendasi oleh BKK Kelas I Banjarmasin dibebankan kepada pemohon berupa Transport, Akomodasi, dan Uang Harian. Selain itu, biaya juga timbul pada saat pengadaan blangko ICV/kertas eICV sebagai Penerimaan Negara Bukan Pajak (PNBP) sesuai ketentuan yang berlaku.</p>
                </div>
            </div>

            <!-- Item 5 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>5. Bagaimana cara Fasyankes mendapatkan Kuota eICV?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Setelah memiliki tindakan resmi, Fasyankes dapat mengajukan permintaan kuota eICV ke BKK Kelas I Banjarmasin dengan menyertakan laporan penggunaan kuota sebelumnya, ketersediaan vaksin, dan melakukan pembayaran PNBP sesuai tarif resmi.</p>
                </div>
            </div>

            <!-- Item 6 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>6. Berapa lama masa berlaku izin penyelenggaraan tersebut?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Izin yang diberikan akan berlaku selama 1 tahun, dan wajib diajukan perpanjangan selambat-lambatnya 1 bulan sebelum masa berlaku izin habis melalui Tim BKK Kelas I Banjarmasin.</p>
                </div>
            </div>

            <!-- Item 7 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>7. Dari mana Fasyankes mendapatkan stok vaksin internasional (Meningitis)?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Fasyankes bertanggung jawab mandiri dalam pengadaan stok vaksin melalui distributor resmi (PBF) berizin edar BPOM. BKK tidak menyediakan stok vaksin swasta, namun BKK mengawasi nomor batch dan masa kedaluwarsa vaksin.</p>
                </div>
            </div>

            <!-- Item 8 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>8. Apakah Fasyankes boleh menentukan tarif pelayanan vaksinasi sendiri?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Fasyankes dapat menentukan tarif layanan (jasa medis/alkes) sesuai kebijakan internal, namun tidak di bawah harga acuan pemerintah (PMK No. 48 Tahun 2020). Untuk biaya blangko ICV, wajib menyetorkan PNBP ke kas negara sesuai tarif resmi.</p>
                </div>
            </div>

            <!-- Item 9 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>9. Apa yang harus dilakukan jika terjadi kendala teknis pada aplikasi Sinkarkes?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Jika terjadi gangguan sistem:<br>
                    1. Catat data pasien secara manual terlebih dahulu.<br>
                    2. Laporkan kendala kepada admin Sinkarkes BKK Kelas I Banjarmasin melalui nomor Helpdesk resmi.</p>
                </div>
            </div>

            <!-- Item 10 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>10. Bagaimana jika Dokter penanggung jawab berganti/pindah tugas?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Fasyankes wajib segera bersurat kepada BKK Kelas I Banjarmasin untuk pemutakhiran data (update) pada sistem karena nama Dokter penanggung jawab tercetak otomatis dalam sertifikat eICV.</p>
                </div>
            </div>

            <!-- Item 11 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>11. Bagaimana jika ada pasien yang kehilangan buku kuning fisik?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Fasyankes tidak boleh menerbitkan ICV pengganti. Fasyankes hanya dapat memberikan surat keterangan vaksinasi setelah verifikasi rekam medis. Surat tersebut dibawa pasien ke BKK Kelas I Banjarmasin beserta surat keterangan kehilangan dari kepolisian.</p>
                </div>
            </div>

            <!-- Item 12 -->
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>12. Apakah tim BKK akan melakukan inspeksi mendadak ke Fasyankes?</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    <p><b>Jawab:</b> Ya, BKK memiliki fungsi pengawasan dan evaluasi berkala secara terencana maupun insidentil untuk memastikan standar pelayanan vaksinasi internasional tetap terjaga.</p>
                </div>
            </div>

        </div>
    </div>

    <!-- KANAN: CHAT AI (STREAMING) -->
    <div class="card-box sc-chat" style="margin-bottom: 0;">
        <div class="sc-head">
            <div class="sc-avatar">🤖</div>
            <div class="sc-title">
                <strong>SI-EPIC AI Support</strong>
                <small><span class="sc-dot"></span> Online · menjawab real-time</small>
            </div>
            <button class="sc-icon-btn" id="scClear" title="Mulai percakapan baru" onclick="scReset()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
            </button>
        </div>

        <div class="sc-messages" id="scMessages" aria-live="polite">
            <div class="sc-row bot">
                <div class="sc-mini">🤖</div>
                <div class="sc-bubble">Halo! 👋 Saya asisten AI SI-EPIC. Silakan tanyakan seputar perizinan, ICV/eICV, kuota, atau penggunaan aplikasi.</div>
            </div>
            <div class="sc-chips" id="scChips">
                <button onclick="scAsk(this.textContent)">Apa itu ICV/eICV?</button>
                <button onclick="scAsk(this.textContent)">Apa syarat izin Fasyankes?</button>
                <button onclick="scAsk(this.textContent)">Bagaimana alur pengajuan izin?</button>
                <button onclick="scAsk(this.textContent)">Cara mendapatkan kuota eICV?</button>
            </div>
        </div>

        <div class="sc-input-wrap">
            <div class="sc-input">
                <textarea id="scInput" rows="1" maxlength="500" placeholder="Ketik pertanyaan Anda..."></textarea>
                <button id="scSend" class="sc-send" title="Kirim" onclick="scSend()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2z"/></svg>
                </button>
                <button id="scStop" class="sc-send sc-stop" title="Hentikan" onclick="scStop()" style="display:none">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="5" y="5" width="14" height="14" rx="2"/></svg>
                </button>
            </div>
            <div class="sc-note">AI dapat keliru. Untuk keputusan resmi, hubungi petugas BKK Kelas I Banjarmasin. · Enter = kirim, Shift+Enter = baris baru</div>
        </div>
    </div>

</div>

<style>
/* ---------- FAQ ---------- */
.faq-accordion { display: flex; flex-direction: column; gap: 10px; }
.faq-item { border: 1px solid var(--border-strong); border-radius: var(--radius-sm, 10px); overflow: hidden; background: var(--surface-solid); }
.faq-question { width: 100%; padding: 12px 16px; background: none; border: none; display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 700; color: var(--text-main); cursor: pointer; text-align: left; }
.faq-question:hover { background: var(--primary-soft); }
.faq-icon { font-size: 10px; transition: transform 0.3s ease; }
.faq-item.active .faq-icon { transform: rotate(180deg); }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.3s ease-out, padding 0.3s ease-out; padding: 0 16px; font-size: 13px; color: var(--text-dark); line-height: 1.5; background: var(--bg-body); }
.faq-item.active .faq-answer { max-height: 400px; padding: 12px 16px; border-top: 1px solid var(--border); }

/* ---------- AI CHAT ---------- */
.sc-chat { display: flex; flex-direction: column; height: 580px; padding: 0 !important; overflow: hidden; }
.sc-head { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e5e7eb); }
.sc-avatar { width: 42px; height: 42px; border-radius: 50%; background: var(--primary-soft, #eef); display: grid; place-items: center; font-size: 22px; flex-shrink: 0; }
.sc-title { flex: 1; display: flex; flex-direction: column; line-height: 1.3; }
.sc-title strong { font-size: 15px; color: var(--text-main); }
.sc-title small { font-size: 12px; color: var(--text-muted, #6b7280); }
.sc-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #22c55e; margin-right: 4px; }
.sc-icon-btn { background: none; border: 1px solid var(--border-strong, #ddd); border-radius: 10px; width: 34px; height: 34px; display: grid; place-items: center; cursor: pointer; color: var(--text-muted, #6b7280); }
.sc-icon-btn:hover { background: var(--primary-soft, #eef); color: var(--text-main); }

.sc-messages { flex: 1; overflow-y: auto; padding: 16px; display: flex; flex-direction: column; gap: 12px; background: var(--bg-body, #f7f7fb); scroll-behavior: smooth; }
.sc-row { display: flex; gap: 8px; max-width: 92%; animation: scIn .25s ease; }
.sc-row.user { align-self: flex-end; flex-direction: row-reverse; }
.sc-mini { width: 28px; height: 28px; border-radius: 50%; background: var(--primary-soft, #eef); display: grid; place-items: center; font-size: 14px; flex-shrink: 0; margin-top: 2px; }
.sc-bubble { padding: 10px 14px; border-radius: 16px; font-size: 13.5px; line-height: 1.55; word-break: break-word; background: var(--surface-solid, #fff); color: var(--text-dark, #222); border: 1px solid var(--border-strong, #e2e2f0); border-top-left-radius: 4px; }
.sc-row.user .sc-bubble { background: linear-gradient(135deg, #5b5bf0, #7c6cf7); color: #fff; border: none; border-top-left-radius: 16px; border-top-right-radius: 4px; }
.sc-bubble p { margin: 0 0 6px; } .sc-bubble p:last-child { margin-bottom: 0; }
.sc-bubble ul, .sc-bubble ol { margin: 4px 0 6px 18px; padding: 0; } .sc-bubble li { margin: 2px 0; }
.sc-bubble code { background: rgba(120,120,160,.15); padding: 1px 5px; border-radius: 4px; font-size: 12.5px; }
.sc-bubble.err { border-color: #fca5a5; background: #fef2f2; color: #991b1b; }
.sc-bubble.streaming::after { content: ''; display: inline-block; width: 7px; height: 14px; margin-left: 2px; vertical-align: -2px; background: #7c6cf7; border-radius: 2px; animation: scBlink .9s steps(2) infinite; }
.sc-meta { font-size: 11px; color: var(--text-muted, #8a8aa0); margin-top: 4px; display: flex; gap: 10px; align-items: center; }
.sc-meta button { background: none; border: none; color: inherit; cursor: pointer; padding: 0; font-size: 11px; }
.sc-meta button:hover { color: #5b5bf0; text-decoration: underline; }

.sc-typing { display: inline-flex; gap: 4px; padding: 4px 0; }
.sc-typing span { width: 7px; height: 7px; border-radius: 50%; background: #9a9ab5; animation: scBounce 1.2s infinite ease-in-out; }
.sc-typing span:nth-child(2) { animation-delay: .15s; } .sc-typing span:nth-child(3) { animation-delay: .3s; }

.sc-chips { display: flex; flex-wrap: wrap; gap: 8px; padding-left: 36px; }
.sc-chips button { border: 1px solid #c9c6f5; background: var(--surface-solid, #fff); color: #5b5bf0; border-radius: 999px; padding: 7px 13px; font-size: 12.5px; font-weight: 600; cursor: pointer; transition: all .15s; }
.sc-chips button:hover { background: #5b5bf0; color: #fff; transform: translateY(-1px); }

.sc-input-wrap { padding: 10px 14px 12px; border-top: 1px solid var(--border, #e5e7eb); background: var(--surface-solid, #fff); }
.sc-input { display: flex; align-items: flex-end; gap: 8px; border: 1.5px solid var(--border-strong, #d9d6f5); border-radius: 18px; padding: 6px 6px 6px 14px; transition: border-color .15s, box-shadow .15s; }
.sc-input:focus-within { border-color: #5b5bf0; box-shadow: 0 0 0 3px rgba(91,91,240,.15); }
.sc-input textarea { flex: 1; border: none; outline: none; resize: none; background: transparent; font: inherit; font-size: 14px; color: var(--text-main); max-height: 110px; padding: 7px 0; line-height: 1.4; }
.sc-send { width: 38px; height: 38px; border-radius: 50%; border: none; background: linear-gradient(135deg, #5b5bf0, #7c6cf7); color: #fff; display: grid; place-items: center; cursor: pointer; flex-shrink: 0; transition: transform .15s, opacity .15s; }
.sc-send:hover { transform: scale(1.06); } .sc-send:disabled { opacity: .45; cursor: not-allowed; transform: none; }
.sc-stop { background: #ef4444; }
.sc-note { font-size: 10.5px; color: var(--text-muted, #8a8aa0); margin-top: 6px; text-align: center; }

@keyframes scIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
@keyframes scBlink { 50% { opacity: 0; } }
@keyframes scBounce { 0%, 80%, 100% { transform: translateY(0); opacity: .5; } 40% { transform: translateY(-5px); opacity: 1; } }
@media (max-width: 600px) { .sc-chat { height: 520px; } .sc-row { max-width: 98%; } }
</style>

<script>
/* ---------- FAQ ---------- */
function toggleFaq(btn) { btn.parentElement.classList.toggle('active'); }

/* ---------- AI CHAT ---------- */
const SC_API = '../api/gemini_chat.php';
const SC_FIRST_TOKEN_TIMEOUT = 50000; // ms
const scBox = document.getElementById('scMessages');
const scInput = document.getElementById('scInput');
const scSendBtn = document.getElementById('scSend');
const scStopBtn = document.getElementById('scStop');
let scHistory = [];       // {role:'user'|'model', text}
let scController = null;
let scBusy = false;

function scEsc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
function scInline(s) {
    return s.replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^*])\*([^*\s][^*]*?)\*(?!\*)/g, '$1<em>$2</em>');
}
function scMarkdown(src) {
    let out = '', list = null;
    const close = () => { if (list) { out += `</${list}>`; list = null; } };
    for (const raw of scEsc(src).split('\n')) {
        const ul = raw.match(/^\s*[*\-•]\s+(.*)/), ol = raw.match(/^\s*\d+[.)]\s+(.*)/);
        if (ul)      { if (list !== 'ul') { close(); out += '<ul>'; list = 'ul'; } out += '<li>' + scInline(ul[1]) + '</li>'; }
        else if (ol) { if (list !== 'ol') { close(); out += '<ol>'; list = 'ol'; } out += '<li>' + scInline(ol[1]) + '</li>'; }
        else if (!raw.trim()) close();
        else { close(); out += '<p>' + scInline(raw) + '</p>'; }
    }
    close();
    return out;
}
function scTime() { return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); }
function scScroll(force) {
    const near = scBox.scrollHeight - scBox.scrollTop - scBox.clientHeight < 120;
    if (force || near) scBox.scrollTop = scBox.scrollHeight;
}

function scAddUser(text) {
    const row = document.createElement('div');
    row.className = 'sc-row user';
    row.innerHTML = '<div><div class="sc-bubble"></div><div class="sc-meta" style="justify-content:flex-end">' + scTime() + '</div></div>';
    row.querySelector('.sc-bubble').textContent = text;
    scBox.appendChild(row);
    scScroll(true);
}
function scAddBot() {
    const row = document.createElement('div');
    row.className = 'sc-row bot';
    row.innerHTML = '<div class="sc-mini">🤖</div><div style="min-width:0"><div class="sc-bubble streaming"><div class="sc-typing"><span></span><span></span><span></span></div></div></div>';
    scBox.appendChild(row);
    scScroll(true);
    return { row, bubble: row.querySelector('.sc-bubble'), wrap: row.lastElementChild };
}

function scSetBusy(b) {
    scBusy = b;
    scSendBtn.style.display = b ? 'none' : '';
    scStopBtn.style.display = b ? '' : 'none';
    scInput.disabled = b;
    if (!b) scInput.focus();
}

function scAsk(text) { scInput.value = text; scSend(); }
function scStop() { if (scController) scController.abort('user'); }

function scReset() {
    if (scController) scController.abort('reset');
    scHistory = [];
    scBox.querySelectorAll('.sc-row').forEach((r, i) => { if (i > 0) r.remove(); });
    const chips = document.getElementById('scChips');
    if (chips) chips.style.display = '';
    scSetBusy(false);
}

async function scSend() {
    const text = scInput.value.trim();
    if (!text || scBusy) return;

    scInput.value = ''; scInput.style.height = 'auto';
    const chips = document.getElementById('scChips');
    if (chips) chips.style.display = 'none';

    scAddUser(text);
    const bot = scAddBot();
    scSetBusy(true);

    scController = new AbortController();
    let answer = '', gotFirst = false, failed = null, rafPending = false;
    const firstTimer = setTimeout(() => { if (!gotFirst) scController.abort('timeout'); }, SC_FIRST_TOKEN_TIMEOUT);

    const render = () => {
        rafPending = false;
        bot.bubble.innerHTML = scMarkdown(answer);
        scScroll(false);
    };

    try {
        const res = await fetch(SC_API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text, history: scHistory.slice(-10) }),
            signal: scController.signal
        });
        if (!res.ok || !res.body) throw new Error('Server mengembalikan status ' + res.status);

        const reader = res.body.getReader();
        const dec = new TextDecoder();
        let buf = '';
        while (true) {
            const { value, done } = await reader.read();
            if (done) break;
            buf += dec.decode(value, { stream: true });
            let i;
            while ((i = buf.indexOf('\n\n')) >= 0) {
                const ev = buf.slice(0, i); buf = buf.slice(i + 2);
                if (!ev.startsWith('data:')) continue;
                let d; try { d = JSON.parse(ev.slice(5).trim()); } catch { continue; }
                if (d.t) {
                    gotFirst = true; answer += d.t;
                    if (!rafPending) { rafPending = true; requestAnimationFrame(render); }
                } else if (d.error) { failed = d.error; }
            }
        }
    } catch (e) {
        const reason = scController.signal.reason;
        if (reason === 'reset') { bot.row.remove(); clearTimeout(firstTimer); return; }
        if (reason === 'timeout') failed = 'Respons terlalu lama. Silakan coba lagi.';
        else if (reason !== 'user') failed = 'Gangguan koneksi ke server. Silakan coba lagi.';
    }

    clearTimeout(firstTimer);
    bot.bubble.classList.remove('streaming');
    if (answer) bot.bubble.innerHTML = scMarkdown(answer);

    if (failed && !answer) {
        bot.bubble.classList.add('err');
        bot.bubble.textContent = failed;
        const retry = document.createElement('div');
        retry.className = 'sc-meta';
        retry.innerHTML = '<button>↻ Coba lagi</button>';
        retry.firstChild.onclick = () => { bot.row.remove(); scAskAgain(text); };
        bot.wrap.appendChild(retry);
    } else if (answer) {
        scHistory.push({ role: 'user', text }, { role: 'model', text: answer });
        const meta = document.createElement('div');
        meta.className = 'sc-meta';
        meta.innerHTML = '<span>' + scTime() + (scController.signal.reason === 'user' ? ' · dihentikan' : '') + '</span><button>Salin</button>';
        meta.querySelector('button').onclick = async (ev) => {
            try { await navigator.clipboard.writeText(answer); ev.target.textContent = 'Tersalin ✓'; setTimeout(() => ev.target.textContent = 'Salin', 1500); } catch {}
        };
        bot.wrap.appendChild(meta);
    } else {
        bot.row.remove();
    }
    scSetBusy(false);
    scScroll(true);
}
function scAskAgain(text) {
    // hapus bubble user terakhir agar tidak dobel, lalu kirim ulang
    const rows = scBox.querySelectorAll('.sc-row.user');
    if (rows.length) rows[rows.length - 1].remove();
    scAsk(text);
}

/* Enter = kirim, Shift+Enter = baris baru; textarea auto-tinggi */
scInput.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); scSend(); } });
scInput.addEventListener('input', () => { scInput.style.height = 'auto'; scInput.style.height = Math.min(scInput.scrollHeight, 110) + 'px'; });
</script>