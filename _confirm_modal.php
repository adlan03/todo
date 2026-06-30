<!-- ============================================================
     NEO-BRUTALIST ANIMATED CONFIRMATION MODAL (Global Reusable)
     Di-include otomatis via sidebar.php — muncul di semua halaman
     ============================================================ -->

<!-- Modal Overlay -->
<div id="neo-confirm-overlay" role="dialog" aria-modal="true" aria-labelledby="neo-confirm-title" style="display:none; position:fixed; inset:0; z-index:9999; align-items:center; justify-content:center; padding:20px;">
    <!-- Backdrop blur -->
    <div id="neo-confirm-backdrop" style="position:absolute; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(3px);"></div>

    <!-- Dialog Box -->
    <div id="neo-confirm-box" style="
        position: relative;
        background: #FFF;
        border: 4px solid #000;
        box-shadow: 10px 10px 0px #000;
        max-width: 380px;
        width: 100%;
        padding: 32px 28px 24px;
        z-index: 1;
    ">
        <!-- Top accent strip (color changes per type) -->
        <div id="neo-confirm-strip" style="position:absolute; top:0; left:0; right:0; height:6px; background:#EF4444;"></div>

        <!-- Icon -->
        <div id="neo-confirm-icon" style="font-size:2.8rem; text-align:center; margin-bottom:12px; line-height:1;">⚠️</div>

        <!-- Title -->
        <h3 id="neo-confirm-title" style="
            font-size:1.2rem; font-weight:900; text-transform:uppercase;
            text-align:center; margin:0 0 10px; letter-spacing:-0.3px;
        ">Konfirmasi</h3>

        <!-- Message -->
        <p id="neo-confirm-message" style="
            font-size:0.95rem; font-weight:600; text-align:center;
            color:#334155; margin:0 0 24px; line-height:1.5;
        ">Apakah Anda yakin?</p>

        <!-- Buttons -->
        <div style="display:flex; gap:12px;">
            <button id="neo-confirm-cancel" style="
                flex:1; font-family:'Space Grotesk',sans-serif; font-size:0.9rem;
                font-weight:900; text-transform:uppercase; background:#FFF;
                border:3px solid #000; box-shadow:3px 3px 0px #000;
                padding:12px; cursor:pointer; transition:all 0.1s;
            ">✕ Batal</button>
            <button id="neo-confirm-ok" style="
                flex:1; font-family:'Space Grotesk',sans-serif; font-size:0.9rem;
                font-weight:900; text-transform:uppercase; background:#EF4444;
                color:#FFF; border:3px solid #000; box-shadow:3px 3px 0px #000;
                padding:12px; cursor:pointer; transition:all 0.1s;
            ">✓ Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<style>
    #neo-confirm-cancel:hover  { transform:translate(-2px,-2px); box-shadow:5px 5px 0px #000; }
    #neo-confirm-cancel:active { transform:translate(1px,1px);   box-shadow:1px 1px 0px #000; }
    #neo-confirm-ok:hover      { transform:translate(-2px,-2px); box-shadow:5px 5px 0px #000; }
    #neo-confirm-ok:active     { transform:translate(1px,1px);   box-shadow:1px 1px 0px #000; }
    @media (max-width: 480px) {
        #neo-confirm-box { padding: 28px 18px 18px; }
    }
</style>

