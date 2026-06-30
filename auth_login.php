<?php
// auth_login.php
session_start();

// Jika sudah login, redirect ke index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['error']); // Hapus error dari session setelah dibaca

$success_message = $_SESSION['success'] ?? '';
unset($_SESSION['success']); // Hapus success dari session setelah dibaca
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo-Login | To-Do List</title>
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
            top: 15%;
            left: 8%;
        }
        .shape-square {
            background: #86EFAC; /* green */
            width: 55px;
            height: 55px;
            bottom: 12%;
            left: 12%;
            transform: rotate(15deg);
        }
        .shape-triangle {
            width: 0;
            height: 0;
            border-left: 35px solid transparent;
            border-right: 35px solid transparent;
            border-bottom: 60px solid #93C5FD; /* blue */
            box-shadow: none;
            top: 22%;
            right: 12%;
            filter: drop-shadow(4px 4px 0px #000);
        }
        .shape-rectangle {
            background: #FDBA74; /* orange */
            width: 90px;
            height: 45px;
            bottom: 18%;
            right: 8%;
            transform: rotate(-25deg);
        }

        .auth-card {
            background: #FFF;
            border: 4px solid #000;
            box-shadow: 10px 10px 0px #000;
            width: 100%;
            max-width: 440px;
            padding: 40px 30px;
            position: relative;
            transform: rotate(-1deg);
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
            background: #FFDE47; /* Yellow */
            z-index: -1;
            box-shadow: 10px 10px 0px rgba(0,0,0,0.15);
        }

        /* Welcome Badge above Card */
        .welcome-badge {
            background: #000;
            color: #FFDE47;
            font-size: 0.8rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 16px;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #FDA4AF;
            position: absolute;
            top: -26px;
            left: 20px;
            z-index: 10;
            transform: rotate(-3deg);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 4px dashed #000;
            padding-bottom: 20px;
        }

        .auth-header h1 {
            font-size: 2.2rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: -1px;
            margin: 0 0 10px 0;
            background: #FFDE47;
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
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 1rem;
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

        .btn-auth-submit {
            background: #22C55E; /* Emerald green */
            color: #FFF;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.1rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            width: 100%;
            padding: 16px;
            border: 3px solid #000;
            box-shadow: 4px 4px 0px #000;
            cursor: pointer;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-auth-submit:hover {
            background: #16A34A;
            transform: translate(-2px, -2px);
            box-shadow: 6px 6px 0px #000;
        }

        .btn-auth-submit:active {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0px #000;
        }

        .auth-footer {
            margin-top: 25px;
            text-align: center;
            font-size: 0.95rem;
            font-weight: 700;
            border-top: 3px dashed #000;
            padding-top: 20px;
        }

        .auth-footer a {
            color: #2563EB;
            text-decoration: underline;
            transition: color 0.1s;
        }

        .auth-footer a:hover {
            color: #1D4ED8;
        }

        /* Float Animasi untuk Emote */
        .emoji-span {
            display: inline-block;
        }

        /* Success & Error Box Brutalist Style */
        .brutalist-alert {
            border: 3px solid #000;
            padding: 14px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 20px;
            box-shadow: 3px 3px 0px #000;
        }

        .brutalist-alert-success {
            background: #86EFAC;
            color: #166534;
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
        <div class="welcome-badge" id="welcomeBadge">👋 SELAMAT DATANG KEMBALI!</div>

        <div class="auth-header">
            <h1 id="brandTitle">NEO-TODO</h1>
            <p>Selesaikan Tugas Anda Tanpa Drama</p>
        </div>

        <?php if ($success_message !== ''): ?>
            <div id="success-msg" data-testid="success-message" class="brutalist-alert brutalist-alert-success">
                🎉 <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message !== ''): ?>
            <div id="error-msg" data-testid="error-message" class="brutalist-alert brutalist-alert-error">
                ⚠️ <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="auth_proses.php" method="POST" autocomplete="off" id="loginForm">
            <div class="form-group" style="margin-bottom: 20px;">
                <label for="username">
                    <span class="emoji-span" id="usernameEmoji">👤</span> Username
                </label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    data-testid="login-username" 
                    placeholder="Masukkan username Anda..."
                    required
                >
            </div>

            <div class="form-group" style="margin-bottom: 24px;">
                <label for="password">
                    <span class="emoji-span" id="passwordEmoji">🔑</span> Password
                </label>
                <div class="pw-wrapper">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        data-testid="login-password" 
                        placeholder="Masukkan password Anda..."
                        required
                    >
                    <button type="button" class="pw-toggle" id="toggleLoginPassword" title="Lihat/Sembunyikan Password" aria-label="Toggle password visibility">
                        <svg id="eyeIconLogin" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" id="login-btn" data-testid="login-submit" class="btn-auth-submit">
                Masuk Sekarang 🚀
            </button>
        </form>

        <div class="auth-footer">
            <span>Baru di sini? </span>
            <a href="auth_register.php" data-testid="register-link">Buka Akun Baru</a>
        </div>
    </div>

    <!-- GSAP Animasi Masuk Menarik -->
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

            // Set state awal
            gsap.set("#authCard", { scale: 0.7, opacity: 0, rotation: -15 });
            gsap.set(".title-char", { y: -20, opacity: 0, scale: 0.5 });
            gsap.set(".form-group", { x: -30, opacity: 0 });
            gsap.set(".btn-auth-submit", { y: 30, opacity: 0 });
            gsap.set(".auth-footer", { opacity: 0 });
            gsap.set("#welcomeBadge", { y: -30, opacity: 0 });

            // Jalankan sekuens animasi
            tl.to("#authCard", {
                scale: 1,
                opacity: 1,
                rotation: -1,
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
                duration: 0.4,
                stagger: 0.15,
                ease: "power2.out"
            }, "-=0.2")
            .to(".btn-auth-submit", {
                y: 0,
                opacity: 1,
                duration: 0.4,
                ease: "back.out(2)"
            }, "-=0.15")
            .to(".auth-footer", {
                opacity: 1,
                duration: 0.4
            }, "-=0.1");

            // Animasi melayang tanpa henti untuk dekorasi latar belakang
            gsap.to("#shapeCircle", { y: -20, x: 10, duration: 4, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeSquare", { y: 15, rotation: 45, duration: 5, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeTriangle", { y: -25, rotation: -15, duration: 6, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#shapeRectangle", { y: 20, rotation: -5, duration: 4.5, yoyo: true, repeat: -1, ease: "sine.inOut" });
            gsap.to("#welcomeBadge", { scale: 1.05, duration: 1.5, yoyo: true, repeat: -1, ease: "sine.inOut" });

            // Hover bounce effect on characters
            document.querySelectorAll(".title-char").forEach(char => {
                char.addEventListener("mouseenter", () => {
                    gsap.to(char, { y: -15, scale: 1.2, duration: 0.15, yoyo: true, repeat: 1, ease: "power1.out" });
                });
            });

            // Animasi interaktif pada input focus menggunakan GSAP
            const uInput = document.getElementById("username");
            const pInput = document.getElementById("password");

            uInput.addEventListener("focus", () => {
                gsap.to("#usernameEmoji", { rotation: 20, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });

            pInput.addEventListener("focus", () => {
                gsap.to("#passwordEmoji", { rotation: -20, scale: 1.3, duration: 0.2, yoyo: true, repeat: 1 });
            });

            // Password toggle (show/hide)
            const toggleLoginPw = document.getElementById('toggleLoginPassword');
            const eyeLogin = document.getElementById('eyeIconLogin');
            const eyeOpenSVG  = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
            const eyeClosedSVG = '<line x1="17.94" y1="11.12" x2="17.94" y2="11.12"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M6.24 6.24A18.46 18.46 0 0 0 1 12s4 8 11 8a9.12 9.12 0 0 0 5.76-2.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
            let loginPwVisible = false;
            toggleLoginPw.addEventListener('click', () => {
                loginPwVisible = !loginPwVisible;
                pInput.type = loginPwVisible ? 'text' : 'password';
                eyeLogin.innerHTML = loginPwVisible ? eyeClosedSVG : eyeOpenSVG;
                gsap.to(toggleLoginPw, { scale: 0.85, duration: 0.1, yoyo: true, repeat: 1 });
            });
        });
    </script>
</body>
</html>
