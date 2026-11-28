<?php
session_start();

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['login'])) {
    header("Location: ../dashboard.php");
    exit;
}

include __DIR__ . '/../config/koneksi.php';

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi!';
    } else {
        $passwordHash = md5($password);
        $admins = getListAdmin();
        $foundUser = null;

        foreach ($admins as $adm) {
            if ($adm['username'] === $username && $adm['password'] === $passwordHash) {
                $foundUser = $adm;
                break;
            }
        }

        if ($foundUser !== null) {
            $_SESSION['login'] = true;
            $_SESSION['username'] = $foundUser['username'];
            header("Location: ../dashboard.php");
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Showroom IGNTR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
            position: relative;
            overflow-x: hidden;
        }

        /* ─── Subtle Grid & Glowing Orbs Background ─── */
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
            z-index: 0;
        }

        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.45;
            pointer-events: none;
            z-index: 0;
            animation: floatOrb 10s ease-in-out infinite alternate;
        }

        .orb-1 {
            width: 340px;
            height: 340px;
            background: #3b82f6;
            top: -80px;
            left: -80px;
        }

        .orb-2 {
            width: 320px;
            height: 320px;
            background: #8b5cf6;
            bottom: -90px;
            right: -60px;
            animation-delay: -3s;
        }

        .orb-3 {
            width: 220px;
            height: 220px;
            background: #ec4899;
            top: 55%;
            left: 65%;
            opacity: 0.25;
            animation-delay: -6s;
        }

        @keyframes floatOrb {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(24px, -24px) scale(1.08);
            }
        }

        /* ─── Glass Login Card ─── */
        .login-wrap {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 1;
            animation: cardFadeIn 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            position: relative;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6, #ec4899, #22d3ee);
        }

        .login-header {
            padding: 32px 32px 20px;
            text-align: center;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.25);
            color: #4ade80;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.4px;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 16px;
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 8px #4ade80;
            animation: pulse 1.8s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.5;
                transform: scale(1.3);
            }
        }

        .brand-emblem {
            width: 62px;
            height: 62px;
            margin: 0 auto 14px;
            border-radius: 18px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            color: #fff;
            box-shadow: 0 10px 26px rgba(59, 130, 246, 0.4);
        }

        .brand-title {
            font-size: 1.65rem;
            font-weight: 800;
            background: linear-gradient(90deg, #60a5fa, #a78bfa, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
            margin-bottom: 4px;
        }

        .brand-subtitle {
            font-size: 0.86rem;
            color: #94a3b8;
        }

        /* ─── Form Controls ─── */
        .login-body {
            padding: 12px 32px 30px;
        }

        .form-label {
            color: #94a3b8;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 6px;
        }

        .input-group-glass {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            transition: all 0.25s;
            overflow: hidden;
        }

        .input-group-glass:focus-within {
            background: rgba(255, 255, 255, 0.09);
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }

        .input-icon {
            padding: 0 12px 0 15px;
            color: #64748b;
            font-size: 1rem;
        }

        .input-group-glass:focus-within .input-icon {
            color: #60a5fa;
        }

        .input-glass {
            background: transparent !important;
            border: none !important;
            color: #f1f5f9 !important;
            box-shadow: none !important;
            padding: 11px 12px 11px 2px;
            font-size: 0.94rem;
            width: 100%;
        }

        .input-glass::placeholder {
            color: #64748b;
        }

        .btn-toggle-pass {
            background: transparent;
            border: none;
            color: #64748b;
            padding: 0 14px;
            cursor: pointer;
            transition: color 0.2s;
        }

        .btn-toggle-pass:hover {
            color: #cbd5e1;
        }

        .btn-login-submit {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border: none;
            color: #fff;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            font-size: 0.96rem;
            letter-spacing: 0.2px;
            transition: all 0.25s;
            box-shadow: 0 8px 22px rgba(59, 130, 246, 0.35);
        }

        .btn-login-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(139, 92, 246, 0.45);
            color: #fff;
        }

        .btn-login-submit:active {
            transform: translateY(0);
        }

        /* ─── Error Alert ─── */
        .alert-glass-danger {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            border-radius: 12px;
            font-size: 0.86rem;
            padding: 10px 14px;
        }

        /* ─── Quick Account Chips ─── */
        .account-box {
            margin-top: 22px;
            padding: 14px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px dashed rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            text-align: center;
        }

        .account-box-title {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #64748b;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .account-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.25);
            color: #93c5fd;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .account-chip:hover {
            background: rgba(59, 130, 246, 0.25);
            border-color: rgba(96, 165, 250, 0.5);
            color: #fff;
            transform: translateY(-1px);
        }

        .account-chip code {
            color: #34d399;
            font-weight: 600;
        }

        /* ─── Mini Feature Footer ─── */
        .mini-features {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .mini-tag {
            font-size: 0.73rem;
            color: #94a3b8;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 4px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
    </style>
</head>

<body>

    <div class="bg-grid"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="login-wrap">
        <div class="login-card">
            <div class="login-header">
                <div class="status-pill">
                    <span class="pulse-dot"></span>
                    <span>Showroom Portal · Online</span>
                </div>
                <div class="brand-emblem">
                    <i class="bi bi-car-front-fill"></i>
                </div>
                <h1 class="brand-title">Showroom IGNTR</h1>
                <p class="brand-subtitle mb-0">Masuk untuk mengelola katalog &amp; showroom mobil</p>
            </div>

            <div class="login-body">
                <?php if (!empty($error)): ?>
                    <div class="alert-glass-danger mb-3 d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group-glass">
                            <span class="input-icon"><i class="bi bi-person-fill"></i></span>
                            <input type="text" class="form-control input-glass" id="username" name="username" placeholder="Masukkan username Anda" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group-glass">
                            <span class="input-icon"><i class="bi bi-shield-lock-fill"></i></span>
                            <input type="password" class="form-control input-glass" id="password" name="password" placeholder="Masukkan password Anda" required>
                            <button type="button" class="btn-toggle-pass" id="togglePassword" title="Tampilkan / Sembunyikan Password">
                                <i class="bi bi-eye-fill" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login-submit w-100 d-flex align-items-center justify-content-center gap-2">
                        <span>Masuk ke Showroom</span>
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </button>
                </form>

                <div class="account-box">
                    <div class="account-box-title">
                        <i class="bi bi-lightning-charge-fill text-warning me-1"></i>Klik untuk Isi Akun Otomatis
                    </div>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <button type="button" class="account-chip" data-user="admin" data-pass="admin123">
                            <i class="bi bi-person-badge"></i>
                            <span>admin</span>
                            <code>admin123</code>
                        </button>
                        <button type="button" class="account-chip" data-user="evan" data-pass="evan1234">
                            <i class="bi bi-person-badge"></i>
                            <span>evan</span>
                            <code>evan1234</code>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="mini-features">
            <span class="mini-tag"><i class="bi bi-grid-3x3-gap-fill text-info"></i> Showroom Modern</span>
            <span class="mini-tag"><i class="bi bi-palette-fill text-warning"></i> Palet Warna</span>
            <span class="mini-tag"><i class="bi bi-pie-chart-fill text-danger"></i> Live Statistik</span>
        </div>
    </div>

    <script>
        // Toggle Show / Hide Password
        const toggleBtn = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');
        const userInput = document.getElementById('username');
        const eyeIcon = document.getElementById('eyeIcon');

        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', function() {
                const isPass = passInput.type === 'password';
                passInput.type = isPass ? 'text' : 'password';
                eyeIcon.className = isPass ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
            });
        }

        // Quick-Fill Account Chips
        document.querySelectorAll('.account-chip').forEach(chip => {
            chip.addEventListener('click', function() {
                userInput.value = this.dataset.user;
                passInput.value = this.dataset.pass;
                userInput.focus();
            });
        });
    </script>
</body>

</html>