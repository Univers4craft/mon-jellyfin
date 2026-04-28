<?php include __DIR__ . '/partials/header.php'; ?>
<?php $pageTitle = 'Contact & Support'; ?>
<style>
.contact-wrap {
    max-width: 680px;
    margin: 0 auto;
    padding: 40px 24px 80px;
}

.contact-hero {
    text-align: center;
    margin-bottom: 40px;
}
.contact-hero-icon {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, #00A4DC, #AA5CC3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin: 0 auto 20px;
    box-shadow: 0 8px 28px rgba(0,164,220,0.35);
    animation: iconFloat 3.5s ease-in-out infinite;
}
@keyframes iconFloat {
    0%, 100% { transform: translateY(0); }
    50%       { transform: translateY(-6px); }
}
.contact-hero h1 { font-size: 1.8rem; font-weight: 800; margin-bottom: 10px; }
.contact-hero p  { color: var(--text-muted); font-size: 0.95rem; margin: 0; line-height: 1.6; }

.contact-card {
    background: var(--bg-card);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    overflow: hidden;
}
.contact-card-body { padding: 32px; }

.contact-notice {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px 20px;
    background: rgba(0,164,220,0.07);
    border: 1px solid rgba(0,164,220,0.2);
    border-radius: var(--radius-md);
    margin-bottom: 28px;
    font-size: 0.88rem;
    color: var(--text-secondary);
    line-height: 1.55;
}
.contact-notice-icon { font-size: 1.3rem; flex-shrink: 0; margin-top: 1px; }

.subject-options {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-bottom: 6px;
}
@media (max-width: 500px) { .subject-options { grid-template-columns: 1fr; } }

.subject-btn {
    padding: 14px 16px;
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-md);
    color: var(--text-secondary);
    font-size: 0.88rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.18s;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 10px;
}
.subject-btn:hover {
    border-color: rgba(0,164,220,0.4);
    color: var(--primary);
    background: rgba(0,164,220,0.06);
}
.subject-btn.selected {
    border-color: var(--primary);
    background: rgba(0,164,220,0.1);
    color: var(--primary);
    font-weight: 600;
}
.subject-btn .subj-icon { font-size: 1.2rem; }

#subject-input-wrap { margin-top: 10px; display: none; }
#subject-input-wrap.visible { display: block; }

.message-wrap { position: relative; }
.message-counter {
    position: absolute;
    bottom: 12px;
    right: 14px;
    font-size: 0.75rem;
    color: var(--text-muted);
    pointer-events: none;
}
.message-counter.warn { color: #ffa94d; }
.message-counter.over { color: #ff6b6b; }

textarea.form-control {
    min-height: 180px;
    resize: vertical;
    padding-bottom: 36px;
}

.submit-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 24px;
    flex-wrap: wrap;
}
.btn-contact-submit {
    padding: 14px 36px;
    background: linear-gradient(135deg, #00A4DC, #AA5CC3);
    color: #fff;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    overflow: hidden;
}
.btn-contact-submit:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,164,220,0.4); }
.btn-contact-submit:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
.submit-note { font-size: 0.82rem; color: var(--text-muted); }

/* Success state */
.contact-success {
    text-align: center;
    padding: 48px 32px;
}
.success-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(81,207,102,0.12);
    border: 2px solid rgba(81,207,102,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    margin: 0 auto 20px;
    animation: successPop 0.5s cubic-bezier(0.175,0.885,0.32,1.275);
}
@keyframes successPop { 0% { transform: scale(0); } 100% { transform: scale(1); } }
.contact-success h2 { font-size: 1.4rem; font-weight: 800; margin-bottom: 10px; color: #51cf66; }
.contact-success p  { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 24px; }

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--primary);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 600;
    transition: gap 0.2s;
}
.back-link:hover { gap: 12px; }
</style>

