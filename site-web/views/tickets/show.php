<?php include __DIR__ . '/../partials/header.php'; ?>
<?php $pageTitle = 'Ticket #' . $ticket['id']; ?>
<style>
    .support-container { max-width: 860px; margin: 0 auto; padding: 32px 24px; }
    .ticket-detail-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
        margin-bottom: 28px;
    }
    .ticket-detail-header {
        background: var(--bg-elevated);
        padding: 22px 28px;
        border-bottom: 1px solid var(--border-subtle);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
    }
    .ticket-detail-header h2 { margin: 0; font-size: 1.2rem; font-weight: 700; }
    .ticket-detail-meta { display: flex; gap: 16px; flex-wrap: wrap; margin-top: 10px; font-size: 0.82rem; color: var(--text-muted); }
    .ticket-detail-meta span { display: flex; align-items: center; gap: 4px; }
    .ticket-detail-body { padding: 28px; }
    .ticket-message-text { color: var(--text-secondary); line-height: 1.7; font-size: 0.95rem; white-space: pre-wrap; }
    .badge { display: inline-flex; align-items: center; gap: 4px; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
    .badge-open { background: rgba(81,207,102,0.12); color: #51cf66; border: 1px solid rgba(81,207,102,0.3); }
    .badge-in_progress { background: rgba(255,169,77,0.12); color: #ffa94d; border: 1px solid rgba(255,169,77,0.3); }
    .badge-closed { background: rgba(255,255,255,0.06); color: #666; border: 1px solid rgba(255,255,255,0.08); }

    /* REPLIES */
    .replies-section { margin-bottom: 28px; }
    .reply-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-md);
        padding: 20px 24px;
        margin-bottom: 14px;
        position: relative;
    }
    .reply-card.staff { border-color: rgba(0,164,220,0.3); background: rgba(0,164,220,0.04); }
    .reply-meta { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
    .reply-author { font-weight: 700; font-size: 0.9rem; color: var(--text-primary); }
    .reply-author.staff-tag { color: #74c0fc; }
    .reply-date { font-size: 0.8rem; color: var(--text-muted); }
    .staff-badge { background: rgba(0,164,220,0.15); color: #74c0fc; border: 1px solid rgba(0,164,220,0.3); padding: 2px 8px; border-radius: 10px; font-size: 0.72rem; font-weight: 700; }
    .reply-text { color: var(--text-secondary); font-size: 0.9rem; line-height: 1.6; white-space: pre-wrap; }

    /* REPLY FORM */
    .reply-form-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .reply-form-header {
        background: var(--bg-elevated);
        padding: 16px 24px;
        border-bottom: 1px solid var(--border-subtle);
        font-weight: 700;
        font-size: 0.95rem;
    }
    .reply-form-body { padding: 22px; }
    .form-control {
        width: 100%;
        padding: 12px 16px;
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 6px;
        color: var(--text-primary);
        font-size: 0.95rem;
        font-family: inherit;
        resize: vertical;
        min-height: 100px;
        transition: all 0.2s;
    }
    .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-glow); }
    .form-control::placeholder { color: var(--text-muted); }
    .reply-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; flex-wrap: wrap; gap: 10px; }
    .btn-reply {
        padding: 11px 28px;
        background: var(--gradient-primary);
        border: none;
        border-radius: 6px;
        color: #fff;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-reply:hover { opacity: 0.9; transform: translateY(-1px); }
    .closed-notice {
        background: rgba(255,255,255,0.04);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-md);
        padding: 16px 20px;
        text-align: center;
        color: var(--text-muted);
        font-size: 0.9rem;
    }
</style>
<div class="support-container">
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
        <a href="/tickets" style="color: var(--text-muted); text-decoration:none; font-size: 0.9rem;">← Mes tickets</a>
        <span style="color: var(--border-subtle);">/</span>
        <span style="color: var(--text-secondary); font-size: 0.9rem;">Ticket #<?= (int)$ticket['id'] ?></span>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 20px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="ticket-detail-card">
        <div class="ticket-detail-header">
            <div>
                <h2><?= e($ticket['subject']) ?></h2>
                <div class="ticket-detail-meta">
                    <span>🗓 <?= date('d/m/Y à H:i', strtotime($ticket['created_at'])) ?></span>
                    <span>📂 <?= e($ticket['category']) ?></span>
                    <span>⚡ <?= e($ticket['priority']) ?></span>
                </div>
            </div>
            <span class="badge badge-<?= e($ticket['status']) ?>"><?= e($ticket['status']) ?></span>
        </div>
        <div class="ticket-detail-body">
            <div class="ticket-message-text"><?= e($ticket['message']) ?></div>
        </div>
    </div>

    <!-- Réponses -->
    <?php if (!empty($replies)): ?>
    <div class="replies-section">
        <div style="font-size: 0.9rem; font-weight: 700; color: var(--text-secondary); margin-bottom: 16px;">
            💬 <?= count($replies) ?> réponse<?= count($replies) > 1 ? 's' : '' ?>
        </div>
        <?php foreach ($replies as $reply): ?>
        <div class="reply-card <?= $reply['is_staff'] ? 'staff' : '' ?>">
            <div class="reply-meta">
                <span class="reply-author <?= $reply['is_staff'] ? 'staff-tag' : '' ?>">
                    <?= $reply['is_staff'] ? '🛠 ' : '👤 ' ?>
                    <?= e($reply['username'] ?? 'Utilisateur') ?>
                </span>
                <?php if ($reply['is_staff']): ?>
                <span class="staff-badge">ÉQUIPE</span>
                <?php endif; ?>
                <span class="reply-date"><?= date('d/m/Y à H:i', strtotime($reply['created_at'])) ?></span>
            </div>
            <div class="reply-text"><?= e($reply['message']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Formulaire de réponse -->
    <?php if ($ticket['status'] !== 'closed'): ?>
    <div class="reply-form-card">
        <div class="reply-form-header">💬 Ajouter une réponse</div>
        <div class="reply-form-body">
            <form method="POST" action="/tickets/<?= (int)$ticket['id'] ?>/reply">
                <textarea name="message" class="form-control"
                          placeholder="Apporte des précisions ou réponds à l'équipe..."
                          required minlength="5"></textarea>
                <div class="reply-actions">
                    <span style="font-size: 0.82rem; color: var(--text-muted);">Tu recevras une réponse sous 24–48h.</span>
                    <button type="submit" class="btn-reply">📨 Envoyer</button>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="closed-notice">🔒 Ce ticket est fermé. <a href="/tickets/new" style="color: var(--primary);">Ouvrir un nouveau ticket</a></div>
    <?php endif; ?>
</div>

<footer style="text-align:center; padding: 32px; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--border-subtle); margin-top: 60px;">
    <?= SITE_NAME ?> — Serveur Jellyfin privé
</footer>
</body>
</html>
