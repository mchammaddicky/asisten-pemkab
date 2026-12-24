// ==========================================================================
// HELPER KEAMANAN (XSS, CSRF, SESSION 401)
// ==========================================================================

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function handleUnauthorized(response) {
    if (response.status === 401) {
        window.location.href = 'login.php?timeout=1';
        return true;
    }
    return false;
}

function getStatusBadgeHtml(status) {
    if (status === 'Proses') {
        return '<span class="badge badge-proses">Proses</span>';
    }
    if (status === 'Selesai') {
        return '<span class="badge badge-selesai">Selesai</span>';
    }
    return '<span class="badge badge-pending">Pending</span>';
}

// ==========================================================================
// SISTEM NOTIFIKASI TOAST (TANPA LIBRARY LUAR, AMAN XSS & PERSISTEN RELOAD)
// ==========================================================================

const TOAST_STORAGE_KEY = 'admin_pending_toast';

function getOrCreateToastContainer() {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'false');
        document.body.appendChild(container);
    }
    return container;
}

function createToastIcon(type) {
    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', '20');
    svg.setAttribute('height', '20');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2.2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');

    if (type === 'error') {
        const circle = document.createElementNS(svgNS, 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '10');
        const line1 = document.createElementNS(svgNS, 'line');
        line1.setAttribute('x1', '15');
        line1.setAttribute('y1', '9');
        line1.setAttribute('x2', '9');
        line1.setAttribute('y2', '15');
        const line2 = document.createElementNS(svgNS, 'line');
        line2.setAttribute('x1', '9');
        line2.setAttribute('y1', '9');
        line2.setAttribute('x2', '15');
        line2.setAttribute('y2', '15');
        svg.appendChild(circle);
        svg.appendChild(line1);
        svg.appendChild(line2);
    } else if (type === 'warning') {
        const path = document.createElementNS(svgNS, 'path');
        path.setAttribute('d', 'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z');
        const line1 = document.createElementNS(svgNS, 'line');
        line1.setAttribute('x1', '12');
        line1.setAttribute('y1', '9');
        line1.setAttribute('x2', '12');
        line1.setAttribute('y2', '13');
        const line2 = document.createElementNS(svgNS, 'line');
        line2.setAttribute('x1', '12');
        line2.setAttribute('y1', '17');
        line2.setAttribute('x2', '12.01');
        line2.setAttribute('y2', '17');
        svg.appendChild(path);
        svg.appendChild(line1);
        svg.appendChild(line2);
    } else {
        const circle = document.createElementNS(svgNS, 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '10');
        const poly = document.createElementNS(svgNS, 'polyline');
        poly.setAttribute('points', '9 12 11 14 15 10');
        svg.appendChild(circle);
        svg.appendChild(poly);
    }

    return svg;
}

function removeToast(toastEl) {
    if (!toastEl || toastEl.classList.contains('is-closing')) return;
    if (toastEl._dismissTimer) {
        clearTimeout(toastEl._dismissTimer);
        toastEl._dismissTimer = null;
    }
    toastEl.classList.remove('is-visible');
    toastEl.classList.add('is-closing');
    setTimeout(() => {
        if (toastEl.parentNode) {
            toastEl.parentNode.removeChild(toastEl);
        }
    }, 280);
}

/**
 * Tampilkan notifikasi toast.
 * @param {string} message - Isi pesan (dimasukkan via textContent).
 * @param {'success'|'error'|'warning'} type - Jenis notifikasi.
 */
function showToast(message, type = 'success') {
    const allowedTypes = ['success', 'error', 'warning'];
    const safeType = allowedTypes.includes(type) ? type : 'success';
    const duration = safeType === 'error' ? 6000 : 4000;

    const container = getOrCreateToastContainer();

    const toast = document.createElement('div');
    toast.className = `toast toast-${safeType}`;
    toast.setAttribute('role', safeType === 'success' ? 'status' : 'alert');
    toast.setAttribute('aria-live', safeType === 'error' ? 'assertive' : 'polite');

    const iconWrap = document.createElement('div');
    iconWrap.className = 'toast-icon';
    iconWrap.appendChild(createToastIcon(safeType));

    const msgEl = document.createElement('div');
    msgEl.className = 'toast-message';
    msgEl.textContent = String(message ?? '');

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', () => removeToast(toast));

    toast.appendChild(iconWrap);
    toast.appendChild(msgEl);
    toast.appendChild(closeBtn);
    container.appendChild(toast);

    // Trigger animasi geser masuk
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            toast.classList.add('is-visible');
        });
    });

    toast._dismissTimer = setTimeout(() => {
        removeToast(toast);
    }, duration);
}

