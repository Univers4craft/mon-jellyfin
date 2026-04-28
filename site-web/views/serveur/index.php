<?php include __DIR__ . '/../partials/header.php'; ?>
<?php $pageTitle = 'Serveur'; ?>
<style>
    .server-container { max-width: 780px; margin: 0 auto; padding: 32px 24px; }
    .server-grid { display: grid; gap: 22px; }
    .server-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .server-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--border-subtle);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .server-card-header h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .server-card-body { padding: 24px; }
    .server-note { color: var(--text-secondary); font-size: 0.88rem; line-height: 1.5; }
    .metrics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-top: 12px;
    }
    @media (max-width: 700px) {
        .metrics { grid-template-columns: 1fr; }
    }
    .metric {
        background: rgba(255,255,255,0.03);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-md);
        padding: 14px;
    }
    .metric .label { color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .metric .value { color: var(--text-primary); font-size: 1.3rem; font-weight: 700; margin-top: 6px; }
    .metric .hint { color: var(--text-secondary); font-size: 0.82rem; margin-top: 5px; }

    .field-help {
        margin-top: 7px;
        color: var(--text-muted);
        font-size: 0.82rem;
        line-height: 1.45;
    }

    .policy-alert {
        margin-top: 16px;
        border-radius: var(--radius-md);
        padding: 14px 16px;
        font-size: 0.88rem;
        border: 1px solid rgba(255,169,77,0.35);
        background: rgba(255,169,77,0.1);
        color: #ffd8a8;
    }

    .policy-alert.critical {
        border-color: rgba(255,107,107,0.35);
        background: rgba(255,107,107,0.1);
        color: #ffbdbd;
    }
</style>

<div class="server-container">
    <div class="page-header">
        <h1>⚙️ Serveur</h1>
        <p>Configure les quotas d'inscription et de parrainage.</p>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 18px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="server-grid">
        <section class="server-card">
            <div class="server-card-header">
                <h3>Etat actuel</h3>
                <?php if ($capacity['known'] && $capacity['full']): ?>
                    <span class="badge badge-danger">Serveur plein</span>
                <?php elseif ($capacity['known']): ?>
                    <span class="badge badge-success">Capacite disponible</span>
                <?php else: ?>
                    <span class="badge badge-warning">Capacite inconnue</span>
                <?php endif; ?>
            </div>
            <div class="server-card-body">
                <p class="server-note">Quand le serveur est plein, la creation de nouveaux codes est automatiquement coupee et aucune nouvelle inscription n'est autorisee.</p>
                <div class="metrics">
                    <div class="metric">
                        <div class="label">Utilisateurs Jellyfin</div>
                        <div class="value"><?= (int) $capacity['total'] ?>/<?= (int) $limits['maxMembers'] ?></div>
                        <div class="hint">Synchronise par le plugin Jellyfin</div>
                    </div>
                    <div class="metric">
                        <div class="label">Codes par membre</div>
                        <div class="value"><?= (int) $limits['maxReferralCodes'] ?></div>
                        <div class="hint">Maximum de codes actifs crees par membre</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="server-card">
            <div class="server-card-header">
                <h3>Parametres</h3>
            </div>
            <div class="server-card-body">
                <form method="post" action="/serveur">
                    <?= csrfInput() ?>
                    <div class="form-group">
                        <label for="max_members">Nombre maximum de personnes autorisees</label>
                        <input
                            id="max_members"
                            name="max_members"
                            type="number"
                            class="form-control"
                            min="1"
                            max="100000"
                            step="1"
                            required
                            value="<?= (int) $limits['maxMembers'] ?>"
                        >
                        <div class="field-help">Au-dela de cette valeur, les inscriptions sont bloquees et les codes de parrainage sont coupes.</div>
                    </div>

                    <div class="form-group">
                        <label for="max_referral_codes">Nombre maximum de codes de parrainage par membre</label>
                        <input
                            id="max_referral_codes"
                            name="max_referral_codes"
                            type="number"
                            class="form-control"
                            min="1"
                            max="50"
                            step="1"
                            required
                            value="<?= (int) $limits['maxReferralCodes'] ?>"
                        >
                        <div class="field-help">Valeur par defaut recommandee: 3.</div>
                    </div>

                    <button type="submit" class="btn-primary">Enregistrer les parametres</button>
                </form>

                <?php if ($capacity['known'] && $capacity['full']): ?>
                <div class="policy-alert critical">
                    Le serveur est actuellement plein: les invitations sont bloquees jusqu'a ce qu'une place se libere ou que tu augmentes la limite.
                </div>
                <?php else: ?>
                <div class="policy-alert">
                    Politique active: inscriptions ouvertes tant que la capacite serveur n'est pas atteinte.
                </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<footer style="text-align:center; padding: 32px; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--border-subtle); margin-top: 60px;">
    <?= SITE_NAME ?> — Serveur Jellyfin prive
</footer>
</body>
</html>
