<?php include __DIR__ . '/../partials/header.php'; ?>
<?php $pageTitle = 'Nouveau ticket'; ?>
<style>
    .support-container { max-width: 760px; margin: 0 auto; padding: 32px 24px; }

    .form-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .form-card-header {
        background: var(--bg-elevated);
        padding: 20px 26px;
        border-bottom: 1px solid var(--border-subtle);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .form-icon {
        width: 46px;
        height: 46px;
        background: var(--gradient-primary);
        border-radius: var(--radius-sm);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .form-card-header h3 { margin: 0; font-size: 1.1rem; font-weight: 700; }
    .form-card-header p { margin: 4px 0 0; font-size: 0.85rem; color: var(--text-muted); }
    .form-card-body { padding: 28px; }

    .form-group { margin-bottom: 22px; }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--text-secondary);
    }
    .form-group label .req { color: var(--danger); }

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
    textarea.form-control { resize: vertical; min-height: 160px; line-height: 1.6; }
    select.form-control option { background: #1a1a1a; }

    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }

    .submit-btn {
        padding: 14px 36px;
        background: var(--gradient-primary);
        border: none;
        border-radius: var(--radius-sm);
        color: #fff;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }
    .submit-btn:hover { opacity: 0.9; transform: translateY(-2px); box-shadow: var(--shadow-glow); }

    .info-box {
        background: rgba(0,164,220,0.08);
        border: 1px solid rgba(0,164,220,0.2);
        border-radius: var(--radius-md);
        padding: 14px 18px;
        font-size: 0.88rem;
        color: #74c0fc;
        margin-bottom: 24px;
        line-height: 1.5;
    }

    .not-member-cta {
        text-align: center;
        padding: 40px;
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
    }
    .not-member-cta .icon { font-size: 3rem; margin-bottom: 16px; }
    .not-member-cta h3 { font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; }
    .not-member-cta p { color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 24px; }
    .cta-btn {
        display: inline-block;
        padding: 12px 28px;
        background: var(--gradient-primary);
        color: #fff;
        border-radius: var(--radius-sm);
        text-decoration: none;
        font-weight: 700;
        font-size: 0.95rem;
        margin: 0 6px;
        transition: all 0.2s;
    }
    .cta-btn:hover { opacity: 0.9; transform: translateY(-1px); }
    .cta-btn-ghost {
        display: inline-block;
        padding: 12px 28px;
        background: transparent;
        color: var(--text-secondary);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-sm);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.95rem;
        margin: 0 6px;
        transition: all 0.2s;
    }
    .cta-btn-ghost:hover { border-color: var(--primary); color: var(--primary); }
</style>
<div class="support-container">
    <div class="page-header">
        <h1>🎫 Nouveau ticket</h1>
        <p>Notre équipe répond sous 24 à 48h.</p>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 20px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if (empty($u['jellyfin_user_id'])): ?>
    <!-- Pas membre Jellyfin -->
    <div class="not-member-cta">
        <div class="icon">🔒</div>
        <h3>Accès réservé aux membres</h3>
        <p>Le support est disponible uniquement pour les membres avec un compte Jellyfin actif.<br>Connecte-toi d'abord sur Jellyfin pour continuer.</p>
        <a href="/go-jellyfin" class="cta-btn">🎬 Aller sur Jellyfin</a>
        <a href="/register" class="cta-btn-ghost">S'inscrire avec un code</a>
    </div>
    <?php else: ?>
    <div class="info-box">
        ℹ️ Ton email associé à ton compte sera utilisé pour ce ticket : <strong><?= e($u['email']) ?></strong>
    </div>

    <div class="form-card">
        <div class="form-card-header">
            <div class="form-icon">📋</div>
            <div>
                <h3>Décrire mon problème</h3>
                <p>Plus tu es précis, plus nous pourrons t'aider rapidement.</p>
            </div>
        </div>
        <div class="form-card-body">
            <form method="POST" action="/tickets/new">
                <input type="hidden" name="email" value="<?= e($u['email']) ?>">

                <div class="form-group">
                    <label>Sujet <span class="req">*</span></label>
                    <input type="text" name="subject" class="form-control"
                           placeholder="Ex: Impossible de se connecter depuis l'application mobile"
                           required minlength="5" maxlength="255"
                           value="<?= e($_POST['subject'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Catégorie <span class="req">*</span></label>
                        <select name="category" class="form-control" required>
                            <option value="general" <?= (($_POST['category'] ?? '') === 'general') ? 'selected' : '' ?>>Général</option>
                            <option value="connexion" <?= (($_POST['category'] ?? '') === 'connexion') ? 'selected' : '' ?>>Problème de connexion</option>
                            <option value="lecture" <?= (($_POST['category'] ?? '') === 'lecture') ? 'selected' : '' ?>>Problème de lecture</option>
                            <option value="bibliotheque" <?= (($_POST['category'] ?? '') === 'bibliotheque') ? 'selected' : '' ?>>Bibliothèque manquante</option>
                            <option value="compte" <?= (($_POST['category'] ?? '') === 'compte') ? 'selected' : '' ?>>Mon compte</option>
                            <option value="autre" <?= (($_POST['category'] ?? '') === 'autre') ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priorité</label>
                        <select name="priority" class="form-control">
                            <option value="low" <?= (($_POST['priority'] ?? '') === 'low') ? 'selected' : '' ?>>Faible</option>
                            <option value="normal" selected>Normale</option>
                            <option value="high" <?= (($_POST['priority'] ?? '') === 'high') ? 'selected' : '' ?>>Haute</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description détaillée <span class="req">*</span></label>
                    <textarea name="message" class="form-control"
                              placeholder="Décris ton problème en détail : quand ça se produit, depuis quel appareil/application, les messages d'erreur éventuels..."
                              required minlength="20"><?= e($_POST['message'] ?? '') ?></textarea>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <a href="/tickets" style="color: var(--text-muted); text-decoration:none; font-size:0.9rem;">← Retour aux tickets</a>
                    <button type="submit" class="submit-btn">📨 Envoyer le ticket</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<footer style="text-align:center; padding: 32px; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--border-subtle); margin-top: 60px;">
    <?= SITE_NAME ?> — Serveur Jellyfin privé
</footer>
</body>
</html>