function savePendingToast(message, type = 'success') {
    try {
        sessionStorage.setItem(TOAST_STORAGE_KEY, JSON.stringify({
            message: String(message ?? ''),
            type
        }));
    } catch (err) {
        // Abaikan jika sessionStorage tidak tersedia
    }
}

function consumePendingToast() {
    try {
        const raw = sessionStorage.getItem(TOAST_STORAGE_KEY);
        if (!raw) return;
        sessionStorage.removeItem(TOAST_STORAGE_KEY);
        const data = JSON.parse(raw);
        if (data && data.message) {
            showToast(data.message, data.type || 'success');
        }
    } catch (err) {
        // Abaikan jika data rusak atau sessionStorage diblokir
    }
}

// ==========================================================================
// PENYIMPANAN STATUS BUKA/TUTUP PANEL (PERSISTEN SAAT RELOAD)
// ==========================================================================

const PANEL_STORAGE_KEYS = {
    laporan: 'admin_panel_laporan_state',
    log: 'admin_panel_log_state'
};

function savePanelState(panelKey, state) {
    try {
        const storageKey = PANEL_STORAGE_KEYS[panelKey];
        if (storageKey) {
            sessionStorage.setItem(storageKey, state);
        }
    } catch (err) {
        // Abaikan jika sessionStorage tidak tersedia
    }
}

function getPanelState(panelKey) {
    try {
        const storageKey = PANEL_STORAGE_KEYS[panelKey];
        return storageKey ? sessionStorage.getItem(storageKey) : null;
    } catch (err) {
        return null;
    }
}

function updateUrlHash(hashValue) {
    if (typeof history !== 'undefined' && typeof history.replaceState === 'function') {
        const cleanHash = hashValue ? '#' + hashValue.replace(/^#/, '') : '';
        history.replaceState(null, '', window.location.pathname + window.location.search + cleanHash);
    }
}

// ==========================================================================
// FUNGSI NAVIGASI DASHBOARD, MENU AKTIF & SIDEBAR MOBILE
// ==========================================================================

let isProgrammaticScroll = false;
let scrollResetTimer = null;

function setActiveNav(activeId) {
    const navIds = ['nav-dashboard', 'nav-laporan', 'nav-log'];
    navIds.forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.classList.toggle('active', id === activeId);
        }
    });
}

function markProgrammaticScroll() {
    isProgrammaticScroll = true;
    if (scrollResetTimer) clearTimeout(scrollResetTimer);
    scrollResetTimer = setTimeout(() => {
        isProgrammaticScroll = false;
    }, 650);
}

function toggleSidebar(forceState) {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar || !overlay) return;

    const shouldOpen = typeof forceState === 'boolean'
        ? forceState
        : !sidebar.classList.contains('open');

    sidebar.classList.toggle('open', shouldOpen);
    overlay.classList.toggle('active', shouldOpen);
}

