<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pemerintah Kabupaten Bandung</title>

    <!-- Font Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Versi CSS dinaikkan ke v=3.1 untuk memperbarui cache browser -->
    <link rel="stylesheet" href="css/style.css?v=3.2">
</head>

<body class="landing-page">

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="logo">
            <img src="images/logo1.webp" alt="Logo Pemkab Bandung">
            <span>PEMKAB BANDUNG</span>
        </div>

        <div class="menu">
            <a href="#">Home</a>
            <a href="#">Berita</a>
            <a href="#">Kegiatan</a>
            <a href="https://ppid.bandungkab.go.id/">PPID</a>
            <a href="https://jdih.bandungkab.go.id/">JDIH</a>
            <a href="https://bds.bandungkab.go.id/home">Layanan Publik</a>
            <a href="https://bandungkab.go.id/halaman/ipkd/">IPKD</a>
        </div>
    </nav>


    <!-- HERO -->
    <section class="hero">
        <div class="hero-content">
            <h1 class="hero-animate hero-delay-1">
                Selamat Datang di <span class="hero-title-line">Kabupaten Bandung</span>
            </h1>
            <p class="hero-animate hero-delay-2">
                Portal informasi Kabupaten Bandung
                sebagai media informasi dan pelayanan publik
                bagi masyarakat.
            </p>

            <!-- MENGARAH KE HALAMAN FULLPAGE (chatbot.php) -->
            <a href="chatbot.php" class="hero-button hero-animate hero-delay-3">
                <svg class="hero-btn-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>Tanya Asisten Virtual</span>
            </a>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-grid">

                <!-- Kolom 1: Logo, Nama & Deskripsi -->
                <div class="footer-col footer-brand">
                    <div class="footer-logo">
                        <img src="images/logo1.webp" alt="Logo Pemkab Bandung">
                        <span>Pemkab Bandung</span>
                    </div>
                    <p class="footer-desc">
                        Portal informasi dan layanan publik masyarakat Kabupaten Bandung yang terpadu, mudah diakses, dan dilengkapi asisten virtual.
                    </p>
                </div>

                <!-- Kolom 2: Kontak (telepon & email bisa diklik) -->
                <div class="footer-col">
                    <h3>Kontak</h3>
                    <ul class="footer-list">
                        <li>
                            <strong>Alamat:</strong>
                            <span>Jl. Raya Soreang No.17 Kabupaten Bandung Provinsi Jawa Barat</span>
                        </li>
                        <li>
                            <strong>Telepon:</strong>
                            <a href="tel:+62" class="footer-link">+62</a>
                        </li>
                        <li>
                            <strong>Email:</strong>
                            <a href="mailto: mchmmddicky@gmail.com" class="footer-link"> mchmmddicky@gmail.com</a>
                        </li>
                    </ul>
                </div>

                <!-- Kolom 3: Jam Pelayanan -->
                <div class="footer-col">
                    <h3>Jam Pelayanan</h3>
                    <ul class="footer-list">
                        <li>
                            <span>Senin - Jumat ( 07.00-15.00)</span>
                        </li>
                    </ul>
                </div>

            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-container">
                <p>&copy; 2026 - Prototipe untuk keperluan latihan MOCH DICKY AL FAUZI, bukan website resmi Pemerintah Kabupaten Bandung.</p>
            </div>
        </div>
    </footer>

    <!-- FLOATING SPEED DIAL BUTTON (MULTI-OPSI KANAN BAWAH) -->
    <div class="fab-container">
        <!-- Sub-tombol Pilihan yang Muncul Saat Di-klik -->
        <div class="fab-options" id="fabOptions">
            <!-- Opsi 1: Asisten Pemkab (Buka Pop-up Widget Chat) -->
            <div class="fab-item" onclick="toggleChatWidgetFromFab()">
                <span class="fab-label">Asisten Pemkab (AI)</span>
                <button type="button" class="fab-btn ai-btn">🤖</button>
            </div>

            <!-- Opsi 2: Form Pengaduan Warga / Tiket -->
            <div class="fab-item" onclick="openEscalateModal()">
                <span class="fab-label">Pengaduan Warga</span>
                <button type="button" class="fab-btn call-btn">📞</button>
            </div>
        </div>

        <!-- Baris Tombol Utama + Balon Sapaan -->
        <div class="fab-main-row">
            <div class="fab-greeting" id="fabGreeting" role="status" aria-live="polite">
                <span class="fab-greeting-text" onclick="toggleFabMenu()">Ada yang bisa dibantu?</span>
                <button type="button" class="fab-greeting-close" onclick="dismissFabGreeting(event)" aria-label="Tutup sapaan">&times;</button>
            </div>

            <!-- Tombol Utama Pemicu FAB -->
            <button type="button" class="fab-main" id="fabMain" onclick="toggleFabMenu()" title="Pilihan Layanan Bantuan" aria-label="Pilihan Layanan Bantuan">
                <span class="fab-icon-open">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </span>
                <span class="fab-icon-close" style="display: none;">✕</span>
            </button>
        </div>
    </div>


    <!-- POP-UP CHAT WIDGET CONTAINER -->
    <div class="chat-widget-box" id="chatWidget" style="display: none;">
        <div class="chat-widget-header">
            <div class="chat-header-title">
                <span>🤖</span>
                <div>
                    <strong>Asisten Pemkab Bandung</strong>
                    <small style="display:block; font-size:11px; opacity:0.8;">Online | Siap Membantu</small>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <!-- Tombol Reset Chat -->
                <button type="button" class="chat-close-btn" onclick="resetWidgetChat()" title="Bersihkan Chat" style="font-size: 16px;">🗑️</button>
                <!-- Tombol Tutup Widget -->
                <button type="button" class="chat-close-btn" onclick="toggleChatWidget()" title="Tutup">&times;</button>
            </div>
        </div>

        <div class="chat-widget-body" id="chatWidgetBody">
            <div class="chat-bubble bot-bubble">
                Sampurasun 👋 Ada yang bisa dibantu terkait layanan Pemkab Bandung?
            </div>
        </div>

        <!-- QUICK SUGGESTION CHIPS -->
        <div class="chat-suggestions-container">
            <button type="button" class="chip-btn" onclick="pilihSaran('Syarat membuat ktp')">💳 Syarat KTP-el</button>
            <button type="button" class="chip-btn" onclick="pilihSaran('cara membuat kartu keluarga')">👨‍👩‍👧‍👦 Pembuatan KK</button>
            <button type="button" class="chip-btn" onclick="pilihSaran('jam pelayanan disdukcapil')">⏰ Jam Pelayanan</button>
        </div>

        <div class="chat-widget-footer">
            <input type="text" id="chatInput" placeholder="Tulis pertanyaan..." onkeypress="handleKeyPress(event)" autocomplete="off">
            <button type="button" onclick="sendChatMessage()">Kirim</button>
        </div>
    </div>


    <!-- MODAL FORM "HUBUNGI PETUGAS / PENGADUAN WARGA" -->
    <div id="modalEscalate" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>💬 Hubungi Petugas Pemkab</h3>
                <span class="close-modal" onclick="closeEscalateModal()">&times;</span>
            </div>
            <!-- Form Pengaduan -->
            <form id="formPengaduan" onsubmit="kirimPengaduan(event)">
                <div class="form-group" style="margin-bottom: 10px; text-align: left;">
                    <label style="display: block; font-size: 12px; color: #475569; margin-bottom: 4px;">Nama Lengkap</label>
                    <input type="text" id="namaWarga" placeholder="Masukkan nama Anda" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                </div>
                <div class="form-group" style="margin-bottom: 10px; text-align: left;">
                    <label style="display: block; font-size: 12px; color: #475569; margin-bottom: 4px;">Nomor WhatsApp</label>
                    <input type="tel" id="noHpWarga" placeholder="0812xxxxxxxx" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                </div>
                <div class="form-group" style="margin-bottom: 12px; text-align: left;">
                    <label style="display: block; font-size: 12px; color: #475569; margin-bottom: 4px;">Detail Pertanyaan / Kendala</label>
                    <textarea id="pesanKendala" rows="3" placeholder="Jelaskan masalah atau pertanyaan Anda..." required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; resize: none;"></textarea>
                </div>
                <!-- Field Upload Lampiran (Foto / Video) -->
                <div class="form-group" style="margin-bottom: 16px; text-align: left;">
                    <label style="display: block; font-size: 12px; color: #475569; margin-bottom: 4px;">Lampiran Foto / Video (Opsional)</label>
                    <input type="file" id="lampiranPengaduan" accept="image/*,video/*" style="width: 100%; font-size: 12px; color: #64748b;">
                </div>
                <button type="submit" style="width: 100%; background-color: #16804a; color: white; border: none; padding: 10px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 13px;">
                    Kirim Tiket Pengaduan
                </button>
            </form>
        </div>
    </div>

    <!-- SCRIPT UTAMA JS -->
    <script src="js/script.js?v=3.0"></script>
</body>
</html>