<div class="contact-wrap">

    <div class="contact-hero">
        <div class="contact-hero-icon">✉️</div>
        <h1>Nous contacter</h1>
        <p>Tu as une question, un problème ou une suggestion ?<br>
        Écris-nous directement ici, on te répond dès que possible.</p>
    </div>

    <?php if (!empty($flash) && $flash['type'] === 'success'): ?>
    <div class="contact-card">
        <div class="contact-success">
            <div class="success-circle">✓</div>
            <h2>Message envoyé !</h2>
            <p><?= e($flash['msg']) ?></p>
            <a href="/abonnement" class="back-link">← Retour à mon espace</a>
        </div>
    </div>
    <?php else: ?>

    <?php if (!empty($flash) && $flash['type'] === 'error'): ?>
    <div class="alert alert-error" style="margin-bottom: 20px;">
        <?= e($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="contact-card">
        <div class="contact-card-body">
            <div class="contact-notice">
                <span class="contact-notice-icon">💬</span>
                <span>Tu es connecté en tant que <strong><?= e($u['username']) ?></strong>. On pourra te recontacter directement via le serveur.</span>
            </div>

            <form method="post" action="/contact" id="contactForm">
                <?= csrfInput() ?>

                <div class="form-group">
                    <label>Sujet</label>
                    <div class="subject-options">
                        <button type="button" class="subject-btn" data-value="Problème technique" onclick="selectSubject(this)">
                            <span class="subj-icon">🔧</span> Problème technique
                        </button>
                        <button type="button" class="subject-btn" data-value="Question sur mon compte" onclick="selectSubject(this)">
                            <span class="subj-icon">👤</span> Question sur mon compte
                        </button>
                        <button type="button" class="subject-btn" data-value="Demande de contenu" onclick="selectSubject(this)">
                            <span class="subj-icon">🎬</span> Demande de contenu
                        </button>
                        <button type="button" class="subject-btn" data-value="Autre" onclick="selectSubject(this)">
                            <span class="subj-icon">💡</span> Autre
                        </button>
                    </div>
                    <div id="subject-input-wrap">
                        <input type="text" class="form-control" id="subject-custom"
                               placeholder="Précise ton sujet…" maxlength="120">
                    </div>
                    <input type="hidden" name="subject" id="subject-hidden" required>
                </div>

                <div class="form-group">
                    <label for="message">Ton message</label>
                    <div class="message-wrap">
                        <textarea class="form-control" name="message" id="message"
                                  placeholder="Décris ton problème ou ta demande en détail…"
                                  maxlength="5000" required minlength="10"></textarea>
                        <div class="message-counter" id="msgCounter">0 / 5000</div>
                    </div>
                </div>

                <div class="submit-row">
                    <button type="submit" class="btn-contact-submit" id="submitBtn" disabled>
                        Envoyer le message
                    </button>
                    <span class="submit-note">On te répond généralement sous 24–48h.</span>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div style="margin-top: 24px;">
        <a href="/abonnement" class="back-link">← Retour à mon espace</a>
    </div>
</div>

<script>
var selectedSubject = '';

function selectSubject(btn) {
    document.querySelectorAll('.subject-btn').forEach(function (b) { b.classList.remove('selected'); });
    btn.classList.add('selected');
    selectedSubject = btn.dataset.value;

    var wrap = document.getElementById('subject-input-wrap');
    var hidden = document.getElementById('subject-hidden');

    if (selectedSubject === 'Autre') {
        wrap.classList.add('visible');
        var custom = document.getElementById('subject-custom');
        hidden.value = custom.value.trim() || 'Autre';
        custom.oninput = function () {
            hidden.value = this.value.trim() || 'Autre';
            updateSubmit();
        };
        custom.focus();
    } else {
        wrap.classList.remove('visible');
        hidden.value = selectedSubject;
    }
    updateSubmit();
}

function updateSubmit() {
    var subject = document.getElementById('subject-hidden').value.trim();
    var message = document.getElementById('message').value.trim();
    document.getElementById('submitBtn').disabled = subject.length < 3 || message.length < 10;
}

// Message counter
var msgEl = document.getElementById('message');
var counter = document.getElementById('msgCounter');
msgEl.addEventListener('input', function () {
    var len = this.value.length;
    counter.textContent = len.toLocaleString('fr-FR') + ' / 5 000';
    counter.className = 'message-counter' + (len > 4800 ? ' over' : (len > 4000 ? ' warn' : ''));
    updateSubmit();
});

// Prevent submit without subject selection
document.getElementById('contactForm').addEventListener('submit', function (e) {
    var subject = document.getElementById('subject-hidden').value.trim();
    if (!subject || subject.length < 3) {
        e.preventDefault();
        alert('Merci de choisir un sujet avant d\'envoyer.');
    }
});
</script>
</body>
</html>
