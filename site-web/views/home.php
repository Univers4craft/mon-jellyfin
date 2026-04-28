<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, noai, noimageai">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">
    <title><?= SITE_NAME ?> - Rejoindre Jellyfin</title>
    <style>
        :root {
            --bg-1: #05070e;
            --bg-2: #091428;
            --ink: #eef6ff;
            --muted: #a2bad2;
            --line: rgba(142, 198, 255, 0.22);
            --brand-a: #1ec8ff;
            --brand-b: #1b6dff;
            --brand-c: #27e2d2;
            --glass: rgba(9, 19, 36, 0.58);
            --shadow: 0 24px 70px rgba(0, 0, 0, 0.48);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: "Trebuchet MS", "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                radial-gradient(1200px 700px at 8% -10%, rgba(38, 180, 255, 0.25), transparent 58%),
                radial-gradient(1000px 650px at 110% 0%, rgba(39, 226, 210, 0.2), transparent 55%),
                linear-gradient(140deg, var(--bg-1), var(--bg-2));
            overflow-x: hidden;
        }

        .grain {
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: 0.17;
            background-image: radial-gradient(rgba(255, 255, 255, 0.6) 0.4px, transparent 0.6px);
            background-size: 3px 3px;
            mix-blend-mode: soft-light;
        }

        .orb {
            position: fixed;
            border-radius: 999px;
            filter: blur(55px);
            pointer-events: none;
            opacity: 0.42;
            animation: drift 11s ease-in-out infinite alternate;
        }

        .orb-a {
            width: 360px;
            height: 360px;
            background: rgba(32, 197, 255, 0.48);
            top: -130px;
            left: -90px;
        }

        .orb-b {
            width: 320px;
            height: 320px;
            background: rgba(39, 226, 210, 0.34);
            right: -110px;
            bottom: 40px;
            animation-delay: -4s;
        }

        @keyframes drift {
            from { transform: translate3d(-8px, 0, 0) scale(1); }
            to { transform: translate3d(18px, -22px, 0) scale(1.09); }
        }

        .shell {
            width: min(1120px, 92vw);
            margin: 0 auto;
            padding: 32px 0 54px;
            position: relative;
            z-index: 2;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 52px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            background: linear-gradient(140deg, var(--brand-a), var(--brand-b));
            display: grid;
            place-items: center;
            box-shadow: 0 12px 30px rgba(27, 109, 255, 0.45);
            position: relative;
            overflow: hidden;
        }

        .brand-mark::before {
            content: "";
            position: absolute;
            inset: -55%;
            background: conic-gradient(from 200deg, transparent 0deg 200deg, rgba(255, 255, 255, 0.56) 300deg 360deg);
            animation: spin 4s linear infinite;
        }

        .brand-triangle {
            width: 0;
            height: 0;
            border-top: 9px solid transparent;
            border-bottom: 9px solid transparent;
            border-left: 14px solid #fff;
            transform: translateX(2px);
            z-index: 2;
            position: relative;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .brand-text small {
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.22em;
            color: #9cc7ef;
            font-size: 10px;
            margin-bottom: 4px;
        }

        .brand-text strong {
            font-size: 18px;
            letter-spacing: 0.02em;
        }

        .hero {
            border: 1px solid var(--line);
            background: linear-gradient(140deg, rgba(15, 30, 58, 0.64), var(--glass));
            box-shadow: var(--shadow);
            border-radius: 30px;
            padding: 62px 56px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 30px;
            position: relative;
            overflow: hidden;
        }

        .hero::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(120deg, transparent 15%, rgba(255, 255, 255, 0.08), transparent 40%);
            transform: translateX(-100%);
            animation: shine 4.4s ease-in-out infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-120%); }
            40%, 100% { transform: translateX(120%); }
        }

        .hero-copy {
            animation: rise 0.85s ease both;
        }

        .hero-copy h1 {
            font-size: clamp(36px, 5.7vw, 64px);
            line-height: 1.02;
            margin-bottom: 18px;
            letter-spacing: -0.02em;
            text-wrap: balance;
        }

        .hero-copy h1 span {
            background: linear-gradient(90deg, #e9f6ff 0%, #8ce7ff 55%, #41f5cf 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-copy p {
            color: var(--muted);
            font-size: clamp(16px, 2.15vw, 20px);
            line-height: 1.55;
            max-width: 58ch;
            margin-bottom: 30px;
        }

        .join-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: #041324;
            font-weight: 800;
            font-size: 18px;
            letter-spacing: 0.01em;
            padding: 16px 30px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--brand-c), var(--brand-a));
            box-shadow: 0 16px 36px rgba(30, 200, 255, 0.42);
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .join-btn:hover {
            transform: translateY(-2px) scale(1.01);
            box-shadow: 0 22px 44px rgba(30, 200, 255, 0.55);
        }

        .join-btn::after {
            content: ">";
            font-size: 20px;
            line-height: 1;
        }

        .note {
            margin-top: 16px;
            font-size: 14px;
            color: #88abcf;
        }

        .status-box {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(130, 186, 247, 0.28);
            background: rgba(6, 16, 34, 0.58);
            font-size: 14px;
            color: #c7e7ff;
            line-height: 1.4;
        }

        .status-box.warn {
            border-color: rgba(255, 166, 122, 0.35);
            color: #ffd8be;
        }

        .hero-side {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            align-content: center;
            animation: rise 1.1s ease both;
        }

        .chip {
            border: 1px solid rgba(130, 186, 247, 0.23);
            border-radius: 14px;
            padding: 12px 14px;
            color: #c7e7ff;
            font-size: 14px;
            background: rgba(6, 16, 34, 0.55);
            backdrop-filter: blur(4px);
            transform-origin: center;
            animation: chipPulse 3.2s ease-in-out infinite;
        }

        .chip:nth-child(2) { animation-delay: -1s; }
        .chip:nth-child(3) { animation-delay: -2s; }

        @keyframes chipPulse {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .footer {
            text-align: center;
            margin-top: 26px;
            color: #88a6c7;
            font-size: 13px;
        }

        @media (max-width: 920px) {
            .hero {
                grid-template-columns: 1fr;
                padding: 40px 24px;
                border-radius: 22px;
            }

            .topbar {
                margin-bottom: 26px;
            }

            .hero-copy p {
                margin-bottom: 24px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .orb,
            .brand-mark::before,
            .hero::after,
            .chip,
            .hero-copy,
            .hero-side {
                animation: none !important;
            }
        }
    </style>
</head>
<body>
<div class="grain" aria-hidden="true"></div>
<div class="orb orb-a" aria-hidden="true"></div>
<div class="orb orb-b" aria-hidden="true"></div>

<div class="shell">
    <header class="topbar">
        <a href="/" class="brand" aria-label="<?= e(SITE_NAME) ?>">
            <span class="brand-mark" aria-hidden="true"><span class="brand-triangle"></span></span>
            <span class="brand-text">
                <small>Private Stream</small>
                <strong>Mon-jellyfin</strong>
            </span>
        </a>
    </header>

    <main class="hero">
        <section class="hero-copy">
            <h1>Entre dans <span>la salle privee</span> de ton serveur Jellyfin</h1>
            <p>
                Cette page sert uniquement a creer un compte via parrainage.
                Si tu es deja membre, connecte-toi directement sur Jellyfin.
            </p>
            <a href="/register" class="join-btn">Nous rejoindre</a>
            <p class="note">Service non payant, prive et non public. L acces n est pas ouvert a tout le monde.</p>
            <div class="status-box <?= (!$registration['open']) ? 'warn' : '' ?>">
                <?php if ($registration['open']): ?>
                    Inscrits actuellement : <?= (int) $capacity['total'] ?>/<?= (int) $capacity['max'] ?>.
                <?php elseif ($registration['reason'] === 'full'): ?>
                    Serveur complet : <?= (int) $capacity['total'] ?>/<?= (int) $capacity['max'] ?>. Desole, il y a trop de personnes pour le moment.
                    <?php elseif ($registration['reason'] === 'unknown'): ?>
                        Etat serveur : synchronisation en attente. Capacite actuelle : X/<?= (int) $capacity['max'] ?>.
                <?php else: ?>
                    Etat serveur : injoignable. Capacite actuelle : X/<?= (int) $capacity['max'] ?>.
                <?php endif; ?>
            </div>
        </section>

        <aside class="hero-side" aria-label="Avantages">
            <div class="chip">Compte cree automatiquement sur Jellyfin</div>
            <div class="chip">Acces prive sans pub ni tracking</div>
            <div class="chip">Parrainage simple et instantane</div>
        </aside>
    </main>

    <p class="footer"><?= SITE_NAME ?> - Creation de compte par parrainage</p>
</div>
</body>
</html>
