<?php
// auth_register.php
session_start();

// Jika sudah login, redirect ke index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['error']); // Hapus error dari session setelah dibaca

$reg_nama = $_SESSION['reg_nama'] ?? '';
unset($_SESSION['reg_nama']); // Hapus input nama lama

$reg_username = $_SESSION['reg_username'] ?? '';
unset($_SESSION['reg_username']); // Hapus input username lama setelah dibaca
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Register | To-Do List</title>
    <link rel="stylesheet" href="style.css">
    <!-- Load Google Fonts Space Grotesk -->
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700;900&display=swap" rel="stylesheet">
    <!-- Load GSAP Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        body {
            background-color: #F8FAFC;
            background-image: 
                radial-gradient(#000 15%, transparent 16%),
                radial-gradient(#000 15%, transparent 16%);
            background-size: 30px 30px;
            background-position: 0 0, 15px 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            overflow: auto;
            position: relative;
        }

        /* Floating background shapes */
        .floating-shape {
            position: absolute;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #000;
            z-index: 0;
            pointer-events: none;
            opacity: 0.85;
        }
        .shape-circle {
            border-radius: 50%;
            background: #FDA4AF; /* pink */
            width: 70px;
            height: 70px;
            top: 12%;
            left: 10%;
        }
        .shape-square {
            background: #86EFAC; /* green */
            width: 55px;
            height: 55px;
            bottom: 10%;
            left: 8%;
            transform: rotate(15deg);
        }
        .shape-triangle {
            width: 0;
            height: 0;
            border-left: 35px solid transparent;
            border-right: 35px solid transparent;
            border-bottom: 60px solid #93C5FD; /* blue */
            box-shadow: none;
            top: 18%;
            right: 10%;
            filter: drop-shadow(4px 4px 0px #000);
        }
        .shape-rectangle {
            background: #FDBA74; /* orange */
            width: 90px;
            height: 45px;
            bottom: 12%;
            right: 12%;
            transform: rotate(-25deg);
        }

        .auth-card {
            background: #FFF;
            border: 4px solid #000;
            box-shadow: 10px 10px 0px #000;
            width: 100%;
            max-width: 480px;
            padding: 40px 30px;
            position: relative;
            transform: rotate(1deg);
            z-index: 5;
            margin-top: 30px;
        }

        .auth-card::before {
            content: "";
            position: absolute;
            top: -12px;
            left: -12px;
            width: 100%;
            height: 100%;
            border: 4px solid #000;
            background: #A78BFA; /* Lavender/purple */
            z-index: -1;
            box-shadow: 10px 10px 0px rgba(0,0,0,0.15);
        }

        /* Welcome Badge above Card */
        .welcome-badge {
            background: #000;
            color: #A78BFA;
            font-size: 0.8rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 16px;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #86EFAC;
            position: absolute;
            top: -26px;
            left: 20px;
            z-index: 10;
            transform: rotate(3deg);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 4px dashed #000;
            padding-bottom: 20px;
        }

        .auth-header h1 {
            font-size: 2.2rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: -1px;
            margin: 0 0 10px 0;
            background: #A78BFA;
            display: inline-block;
            padding: 4px 12px;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #000;
        }

        .auth-header p {
            font-size: 0.95rem;
            font-weight: 700;
            margin: 5px 0 0 0;
            opacity: 0.9;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
            font-weight: 900;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            border: 3px solid #000;
            border-radius: 0;
            box-shadow: 3px 3px 0px #000;
            outline: none;
            transition: all 0.15s ease;
            background-color: #FFF;
        }

        .form-group input:focus {
            background-color: #FFFDE7;
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0px #000;
        }

        /* Password Strength Bar Neo-Brutalis */
        .strength-indicator-container {
            margin-top: 8px;
            margin-bottom: 12px;
        }

        .strength-bar-bg {
            background: #E2E8F0;
            border: 2px solid #000;
            height: 10px;
            position: relative;
            overflow: hidden;
            box-shadow: 2px 2px 0px #000;
        }

        .strength-bar-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background-color 0.3s ease;
        }

        .strength-label {
            font-size: 0.75rem;
            font-weight: 900;
            text-transform: uppercase;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
        }

        /* Color States */
        .strength-bar-fill.weak {
            background-color: #EF4444; /* Red */
            width: 33.3%;
        }

        .strength-bar-fill.medium {
            background-color: #FBBF24; /* Yellow */
            width: 66.6%;
        }

        .strength-bar-fill.strong {
            background-color: #22C55E; /* Green */
            width: 100%;
        }

        .btn-auth-submit {
            background: #A78BFA;
            color: #000;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.1rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            width: 100%;
            padding: 14px;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #000;
            cursor: pointer;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
        }

        .btn-auth-submit:hover {
            background: #8B5CF6;
            color: #FFF;
            transform: translate(-2px, -2px);
            box-shadow: 6px 6px 0px #000;
        }

        .btn-auth-submit:active {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0px #000;
        }

        .auth-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.95rem;
            font-weight: 700;
            border-top: 3px dashed #000;
            padding-top: 15px;
        }

        .auth-footer a {
            color: #2563EB;
            text-decoration: underline;
        }

        .auth-footer a:hover {
            color: #1D4ED8;
        }

        .emoji-span {
            display: inline-block;
        }

        .brutalist-alert {
            border: 3px solid #000;
            padding: 12px;
            font-weight: 700;
            font-size: 0.88rem;
            margin-bottom: 20px;
            box-shadow: 3px 3px 0px #000;
        }

        .brutalist-alert-error {
            background: #FCA5A5;
            color: #991B1B;
        }

        /* Password Toggle Wrapper */
        .pw-wrapper {
            position: relative;
            display: flex;
            align-items: stretch;
        }
        .pw-wrapper input {
            flex: 1;
            padding-right: 52px !important;
        }
        .pw-toggle {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 48px;
            background: #FFDE47;
            border: none;
            border-left: 3px solid #000;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.15s ease;
            outline: none;
        }
        .pw-toggle:hover {
            background: #000;
        }
        .pw-toggle:hover svg {
            stroke: #FFDE47;
        }
        .pw-toggle:active {
            background: #333;
        }

        /* Password Match Hint */
        .pw-match-hint {
            display: none;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            padding: 8px 12px;
            font-size: 0.82rem;
            font-weight: 700;
            border: 2px solid #000;
            box-shadow: 2px 2px 0px #000;
            transition: all 0.2s ease;
        }
        .pw-match-hint.match {
            background: #86EFAC;
            color: #166534;
            border-color: #000;
        }
        .pw-match-hint.no-match {
            background: #FCA5A5;
            color: #991B1B;
            border-color: #000;
        }
    </style>
</head>
<body>
    <!-- Floating background decorative shapes -->
    <div class="floating-shape shape-circle" id="shapeCircle"></div>
    <div class="floating-shape shape-square" id="shapeSquare"></div>
    <div class="floating-shape shape-triangle" id="shapeTriangle"></div>
    <div class="floating-shape shape-rectangle" id="shapeRectangle"></div>

    <div class="auth-card" id="authCard">
        <!-- Floating Welcome Badge -->
        <div class="welcome-badge" id="welcomeBadge">🚀 GABUNG SEKARANG!</div>

        <div class="auth-header">
            <h1 id="brandTitle">NEO-REGISTER</h1>
            <p>Mulai Rencana Kerja Anda Sekarang</p>
        </div>

        <?php if ($error_message !== ''): ?>
            <div id="error-msg" data-testid="error-message" class="brutalist-alert brutalist-alert-error">
                ⚠️ <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="auth_register_proses.php" method="POST" autocomplete="off" id="registerForm">
            <!-- Form Nama Lengkap -->
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="nama">
                    <span class="emoji-span" id="namaEmoji">👋</span> Nama Lengkap
                </label>
                <input 
                    type="text" 
                    id="nama" 
                    name="nama" 
                    placeholder="Masukkan nama lengkap Anda..."
                    value="<?php echo htmlspecialchars($reg_nama); ?>"
                    required
                >
            </div>

            <!-- Form Username -->
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="username">
                    <span class="emoji-span" id="usernameEmoji">👤</span> Username
                </label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    data-testid="register-username" 
                    placeholder="Pilih username baru..."
                    value="<?php echo htmlspecialchars($reg_username); ?>"
                    required
                >
            </div>

            <!-- Form Password -->
            <div class="form-group" style="margin-bottom: 12px;">
                <label for="password">
                    <span class="emoji-span" id="passwordEmoji">🔑</span> Password
                </label>
                <div class="pw-wrapper">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        data-testid="register-password" 
                        placeholder="Masukkan password kuat..."
                        required
                    >
                    <button type="button" class="pw-toggle" id="toggleRegPassword" title="Lihat/Sembunyikan Password" aria-label="Toggle password visibility">
                        <svg id="eyeIconReg" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                
                <!-- Password Strength Indicator -->
                <div class="strength-indicator-container">
                    <div class="strength-bar-bg">
                        <div id="strength-bar-fill" class="strength-bar-fill"></div>
                    </div>
                    <div class="strength-label">
                        <span>Kekuatan Password:</span>
                        <span id="strength-text" style="color: #64748B;">Kosong</span>
                    </div>
                </div>
            </div>

            <!-- Form Konfirmasi Password -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="confirm_password">
                    <span class="emoji-span" id="confirmEmoji">🛡️</span> Konfirmasi Password
                </label>
                <div class="pw-wrapper">
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        data-testid="register-confirm-password" 
                        placeholder="Masukkan ulang password..."
                        required
                    >
                    <button type="button" class="pw-toggle" id="toggleRegConfirm" title="Lihat/Sembunyikan Konfirmasi" aria-label="Toggle confirm password visibility">
                        <svg id="eyeIconConfirm" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <!-- Password Match Hint -->
                <div class="pw-match-hint" id="pwMatchHint">
                    <span id="pwMatchIcon"></span>
                    <span id="pwMatchText"></span>
                </div>
            </div>

            <button type="submit" id="register-btn" data-testid="register-submit" class="btn-auth-submit">
                Daftar & Mulai Kerja 🚀
            </button>
        </form>

        <div class="auth-footer">
            <span>Sudah ada akun? </span>
            <a href="auth_login.php" data-testid="login-link">Kembali ke Login</a>
        </div>
    </div>

    <!-- GSAP & Password Strength Checker Scripts -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // Split title letters for bounce animation
            const titleEl = document.getElementById("brandTitle");
            if (titleEl) {
                const text = titleEl.textContent;
                titleEl.innerHTML = "";
                [...text].forEach(char => {
                    const span = document.createElement("span");
                    span.textContent = char;
                    span.style.display = "inline-block";
                    span.className = "title-char";
                    span.style.cursor = "default";
                    titleEl.appendChild(span);
                });
            }

            const tl = gsap.timeline();

            // Set state awal GSAP
            gsap.set("#authCard", { scale: 0.7, opacity: 0, rotation: 15 });
            gsap.set(".title-char", { y: -20, opacity: 0, scale: 0.5 });
            gsap.set(".form-group", { x: -30, opacity: 0 });
            gsap.set(".btn-auth-submit", { y: 30, opacity: 0 });
            gsap.set(".auth-footer", { opacity: 0 });
            gsap.set("#welcomeBadge", { y: -30, opacity: 0 });

            // Jalankan animasi staggering
            tl.to("#authCard", {
                scale: 1,
                opacity: 1,
                rotation: 1,
                duration: 0.8,
                ease: "back.out(1.7)"
            })
            .to("#welcomeBadge", {
                y: 0,
                opacity: 1,
                duration: 0.4,
                ease: "back.out(2)"
            }, "-=0.3")
            .to(".title-char", {
                y: 0,
                opacity: 1,
                scale: 1,
                duration: 0.5,
                stagger: 0.08,
                ease: "back.out(2.5)"
            }, "-=0.35")
            .to(".form-group", {
                x: 0,
                opacity: 1,
                duration: 0.35,
                stagger: 0.1,
                ease: "power2.out"
            }, "-=0.2")
            .to(".btn-auth-submit", {
                y: 0,
                opacity: 1,
                duration: 0.4,
                ease: "back.out(2)"
            }, "-=0.2")
            .to(".auth-footer", {
                opacity: 1,
                duration: 0.4
            }, "-=0.15");

            // Animasi melayang dekorasi latar
            gsap.to("#shapeCircle", { y: -25, x: 15, duration: 4, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeSquare", { y: 20, rotation: 60, duration: 5, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeTriangle", { y: -20, rotation: -25, duration: 6, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeRectangle", { y: 15, rotation: -10, duration: 4.5, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#welcomeBadge", { scale: 1.05, duration: 1.5, yoyo: true, repeat: -1, ease: "sine.inOut" });

            // Hover bounce effect on characters
            document.querySelectorAll(".title-char").forEach(char => {
                char.addEventListener("mouseenter", () => {
                    gsap.to(char, { y: -15, scale: 1.2, duration: 0.15, yoyo: true, repeat: 1, ease: "power1.out" });
                });
            });

            // Animasi focus emoji
            document.getElementById("nama").addEventListener("focus", () => {
                gsap.to("#namaEmoji", { rotation: 25, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });
            document.getElementById("username").addEventListener("focus", () => {
                gsap.to("#usernameEmoji", { rotation: -20, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });
            document.getElementById("password").addEventListener("focus", () => {
                gsap.to("#passwordEmoji", { rotation: 20, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });
            document.getElementById("confirm_password").addEventListener("focus", () => {
                gsap.to("#confirmEmoji", { rotation: -25, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });

            // Password strength checker logic
            const passwordInput = document.getElementById("password");
            const strengthBarFill = document.getElementById("strength-bar-fill");
            const strengthText = document.getElementById("strength-text");

            passwordInput.addEventListener("input", () => {
                const pass = passwordInput.value;
                
                if (pass.length === 0) {
                    strengthBarFill.className = "strength-bar-fill";
                    strengthText.innerText = "Kosong";
                    strengthText.style.color = "#64748B";
                    return;
                }

                let score = 0;
                
                if (pass.length >= 8) score++;
                if (/[A-Z]/.test(pass)) score++;
                if (/[^A-Za-z0-9]/.test(pass)) score++;

                if (score === 1 || pass.length < 5) {
                    strengthBarFill.className = "strength-bar-fill weak";
                    strengthText.innerText = "Lemah 🔴";
                    strengthText.style.color = "#EF4444";
                } else if (score === 2) {
                    strengthBarFill.className = "strength-bar-fill medium";
                    strengthText.innerText = "Sedang 🟡";
                    strengthText.style.color = "#D97706";
                } else if (score === 3) {
                    strengthBarFill.className = "strength-bar-fill strong";
                    strengthText.innerText = "Kuat 🟢";
                    strengthText.style.color = "#16A34A";
                }
            });

            // Helper: toggle eye icon
            const eyeOpenSVG   = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
            const eyeClosedSVG = '<line x1="17.94" y1="11.12" x2="17.94" y2="11.12"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M6.24 6.24A18.46 18.46 0 0 0 1 12s4 8 11 8a9.12 9.12 0 0 0 5.76-2.24"/><line x1="1" y1="1" x2="23" y2="23"/>';

            // Toggle password
            let regPwVisible = false;
            document.getElementById('toggleRegPassword').addEventListener('click', () => {
                regPwVisible = !regPwVisible;
                passwordInput.type = regPwVisible ? 'text' : 'password';
                document.getElementById('eyeIconReg').innerHTML = regPwVisible ? eyeClosedSVG : eyeOpenSVG;
                gsap.to('#toggleRegPassword', { scale: 0.85, duration: 0.1, yoyo: true, repeat: 1 });
            });

            // Toggle confirm password
            let regConfVisible = false;
            document.getElementById('toggleRegConfirm').addEventListener('click', () => {
                regConfVisible = !regConfVisible;
                document.getElementById('confirm_password').type = regConfVisible ? 'text' : 'password';
                document.getElementById('eyeIconConfirm').innerHTML = regConfVisible ? eyeClosedSVG : eyeOpenSVG;
                gsap.to('#toggleRegConfirm', { scale: 0.85, duration: 0.1, yoyo: true, repeat: 1 });
            });

            // Real-time password match validation
            const confirmInput   = document.getElementById('confirm_password');
            const matchHint      = document.getElementById('pwMatchHint');
            const matchIcon      = document.getElementById('pwMatchIcon');
            const matchText      = document.getElementById('pwMatchText');
            const submitBtn      = document.getElementById('register-btn');

            function checkPasswordMatch() {
                const pw  = passwordInput.value;
                const cpw = confirmInput.value;

                if (cpw.length === 0) {
                    matchHint.style.display = 'none';
                    matchHint.classList.remove('match', 'no-match');
                    submitBtn.disabled = false;
                    return;
                }

                matchHint.style.display = 'flex';

                if (pw === cpw) {
                    matchHint.classList.add('match');
                    matchHint.classList.remove('no-match');
                    matchIcon.textContent = '✅';
                    matchText.textContent = 'Password cocok!';
                    submitBtn.disabled = false;
                    gsap.from(matchHint, { scale: 0.9, opacity: 0, duration: 0.2, ease: 'back.out(2)' });
                } else {
                    matchHint.classList.add('no-match');
                    matchHint.classList.remove('match');
                    matchIcon.textContent = '❌';
                    matchText.textContent = 'Password belum sesuai!';
                    submitBtn.disabled = true;
                }
            }

            confirmInput.addEventListener('input', checkPasswordMatch);
            passwordInput.addEventListener('input', () => {
                if (confirmInput.value.length > 0) checkPasswordMatch();
            });

            // Block submit if mismatch (extra safety)
            document.getElementById('registerForm').addEventListener('submit', (e) => {
                if (passwordInput.value !== confirmInput.value) {
                    e.preventDefault();
                    matchHint.style.display = 'flex';
                    matchHint.classList.add('no-match');
                    matchHint.classList.remove('match');
                    matchIcon.textContent = '❌';
                    matchText.textContent = 'Password belum sesuai!';
                    gsap.to(matchHint, { x: -6, duration: 0.05, yoyo: true, repeat: 5 });
                }
            });
        });
    </script>
</body>
</html>
