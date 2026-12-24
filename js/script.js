// ==========================================================================
// FUNGSI UTAMA WIDGET & CHATBOT (DISESUAIKAN DENGAN FAB & MODAL)
// ==========================================================================

let fabGreetingDismissed = false;
let fabGreetingTimer = null;

function hideFabGreeting() {
    const greeting = document.getElementById('fabGreeting');
    if (greeting) {
        greeting.classList.remove('is-visible');
    }
}

function dismissFabGreeting(event) {
    if (event) event.stopPropagation();
    fabGreetingDismissed = true;
    if (fabGreetingTimer) {
        clearTimeout(fabGreetingTimer);
        fabGreetingTimer = null;
    }
    hideFabGreeting();
}

// 1. Toggle Menu Floating Speed Dial (FAB)
function toggleFabMenu() {
    const options = document.getElementById('fabOptions');
    const openIcon = document.querySelector('.fab-icon-open');
    const closeIcon = document.querySelector('.fab-icon-close');
    const mainBtn = document.getElementById('fabMain');

    if (!options) return;
    options.classList.toggle('active');

    if (options.classList.contains('active')) {
        hideFabGreeting();
        if (openIcon) openIcon.style.display = 'none';
        if (closeIcon) closeIcon.style.display = 'block';
        if (mainBtn) mainBtn.style.background = '#ef4444';
    } else {
        if (openIcon) openIcon.style.display = 'inline-flex';
        if (closeIcon) closeIcon.style.display = 'none';
        if (mainBtn) mainBtn.style.background = '#16804a';
    }
}

// 2. Buka Widget Chat dari FAB Menu
function toggleChatWidgetFromFab() {
    toggleFabMenu();
    toggleChatWidget();
}

// 3. Toggle Buka / Tutup Pop-up Chat Widget
function toggleChatWidget() {
    const chatWidget = document.getElementById('chatWidget');
    if (!chatWidget) return;

    const currentDisplay = window.getComputedStyle(chatWidget).display;

    if (currentDisplay === 'none') {
        hideFabGreeting();
        chatWidget.style.setProperty('display', 'flex', 'important');
        const chatInput = document.getElementById('chatInput') || document.querySelector(".chat-widget-footer input");
        if (chatInput) chatInput.focus();
    } else {
        chatWidget.style.setProperty('display', 'none', 'important');
    }
}

// 4. Reset Riwayat Percakapan Widget
function resetWidgetChat() {
    const chatBox = document.getElementById("chatWidgetBody") || document.getElementById("chatBody") || document.querySelector(".chat-box");
    if (chatBox) {
        chatBox.innerHTML = `
            <div class="chat-bubble bot-bubble is-greeting">
                Sampurasun 👋 Ada yang bisa dibantu terkait layanan Pemkab Bandung?
            </div>
        `;
    }
}

// 5. Kontrol Modal Pengaduan Warga (Escalate)
function openEscalateModal() {
    const fabOptions = document.getElementById('fabOptions');
    if (fabOptions && fabOptions.classList.contains('active')) {
        toggleFabMenu();
    }
    hideFabGreeting();
    const modal = document.getElementById('modalEscalate');
    if (modal) modal.style.display = 'flex';
}

function closeEscalateModal() {
    const modal = document.getElementById('modalEscalate');
    if (modal) modal.style.display = 'none';
}

// 6. Penanganan Form Pengaduan Tiket Warga (Mendukung File Upload & POST Data Form)
async function kirimPengaduan(event) {
    if (event) event.preventDefault();

    const namaElem = document.getElementById('namaWarga');
    const hpElem = document.getElementById('noHpWarga');
    const pesanElem = document.getElementById('pesanKendala');
    const lampiranElem = document.getElementById('lampiranPengaduan');

    const nama = namaElem ? namaElem.value : '';
    const hp = hpElem ? hpElem.value : '';
    const pesan = pesanElem ? pesanElem.value : '';
    const lampiran = (lampiranElem && lampiranElem.files) ? lampiranElem.files[0] : null;

    // Menggunakan FormData agar sesuai dengan $_POST dan $_FILES di PHP
    const formData = new FormData();
    formData.append('nama_warga', nama);
    formData.append('no_hp', hp);
    formData.append('pesan_kendala', pesan);
    if (lampiran) {
        formData.append('lampiran', lampiran);
    }

    try {
        const response = await fetch("submit_ticket.php", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.status === "success" || response.ok) {
            alert("Terima kasih! Tiket pengaduan Anda berhasil dikirim. Petugas akan menghubungi Anda via WhatsApp.");
            const formElem = document.getElementById('formPengaduan');
            if (formElem) formElem.reset();
            closeEscalateModal();
        } else {
            alert("Gagal mengirim tiket pengaduan: " + (data.message || "Terjadi kesalahan server."));
        }
    } catch (err) {
        alert("Terjadi kesalahan jaringan atau koneksi server.");
    }
}

