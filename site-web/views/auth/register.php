<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, noai, noimageai">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate">
    <title>Nous rejoindre - <?= SITE_NAME ?></title>
    <style>
        :root {
            --bg-1: #04070f;
            --bg-2: #0a1630;
            --ink: #ecf5ff;
            --muted: #9ab2cb;
            --line: rgba(144, 203, 255, 0.25);
            --danger: #ff8b93;
            --ok: #7fe2ad;
            --brand-a: #1ec8ff;
            --brand-b: #2a72ff;
            --brand-c: #3de6d0;
            --panel: rgba(8, 19, 40, 0.78);
            --shadow: 0 22px 60px rgba(0, 0, 0, 0.5);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: "Trebuchet MS", "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                radial-gradient(900px 600px at -15% 0%, rgba(30, 200, 255, 0.23), transparent 58%),
                radial-gradient(860px 580px at 120% 0%, rgba(61, 230, 208, 0.18), transparent 58%),
                linear-gradient(140deg, var(--bg-1), var(--bg-2));
            display: grid;
            place-items: center;
            padding: 22px;
            overflow-x: hidden;
        }

        .backdrop {
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image: radial-gradient(rgba(255, 255, 255, 0.42) 0.5px, transparent 0.6px);
            background-size: 3px 3px;
            opacity: 0.15;
            mix-blend-mode: soft-light;
        }

        .orb {
            position: fixed;
            border-radius: 999px;
            filter: blur(52px);
            opacity: 0.4;
            pointer-events: none;
            animation: drift 12s ease-in-out infinite alternate;
        }

        .orb-a {
            width: 320px;
            height: 320px;
            left: -110px;
            top: -100px;
            background: rgba(30, 200, 255, 0.45);
        }

        .orb-b {
            width: 290px;
            height: 290px;
            right: -90px;
            bottom: -90px;
            background: rgba(61, 230, 208, 0.28);
            animation-delay: -4s;
        }

        @keyframes drift {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(16px, -18px, 0) scale(1.08); }
        }

        .panel {
            width: min(940px, 95vw);
            border: 1px solid var(--line);
            border-radius: 28px;
            background: linear-gradient(145deg, rgba(12, 28, 56, 0.74), var(--panel));
            box-shadow: var(--shadow);
            overflow: hidden;
            display: grid;
            grid-template-columns: 0.95fr 1.05fr;
            position: relative;
            z-index: 2;
        }

        .visual {
            padding: 42px 30px;
            border-right: 1px solid rgba(138, 197, 255, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .visual::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(140deg, rgba(30, 200, 255, 0.14), transparent 38%, rgba(61, 230, 208, 0.1));
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
            width: fit-content;
            z-index: 1;
        }

        .logo-mark {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--brand-a), var(--brand-b));
            box-shadow: 0 12px 28px rgba(30, 200, 255, 0.38);
        }

        .logo-mark i {
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-left: 13px solid #fff;
            transform: translateX(1px);
        }

        .logo span {
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .visual h1 {
            margin: 20px 0 14px;
            font-size: clamp(30px, 4.2vw, 44px);
            line-height: 1.05;
            text-wrap: balance;
            z-index: 1;
        }

        .visual p {
            color: var(--muted);
            line-height: 1.55;
            font-size: 15px;
            max-width: 42ch;
            z-index: 1;
        }

        .steps {
            margin-top: 26px;
            display: grid;
            gap: 10px;
            z-index: 1;
        }

        .step {
            border: 1px solid rgba(145, 204, 255, 0.22);
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 13px;
            color: #c6e4ff;
            background: rgba(7, 17, 36, 0.5);
            animation: lift 3.5s ease-in-out infinite;
        }

        .step:nth-child(2) { animation-delay: -1.2s; }
        .step:nth-child(3) { animation-delay: -2.4s; }

        @keyframes lift {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }

        .form-wrap {
            padding: 38px 30px;
        }

        .flash {
            border-radius: 11px;
            padding: 11px 13px;
            margin-bottom: 14px;
            font-size: 14px;
            border: 1px solid transparent;
        }

        .flash.error {
            color: #ffe2e5;
            background: rgba(255, 65, 95, 0.14);
            border-color: rgba(255, 122, 138, 0.42);
        }

        .flash.success {
            color: #e8ffef;
            background: rgba(67, 199, 126, 0.14);
            border-color: rgba(127, 226, 173, 0.42);
        }

        form {
            display: grid;
            gap: 12px;
        }

        label {
            font-size: 13px;
            color: #bbd6ef;
            font-weight: 600;
            margin-bottom: 4px;
            display: block;
        }

        input {
            width: 100%;
            border: 1px solid rgba(143, 201, 255, 0.25);
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 15px;
            color: #f1f8ff;
            background: rgba(3, 11, 26, 0.62);
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus {
            border-color: rgba(76, 195, 255, 0.8);
            box-shadow: 0 0 0 3px rgba(61, 181, 255, 0.18);
        }

        .join-btn {
            margin-top: 8px;
            border: none;
            border-radius: 13px;
            padding: 14px 16px;
            font-size: 16px;
            font-weight: 800;
            color: #041324;
            background: linear-gradient(135deg, var(--brand-c), var(--brand-a));
            box-shadow: 0 14px 32px rgba(30, 200, 255, 0.42);
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .join-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 38px rgba(30, 200, 255, 0.52);
        }

        .hint {
            margin-top: 14px;
            font-size: 13px;
            color: #89a9cb;
            line-height: 1.45;
        }

        .capacity {
            margin-bottom: 14px;
            border-radius: 11px;
            padding: 11px 13px;
            font-size: 14px;
            border: 1px solid rgba(146, 205, 255, 0.35);
            background: rgba(25, 83, 122, 0.16);
            color: #d8edff;
            line-height: 1.4;
        }

        .capacity.warn {
            border-color: rgba(255, 155, 122, 0.4);
            background: rgba(122, 55, 25, 0.22);
            color: #ffd8c6;
        }

        @media (max-width: 880px) {
            .panel {
                grid-template-columns: 1fr;
            }

            .visual {
                border-right: none;
                border-bottom: 1px solid rgba(138, 197, 255, 0.2);
                padding: 28px 22px;
            }

            .form-wrap {
                padding: 24px 22px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .orb,
            .step {
                animation: none !important;
            }
        }
    </style>
</head>
<body>
<div class="backdrop" aria-hidden="true"></div>
<div class="orb orb-a" aria-hidden="true"></div>
<div class="orb orb-b" aria-hidden="true"></div>

<div class="panel">
    <section class="visual">
        <a href="/" class="logo" aria-label="Retour accueil">
            <span class="logo-mark"><i></i></span>
            <span>Mon-jellyfin</span>
        </a>

        <div>
            <h1>Nous rejoindre</h1>
            <p>
                Cree ton compte avec un code de parrainage.
                Le compte est automatiquement provisionne sur Jellyfin.
            </p>

            <div class="steps" aria-label="Etapes">
                <div class="step">1. Entre ton pseudo, email, mot de passe.</div>
                <div class="step">2. Ajoute ton code de parrainage valide.</div>
                <div class="step">3. Ton compte Jellyfin est cree instantanement.</div>
            </div>
        </div>
    </section>

    <section class="form-wrap">
        <div class="capacity <?= (!$registration['open']) ? 'warn' : '' ?>">
            <?php if ($registration['open']): ?>
                <?php if (($registration['reason'] ?? '') === 'degraded'): ?>
                    Inscriptions ouvertes : <?= (int) $capacity['total'] ?>/<?= (int) $capacity['max'] ?>. Liaison Jellyfin temporairement differee.
                <?php else: ?>
                    Inscrits actuellement : <?= (int) $capacity['total'] ?>/<?= (int) $capacity['max'] ?>.
                <?php endif; ?>
            <?php elseif ($registration['reason'] === 'full'): ?>
                Serveur complet : <?= (int) $capacity['total'] ?>/<?= (int) $capacity['max'] ?>. Inscriptions en pause.
            <?php elseif ($registration['reason'] === 'unknown'): ?>
                Etat serveur : synchronisation en attente. Capacite actuelle : X/<?= (int) $capacity['max'] ?>.
            <?php else: ?>
                Serveur injoignable. Capacite actuelle : X/<?= (int) $capacity['max'] ?>.
            <?php endif; ?>
        </div>

        <?php if (!empty($flash)): ?>
            <?php $fType = ($flash['type'] ?? 'info') === 'success' ? 'success' : 'error'; ?>
            <div class="flash <?= e($fType) ?>"><?= e($flash['msg']) ?></div>
        <?php endif; ?>

        <form method="POST" action="/register">
            <?= csrfInput() ?>
            <div>
                <label for="username">Pseudo</label>
                <input id="username" type="text" name="username" required minlength="3" maxlength="50" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" placeholder="Ton pseudo" <?= !$registration['open'] ? 'disabled' : '' ?>>
            </div>

            <div>
                <label for="email">Adresse mail</label>
                <input id="email" type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="ton@email.com" <?= !$registration['open'] ? 'disabled' : '' ?>>
            </div>

            <div>
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 caracteres" <?= !$registration['open'] ? 'disabled' : '' ?>>
            </div>

            <div>
                <label for="invite_code">Code de parrainage</label>
                <input id="invite_code" type="text" name="invite_code" required autocomplete="off" value="<?= e($_POST['invite_code'] ?? '') ?>" placeholder="INVITE-LOCAL-2026" style="text-transform: uppercase; letter-spacing: 1px;" <?= !$registration['open'] ? 'disabled' : '' ?>>
            </div>

            <button type="submit" class="join-btn" <?= !$registration['open'] ? 'disabled' : '' ?>>Creer mon compte Jellyfin</button>
        </form>

        <p class="hint">Service non payant, mais prive et non public. Si tu es deja inscrit, connecte-toi directement sur Jellyfin.</p>
    </section>
</div>

<script>
    var invite = document.getElementById('invite_code');
    if (invite) {
        invite.addEventListener('input', function () {
            var pos = this.selectionStart;
            this.value = this.value.toUpperCase();
            this.setSelectionRange(pos, pos);
        });
    }
</script>
</body>
</html>
