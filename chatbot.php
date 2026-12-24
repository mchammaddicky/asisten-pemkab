<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asisten Virtual Pemkab Bandung</title>

    <!-- Memanggil CSS utama dan stylesheet khusus chatbot -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/chatbot.css?v=2">
</head>

<body>

    <div class="chat-container">

        <!-- HEADER CHATBOT -->
        <div class="chat-header">
            <div>
                <h2>Asisten Virtual Pemkab Bandung</h2>
                <p>Media Informasi Layanan Publik</p>
            </div>
            <a href="index.php" class="close-btn" title="Kembali">&times;</a>
        </div>

        <!-- BODY CHATBOT (Tempat Pesan Ditampilkan) -->
        <div class="chat-box" id="chatBody">

            <!-- Pesan Default Awal Bot (Sapaan — tanpa tombol Salin) -->
            <div class="chat-bubble bot-bubble is-greeting">
                Halo! 👋<br>
                Saya Asisten Virtual Pemkab Bandung.<br>
                Ada yang bisa saya bantu mengenai layanan publik?
            </div>

            <!-- Jika Menggunakan Session PHP Untuk Riwayat Chat -->
            <?php if (isset($_SESSION['chat_history']) && !empty($_SESSION['chat_history'])): ?>
                <?php foreach ($_SESSION['chat_history'] as $chat): ?>
                    <?php
                        $userText = (string)($chat['user'] ?? '');
                        $botText  = (string)($chat['bot'] ?? '');
                    ?>

                    <!-- Pesan Pengguna (Rata Kanan Hijau) -->
                    <div class="chat-bubble user-bubble">
                        <?= htmlspecialchars($userText, ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                    <!-- Pesan Bot (Rata Kiri Putih/Abu) -->
                    <div class="chat-bubble bot-bubble" data-user-msg="<?= htmlspecialchars($userText, ENT_QUOTES, 'UTF-8'); ?>" data-bot-raw="<?= htmlspecialchars($botText, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="bot-content js-format-markdown"><?= nl2br(htmlspecialchars($botText, ENT_QUOTES, 'UTF-8')); ?></div>

                        <!-- Baris Aksi: Salin & Feedback -->
                        <div class="bot-actions">
                            <button type="button" class="copy-btn js-copy-btn">📋 Salin</button>
                            <div class="feedback-container">
                                <button type="button" class="feedback-btn js-feedback-btn" data-rating="up">👍 Membantu</button>
                                <button type="button" class="feedback-btn js-feedback-btn" data-rating="down">👎 Kurang</button>
                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>
            <?php endif; ?>

        </div>

        <!-- QUICK SUGGESTIONS -->
        <div class="chat-suggestions-container">
            <button type="button" class="chip-btn" onclick="pilihSaran('Syarat membuat ktp')">💳 Syarat KTP-el</button>
            <button type="button" class="chip-btn" onclick="pilihSaran('cara membuat kartu keluarga')">👨‍👩‍👧‍👦 Pembuatan KK</button>
            <button type="button" class="chip-btn" onclick="pilihSaran('jam pelayanan disdukcapil')">⏰ Jam Pelayanan</button>
        </div>

        <!-- FOOTER INPUT -->
        <div class="chat-input-area">
            <p class="chat-privacy-notice">
                Jawaban dibuat oleh AI dan bisa keliru. Pastikan kembali ke dinas terkait. Jangan mengetik NIK, nomor KK, atau data pribadi lainnya.
            </p>

            <div id="nikWarning" class="nik-warning" role="alert" hidden>
                ⚠️ Pesan tidak dikirim karena terdeteksi 16 digit angka (seperti NIK/KK). Mohon hapus angka tersebut demi keamanan data pribadi Anda.
            </div>

            <div class="chat-input">
                <input type="text" id="chatInput" placeholder="Tulis pertanyaan Anda..." autocomplete="off">
                <button type="button" id="sendBtn">Kirim</button>
            </div>
        </div>

    </div>

    <!-- SCRIPT JAVASCRIPT -->
    <script src="js/script.js?v=2"></script>
</body>
</html>