function scrollToDashboard(event) {
    if (event) event.preventDefault();
    toggleSidebar(false);
    setActiveNav('nav-dashboard');
    markProgrammaticScroll();
    updateUrlHash('');

    const mainContent = document.getElementById('mainContent');
    if (mainContent && window.innerWidth > 768) {
        mainContent.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function scrollToLog(event) {
    if (event) event.preventDefault();
    toggleSidebar(false);
    setActiveNav('nav-log');
    markProgrammaticScroll();
    savePanelState('log', 'open');
    updateUrlHash('log-pertanyaan');

    const logSection = document.getElementById('log-pertanyaan');
    if (logSection) {
        logSection.style.display = 'block';
        logSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function closeLog() {
    const logSection = document.getElementById('log-pertanyaan');
    if (logSection) {
        logSection.style.display = 'none';
    }
    savePanelState('log', 'closed');
    if (window.location.hash === '#log-pertanyaan') {
        updateUrlHash('');
    }
    const navLog = document.getElementById('nav-log');
    if (navLog && navLog.classList.contains('active')) {
        setActiveNav('nav-dashboard');
    }
}

function scrollToLaporan(event) {
    if (event) event.preventDefault();
    toggleSidebar(false);
    setActiveNav('nav-laporan');
    markProgrammaticScroll();
    savePanelState('laporan', 'open');
    updateUrlHash('panel-laporan');

    const laporanSection = document.getElementById('panel-laporan');
    if (laporanSection) {
        laporanSection.style.display = 'block';
        laporanSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function closeLaporan() {
    const laporanSection = document.getElementById('panel-laporan');
    if (laporanSection) {
        laporanSection.style.display = 'none';
    }
    savePanelState('laporan', 'closed');
    if (window.location.hash === '#panel-laporan') {
        updateUrlHash('');
    }
    const navLaporan = document.getElementById('nav-laporan');
    if (navLaporan && navLaporan.classList.contains('active')) {
        setActiveNav('nav-dashboard');
    }
}

// ==========================================================================
// RINGKASAN JAWABAN CHATBOT ("LIHAT SELENGKAPNYA" / "SEMBUNYIKAN")
// ==========================================================================

function toggleJawaban(id, buttonEl) {
    const safeId = parseInt(id, 10);
    if (isNaN(safeId) || safeId <= 0) return;

    const textEl = document.getElementById(`jawaban_${safeId}`);
    if (!textEl || !buttonEl) return;

    const isCollapsed = textEl.classList.toggle('is-collapsed');
    const expanded = !isCollapsed;

    buttonEl.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    const labelEl = buttonEl.querySelector('.read-more-label');
    if (labelEl) {
        labelEl.textContent = expanded ? 'Sembunyikan' : 'Lihat selengkapnya';
    }
}

// ==========================================================================
// FUNGSI LAPORAN (DETAIL, RIWAYAT TINDAK LANJUT, UBAH STATUS & HAPUS)
// ==========================================================================

function buildRiwayatHtml(riwayatList) {
    if (!Array.isArray(riwayatList) || riwayatList.length === 0) {
        return '<p class="riwayat-empty">Belum ada catatan atau riwayat tindak lanjut untuk laporan ini.</p>';
    }

    const items = riwayatList.map((item) => {
        const safeTime = escapeHtml(item.created_at);
        const safeAdmin = escapeHtml(item.nama_admin || 'Admin');
        const safeNote = escapeHtml(item.catatan || '').trim();
        const badgeHtml = getStatusBadgeHtml(item.status);

        const noteHtml = safeNote !== ''
            ? `<p class="riwayat-note">${safeNote}</p>`
            : '<p class="riwayat-note is-empty">Perubahan status tanpa catatan tambahan.</p>';

        return `
            <li class="riwayat-item">
                <div class="riwayat-meta">
                    <div class="riwayat-meta-left">
                        ${badgeHtml}
                        <span class="riwayat-admin">${safeAdmin}</span>
                    </div>
                    <span class="riwayat-time">${safeTime} WIB</span>
                </div>
                ${noteHtml}
            </li>
        `;
    }).join('');

    return `<ul class="riwayat-list">${items}</ul>`;
}

async function detailLaporan(id) {
    const modal = document.getElementById('modalDetailLaporan');
    const isiModal = document.getElementById('isiModalDetail');
    const safeId = parseInt(id, 10);

    if (isNaN(safeId) || safeId <= 0) return;

    if (modal) modal.classList.add('active');
    if (isiModal) isiModal.innerHTML = '<p class="text-center text-muted">Memuat data laporan...</p>';

    try {
        const response = await fetch(`get_laporan_detail.php?id=${encodeURIComponent(safeId)}`, {
            credentials: 'same-origin'
        });

        if (handleUnauthorized(response)) return;

        const result = await response.json();

        if (result.status === 'success' && result.data) {
            const data = result.data;
            const dataId = parseInt(data.id, 10) || safeId;
            const cleanDigits = String(data.no_hp || '').replace(/[^0-9]/g, '');
            const linkWa = `https://wa.me/${cleanDigits}?text=Halo%20${encodeURIComponent(data.nama_warga || '')},%20terkait%20laporan%20Anda:`;

            const safeCreatedAt = escapeHtml(data.created_at);
            const safeNamaWarga = escapeHtml(data.nama_warga);
            const safeNoHp = escapeHtml(data.no_hp);
            const safePesan = escapeHtml(data.pesan_kendala);

            let htmlLampiran = '<span class="text-muted">Tidak ada lampiran</span>';
            if (data.lampiran) {
                const safeLampiranUrl = `view_lampiran.php?file=${encodeURIComponent(data.lampiran)}`;
                htmlLampiran = `<a href="${escapeHtml(safeLampiranUrl)}" target="_blank" rel="noopener noreferrer" class="link-file">Lihat / Unduh Lampiran</a>`;
            }

            const currentStatus = data.status || 'Pending';
            const badgeHtml = getStatusBadgeHtml(currentStatus);
            const riwayatHtml = buildRiwayatHtml(data.riwayat);

            isiModal.innerHTML = `
                <table class="table-detail">
                    <tr>
                        <td>ID Laporan</td>
                        <td><strong>#${dataId}</strong></td>
                    </tr>
                    <tr>
                        <td>Waktu Kirim</td>
                        <td>${safeCreatedAt} WIB</td>
                    </tr>
                    <tr>
                        <td>Nama Warga</td>
                        <td><strong>${safeNamaWarga}</strong></td>
                    </tr>
                    <tr>
                        <td>No. WhatsApp</td>
                        <td><a href="${escapeHtml(linkWa)}" target="_blank" rel="noopener noreferrer" class="link-wa">${safeNoHp}</a></td>
                    </tr>
                    <tr>
                        <td>Status Saat Ini</td>
                        <td>${badgeHtml}</td>
                    </tr>
                    <tr>
                        <td>Lampiran File</td>
                        <td>${htmlLampiran}</td>
                    </tr>
                </table>

                <div class="detail-box">
                    <strong>Deskripsi Kendala</strong>
                    <p>${safePesan}</p>
                </div>

                <div class="followup-form-box">
                    <strong class="followup-title">Tindak Lanjut Laporan</strong>
                    <div class="followup-row">
                        <label for="selectStatus_${dataId}">Status</label>
                        <select id="selectStatus_${dataId}" class="select-status" data-current-status="${escapeHtml(currentStatus)}">
                            <option value="Pending" ${currentStatus === 'Pending' ? 'selected' : ''}>Pending</option>
                            <option value="Proses" ${currentStatus === 'Proses' ? 'selected' : ''}>Proses</option>
                            <option value="Selesai" ${currentStatus === 'Selesai' ? 'selected' : ''}>Selesai</option>
                        </select>
                    </div>
                    <div class="followup-row">
                        <label for="catatanTindakLanjut_${dataId}">Catatan Tindak Lanjut</label>
                        <textarea
                            id="catatanTindakLanjut_${dataId}"
                            class="followup-textarea"
                            rows="3"
                            maxlength="1000"
                            placeholder="Tulis perkembangan, hasil koordinasi, atau keterangan tambahan..."
                        ></textarea>
                    </div>
                    <div class="followup-actions">
                        <button type="button" class="btn-action-sm" id="btnSimpanTindakLanjut_${dataId}" onclick="simpanStatusSelect(${dataId})">Simpan Tindak Lanjut</button>
                    </div>
                </div>

                <div class="riwayat-section">
                    <strong class="riwayat-title">Riwayat Tindak Lanjut</strong>
                    ${riwayatHtml}
                </div>
            `;

            const modalFooter = document.querySelector('#modalDetailLaporan .modal-footer');
            if (modalFooter) {
                modalFooter.innerHTML = '<button type="button" onclick="tutupModalDetail()" class="btn-secondary">Tutup</button>';
            }
        } else {
            isiModal.innerHTML = `<p class="text-error text-center">${escapeHtml(result.message || 'Gagal memuat data.')}</p>`;
            showToast(result.message || 'Gagal memuat detail laporan.', 'error');
        }
    } catch (err) {
        isiModal.innerHTML = '<p class="text-error text-center">Gagal mengambil data dari server.</p>';
        showToast('Gagal mengambil data laporan dari server.', 'error');
    }
}

async function simpanStatusSelect(id) {
    const safeId = parseInt(id, 10);
    const selectElem = document.getElementById(`selectStatus_${safeId}`);
    const catatanElem = document.getElementById(`catatanTindakLanjut_${safeId}`);
    const btnSimpan = document.getElementById(`btnSimpanTindakLanjut_${safeId}`);
    if (!selectElem) return;

    const statusBaru = selectElem.value;
    const statusLama = selectElem.getAttribute('data-current-status') || '';
    const catatan = catatanElem ? catatanElem.value.trim() : '';

    if (statusBaru === statusLama && catatan === '') {
        showToast('Silakan ubah status atau isi catatan tindak lanjut terlebih dahulu.', 'warning');
        if (catatanElem) catatanElem.focus();
        return;
    }

    const pesanKonfirmasi = statusBaru !== statusLama
        ? `Simpan perubahan status laporan #${safeId} menjadi "${statusBaru}"${catatan !== '' ? ' beserta catatan?' : '?'}`
        : `Simpan catatan tindak lanjut untuk laporan #${safeId}?`;

    if (!confirm(pesanKonfirmasi)) {
        return;
    }

    if (btnSimpan) {
        btnSimpan.disabled = true;
        btnSimpan.textContent = 'Menyimpan...';
    }

    try {
        const formData = new FormData();
        formData.append('id', safeId);
        formData.append('status', statusBaru);
        formData.append('catatan', catatan);
        formData.append('csrf_token', getCsrfToken());

        const response = await fetch('update_status_laporan.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        if (handleUnauthorized(response)) return;

        const result = await response.json();

        if (result.status === 'success') {
            savePanelState('laporan', 'open');
            const successMsg = result.message || 'Tindak lanjut laporan berhasil disimpan!';
            if (result.status_berubah) {
                savePendingToast(successMsg, 'success');
                location.reload();
            } else {
                showToast(successMsg, 'success');
                detailLaporan(safeId);
            }
        } else {
            showToast('Gagal menyimpan: ' + (result.message || 'Terjadi kesalahan.'), 'error');
        }
    } catch (err) {
        showToast('Terjadi kesalahan koneksi ke server.', 'error');
    } finally {
        if (btnSimpan) {
            btnSimpan.disabled = false;
            btnSimpan.textContent = 'Simpan Tindak Lanjut';
        }
    }
}

function tutupModalDetail() {
    const modal = document.getElementById('modalDetailLaporan');
    if (modal) modal.classList.remove('active');
}

async function hapusLaporan(id) {
    const safeId = parseInt(id, 10);
    if (isNaN(safeId) || safeId <= 0) return;

    if (!confirm(`Apakah Anda yakin ingin menghapus laporan #${safeId} beserta semua riwayat tindak lanjutnya?`)) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('id', safeId);
        formData.append('csrf_token', getCsrfToken());

        const response = await fetch('hapus_laporan.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        if (handleUnauthorized(response)) return;

        const result = await response.json();

        if (result.status === 'success') {
            savePanelState('laporan', 'open');
            savePendingToast(result.message || 'Laporan berhasil dihapus!', 'success');
            location.reload();
        } else {
            showToast('Gagal menghapus laporan: ' + (result.message || 'Terjadi kesalahan.'), 'error');
        }
    } catch (err) {
        showToast('Terjadi kesalahan koneksi ke server.', 'error');
    }
}

// ==========================================================================
// INISIALISASI PANEL, FILTER, JAM WIB, SCROLL SPY, MODAL & TOAST
// ==========================================================================

function restorePanelStates() {
    const laporanSection = document.getElementById('panel-laporan');
    const logSection = document.getElementById('log-pertanyaan');
    const hash = window.location.hash;

    if (hash === '#panel-laporan') {
        savePanelState('laporan', 'open');
    } else if (hash === '#log-pertanyaan') {
        savePanelState('log', 'open');
    }

    if (laporanSection) {
        const savedLaporan = getPanelState('laporan');
        if (savedLaporan === 'closed' && hash !== '#panel-laporan') {
            laporanSection.style.display = 'none';
        } else {
            laporanSection.style.display = 'block';
        }
    }

    if (logSection) {
        const savedLog = getPanelState('log');
        if (savedLog === 'closed' && hash !== '#log-pertanyaan') {
            logSection.style.display = 'none';
        } else {
            logSection.style.display = 'block';
        }
    }

    if (hash === '#panel-laporan' && laporanSection) {
        setActiveNav('nav-laporan');
        markProgrammaticScroll();
        setTimeout(() => {
            laporanSection.scrollIntoView({ behavior: 'auto', block: 'start' });
        }, 30);
    } else if (hash === '#log-pertanyaan' && logSection) {
        setActiveNav('nav-log');
        markProgrammaticScroll();
        setTimeout(() => {
            logSection.scrollIntoView({ behavior: 'auto', block: 'start' });
        }, 30);
    }
}

function setupFilterPersistence() {
    const filterForms = document.querySelectorAll('.filter-toolbar[data-panel-key]');
    filterForms.forEach((form) => {
        form.addEventListener('submit', () => {
            const key = form.getAttribute('data-panel-key');
            if (key) {
                savePanelState(key, 'open');
            }
        });
    });

    const panelLinks = document.querySelectorAll('[data-panel-hash]');
    panelLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const targetHash = link.getAttribute('data-panel-hash');
            if (targetHash === 'panel-laporan') {
                savePanelState('laporan', 'open');
            } else if (targetHash === 'log-pertanyaan') {
                savePanelState('log', 'open');
            }
        });
    });
}

function startLiveClock() {
    const clockEl = document.getElementById('liveClock');
    if (!clockEl) return;

    const updateClock = () => {
        try {
            const now = new Date();
            const formatted = now.toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            }).replace(/\./g, ':');
            clockEl.textContent = `${formatted} WIB`;
        } catch (err) {
            // Biarkan nilai waktu dari PHP jika browser tidak mendukung opsi timezone
        }
    };

    updateClock();
    setInterval(updateClock, 1000);
}

function setupScrollSpy() {
    const mainContent = document.getElementById('mainContent');
    const laporanSection = document.getElementById('panel-laporan');
    const logSection = document.getElementById('log-pertanyaan');

    const handleScroll = () => {
        if (isProgrammaticScroll) return;

        const isDesktop = window.innerWidth > 768 && mainContent;
        const containerTop = isDesktop ? mainContent.getBoundingClientRect().top : 0;
        const triggerOffset = containerTop + 150;

        if (logSection && logSection.style.display !== 'none') {
            const rect = logSection.getBoundingClientRect();
            if (rect.top <= triggerOffset && rect.bottom > triggerOffset) {
                setActiveNav('nav-log');
                return;
            }
        }

        if (laporanSection && laporanSection.style.display !== 'none') {
            const rect = laporanSection.getBoundingClientRect();
            if (rect.top <= triggerOffset && rect.bottom > triggerOffset) {
                setActiveNav('nav-laporan');
                return;
            }
        }

        setActiveNav('nav-dashboard');
    };

    if (mainContent) {
        mainContent.addEventListener('scroll', handleScroll, { passive: true });
    }
    window.addEventListener('scroll', handleScroll, { passive: true });
}

function setupModalEvents() {
    const modal = document.getElementById('modalDetailLaporan');
    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                tutupModalDetail();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            tutupModalDetail();
            toggleSidebar(false);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    restorePanelStates();
    setupFilterPersistence();
    startLiveClock();
    setupScrollSpy();
    setupModalEvents();
    consumePendingToast();
});

// ==========================================================================
// EXPOSE FUNGSI KE GLOBAL WINDOW SCOPE (UNTUK ONCLICK EVENT HTML)
// ==========================================================================
window.showToast = showToast;
window.toggleSidebar = toggleSidebar;
window.scrollToDashboard = scrollToDashboard;
window.scrollToLog = scrollToLog;
window.closeLog = closeLog;
window.scrollToLaporan = scrollToLaporan;
window.closeLaporan = closeLaporan;
window.toggleJawaban = toggleJawaban;
window.detailLaporan = detailLaporan;
window.simpanStatusSelect = simpanStatusSelect;
window.tutupModalDetail = tutupModalDetail;
window.hapusLaporan = hapusLaporan;