<script>
// =====================================================
//  NEO-CONFIRM — Global animated modal (replaces confirm())
//  Usage: neoConfirm({ message, title, icon, type, onOk, okLabel })
//  type: 'danger' | 'warning' | 'logout'
// =====================================================
(function () {
    const GSAP_READY = () => typeof gsap !== 'undefined';

    const overlay   = document.getElementById('neo-confirm-overlay');
    const box       = document.getElementById('neo-confirm-box');
    const strip     = document.getElementById('neo-confirm-strip');
    const iconEl    = document.getElementById('neo-confirm-icon');
    const titleEl   = document.getElementById('neo-confirm-title');
    const msgEl     = document.getElementById('neo-confirm-message');
    const okBtn     = document.getElementById('neo-confirm-ok');
    const cancelBtn = document.getElementById('neo-confirm-cancel');
    const backdrop  = document.getElementById('neo-confirm-backdrop');

    let _onOk = null;

    const TYPE_STYLES = {
        danger:  { strip: '#EF4444', ok: '#EF4444', icon: '🗑️', title: 'Hapus Data?' },
        warning: { strip: '#F59E0B', ok: '#F59E0B', icon: '⚠️', title: 'Konfirmasi'  },
        logout:  { strip: '#3B82F6', ok: '#3B82F6', icon: '🚪', title: 'Keluar Aplikasi?' },
        clean:   { strip: '#8B5CF6', ok: '#8B5CF6', icon: '🧹', title: 'Bersihkan Data?' },
    };

    window.neoConfirm = function({ message = 'Apakah Anda yakin?', title, icon, type = 'danger', onOk, okLabel }) {
        const style = TYPE_STYLES[type] || TYPE_STYLES.danger;

        // Apply styles
        strip.style.background     = style.strip;
        okBtn.style.background     = style.ok;
        iconEl.textContent         = icon  || style.icon;
        titleEl.textContent        = title || style.title;
        msgEl.textContent          = message;
        okBtn.textContent          = (okLabel || '✓ Ya, Lanjutkan');
        _onOk                      = onOk || null;

        // Show overlay
        overlay.style.display = 'flex';

        if (GSAP_READY()) {
            gsap.set(box, { scale: 0.6, opacity: 0, rotation: -6, y: -40 });
            gsap.to(box, {
                scale: 1, opacity: 1, rotation: 0, y: 0,
                duration: 0.45, ease: 'back.out(1.7)'
            });
            gsap.set(backdrop, { opacity: 0 });
            gsap.to(backdrop, { opacity: 1, duration: 0.3 });

            // Icon bounce-in
            gsap.from(iconEl, {
                scale: 0, rotation: -30,
                duration: 0.5, delay: 0.2, ease: 'back.out(2.5)'
            });
        }

        // Focus trap on OK button
        setTimeout(() => okBtn.focus(), 100);
    };

    function closeModal(confirmed) {
        if (GSAP_READY()) {
            gsap.to(box, {
                scale: 0.7, opacity: 0, rotation: confirmed ? 6 : -6, y: -30,
                duration: 0.25, ease: 'power2.in',
                onComplete: () => { overlay.style.display = 'none'; }
            });
            gsap.to(backdrop, { opacity: 0, duration: 0.25 });
        } else {
            overlay.style.display = 'none';
        }

        if (confirmed && typeof _onOk === 'function') {
            // Small delay so closing animation plays first
            setTimeout(_onOk, confirmed ? 280 : 0);
        }
        _onOk = null;
    }

    okBtn.addEventListener('click', () => {
        // Button pop animation
        if (GSAP_READY()) gsap.to(okBtn, { scale: 0.9, duration: 0.08, yoyo: true, repeat: 1 });
        closeModal(true);
    });

    cancelBtn.addEventListener('click', () => {
        if (GSAP_READY()) {
            // Shake the box on cancel
            gsap.to(box, { x: -10, duration: 0.05, yoyo: true, repeat: 5, ease: 'none',
                onComplete: () => gsap.set(box, { x: 0 }) });
        }
        setTimeout(() => closeModal(false), GSAP_READY() ? 280 : 0);
    });

    // Close on backdrop click
    backdrop.addEventListener('click', () => closeModal(false));

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && overlay.style.display === 'flex') closeModal(false);
    });

    // =====================================================
    //  AUTO-WIRE semua trigger setelah DOM siap
    // =====================================================
    document.addEventListener('DOMContentLoaded', function () {

        // 1. LOGOUT link
        const logoutLink = document.querySelector('a[href="auth_logout.php"]');
        if (logoutLink) {
            logoutLink.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.href;
                neoConfirm({
                    type: 'logout',
                    title: 'Keluar Aplikasi?',
                    message: 'Sesi Anda akan berakhir dan Anda akan diarahkan ke halaman login.',
                    okLabel: '🚪 Ya, Keluar',
                    onOk: () => { window.location.href = href; }
                });
            });
        }

        // 2. Hapus habit (onclick confirm inline)
        document.querySelectorAll('a[href*="crud_habit.php?action=delete"]').forEach(link => {
            link.removeAttribute('onclick');
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.href;
                neoConfirm({
                    type: 'danger',
                    message: 'Habit dan semua log-nya akan dihapus permanen.',
                    onOk: () => { window.location.href = href; }
                });
            });
        });

        // 3. Bersihkan semua tugas (profil.php)
        document.querySelectorAll('a[href="crud_bersihkan.php"]').forEach(link => {
            link.removeAttribute('onclick');
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.href;
                neoConfirm({
                    type: 'clean',
                    title: 'Bersihkan Semua Tugas?',
                    message: 'Semua tugas akan dihapus permanen dan tidak bisa dikembalikan!',
                    okLabel: '🧹 Ya, Bersihkan',
                    onOk: () => { window.location.href = href; }
                });
            });
        });

    });
})();
</script>