// Ekspor fungsi antarmuka ke Window Scope
window.dismissFabGreeting = dismissFabGreeting;
window.toggleFabMenu = toggleFabMenu;
window.toggleChatWidgetFromFab = toggleChatWidgetFromFab;
window.toggleChatWidget = toggleChatWidget;
window.resetWidgetChat = resetWidgetChat;
window.openEscalateModal = openEscalateModal;
window.closeEscalateModal = closeEscalateModal;
window.kirimPengaduan = kirimPengaduan;


// ==========================================================================
// HELPER KEAMANAN, FORMAT MARKDOWN & SALIN TEKS
// ==========================================================================

function escapeHtml(text) {
    return String(text ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function formatInlineMarkdown(escapedText) {
    // Teks tebal **...** (sudah aman karena input telah di-escape terlebih dahulu)
    return escapedText.replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>");
}

function isTableSeparatorLine(line) {
    const trimmed = line.trim();
    return /^\|?[\s:-]*-{3,}[\s:-]*(\|[\s:-]*-{1,}[\s:-]*)+\|?$/.test(trimmed);
}

function parseTableRow(line) {
    let trimmed = line.trim();
    if (trimmed.startsWith("|")) trimmed = trimmed.slice(1);
    if (trimmed.endsWith("|")) trimmed = trimmed.slice(0, -1);
    return trimmed.split("|").map((cell) => formatInlineMarkdown(cell.trim()));
}

/**
 * Mengubah teks Markdown menjadi HTML aman:
 * 1. Escape seluruh teks terlebih dahulu (anti-XSS).
 * 2. Mendukung paragraf, teks tebal (**...**), daftar bernomor, daftar poin, dan tabel sederhana.
 */
function formatMarkdown(rawText) {
    if (!rawText) return "";

    const safeText = escapeHtml(String(rawText).replace(/\r\n?/g, "\n"));
    const lines = safeText.split("\n");
    const htmlParts = [];

    let i = 0;
    while (i < lines.length) {
        const line = lines[i];
        const trimmed = line.trim();

        // Lewati baris kosong
        if (trimmed === "") {
            i++;
            continue;
        }

        // 1. Deteksi Tabel Markdown sederhana (header | pemisah --- | baris data)
        if (
            trimmed.includes("|") &&
            i + 1 < lines.length &&
            isTableSeparatorLine(lines[i + 1])
        ) {
            const headers = parseTableRow(trimmed);
            i += 2; // Lewati header dan garis pemisah

            const bodyRows = [];
            while (i < lines.length && lines[i].trim().includes("|") && lines[i].trim() !== "") {
                bodyRows.push(parseTableRow(lines[i]));
                i++;
            }

            let tableHtml = '<div class="bot-table-wrap"><table class="bot-table"><thead><tr>';
            headers.forEach((h) => {
                tableHtml += `<th>${h}</th>`;
            });
            tableHtml += "</tr></thead><tbody>";

            bodyRows.forEach((row) => {
                tableHtml += "<tr>";
                for (let col = 0; col < headers.length; col++) {
                    tableHtml += `<td>${row[col] ?? ""}</td>`;
                }
                tableHtml += "</tr>";
            });

            tableHtml += "</tbody></table></div>";
            htmlParts.push(tableHtml);
            continue;
        }

        // 2. Deteksi Daftar Poin (- item atau * item)
        if (/^[-*•]\s+/.test(trimmed)) {
            const items = [];
            while (i < lines.length && /^[-*•]\s+/.test(lines[i].trim())) {
                const content = lines[i].trim().replace(/^[-*•]\s+/, "");
                items.push(`<li>${formatInlineMarkdown(content)}</li>`);
                i++;
            }
            htmlParts.push(`<ul>${items.join("")}</ul>`);
            continue;
        }

        // 3. Deteksi Daftar Bernomor (1. item)
        if (/^\d+[.)]\s+/.test(trimmed)) {
            const items = [];
            while (i < lines.length && /^\d+[.)]\s+/.test(lines[i].trim())) {
                const content = lines[i].trim().replace(/^\d+[.)]\s+/, "");
                items.push(`<li>${formatInlineMarkdown(content)}</li>`);
                i++;
            }
            htmlParts.push(`<ol>${items.join("")}</ol>`);
            continue;
        }

        // 4. Paragraf biasa (gabungkan baris berurutan yang bukan blok khusus)
        const paraLines = [];
        while (i < lines.length) {
            const cur = lines[i].trim();
            if (
                cur === "" ||
                /^[-*•]\s+/.test(cur) ||
                /^\d+[.)]\s+/.test(cur) ||
                (cur.includes("|") && i + 1 < lines.length && isTableSeparatorLine(lines[i + 1]))
            ) {
                break;
            }
            paraLines.push(formatInlineMarkdown(cur));
            i++;
        }

        if (paraLines.length > 0) {
            htmlParts.push(`<p>${paraLines.join("<br>")}</p>`);
        }
    }

    return htmlParts.join("");
}

