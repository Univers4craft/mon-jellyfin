<?php include __DIR__ . '/../partials/header.php'; ?>
<?php $pageTitle = 'Support'; ?>
<style>
    :root {
        --primary: #00A4DC;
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
        --shadow-md: 0 4px 16px rgba(0,0,0,0.4);
        --shadow-glow: 0 4px 20px rgba(0,164,220,0.3);
        --gradient-primary: linear-gradient(135deg, #00A4DC, #0055c4);
    }

    .support-container { max-width: 900px; margin: 0 auto; padding: 32px 24px; }

    /* STATS */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 16px;
        margin-bottom: 32px;
    }
    .stat-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-md);
        padding: 20px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
    }
    .stat-card.open::before { background: var(--success); }
    .stat-card.in-progress::before { background: var(--warning); }
    .stat-card.closed::before { background: var(--text-muted); }
    .stat-card.total::before { background: var(--primary); }
    .stat-value { font-size: 2rem; font-weight: 700; color: var(--primary); }
    .stat-card.open .stat-value { color: var(--success); }
    .stat-card.in-progress .stat-value { color: var(--warning); }
    .stat-label { font-size: 0.82rem; color: var(--text-muted); margin-top: 4px; }

    /* HEADER BAR */
    .support-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    .support-header-bar h2 { font-size: 1.2rem; font-weight: 700; }

    /* TICKETS */
    .tickets-list { display: flex; flex-direction: column; gap: 14px; }
    .ticket-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-md);
        padding: 22px;
        position: relative;
        overflow: hidden;
        transition: all 0.2s;
        text-decoration: none;
        display: block;
        color: inherit;
    }
    .ticket-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; bottom: 0;
        width: 4px;
    }
    .ticket-card.status-open::before { background: var(--success); }
    .ticket-card.status-in_progress::before { background: var(--warning); }
    .ticket-card.status-closed::before { background: var(--text-muted); }
    .ticket-card:hover { border-color: var(--border-accent); transform: translateX(4px); }
    .ticket-title { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; }
    .ticket-meta { display: flex; gap: 18px; font-size: 0.82rem; color: var(--text-muted); flex-wrap: wrap; }
    .ticket-meta span { display: flex; align-items: center; gap: 4px; }
    .ticket-excerpt { color: var(--text-secondary); font-size: 0.88rem; line-height: 1.5; margin-top: 10px; }

    /* BADGE */
    .badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
    .badge-open { background: rgba(81,207,102,0.12); color: var(--success); border: 1px solid rgba(81,207,102,0.3); }
    .badge-in_progress { background: rgba(255,169,77,0.12); color: var(--warning); border: 1px solid rgba(255,169,77,0.3); }
    .badge-closed { background: rgba(255,255,255,0.06); color: var(--text-muted); border: 1px solid var(--border-subtle); }
    .badge-low { background: rgba(255,255,255,0.06); color: var(--text-muted); border: 1px solid var(--border-subtle); }
    .badge-normal { background: rgba(0,164,220,0.12); color: var(--info); border: 1px solid rgba(0,164,220,0.2); }
    .badge-high { background: rgba(255,169,77,0.12); color: var(--warning); border: 1px solid rgba(255,169,77,0.3); }

    .empty-state { text-align: center; padding: 60px 20px; color: var(--text-muted); }
    .empty-state .icon { font-size: 3rem; margin-bottom: 16px; }

    .btn-new {
        padding: 10px 22px;
        background: var(--gradient-primary);
        color: #fff;
        border-radius: var(--radius-sm);
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-new:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: var(--shadow-glow); }
</style>
<div class="support-container">
    <div class="page-header">
        <h1>🎫 Support</h1>
        <p>Tes demandes d'assistance auprès de l'équipe du serveur.</p>
    </div>

    <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 20px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php
    $open       = count(array_filter($tickets, fn($t) => $t['status'] === 'open'));
    $inProgress = count(array_filter($tickets, fn($t) => $t['status'] === 'in_progress'));
    $closed     = count(array_filter($tickets, fn($t) => $t['status'] === 'closed'));
    ?>
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-value"><?= count($tickets) ?></div>
            <div class="stat-label">Total</div>
        </div>
        <div class="stat-card open">
            <div class="stat-value"><?= $open ?></div>
            <div class="stat-label">Ouverts</div>
        </div>
        <div class="stat-card in-progress">
            <div class="stat-value"><?= $inProgress ?></div>
            <div class="stat-label">En cours</div>
        </div>
        <div class="stat-card closed">
            <div class="stat-value"><?= $closed ?></div>
            <div class="stat-label">Fermés</div>
        </div>
    </div>

    <div class="support-header-bar">
        <h2>Mes tickets</h2>
        <?php if (!empty($u['jellyfin_user_id'])): ?>
        <a href="/tickets/new" class="btn-new">+ Nouveau ticket</a>
        <?php endif; ?>
    </div>

    <?php if (empty($tickets)): ?>
    <div class="empty-state">
        <div class="icon">📭</div>
        <p>Aucun ticket pour l'instant.</p>
        <?php if (!empty($u['jellyfin_user_id'])): ?>
        <a href="/tickets/new" style="color: var(--primary); text-decoration: none; font-weight: 600;">Créer mon premier ticket →</a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="tickets-list">
        <?php foreach ($tickets as $ticket): ?>
        <a href="/tickets/<?= (int)$ticket['id'] ?>" class="ticket-card status-<?= e($ticket['status']) ?>">
            <div class="ticket-title"><?= e($ticket['subject']) ?></div>
            <div class="ticket-meta">
                <span>🗓 <?= date('d/m/Y', strtotime($ticket['created_at'])) ?></span>
                <span><span class="badge badge-<?= e($ticket['status']) ?>"><?= e($ticket['status']) ?></span></span>
                <span><span class="badge badge-<?= e($ticket['priority']) ?>"><?= e($ticket['priority']) ?></span></span>
                <span>📂 <?= e($ticket['category']) ?></span>
            </div>
            <div class="ticket-excerpt"><?= e(mb_substr($ticket['message'], 0, 140)) . (mb_strlen($ticket['message']) > 140 ? '...' : '') ?></div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<footer style="text-align:center; padding: 32px; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--border-subtle); margin-top: 60px;">
    <?= SITE_NAME ?> — Serveur Jellyfin privé
</footer>
</body>
</html>
