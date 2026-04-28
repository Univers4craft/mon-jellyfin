<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        :root {
            --primary-color: #00A4DC;
            --primary-dark: #0089b8;
            --accent-color: #74c0fc;
            --spacing-md: 16px;
            --spacing-lg: 24px;
            --spacing-xl: 32px;
        }
        body.auth-page { background: linear-gradient(160deg, #141414 0%, #0a0a0a 100%) !important; }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <!-- Partie gauche : Image -->
        <div class="auth-image" style="background-image: url('/assets/images/register.jpeg'); background-size: cover; background-position: center;">
            <div class="auth-image-content">
                <h1>Rejoindre <?= SITE_NAME ?></h1>
                <p>Serveur Jellyfin privé et communautaire. L'accès est sur invitation uniquement. Ton compte est provisionné instantanément.</p>
            </div>
        </div>

        <!-- Partie droite : Formulaire -->
        <div class="auth-content">
            <div class="auth-form-wrapper">
                <!-- Logo -->
                <div class="logo-brand">
                    <a href="/">
                        <svg width="60" height="40" viewBox="0 0 60 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="5" y="5" width="50" height="30" rx="6" fill="#00A4DC" opacity="0.95"/>
                            <text x="30" y="28" font-size="14" font-weight="bold" text-anchor="middle" fill="#fff" font-family="Arial">JELLY</text>
                            <circle cx="48" cy="8" r="4" fill="#AA5CC3"/>
                        </svg>
                    </a>
                </div>

                <!-- Messages flash -->
                <?php if (!empty($flash)): ?>
                    <?php if (($flash['type'] ?? '') === 'error'): ?>
                        <div class="error-form" style="display: block; margin-bottom: 15px;">
                            <span style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 18px;">⚠️</span>
                                <span><?= e($flash['msg']) ?></span>
                            </span>
                        </div>
                    <?php elseif (($flash['type'] ?? '') === 'success'): ?>
                        <div class="success-form" style="display: block; margin-bottom: 15px;">
                            <span style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 18px;">✓</span>
                                <span><?= e($flash['msg']) ?></span>
                            </span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Formulaire d'inscription -->
                <form method="POST" action="/register" class="auth-form">
                    <h3>CRÉER MON COMPTE</h3>

                    <input
                        type="text"
                        name="username"
                        placeholder="Pseudo (3–50 caractères)"
                        required
                        autocomplete="username"
                        minlength="3"
                        maxlength="50"
                        value="<?= e($_POST['username'] ?? '') ?>"
                    >

                    <input
                        type="email"
                        name="email"
                        placeholder="Adresse email"
                        required
                        autocomplete="email"
                        value="<?= e($_POST['email'] ?? '') ?>"
                    >

                    <input
                        type="password"
                        name="password"
                        placeholder="Mot de passe (8 caractères min.)"
                        required
                        autocomplete="new-password"
                        minlength="8"
                    >

                    <input
                        type="text"
                        name="invite_code"
                        placeholder="Code de parrainage (ex: INVITE-LOCAL-2026)"
                        required
                        autocomplete="off"
                        style="text-transform: uppercase; letter-spacing: 1px;"
                        value="<?= e($_POST['invite_code'] ?? '') ?>"
                    >

                    <button type="submit" class="auth-btn-primary">
                        🚀 CRÉER MON COMPTE JELLYFIN
                    </button>
                </form>

                <!-- Lien connexion -->
                <a class="auth-btn-secondary" href="/login">
                    DÉJÀ INSCRIT ? SE CONNECTER
                </a>

                <!-- Tips Box -->
                <div class="auth-tips">
                    <div class="auth-tips-box">
                        <div class="auth-tips-label">COMMENT ÇA MARCHE</div>
                        <div class="auth-tips-content">
                            <div class="auth-tip-item auth-tip-featured">Un code de parrainage est obligatoire. Demande-le à un membre existant.</div>
                            <div class="auth-tip-item">Ton compte Jellyfin est créé instantanément. Aucune validation manuelle n'est nécessaire.</div>
                            <div class="auth-tip-item active">Après inscription, connecte-toi pour être redirigé directement sur Jellyfin.</div>
                        </div>
                        <div class="auth-tips-dots">
                            <div class="auth-tips-dot" data-index="0"></div>
                            <div class="auth-tips-dot" data-index="1"></div>
                            <div class="auth-tips-dot active" data-index="2"></div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <footer class="auth-footer">
                    <a href="/go-jellyfin">Jellyfin</a>
                </footer>
            </div>
        </div>
    </div>

    <script src="/assets/js/main.js"></script>
    <script>
        // Majuscule automatique pour le code d'invitation
        document.querySelector('input[name="invite_code"]').addEventListener('input', function() {
            var pos = this.selectionStart;
            this.value = this.value.toUpperCase();
            this.setSelectionRange(pos, pos);
        });

        (function() {
            var tips = Array.from(document.querySelectorAll('.auth-tip-item'));
            var dots = document.querySelectorAll('.auth-tips-dot');
            if (tips.length === 0) return;
            var currentIndex = 0;
            var interval;
            function showTip(i) {
                if (i === currentIndex) return;
                tips[currentIndex].classList.remove('active');
                tips[currentIndex].classList.add('exit');
                dots[currentIndex].classList.remove('active');
                currentIndex = i;
                setTimeout(function() {
                    tips.forEach(function(t) { t.classList.remove('exit'); });
                    tips[currentIndex].classList.add('active');
                    dots[currentIndex].classList.add('active');
                }, 300);
            }
            dots.forEach(function(dot) {
                dot.addEventListener('click', function() {
                    showTip(parseInt(this.getAttribute('data-index')));
                    clearInterval(interval);
                    interval = setInterval(function() { showTip((currentIndex + 1) % tips.length); }, 8000);
                });
            });
            interval = setInterval(function() { showTip((currentIndex + 1) % tips.length); }, 8000);
        })();
    </script>
</body>
</html>