/**
 * Mengambil teks bersih tanpa tag HTML untuk disalin ke clipboard.
 */
function getCleanTextFromElement(el) {
    if (!el) return "";
    const clone = el.cloneNode(true);
    // Rapikan baris tabel agar mudah dibaca saat ditempel sebagai teks biasa
    clone.querySelectorAll("tr").forEach((tr) => {
        const cells = Array.from(tr.querySelectorAll("th, td")).map((td) => td.textContent.trim());
        tr.textContent = cells.join(" | ") + "\n";
    });
    clone.querySelectorAll("li").forEach((li) => {
        li.textContent = "- " + li.textContent.trim() + "\n";
    });
    clone.querySelectorAll("p").forEach((p) => {
        p.append("\n\n");
    });
    clone.querySelectorAll("br").forEach((br) => {
        br.replaceWith("\n");
    });
    return (clone.textContent || "")
        .replace(/\n{3,}/g, "\n\n")
        .trim();
}

async function copyTextToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return;
    }
    const textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.style.position = "fixed";
    textarea.style.left = "-9999px";
    textarea.style.top = "-9999px";
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();
    document.execCommand("copy");
    document.body.removeChild(textarea);
}

function handleCopyButton(buttonEl, contentEl) {
    if (!buttonEl || !contentEl) return;
    const cleanText = getCleanTextFromElement(contentEl);
    if (!cleanText) return;

    const originalText = buttonEl.getAttribute("data-original-label") || "📋 Salin";
    buttonEl.setAttribute("data-original-label", originalText);

    copyTextToClipboard(cleanText)
        .then(() => {
            if (buttonEl._copyTimer) clearTimeout(buttonEl._copyTimer);
            buttonEl.textContent = "✓ Tersalin";
            buttonEl.classList.add("is-copied");
            buttonEl._copyTimer = setTimeout(() => {
                buttonEl.textContent = originalText;
                buttonEl.classList.remove("is-copied");
            }, 2000);
        })
        .catch(() => {
            alert("Gagal menyalin teks. Silakan salin secara manual.");
        });
}

/**
 * Cek apakah pesan mengandung 16 digit angka (termasuk yang dipisah spasi atau tanda hubung).
 */
function containsSixteenDigitNumber(text) {
    if (!text) return false;
    // Cocokkan urutan tepat 16 digit yang boleh dipisah spasi atau tanda hubung (-)
    const pattern = /(?<!\d)(?:\d[\s-]*){15}\d(?!\d)/;
    return pattern.test(text);
}


