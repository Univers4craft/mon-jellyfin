<?php
// views/partials/header.php
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$u = $u ?? Auth::user();

function navActive(string $path): string {
    global $currentPath;
    return $currentPath === $path ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <style>
        :root {
            --primary: #00A4DC;
            --primary-dark: #0089b8;
            --primary-glow: rgba(0,164,220,0.25);
            --bg-dark: #101010;
            --bg-card: #1a1a1a;
            --bg-elevated: #222;
            --bg-input: #111;
            --text-primary: #fff;
            --text-secondary: #b0b8c1;
            --text-muted: #666;
            --border-subtle: rgba(255,255,255,0.08);
            --border-accent: rgba(0,164,220,0.3);
            --success: #51cf66;
            --warning: #ffa94d;
            --danger: #ff6b6b;
            --info: #74c0fc;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.4);
            --shadow-glow: 0 4px 20px rgba(0,164,220,0.3);
            --gradient-primary: linear-gradient(135deg, #00A4DC, #0055c4);
            --gradient-bg: linear-gradient(160deg, #141414 0%, #0a0a0a 100%);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--gradient-bg);
            color: var(--text-primary);
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(16,16,16,0.95);
            border-bottom: 1px solid var(--border-subtle);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .navbar-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            height: 64px;
            gap: 32px;
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: 0.01em;
        }
        .brand-logo {
            position: relative;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background:
                radial-gradient(circle at 30% 25%, rgba(255,255,255,0.32) 0%, rgba(255,255,255,0) 48%),
                linear-gradient(145deg, #16c7f9 0%, #0f83ec 45%, #2752ff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow:
                0 8px 20px rgba(0,164,220,0.35),
                inset 0 1px 0 rgba(255,255,255,0.45);
            overflow: hidden;
            animation: logoFloat 3.8s ease-in-out infinite;
        }
        .brand-logo::before {
            content: "";
            position: absolute;
            inset: -50%;
            background: conic-gradient(from 90deg, transparent 0deg 220deg, rgba(255,255,255,0.42) 320deg 360deg);
            animation: logoSweep 3.5s linear infinite;
        }
        .brand-logo-core {
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-left: 13px solid rgba(255,255,255,0.98);
            position: relative;
            z-index: 2;
            transform: translateX(2px);
            filter: drop-shadow(0 0 8px rgba(255,255,255,0.45));
        }
        .brand-logo-ring {
            position: absolute;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 1px solid rgba(22,199,249,0.25);
            z-index: 1;
            animation: logoPulse 2.8s ease-out infinite;
        }
        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }
        .brand-kicker {
            font-size: 0.58rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            color: #8ed9f5;
            text-transform: uppercase;
            margin-bottom: 4px;
            opacity: 0.88;
        }
        .brand-name {
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            background: linear-gradient(90deg, #ffffff 0%, #ccefff 55%, #91dfff 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 0 24px rgba(0,164,220,0.35);
        }

        @keyframes logoSweep {
            to { transform: rotate(360deg); }
        }
        @keyframes logoFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-3px); }
        }
        @keyframes logoPulse {
            0% { transform: scale(0.8); opacity: 0.6; }
            70% { transform: scale(1.03); opacity: 0.16; }
            100% { transform: scale(1.12); opacity: 0; }
        }

        @media (max-width: 760px) {
            .brand-kicker { display: none; }
            .brand-name { font-size: 0.95rem; }
            .brand-logo {
                width: 38px;
                height: 38px;
                border-radius: 10px;
            }
            .brand-logo-ring {
                width: 52px;
                height: 52px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .brand-logo,
            .brand-logo::before,
            .brand-logo-ring {
                animation: none !important;
            }
        }
        .navbar-nav {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
            flex: 1;
        }
        .navbar-nav a {
            padding: 6px 14px;
            border-radius: 6px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .navbar-nav a:hover, .navbar-nav a.active {
            background: rgba(0,164,220,0.12);
            color: var(--primary);
        }
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-nav-primary {
            padding: 8px 18px;
            background: var(--gradient-primary);
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-nav-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        .btn-nav-ghost {
            padding: 8px 16px;
            background: transparent;
            color: var(--text-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-nav-ghost:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        /* FLASH */
        .flash-banner {
            padding: 14px 24px;
            text-align: center;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .flash-banner.success { background: rgba(81,207,102,0.15); color: #51cf66; border-bottom: 1px solid rgba(81,207,102,0.3); }
        .flash-banner.error   { background: rgba(255,107,107,0.15); color: #ff6b6b; border-bottom: 1px solid rgba(255,107,107,0.3); }
        .flash-banner.info    { background: rgba(0,164,220,0.12);   color: #74c0fc; border-bottom: 1px solid rgba(0,164,220,0.2); }

        /* MAIN CONTENT */
        .page-main { max-width: 1200px; margin: 0 auto; padding: 32px 24px; }
        .page-header { margin-bottom: 32px; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); }
        .page-header p { margin-top: 6px; color: var(--text-secondary); }

        /* CARDS */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }
        .card-header {
            background: var(--bg-elevated);
            padding: 18px 24px;
            border-bottom: 1px solid var(--border-subtle);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 24px; }

        /* BADGES */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-success { background: rgba(81,207,102,0.15); color: #51cf66; }
        .badge-warning { background: rgba(255,169,77,0.15); color: #ffa94d; }
        .badge-danger  { background: rgba(255,107,107,0.15); color: #ff6b6b; }
        .badge-info    { background: rgba(0,164,220,0.15);   color: #74c0fc; }
        .badge-muted   { background: rgba(255,255,255,0.06); color: #888; }

        /* FORM */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-secondary);
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-glow);
        }
        .form-control::placeholder { color: var(--text-muted); }
        textarea.form-control { resize: vertical; min-height: 120px; }
        select.form-control option { background: var(--bg-input); }

        /* BUTTONS */
        .btn-primary {
            padding: 12px 28px;
            background: var(--gradient-primary);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: var(--shadow-glow); }
        .btn-secondary {
            padding: 12px 28px;
            background: rgba(255,255,255,0.06);
            color: var(--text-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-secondary:hover { border-color: var(--primary); color: var(--primary); }
        .btn-danger {
            padding: 10px 22px;
            background: rgba(255,107,107,0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255,107,107,0.3);
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-danger:hover { background: rgba(255,107,107,0.25); }

        /* ALERTS */
        .alert { padding: 14px 18px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 0.9rem; }
        .alert-success { background: rgba(81,207,102,0.12); border: 1px solid rgba(81,207,102,0.3); color: #51cf66; }
        .alert-error   { background: rgba(255,107,107,0.12); border: 1px solid rgba(255,107,107,0.3); color: #ff6b6b; }
        .alert-info    { background: rgba(0,164,220,0.1);    border: 1px solid rgba(0,164,220,0.25);  color: #74c0fc; }
        .alert-warning { background: rgba(255,169,77,0.12);  border: 1px solid rgba(255,169,77,0.3);  color: #ffa94d; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="navbar-inner">
        <a href="/" class="navbar-brand" aria-label="<?= e(SITE_NAME) ?>">
            <span class="brand-logo" aria-hidden="true">
                <span class="brand-logo-core"></span>
                <span class="brand-logo-ring"></span>
            </span>
            <span class="brand-text">
                <span class="brand-kicker">Media Bridge</span>
                <span class="brand-name">Mon-jellyfin</span>
            </span>
        </a>
        <ul class="navbar-nav">
            <li><a href="/" class="<?= navActive('/') ?>">Accueil</a></li>
            <?php if ($u): ?>
                <?php if (isAdminUser($u)): ?>
            <li><a href="/serveur" class="<?= navActive('/serveur') ?>">Serveur</a></li>
                <?php endif; ?>
                <li><a href="/contact" class="<?= navActive('/contact') ?>">Contact</a></li>
                <li><a href="/statut" class="<?= navActive('/statut') ?>">Statut</a></li>
            <?php else: ?>
                <li><a href="/statut" class="<?= navActive('/statut') ?>">Statut</a></li>
                <li><a href="/go-jellyfin">Jellyfin</a></li>
            <?php endif; ?>
        </ul>
        <div class="navbar-actions">
            <?php if ($u): ?>
                <a href="/abonnement" class="btn-nav-ghost">👤 <?= e($u['username']) ?></a>
                <a href="/go-jellyfin" class="btn-nav-primary">🎬 Jellyfin</a>
                <a href="/logout" class="btn-nav-ghost">Déconnexion</a>
            <?php else: ?>
                <a href="/login" class="btn-nav-ghost">Connexion</a>
                <a href="/register" class="btn-nav-primary">S'inscrire</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<?php if (!empty($flash)): ?>
<div class="flash-banner <?= e($flash['type'] ?? 'info') ?>">
    <?= e($flash['msg']) ?>
</div>
<?php endif; ?>
