<?php include __DIR__ . '/partials/header.php'; ?>
<?php $pageTitle = 'Statut serveur'; ?>
<?php $pageTitle = 'Statut du serveur'; ?>
<style>
/* ── STATUT PAGE ── */
.statut-wrap {
    max-width: 1100px;
    margin: 0 auto;
    padding: 40px 24px 80px;
}

/* Hero status bar */
.hero-status {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 28px 32px;
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    margin-bottom: 36px;
    position: relative;
    overflow: hidden;
}
.hero-status::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at 10% 50%, rgba(0,164,220,0.07) 0%, transparent 60%);
    pointer-events: none;
}
.hero-status.online  { border-color: rgba(81,207,102,0.3); }
.hero-status.offline { border-color: rgba(255,107,107,0.3); }

.status-beacon {
    position: relative;
    width: 24px;
    height: 24px;
    flex-shrink: 0;
}
.status-beacon-core {
    position: absolute;
    inset: 4px;
    border-radius: 50%;
}
.status-beacon-ring {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    opacity: 0;
}
.status-beacon.online .status-beacon-core  { background: #51cf66; box-shadow: 0 0 10px rgba(81,207,102,0.7); }
.status-beacon.online .status-beacon-ring  { border: 2px solid #51cf66; animation: beaconPulse 1.8s ease-out infinite; }
.status-beacon.offline .status-beacon-core { background: #ff6b6b; box-shadow: 0 0 10px rgba(255,107,107,0.5); }

@keyframes beaconPulse {
    0%   { transform: scale(1);   opacity: 0.7; }
    70%  { transform: scale(2.4); opacity: 0; }
    100% { transform: scale(2.4); opacity: 0; }
}

.hero-status-text h2  { font-size: 1.4rem; font-weight: 800; margin: 0 0 4px; }
.hero-status-text p   { color: var(--text-muted); font-size: 0.88rem; margin: 0; }
.hero-status-badge {
    margin-left: auto;
    padding: 8px 20px;
    border-radius: 50px;
    font-size: 0.82rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.hero-status-badge.online  { background: rgba(81,207,102,0.15);  color: #51cf66;  border: 1px solid rgba(81,207,102,0.3); }
.hero-status-badge.offline { background: rgba(255,107,107,0.12); color: #ff6b6b; border: 1px solid rgba(255,107,107,0.3); }

/* Stats grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 36px;
}
@media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr 1fr; } }

.stat-card {
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    padding: 28px 24px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    position: relative;
    overflow: hidden;
    transition: border-color 0.25s, transform 0.25s;
}
.stat-card:hover { border-color: rgba(0,164,220,0.35); transform: translateY(-2px); }
.stat-card::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 0 0 var(--radius-lg) var(--radius-lg);
    opacity: 0;
    transition: opacity 0.25s;
}
.stat-card:hover::after { opacity: 1; }
.stat-card.members::after  { background: linear-gradient(90deg, #00A4DC, #AA5CC3); }
.stat-card.movies::after   { background: linear-gradient(90deg, #f06292, #e91e63); }
.stat-card.series::after   { background: linear-gradient(90deg, #ffa94d, #fd7e14); }
.stat-card.episodes::after { background: linear-gradient(90deg, #74c0fc, #339af0); }

.stat-icon  { font-size: 2rem; margin-bottom: 4px; display: block; }
.stat-value {
    font-size: 3rem;
    font-weight: 900;
    line-height: 1;
    letter-spacing: -0.03em;
    background: linear-gradient(135deg, #ffffff, rgba(255,255,255,0.75));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
.stat-value.unknown { opacity: 0.35; }
.stat-label {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--text-muted);
    margin-top: 2px;
}
.stat-sub { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }

/* Capacity bar */
.capacity-section {
    margin-bottom: 36px;
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    padding: 24px 28px;
}
.capacity-header {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 14px;
}
.capacity-header h3 { font-size: 1rem; font-weight: 700; margin: 0; }
.capacity-pct { font-size: 1.5rem; font-weight: 800; color: var(--primary); }
.capacity-bar-bg {
    height: 10px;
    background: rgba(255,255,255,0.07);
    border-radius: 5px;
    overflow: hidden;
}
.capacity-bar-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 1.2s cubic-bezier(0.25,0.46,0.45,0.94);
    position: relative;
    overflow: hidden;
}
.capacity-bar-fill::after {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 60%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 2s ease-in-out infinite;
}
@keyframes shimmer { to { left: 200%; } }
.capacity-bar-fill.low    { background: linear-gradient(90deg, #51cf66, #69db7c); }
.capacity-bar-fill.medium { background: linear-gradient(90deg, #ffa94d, #fd7e14); }
.capacity-bar-fill.high   { background: linear-gradient(90deg, #ff6b6b, #f03e3e); }
.capacity-legend {
    margin-top: 10px;
    font-size: 0.82rem;
    color: var(--text-muted);
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

/* Section title */
.section-title {
    font-size: 1.1rem;
    font-weight: 800;
    margin: 0 0 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border-subtle);
}

/* Movies grid */
.movies-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 16px;
    margin-bottom: 40px;
}
.movie-card {
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-md);
    padding: 18px 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    transition: all 0.22s;
    position: relative;
    overflow: hidden;
}
.movie-card:hover { border-color: rgba(0,164,220,0.35); transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.4); }
.movie-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, #00A4DC, #AA5CC3);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.25s;
}
.movie-card:hover::before { transform: scaleX(1); }
.movie-emoji  { font-size: 1.8rem; margin-bottom: 4px; }
.movie-title  { font-size: 0.95rem; font-weight: 700; color: var(--text-primary); line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.movie-year   { font-size: 0.78rem; color: var(--text-muted); font-weight: 600; }
.movie-rating { display: inline-flex; align-items: center; gap: 4px; font-size: 0.8rem; color: #ffd43b; font-weight: 700; }
.movie-genres { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.genre-tag    { padding: 2px 8px; background: rgba(255,255,255,0.06); border: 1px solid var(--border-subtle); border-radius: 20px; font-size: 0.72rem; color: var(--text-muted); white-space: nowrap; }
.movie-date   { margin-top: 4px; font-size: 0.74rem; color: var(--text-muted); opacity: 0.7; }

/* Info row */
.info-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 36px;
}
@media (max-width: 700px) { .info-row { grid-template-columns: 1fr; } }
.info-card { background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 20px; }
.info-card-label { font-size: 0.78rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 8px; }
.info-card-value { font-size: 1rem; font-weight: 700; color: var(--text-primary); }
.dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 7px; vertical-align: middle; }
.dot.green  { background: #51cf66; box-shadow: 0 0 6px rgba(81,207,102,0.5); animation: dotPulse 2s infinite; }
.dot.orange { background: #ffa94d; }
.dot.red    { background: #ff6b6b; }
@keyframes dotPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }

/* No data */
.no-data-box { grid-column: 1 / -1; text-align: center; padding: 50px 24px; color: var(--text-muted); }
.no-data-box .nd-icon { font-size: 3rem; margin-bottom: 14px; opacity: 0.4; display: block; }

.statut-footer { text-align: center; padding-top: 32px; border-top: 1px solid var(--border-subtle); color: var(--text-muted); font-size: 0.82rem; }
</style>

<?php
$online   = ((int)($statsRow['plugin_online'] ?? 0)) === 1;
$lastSync = $statsRow['last_sync_at'] ?? null;
$isFresh  = $lastSync && (time() - strtotime($lastSync)) <= CAPACITY_STALE_SECONDS;
$statusClass = ($online && $isFresh) ? 'online' : 'offline';

$memberCount  = (int)($statsRow['jellyfin_total_users'] ?? 0);
$maxMembers   = (int)($statsRow['max_members'] ?? 0);
$movieCount   = (int)($statsRow['movie_count']   ?? 0);
$seriesCount  = (int)($statsRow['series_count']  ?? 0);
$episodeCount = (int)($statsRow['episode_count'] ?? 0);
$mediaKnown   = !empty($statsRow['media_updated_at']);

$pct      = $maxMembers > 0 ? min(100, round(($memberCount / $maxMembers) * 100)) : 0;
$barClass = $pct < 60 ? 'low' : ($pct < 85 ? 'medium' : 'high');

$jfVersion = $jellyfinPublicInfo['Version'] ?? null;
?>

<div class="statut-wrap">

    <!-- Hero -->
    <div class="hero-status <?= $statusClass ?>">
        <div class="status-beacon <?= $statusClass ?>">
            <div class="status-beacon-core"></div>
            <div class="status-beacon-ring"></div>
        </div>
        <div class="hero-status-text">
            <h2><?= $statusClass === 'online' ? 'Serveur opérationnel' : 'Serveur indisponible' ?></h2>
            <p>
                <?php if ($statusClass === 'online'): ?>
                    Dernière synchronisation : <?= $lastSync ? date('d/m/Y à H:i', strtotime($lastSync)) : '—' ?>
                <?php else: ?>
                    Le plugin de synchronisation ne répond plus ou n'est pas encore démarré.
                <?php endif; ?>
            </p>
        </div>
        <div class="hero-status-badge <?= $statusClass ?>">
            <?= $statusClass === 'online' ? '✓ En ligne' : '✗ Hors ligne' ?>
        </div>
    </div>

    <!-- Chiffres clés -->
    <div class="stats-grid">
        <div class="stat-card members">
            <span class="stat-icon">👥</span>
            <div class="stat-value" data-target="<?= ($online && $isFresh) ? $memberCount : '' ?>">
                <?= ($online && $isFresh) ? $memberCount : '—' ?>
            </div>
            <div class="stat-label">Membres</div>
            <?php if ($online && $isFresh && $maxMembers > 0): ?>
            <div class="stat-sub">sur <?= $maxMembers ?> places</div>
            <?php endif; ?>
        </div>
        <div class="stat-card movies">
            <span class="stat-icon">🎬</span>
            <div class="stat-value <?= $mediaKnown ? '' : 'unknown' ?>" data-target="<?= $mediaKnown ? $movieCount : '' ?>">
                <?= $mediaKnown ? number_format($movieCount, 0, ',', ' ') : '—' ?>
            </div>
            <div class="stat-label">Films</div>
            <?php if ($mediaKnown && $movieCount > 0): ?>
            <div class="stat-sub">dans la médiathèque</div>
            <?php endif; ?>
        </div>
        <div class="stat-card series">
            <span class="stat-icon">📺</span>
            <div class="stat-value <?= $mediaKnown ? '' : 'unknown' ?>" data-target="<?= $mediaKnown ? $seriesCount : '' ?>">
                <?= $mediaKnown ? number_format($seriesCount, 0, ',', ' ') : '—' ?>
            </div>
            <div class="stat-label">Séries</div>
            <?php if ($mediaKnown && $seriesCount > 0): ?>
            <div class="stat-sub">disponibles</div>
            <?php endif; ?>
        </div>
        <div class="stat-card episodes">
            <span class="stat-icon">🎞️</span>
            <div class="stat-value <?= $mediaKnown ? '' : 'unknown' ?>" data-target="<?= $mediaKnown ? $episodeCount : '' ?>">
                <?= $mediaKnown ? number_format($episodeCount, 0, ',', ' ') : '—' ?>
            </div>
            <div class="stat-label">Épisodes</div>
            <?php if ($mediaKnown && $episodeCount > 0): ?>
            <div class="stat-sub">au total</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Capacité -->
    <?php if ($online && $isFresh && $maxMembers > 0): ?>
    <div class="capacity-section">
        <div class="capacity-header">
            <h3>🧮 Capacité du serveur</h3>
            <span class="capacity-pct"><?= $pct ?>%</span>
        </div>
        <div class="capacity-bar-bg">
            <div class="capacity-bar-fill <?= $barClass ?>" style="width:0%" data-width="<?= $pct ?>%"></div>
        </div>
        <div class="capacity-legend">
            <span><?= $memberCount ?> membre<?= $memberCount > 1 ? 's' : '' ?> actif<?= $memberCount > 1 ? 's' : '' ?></span>
            <span><?= max(0, $maxMembers - $memberCount) ?> place<?= ($maxMembers - $memberCount) > 1 ? 's' : '' ?> disponible<?= ($maxMembers - $memberCount) > 1 ? 's' : '' ?></span>
            <?php if ($pct >= 100): ?>
            <span style="color:#ff6b6b;font-weight:700;">🔒 Complet</span>
            <?php elseif ($pct >= 85): ?>
            <span style="color:#ffa94d;">⚠️ Presque complet</span>
            <?php else: ?>
            <span style="color:#51cf66;">✓ Places disponibles</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Films récents -->
    <div class="section-title">🆕 Récemment ajoutés</div>
    <?php if (!empty($recentMovies)): ?>
    <div class="movies-grid">
        <?php foreach ($recentMovies as $mv):
            $mvTitle  = htmlspecialchars((string)($mv['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $mvYear   = (int)($mv['year'] ?? 0);
            $mvRating = $mv['rating'] ?? null;
            $mvGenres = is_array($mv['genres'] ?? null) ? $mv['genres'] : [];
            $mvDate   = $mv['dateAdded'] ?? '';
            $mvLabel  = '';
            if ($mvDate) {
                $ts = strtotime($mvDate);
                if ($ts) {
                    $diff = time() - $ts;
                    if ($diff < 86400)        $mvLabel = "Ajouté aujourd'hui";
                    elseif ($diff < 172800)   $mvLabel = "Ajouté hier";
                    elseif ($diff < 604800)   $mvLabel = "Il y a " . floor($diff/86400) . " j";
                    elseif ($diff < 2592000)  $mvLabel = "Il y a " . floor($diff/604800) . " sem.";
                    elseif ($diff < 31536000) $mvLabel = "Il y a " . floor($diff/2592000) . " mois";
                    else                      $mvLabel = date('d/m/Y', $ts);
                }
            }
        ?>
        <div class="movie-card">
            <div class="movie-emoji">🎬</div>
            <div class="movie-title"><?= $mvTitle ?></div>
            <div class="movie-year">
                <?= $mvYear > 0 ? $mvYear : '' ?>
                <?php if ($mvRating !== null && $mvRating > 0): ?>
                <span class="movie-rating">⭐ <?= $mvRating ?>/10</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($mvGenres)): ?>
            <div class="movie-genres">
                <?php foreach (array_slice($mvGenres, 0, 3) as $g): ?>
                <span class="genre-tag"><?= htmlspecialchars($g, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($mvLabel): ?>
            <div class="movie-date"><?= $mvLabel ?></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="movies-grid">
        <div class="no-data-box">
            <span class="nd-icon">🎬</span>
            <?php if (!$mediaKnown): ?>
            <p>Les statistiques de médiathèque arrivent dans quelques instants…<br>
            <small>Le plugin synchronise les données toutes les 5 minutes.</small></p>
            <?php else: ?>
            <p>Aucun film dans la médiathèque pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Infos techniques -->
    <div class="info-row">
        <div class="info-card">
            <div class="info-card-label">État du plugin</div>
            <div class="info-card-value">
                <?php if ($online && $isFresh): ?>
                <span class="dot green"></span>Actif &amp; synchronisé
                <?php elseif ($online): ?>
                <span class="dot orange"></span>En ligne (sync ancienne)
                <?php else: ?>
                <span class="dot red"></span>Hors ligne
                <?php endif; ?>
            </div>
        </div>
        <div class="info-card">
            <div class="info-card-label">Version Jellyfin</div>
            <div class="info-card-value"><?= $jfVersion ? e($jfVersion) : '—' ?></div>
        </div>
        <div class="info-card">
            <div class="info-card-label">Accès au contenu</div>
            <div class="info-card-value">Sur invitation uniquement</div>
        </div>
    </div>

    <?php if ($u): ?>
    <div style="text-align:center; margin-top: 8px; margin-bottom: 36px;">
        <a href="/go-jellyfin" class="btn-primary" style="text-decoration:none;">🎬 Accéder à Jellyfin</a>
    </div>
    <?php endif; ?>

    <div class="statut-footer">
        <p><?= SITE_NAME ?> — Serveur Jellyfin privé &nbsp;·&nbsp; Stats actualisées toutes les 5 minutes</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Animate numbers
    document.querySelectorAll('.stat-value[data-target]').forEach(function (el) {
        var target = parseInt(el.dataset.target, 10);
        if (isNaN(target) || target === 0) return;
        var duration = 1000;
        var start = performance.now();
        el.textContent = '0';
        (function step(now) {
            var p = Math.min((now - start) / duration, 1);
            var ease = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * ease).toLocaleString('fr-FR');
            if (p < 1) requestAnimationFrame(step);
            else el.textContent = target.toLocaleString('fr-FR');
        })(start);
    });

    // Animate capacity bar
    document.querySelectorAll('.capacity-bar-fill[data-width]').forEach(function (bar) {
        var w = bar.dataset.width;
        setTimeout(function () { bar.style.width = w; }, 150);
    });

    // Stagger movie cards entrance
    document.querySelectorAll('.movie-card').forEach(function (card, i) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(16px)';
        setTimeout(function () {
            card.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 80 + i * 55);
    });
});
</script>
</body>
</html>