// ==========================================================================
// EVENT LISTENER & INTERAKSI CHATBOT + BALON SAPAAN FAB
// ==========================================================================

document.addEventListener("DOMContentLoaded", function () {
    // Munculkan balon sapaan FAB setelah 3 detik (hanya berjalan di halaman yang memiliki #fabGreeting)
    const fabGreeting = document.getElementById("fabGreeting");
    if (fabGreeting) {
        fabGreetingTimer = setTimeout(() => {
            const fabOptions = document.getElementById("fabOptions");
            const chatWidget = document.getElementById("chatWidget");
            const isFabOpen = fabOptions && fabOptions.classList.contains("active");
            const isWidgetOpen = chatWidget && window.getComputedStyle(chatWidget).display !== "none";

            if (!fabGreetingDismissed && !isFabOpen && !isWidgetOpen) {
                fabGreeting.classList.add("is-visible");
            }
        }, 3000);
    }

    const input = document.getElementById("chatInput") || document.querySelector(".chat-input input") || document.querySelector(".chat-widget-footer input");
    const button = document.getElementById("sendBtn") || document.querySelector(".chat-widget-footer button") || document.querySelector(".chat-input button");
    const chatBox = document.getElementById("chatWidgetBody") || document.getElementById("chatBody") || document.querySelector(".chat-box");
    const nikWarning = document.getElementById("nikWarning");

    let isSending = false;

    function showNikWarning(show) {
        if (nikWarning) {
            nikWarning.hidden = !show;
        }
        if (input) {
            input.classList.toggle("input-error", show);
        }
    }

    // Auto-scroll ke posisi paling bawah
    function scrollToBottom() {
        if (!chatBox) return;
        chatBox.scrollTo({
            top: chatBox.scrollHeight,
            behavior: "smooth"
        });
    }

    // Fungsi Pengiriman Feedback (Thumbs Up / Down)
    async function kirimFeedback(btn, type, pertanyaan, jawaban) {
        const parent = btn.parentElement;
        if (!parent) return;
        const buttons = parent.querySelectorAll('.feedback-btn');

        buttons.forEach(b => {
            b.disabled = true;
            b.style.cursor = 'default';
        });

        if (type === 'up') {
            btn.classList.add('active-up');
            btn.textContent = '👍 Membantu (Terima kasih!)';
        } else {
            btn.classList.add('active-down');
            btn.textContent = '👎 Kurang (Terima kasih atas masukan)';
        }

        buttons.forEach(b => {
            if (b !== btn) {
                b.style.display = 'none';
            }
        });

        try {
            await fetch("feedback.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ pertanyaan, jawaban, rating: type })
            });
        } catch (err) {
            console.error("Gagal mengirim feedback", err);
        }
    }

    window.kirimFeedback = kirimFeedback;

    // Render ulang riwayat sesi PHP (jika ada) agar format Markdown & tombol Salin aktif
    if (chatBox) {
        chatBox.querySelectorAll(".bot-bubble[data-bot-raw]").forEach((bubble) => {
            const rawBot = bubble.getAttribute("data-bot-raw") || "";
            const userMsg = bubble.getAttribute("data-user-msg") || "";
            const contentDiv = bubble.querySelector(".bot-content");
            const copyBtn = bubble.querySelector(".js-copy-btn");

            if (contentDiv) {
                contentDiv.innerHTML = formatMarkdown(rawBot);
            }

            if (copyBtn && contentDiv) {
                copyBtn.addEventListener("click", () => handleCopyButton(copyBtn, contentDiv));
            }

            bubble.querySelectorAll(".js-feedback-btn").forEach((fbBtn) => {
                fbBtn.addEventListener("click", () => {
                    const rating = fbBtn.getAttribute("data-rating") || "up";
                    kirimFeedback(fbBtn, rating, userMsg, rawBot);
                });
            });
        });
    }

    // Sembunyikan peringatan saat warga mulai mengedit / menghapus angka
    if (input) {
        input.addEventListener("input", () => {
            if (nikWarning && !nikWarning.hidden && !containsSixteenDigitNumber(input.value)) {
                showNikWarning(false);
            }
        });
    }

    // Fungsi Utama Pengiriman Pesan Chatbot
    async function kirimPesan() {
        if (!input || !chatBox || isSending) return;

        const pesan = input.value.trim();
        if (pesan === "") return;

        // Cek 16 digit angka (NIK/KK) termasuk yang dipisah spasi atau tanda hubung
        if (containsSixteenDigitNumber(pesan)) {
            showNikWarning(true);
            input.focus();
            return;
        }

        showNikWarning(false);
        isSending = true;
        if (button) button.disabled = true;

        // 1. Tampilkan Pesan User
        const userMessage = document.createElement("div");
        userMessage.classList.add("chat-bubble", "user-bubble");
        userMessage.textContent = pesan;
        chatBox.appendChild(userMessage);

        input.value = "";
        scrollToBottom();

        // 2. Tampilkan Typing Indicator
        const loadingMessage = document.createElement("div");
        loadingMessage.classList.add("chat-bubble", "bot-bubble");
        loadingMessage.innerHTML = `
            <div class="typing-indicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
        `;
        chatBox.appendChild(loadingMessage);
        scrollToBottom();

        try {
            // 3. Request ke Backend (chat.php)
            const response = await fetch("chat.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ pesan: pesan })
            });

            const data = await response.json();
            loadingMessage.remove();

            const botMessage = document.createElement("div");
            botMessage.classList.add("chat-bubble", "bot-bubble");

            if (data.status === "success") {
                const balasanTeks = data.jawaban || data.reply || "";

                const contentDiv = document.createElement("div");
                contentDiv.classList.add("bot-content");
                contentDiv.innerHTML = formatMarkdown(balasanTeks);
                botMessage.appendChild(contentDiv);

                // Baris Aksi: Tombol Salin + Tombol Feedback
                const actionsDiv = document.createElement("div");
                actionsDiv.classList.add("bot-actions");

                const copyBtn = document.createElement("button");
                copyBtn.type = "button";
                copyBtn.classList.add("copy-btn");
                copyBtn.textContent = "📋 Salin";
                copyBtn.addEventListener("click", () => handleCopyButton(copyBtn, contentDiv));

                const fbContainer = document.createElement("div");
                fbContainer.classList.add("feedback-container");

                const btnUp = document.createElement("button");
                btnUp.type = "button";
                btnUp.classList.add("feedback-btn");
                btnUp.textContent = "👍 Membantu";
                btnUp.addEventListener("click", () => kirimFeedback(btnUp, "up", pesan, balasanTeks));

                const btnDown = document.createElement("button");
                btnDown.type = "button";
                btnDown.classList.add("feedback-btn");
                btnDown.textContent = "👎 Kurang";
                btnDown.addEventListener("click", () => kirimFeedback(btnDown, "down", pesan, balasanTeks));

                fbContainer.appendChild(btnUp);
                fbContainer.appendChild(btnDown);

                actionsDiv.appendChild(copyBtn);
                actionsDiv.appendChild(fbContainer);
                botMessage.appendChild(actionsDiv);

            } else {
                // Pesan error — tanpa tombol Salin
                botMessage.textContent = "Maaf, terjadi kesalahan: " + (data.message || data.reply || "Tidak diketahui.");
            }

            chatBox.appendChild(botMessage);

        } catch (error) {
            loadingMessage.remove();
            const errorMessage = document.createElement("div");
            errorMessage.classList.add("chat-bubble", "bot-bubble");
            errorMessage.textContent = "Maaf, terjadi kesalahan saat menghubungkan ke server.";
            chatBox.appendChild(errorMessage);
        } finally {
            isSending = false;
            if (button) button.disabled = false;
        }

        scrollToBottom();
    }

    window.sendChatMessage = kirimPesan;

    window.handleKeyPress = function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            kirimPesan();
        }
    };

    if (button) button.addEventListener("click", kirimPesan);
    if (input) {
        input.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                kirimPesan();
            }
        });
    }

    // Quick Suggestions Chips
    window.pilihSaran = function (teks) {
        if (input) {
            input.value = teks;
            kirimPesan();
        }
    };
});