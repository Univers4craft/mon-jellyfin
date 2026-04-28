<?php include __DIR__ . '/../partials/header.php'; ?>
<?php $pageTitle = 'Mon espace'; ?>
<style>
    .account-container { max-width: 900px; margin: 0 auto; padding: 32px 24px; }
    .profile-grid { display: grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start; }
    @media (max-width: 768px) { .profile-grid { grid-template-columns: 1fr; } }

    /* Profile card */
    .profile-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .profile-card-header {
        background: linear-gradient(135deg, #00A4DC, #AA5CC3);
        padding: 28px 24px;
        text-align: center;
    }
    .profile-avatar {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 14px;
        border: 3px solid rgba(255,255,255,0.4);
    }
    .profile-name { color: #fff; font-size: 1.2rem; font-weight: 700; margin-bottom: 4px; }
    .profile-email { color: rgba(255,255,255,0.75); font-size: 0.85rem; }
    .profile-card-body { padding: 20px; }
    .profile-stat {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid var(--border-subtle);
        font-size: 0.88rem;
    }
    .profile-stat:last-child { border-bottom: none; }
    .profile-stat .label { color: var(--text-muted); }
    .profile-stat .value { color: var(--text-primary); font-weight: 600; }
    .profile-actions { padding: 16px 20px; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 10px; }
    .btn-jellyfin {
        display: block;
        padding: 12px;
        background: linear-gradient(135deg, #00A4DC, #0055c4);
        color: #fff;
        border-radius: var(--radius-sm);
        text-align: center;
        text-decoration: none;
        font-weight: 700;
        font-size: 0.95rem;
        transition: all 0.2s;
    }
    .btn-jellyfin:hover { opacity: 0.9; transform: translateY(-1px); }
    .btn-outline {
        display: block;
        padding: 12px;
        background: transparent;
        color: var(--text-secondary);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-sm);
        text-align: center;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s;
    }
    .btn-outline:hover { border-color: var(--primary); color: var(--primary); }

    /* Right: referral codes */
    .codes-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .codes-card-header {
        background: var(--bg-elevated);
        padding: 18px 24px;
        border-bottom: 1px solid var(--border-subtle);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .codes-card-header h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .codes-quota { font-size: 0.85rem; color: var(--text-muted); }
    .codes-card-body { padding: 20px; }

    .quota-bar-wrapper { margin-bottom: 20px; }
    .quota-bar-bg {
        height: 6px;
        background: rgba(255,255,255,0.08);
        border-radius: 3px;
        overflow: hidden;
        margin-top: 8px;
    }
    .quota-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #00A4DC, #AA5CC3);
        border-radius: 3px;
        transition: width 0.4s;
    }
    .quota-label { font-size: 0.82rem; color: var(--text-muted); }

    .code-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        background: rgba(255,255,255,0.04);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-sm);
        margin-bottom: 10px;
        gap: 12px;
    }
    .code-value {
        font-family: 'Courier New', monospace;
        font-size: 0.88rem;
        color: #74c0fc;
        letter-spacing: 1.5px;
        font-weight: 700;
        flex: 1;
        word-break: break-all;
    }
    .code-meta { font-size: 0.78rem; color: var(--text-muted); white-space: nowrap; }
    .copy-btn {
        padding: 6px 12px;
        background: rgba(0,164,220,0.12);
        color: #74c0fc;
        border: 1px solid rgba(0,164,220,0.2);
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
    }
    .copy-btn:hover { background: rgba(0,164,220,0.25); }

    .generate-form { margin-top: 16px; }
    .btn-generate {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #00A4DC, #AA5CC3);
        color: #fff;
        border: none;
        border-radius: var(--radius-sm);
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-generate:hover { opacity: 0.9; transform: translateY(-1px); }
    .btn-generate:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
    .generate-help {
        margin-top: 10px;
        font-size: 0.82rem;
        color: var(--text-muted);
        line-height: 1.5;
    }

    .empty-codes {
        text-align: center;
        padding: 24px;
        color: var(--text-muted);
        font-size: 0.9rem;
    }
    .no-jellyfin-notice {
        background: rgba(255,169,77,0.08);
        border: 1px solid rgba(255,169,77,0.25);
        border-radius: var(--radius-md);
        padding: 14px 18px;
        color: #ffa94d;
        font-size: 0.88rem;
        line-height: 1.5;
        margin-top: 12px;
    }
</style>
<div class="account-container">
    <div class="page-header">
        <h1>👤 Mon espace membre</h1>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 20px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- LEFT: profil -->
        <div class="profile-card">
            <div class="profile-card-header">
                <div class="profile-avatar">👤</div>
                <div class="profile-name"><?= e($u['username']) ?></div>
                <div class="profile-email"><?= e($u['email']) ?></div>
            </div>
            <div class="profile-card-body">
                <div class="profile-stat">
                    <span class="label">Statut compte</span>
                    <span class="value">
                        <?php if ($u['status'] === 'approved'): ?>
                        <span class="badge badge-success">✓ Actif</span>
                        <?php else: ?>
                        <span class="badge badge-warning"><?= e($u['status']) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="profile-stat">
                    <span class="label">Jellyfin</span>
                    <span class="value">
                        <?php if (!empty($u['jellyfin_user_id'])): ?>
                        <span class="badge badge-success">✓ Lié</span>
                        <?php else: ?>
                        <span class="badge badge-warning">Non lié</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="profile-stat">
                    <span class="label">Accès</span>
                    <span class="value" style="color: var(--text-secondary);"><?= e($u['membership_duration'] ?? 'lifetime') ?></span>
                </div>
                <div class="profile-stat">
                    <span class="label">Membre depuis</span>
                    <span class="value" style="color: var(--text-secondary);"><?= date('d/m/Y', strtotime($u['created_at'])) ?></span>
                </div>
            </div>
            <div class="profile-actions">
                <a href="/go-jellyfin" class="btn-jellyfin">🎬 Accéder à Jellyfin</a>
                    <a href="/contact" class="btn-outline">✉️ Contacter le support</a>
                <a href="/logout" class="btn-outline" style="color: var(--danger); border-color: rgba(255,107,107,0.3);">Déconnexion</a>
            </div>
        </div>

        <!-- RIGHT: codes parrainage -->
        <div class="codes-card">
            <div class="codes-card-header">
                <h3>🎟 Codes de parrainage</h3>
                <span class="codes-quota"><?= count($memberInvitationCodes) ?>/<?= (int) $referralCodeLimit ?> utilises</span>
            </div>
            <div class="codes-card-body">
                <div class="quota-bar-wrapper">
                    <div class="quota-label">Quota : <?= count($memberInvitationCodes) ?> code<?= count($memberInvitationCodes) > 1 ? 's' : '' ?> cree<?= count($memberInvitationCodes) > 1 ? 's' : '' ?> sur <?= (int) $referralCodeLimit ?> maximum</div>
                    <div class="quota-bar-bg">
                        <div class="quota-bar-fill" style="width: <?= round(min(1, count($memberInvitationCodes) / max(1, (int) $referralCodeLimit)) * 100) ?>%"></div>
                    </div>
                </div>

                <?php if (empty($memberInvitationCodes)): ?>
                <div class="empty-codes">
                    Aucun code genere. Tu peux en creer jusqu'a <?= (int) $referralCodeLimit ?> pour inviter tes proches.
                </div>
                <?php else: ?>
                    <?php foreach ($memberInvitationCodes as $code): ?>
                    <div class="code-item">
                        <div>
                            <div class="code-value"><?= e($code['code']) ?></div>
                            <div class="code-meta">
                                <?php if ($code['used_count'] >= $code['max_uses']): ?>
                                <span class="badge badge-muted">Utilisé</span>
                                <?php else: ?>
                                <span class="badge badge-success">Disponible</span>
                                <?php endif; ?>
                                — Créé le <?= date('d/m/Y', strtotime($code['created_at'])) ?>
                            </div>
                        </div>
                        <?php if ($code['used_count'] < $code['max_uses']): ?>
                        <button class="copy-btn" onclick="copyCode(this, '<?= e($code['code']) ?>')">📋 Copier</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($memberCanCreateCode): ?>
                <form class="generate-form" method="post" action="/abonnement/invitations/create">
                    <?= csrfInput() ?>
                    <button type="submit" class="btn-generate">Créer un nouveau code</button>
                    <div class="generate-help">
                        Chaque code est a usage unique. Tu peux en garder <?= (int) $referralCodeLimit ?> maximum en meme temps.
                    </div>
                </form>
                <div class="no-jellyfin-notice" style="background: rgba(0,164,220,0.08); border-color: rgba(0,164,220,0.28); color: #74c0fc;">
                    Crée tes codes ici directement depuis ton espace membre.
                </div>
                <?php elseif ($capacity['known'] && $capacity['full']): ?>
                <div class="no-jellyfin-notice" style="background: rgba(255,107,107,0.08); border-color: rgba(255,107,107,0.3); color: #ffb3b3;">
                    Le serveur est plein. Les codes de parrainage sont temporairement bloques.
                </div>
                <?php elseif (empty($u['jellyfin_user_id'])): ?>
                <div class="no-jellyfin-notice">
                    ⚠️ Ton compte Jellyfin n'est pas encore lié. Essaie de te reconnecter via Jellyfin.
                </div>
                <?php else: ?>
                <div class="no-jellyfin-notice" style="background: rgba(255,255,255,0.04); border-color: var(--border-subtle); color: var(--text-muted);">
                    Tu as atteint la limite de <?= (int) $referralCodeLimit ?> codes de parrainage.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<footer style="text-align:center; padding: 32px; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--border-subtle); margin-top: 60px;">
    <?= SITE_NAME ?> — Serveur Jellyfin privé
</footer>

<script>
function copyCode(btn, code) {
    navigator.clipboard.writeText(code).then(function() {
        var orig = btn.textContent;
        btn.textContent = '✓ Copié !';
        setTimeout(function() { btn.textContent = orig; }, 2000);
    }).catch(function() {
        prompt('Copie ce code :', code);
    });
}
</script>
</body>
</html>
