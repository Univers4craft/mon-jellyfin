<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, noai, noimageai">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">
    <title>Compte cree - <?= SITE_NAME ?></title>
    <style>
        :root {
            --bg-1: #041121;
            --bg-2: #0c2347;
            --ink: #eaf6ff;
            --muted: #a4bfd8;
            --line: rgba(146, 205, 255, 0.28);
            --brand-a: #28d2ff;
            --brand-b: #2a76ff;
            --ok: #66e3a9;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 22px;
            color: var(--ink);
            font-family: "Trebuchet MS", "Segoe UI", sans-serif;
            background:
                radial-gradient(980px 620px at -10% -10%, rgba(40, 210, 255, 0.22), transparent 58%),
                radial-gradient(920px 620px at 110% 0%, rgba(102, 227, 169, 0.18), transparent 58%),
                linear-gradient(145deg, var(--bg-1), var(--bg-2));
        }

        .card {
            width: min(760px, 94vw);
            border: 1px solid var(--line);
            border-radius: 24px;
            background: rgba(8, 22, 44, 0.78);
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
            padding: 36px 28px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(120deg, transparent 20%, rgba(255, 255, 255, 0.08), transparent 42%);
            transform: translateX(-100%);
            animation: shine 4.4s ease-in-out infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-120%); }
            40%, 100% { transform: translateX(120%); }
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 8px 14px;
            background: rgba(102, 227, 169, 0.16);
            border: 1px solid rgba(102, 227, 169, 0.38);
            color: #cffce4;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .badge::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--ok);
            box-shadow: 0 0 10px rgba(102, 227, 169, 0.7);
        }

        h1 {
            font-size: clamp(28px, 4.6vw, 44px);
            line-height: 1.08;
            margin-bottom: 12px;
        }

        p {
            font-size: 16px;
            color: var(--muted);
            line-height: 1.55;
            margin-bottom: 18px;
        }

        .url-box {
            border-radius: 14px;
            border: 1px solid rgba(146, 205, 255, 0.35);
            background: rgba(3, 12, 27, 0.66);
            padding: 14px;
            font-weight: 700;
            font-size: 18px;
            margin: 8px auto 14px;
            max-width: 520px;
            word-break: break-word;
            color: #d8edff;
        }

        .cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #041324;
            font-weight: 800;
            font-size: 16px;
            border-radius: 13px;
            padding: 13px 22px;
            background: linear-gradient(135deg, var(--brand-a), var(--brand-b));
            box-shadow: 0 14px 30px rgba(40, 210, 255, 0.38);
            transition: transform 0.2s ease;
        }

        .cta:hover {
            transform: translateY(-2px);
        }

        .sub {
            margin-top: 12px;
            font-size: 13px;
            color: #86a7c8;
        }

        .countdown {
            margin-top: 10px;
            font-size: 13px;
            color: #b8d5f1;
        }

        @media (prefers-reduced-motion: reduce) {
            .card::before {
                animation: none !important;
            }
        }
    </style>
</head>
<body>
<div class="card">
    <div class="badge">Compte valide</div>
    <h1>Ton compte est cree et valide<?= !empty($registrationSuccess['username']) ? ', ' . e($registrationSuccess['username']) : '' ?></h1>
    <?php $jellyfinReady = !empty($registrationSuccess['jellyfin_ready']); ?>
    <?php if ($jellyfinReady): ?>
    <p>Tu peux desormais acceder a Jellyfin depuis cette URL :</p>
    <?php else: ?>
    <p>Ton compte membre est cree. La creation automatique Jellyfin est en attente, reessaie dans quelques minutes.</p>
    <?php endif; ?>
    <div class="url-box"><?= e($registrationSuccess['access_url'] ?? 'https://moncompte.mon-jellyfin.fr') ?></div>
    <a class="cta" href="<?= e($registrationSuccess['access_url'] ?? 'https://moncompte.mon-jellyfin.fr') ?>" target="_blank" rel="noopener">Acceder a Jellyfin</a>
    <?php if ($jellyfinReady): ?>
    <p class="countdown">Redirection automatique dans <span id="countdown">5</span> secondes...</p>
    <p class="sub">Si la page n est pas ouverte automatiquement, copie simplement l URL ci-dessus.</p>
    <?php else: ?>
    <p class="sub">Si la connexion echoue encore, attends un peu puis reessaie.</p>
    <?php endif; ?>
</div>

<script>
    (function () {
        var ready = <?= !empty($registrationSuccess['jellyfin_ready']) ? 'true' : 'false' ?>;
        if (!ready) {
            return;
        }

        var target = <?= json_encode($registrationSuccess['access_url'] ?? 'https://moncompte.mon-jellyfin.fr') ?>;
        var left = 5;
        var node = document.getElementById('countdown');

        var timer = setInterval(function () {
            left -= 1;
            if (node) {
                node.textContent = String(Math.max(0, left));
            }
            if (left <= 0) {
                clearInterval(timer);
                window.location.href = target;
            }
        }, 1000);
    })();
</script>
</body>
</html>
