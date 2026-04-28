<?php
/**
 * ========================================
 * JELLYFIN BRIDGE SITE — Routeur principal
 * ========================================
 * Routeur PHP single-file pour le site d'accès Jellyfin.
 * Toutes les routes sont gérées ici.
 */

// Servir les fichiers statiques directement (PHP built-in server)
if (PHP_SAPI === 'cli-server') {
    $staticFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($staticFile !== __FILE__ && is_file($staticFile)) {
        return false; // Laisser le serveur PHP servir le fichier
    }
}

// ===== CONFIGURATION =====
define('SITE_NAME', getenv('SITE_NAME') ?: 'MonServeur');
define('SITE_URL', getenv('SITE_URL') ?: 'http://127.0.0.1:8000');
define('BASE_URL', '/');

// Jellyfin
define('JELLYFIN_URL', getenv('JELLYFIN_URL') ?: 'http://localhost:8096');
define('JELLYFIN_DIRECT_URL', getenv('JELLYFIN_DIRECT_URL') ?: 'http://localhost:8096');
define('JELLYFIN_ACCESS_URL', getenv('JELLYFIN_ACCESS_URL') ?: 'https://moncompte.mon-jellyfin.fr');
define('PLUGIN_SECRET', getenv('PLUGIN_SECRET') ?: 'changeme_secret_key');
define('PLUGIN_API_TOKEN', getenv('PLUGIN_API_TOKEN') ?: 'changeme_api_token');
define('DEFAULT_MAX_MEMBERS', (int) (getenv('DEFAULT_MAX_MEMBERS') ?: 10));
define('DEFAULT_MAX_REFERRAL_CODES', (int) (getenv('DEFAULT_MAX_REFERRAL_CODES') ?: 3));
define('CAPACITY_STALE_SECONDS', (int) (getenv('CAPACITY_STALE_SECONDS') ?: 300));

// DB (SQLite — fichier local, pas de serveur requis)
define('DB_PATH', __DIR__ . '/../database/jellyfin_site.db');

// ===== SESSION SÉCURISÉE =====
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '7200');
session_start();

// ===== HEADERS DE SÉCURITÉ =====
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, noai, noimageai');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header('X-XSS-Protection: 1; mode=block');

// ===== HELPERS =====
function redirect(string $url, string $flash = '', string $type = 'error'): never {
    if ($flash) {
        $_SESSION['flash'] = ['msg' => $flash, 'type' => $type];
    }
    header('Location: ' . $url);
    exit;
}

function flash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ===== SÉCURITÉ : IP réelle =====
function getRealIp(): string {
    // On ne fait confiance qu'à REMOTE_ADDR pour éviter les spoofs X-Forwarded-For
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// ===== SÉCURITÉ : Rate limiting (SQLite) =====
function rateLimitCheck(string $action, string $ip, int $maxAttempts, int $windowSeconds): bool {
    $db = db();
    $now = time();
    $windowStart = $now - $windowSeconds;

    // Supprimer les entrées expirées pour cette action+ip
    $db->prepare("DELETE FROM rate_limits WHERE action = ? AND ip = ? AND window_start < ?")
       ->execute([$action, $ip, $windowStart]);

    $stmt = $db->prepare("SELECT attempts FROM rate_limits WHERE action = ? AND ip = ? LIMIT 1");
    $stmt->execute([$action, $ip]);
    $row = $stmt->fetch();

    if (!$row) {
        $db->prepare("INSERT INTO rate_limits (action, ip, attempts, window_start) VALUES (?, ?, 1, ?)")
           ->execute([$action, $ip, $now]);
        return true;
    }

    if ((int) $row['attempts'] >= $maxAttempts) {
        return false; // Bloqué
    }

    $db->prepare("UPDATE rate_limits SET attempts = attempts + 1 WHERE action = ? AND ip = ?")
       ->execute([$action, $ip]);
    return true;
}

// ===== SÉCURITÉ : CSRF =====
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfInput(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void {
    $token = trim((string) ($_POST['_csrf'] ?? ''));
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        die('Requête invalide (protection CSRF). Rechargez la page et réessayez.');
    }
}

function normalizeMemberUsername(string $username): string {
    $username = trim($username);
    if ($username === '') {
        return 'membre';
    }

    return preg_replace('/\s+/', ' ', $username) ?: 'membre';
}

function nextAvailableUsername(PDO $db, string $preferredUsername, ?string $excludeUserId = null): string {
    $base = normalizeMemberUsername($preferredUsername);
    $candidate = $base;
    $suffix = 2;

    while (true) {
        if ($excludeUserId === null) {
            $stmt = $db->prepare("SELECT id FROM users WHERE lower(username) = lower(?) LIMIT 1");
            $stmt->execute([$candidate]);
        } else {
            $stmt = $db->prepare("SELECT id FROM users WHERE lower(username) = lower(?) AND id != ? LIMIT 1");
            $stmt->execute([$candidate, $excludeUserId]);
        }

        if (!$stmt->fetch()) {
            return $candidate;
        }

        $candidate = $base . '-' . $suffix;
        $suffix++;
    }
}

function nextAvailableEmail(PDO $db, string $preferredEmail, string $jellyfinUserId): string {
    $email = strtolower(trim($preferredEmail));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = 'jellyfin-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $jellyfinUserId) . '@local.bridge';
    }

    $candidate = $email;
    $suffix = 2;

    while (true) {
        $stmt = $db->prepare("SELECT id FROM users WHERE lower(email) = lower(?) LIMIT 1");
        $stmt->execute([$candidate]);
        if (!$stmt->fetch()) {
            return $candidate;
        }

        $parts = explode('@', $email, 2);
        $local = $parts[0] ?? 'jellyfin';
        $domain = $parts[1] ?? 'local.bridge';
        $candidate = $local . '-' . $suffix . '@' . $domain;
        $suffix++;
    }
}

function ensureMemberForJellyfinIdentity(string $jellyfinUserId, string $username = '', string $email = ''): ?array {
    $jellyfinUserId = trim($jellyfinUserId);
    if ($jellyfinUserId === '') {
        return null;
    }

    $db = db();
    $username = normalizeMemberUsername($username);
    $email = strtolower(trim($email));

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($username === 'membre') {
            $username = normalizeMemberUsername($email);
        }
        $email = '';
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE jellyfin_user_id = ? LIMIT 1");
    $stmt->execute([$jellyfinUserId]);
    $member = $stmt->fetch();
    if ($member) {
        $updatedUsername = nextAvailableUsername($db, $username !== 'membre' ? $username : $member['username'], (string) $member['id']);
        $updatedEmail = $member['email'];
        if ($email !== '' && strcasecmp($member['email'], $email) !== 0) {
            $updatedEmail = nextAvailableEmail($db, $email, $jellyfinUserId);
        }

        $db->prepare(
            "UPDATE users
             SET username = ?, email = ?, status = 'approved', membership_duration = 'lifetime', jellyfin_user_id = ?
             WHERE id = ?"
        )->execute([$updatedUsername, $updatedEmail, $jellyfinUserId, $member['id']]);

        $stmt->execute([$jellyfinUserId]);
        return $stmt->fetch() ?: null;
    }

    if ($email !== '') {
        $linkStmt = $db->prepare("SELECT * FROM users WHERE lower(email) = lower(?) AND jellyfin_user_id IS NULL LIMIT 1");
        $linkStmt->execute([$email]);
        $member = $linkStmt->fetch();
        if ($member) {
            $updatedUsername = nextAvailableUsername($db, $username !== 'membre' ? $username : $member['username'], (string) $member['id']);
            $db->prepare(
                "UPDATE users
                 SET username = ?, jellyfin_user_id = ?, status = 'approved', membership_duration = 'lifetime'
                 WHERE id = ?"
            )->execute([$updatedUsername, $jellyfinUserId, $member['id']]);

            $stmt->execute([$jellyfinUserId]);
            return $stmt->fetch() ?: null;
        }
    }

    if ($username !== 'membre') {
        $linkStmt = $db->prepare("SELECT * FROM users WHERE lower(username) = lower(?) AND jellyfin_user_id IS NULL LIMIT 1");
        $linkStmt->execute([$username]);
        $member = $linkStmt->fetch();
        if ($member) {
            $updatedEmail = $member['email'];
            if ($email !== '' && strcasecmp($member['email'], $email) !== 0) {
                $updatedEmail = nextAvailableEmail($db, $email, $jellyfinUserId);
            }

            $db->prepare(
                "UPDATE users
                 SET email = ?, jellyfin_user_id = ?, status = 'approved', membership_duration = 'lifetime'
                 WHERE id = ?"
            )->execute([$updatedEmail, $jellyfinUserId, $member['id']]);

            $stmt->execute([$jellyfinUserId]);
            return $stmt->fetch() ?: null;
        }
    }

    $finalUsername = nextAvailableUsername($db, $username !== 'membre' ? $username : ('membre-' . substr($jellyfinUserId, 0, 8)));
    $finalEmail = nextAvailableEmail($db, $email, $jellyfinUserId);
    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);

    $db->prepare(
        "INSERT INTO users (username, email, password, status, jellyfin_user_id, membership_duration)
         VALUES (?, ?, ?, 'approved', ?, 'lifetime')"
    )->execute([$finalUsername, $finalEmail, $randomPassword, $jellyfinUserId]);

    $stmt->execute([$jellyfinUserId]);
    return $stmt->fetch() ?: null;
}

function currentRequestScheme(): string {
    $forwardedProto = trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwardedProto !== '') {
        return explode(',', $forwardedProto)[0] === 'https' ? 'https' : 'http';
    }

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return 'https';
    }

    $requestScheme = trim((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));
    if ($requestScheme !== '') {
        return $requestScheme === 'https' ? 'https' : 'http';
    }

    return 'http';
}

function currentRequestHostName(): string {
    $httpHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($httpHost !== '') {
        return preg_replace('/:\d+$/', '', $httpHost) ?: 'localhost';
    }

    $siteHost = parse_url(SITE_URL, PHP_URL_HOST);
    return is_string($siteHost) && $siteHost !== '' ? $siteHost : 'localhost';
}

function publicJellyfinBaseUrl(): string {
    $configured = trim(JELLYFIN_ACCESS_URL);
    $configuredHost = parse_url($configured, PHP_URL_HOST);

    if (is_string($configuredHost) && $configuredHost !== '' && !in_array($configuredHost, ['localhost', '127.0.0.1', 'jellyfin', 'site-web'], true)) {
        return rtrim($configured, '/');
    }

    return currentRequestScheme() . '://' . currentRequestHostName() . ':8096';
}

function normalizeJellyfinBrowserUrl(?string $url): string {
    $fallback = publicJellyfinBaseUrl();
    if (!$url) {
        return $fallback;
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
        return $fallback;
    }

    $host = $parts['host'] ?? '';
    if (!in_array($host, ['localhost', '127.0.0.1', 'jellyfin', 'site-web'], true)) {
        return $url;
    }

    $fallbackParts = parse_url($fallback) ?: [];
    $scheme = $fallbackParts['scheme'] ?? 'http';
    $fallbackHost = $fallbackParts['host'] ?? currentRequestHostName();
    $port = isset($fallbackParts['port']) ? ':' . $fallbackParts['port'] : '';
    $path = $parts['path'] ?? '';
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

    return $scheme . '://' . $fallbackHost . $port . $path . $query . $fragment;
}

function clampInt(int $value, int $min, int $max): int {
    if ($value < $min) {
        return $min;
    }
    if ($value > $max) {
        return $max;
    }
    return $value;
}

function getServerLimits(): array {
    $row = db()->query("SELECT max_members, max_referral_codes FROM site_runtime_stats WHERE id = 1 LIMIT 1")->fetch();

    $maxMembers = (int) ($row['max_members'] ?? DEFAULT_MAX_MEMBERS);
    $maxReferralCodes = (int) ($row['max_referral_codes'] ?? DEFAULT_MAX_REFERRAL_CODES);

    return [
        'maxMembers' => clampInt($maxMembers, 1, 100000),
        'maxReferralCodes' => clampInt($maxReferralCodes, 1, 50),
    ];
}

// ===== BASE DE DONNÉES =====
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        try {
            $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;');
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erreur de connexion à la base de données : ' . $e->getMessage());
        }
    }
    return $pdo;
}

// ===== INITIALISATION DES TABLES =====
function initDb(): void {
    $db = db();

    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'user',
        status TEXT DEFAULT 'approved',
        jellyfin_user_id TEXT DEFAULT NULL,
        membership_duration TEXT DEFAULT 'lifetime',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS invitation_codes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        is_active INTEGER DEFAULT 1,
        max_uses INTEGER DEFAULT 1,
        used_count INTEGER DEFAULT 0,
        expires_at DATETIME DEFAULT NULL,
        created_by_user_id INTEGER DEFAULT NULL,
        created_source TEXT DEFAULT 'admin',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status TEXT DEFAULT 'open',
        priority TEXT DEFAULT 'normal',
        category TEXT DEFAULT 'general',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS ticket_replies (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL,
        user_id INTEGER DEFAULT NULL,
        message TEXT NOT NULL,
        is_staff INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS pending_jellyfin_provisioning (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        username TEXT NOT NULL,
        email TEXT NOT NULL,
        plain_password TEXT NOT NULL,
        status TEXT DEFAULT 'pending',
        attempt_count INTEGER DEFAULT 0,
        last_error TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE INDEX IF NOT EXISTS idx_pending_jellyfin_status_created
               ON pending_jellyfin_provisioning(status, created_at)");

    $db->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        username TEXT NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status TEXT DEFAULT 'new',
        admin_reply TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS site_runtime_stats (
        id INTEGER PRIMARY KEY CHECK (id = 1),
        jellyfin_total_users INTEGER DEFAULT 0,
        max_members INTEGER DEFAULT 10,
        max_referral_codes INTEGER DEFAULT 3,
        plugin_online INTEGER DEFAULT 0,
        last_sync_at DATETIME DEFAULT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Migration légère pour anciennes bases
    $columns = $db->query("PRAGMA table_info(site_runtime_stats)")->fetchAll();
    $colNames = array_column($columns, 'name');
    if (!in_array('max_referral_codes', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN max_referral_codes INTEGER DEFAULT 3");
    }
    if (!in_array('movie_count', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN movie_count INTEGER DEFAULT 0");
    }
    if (!in_array('series_count', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN series_count INTEGER DEFAULT 0");
    }
    if (!in_array('episode_count', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN episode_count INTEGER DEFAULT 0");
    }
    if (!in_array('recent_movies_json', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN recent_movies_json TEXT DEFAULT NULL");
    }
    if (!in_array('media_updated_at', $colNames)) {
        $db->exec("ALTER TABLE site_runtime_stats ADD COLUMN media_updated_at DATETIME DEFAULT NULL");
    }

    $db->exec("INSERT OR IGNORE INTO site_runtime_stats (id, jellyfin_total_users, max_members, max_referral_codes, plugin_online)
               VALUES (1, 0, 10, 3, 0)");

    // Table rate limiting anti brute-force
    $db->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        action TEXT NOT NULL,
        ip TEXT NOT NULL,
        attempts INTEGER DEFAULT 1,
        window_start INTEGER NOT NULL,
        PRIMARY KEY (action, ip)
    )");

    // Seed code initial
    $count = $db->query("SELECT COUNT(*) FROM invitation_codes")->fetchColumn();
    if ($count == 0) {
        $db->exec("INSERT INTO invitation_codes (code, is_active, max_uses, created_source)
                   VALUES ('INVITE-LOCAL-2026', 1, 100, 'seed')");
    }
}

try { initDb(); } catch (Throwable $e) { /* DB indisponible, on continue */ }

// ===== AUTH CLASS =====
class Auth {
    public static function user(): ?array {
        if (!isset($_SESSION['user_id'])) return null;
        static $cache = null;
        if ($cache === null) {
            $stmt = db()->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$_SESSION['user_id']]);
            $cache = $stmt->fetch() ?: null;
        }
        return $cache;
    }

    public static function requireLogin(): void {
        if (!self::user()) redirect('/login');
    }

    public static function login(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
    }

    public static function logout(): void {
        session_destroy();
    }
}

function isAdminUser(?array $user): bool {
    if (!$user) {
        return false;
    }

    return strtolower((string) ($user['role'] ?? 'user')) === 'admin';
}

function requireAdminUser(?array $user = null): array {
    $user = $user ?? Auth::user();
    if (!$user) {
        redirect('/go-jellyfin');
    }
    if (!isAdminUser($user)) {
        redirect('/abonnement', 'Acces reserve aux administrateurs Jellyfin.', 'error');
    }

    return $user;
}

// ===== JELLYFIN BRIDGE =====
class JellyfinBridge {
    private static function apiCall(string $method, string $path, array $body = []): ?array {
        $url = JELLYFIN_URL . $path;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-MediaBrowser-Token: ' . PLUGIN_API_TOKEN,
            ],
        ]);
        if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300 && $resp) {
            return json_decode($resp, true) ?? ['_ok' => true];
        }
        return null;
    }

    private static function pluginSignedCall(string $method, string $path, array $body = []): ?array {
        $url = JELLYFIN_URL . $path;
        $json = $body ? json_encode($body) : '';
        $ts = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $canonical = strtoupper($method) . "\n" . $path . "\n" . $ts . "\n" . $nonce . "\n" . $json;
        $sig = hash_hmac('sha256', $canonical, PLUGIN_SECRET);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Bridge-Key: ' . PLUGIN_API_TOKEN,
                'X-Bridge-Ts: ' . $ts,
                'X-Bridge-Nonce: ' . $nonce,
                'X-Bridge-Signature: ' . $sig,
            ],
        ]);
        if ($json !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $resp) {
            return json_decode($resp, true) ?? ['_ok' => true];
        }

        return null;
    }

    public static function isAvailable(): bool {
        $r = self::apiCall('GET', '/System/Info/Public');
        return $r !== null;
    }

    public static function provisionAccount(string $username, string $password, string $email): ?string {
        // Priorite au plugin MonJellyfinBridge
        $bridgePayload = [
            'Action' => 'create_or_update_user',
            'Email' => $email,
            'DisplayName' => $username,
            'Password' => $password,
            'IsActive' => true,
        ];
        $r = self::pluginSignedCall('POST', '/MonJellyfinBridge/account', $bridgePayload);
        if ($r && !empty($r['Ok']) && !empty($r['JellyfinUserId'])) {
            return $r['JellyfinUserId'];
        }

        // Fallback : essayer l'API native Jellyfin
        $r2 = self::apiCall('POST', '/Users/New', ['Name' => $username, 'Password' => $password]);
        return $r2['Id'] ?? null;
    }

    public static function resolveSsoUrl(int $userId): ?string {
        $stmt = db()->prepare("SELECT jellyfin_user_id, username FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $u = $stmt->fetch();
        if (!$u || !$u['jellyfin_user_id']) return null;

        $r = self::pluginSignedCall('POST', '/MonJellyfinBridge/sso', [
            'Action' => 'sso',
            'JellyfinUserId' => $u['jellyfin_user_id'],
            'DisplayName' => $u['username'],
        ]);
        if ($r && !empty($r['ok']) && !empty($r['url'])) {
            return $r['url'];
        }

        return null;
    }
}

function jellyfinUserFromToken(string $token): ?array {
    $token = trim($token);
    if ($token === '') return null;

    $baseUrls = array_values(array_unique(array_filter([
        rtrim(JELLYFIN_URL, '/'),
        rtrim(JELLYFIN_DIRECT_URL, '/'),
    ])));

    $headerSets = [
        [
            'Accept: application/json',
            'X-MediaBrowser-Token: ' . $token,
        ],
        [
            'Accept: application/json',
            'X-Emby-Token: ' . $token,
        ],
        [
            'Accept: application/json',
            'Authorization: MediaBrowser Token="' . addslashes($token) . '"',
        ],
    ];

    foreach ($baseUrls as $baseUrl) {
        foreach ($headerSets as $headers) {
            $ch = curl_init($baseUrl . '/Users/Me');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => $headers,
            ]);

            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code < 200 || $code >= 300 || !$resp) {
                continue;
            }

            $data = json_decode($resp, true);
            if (is_array($data) && !empty($data['Id'])) {
                return $data;
            }
        }
    }

    return null;
}

function getCapacitySnapshot(): array {
    $db = db();
    $row = $db->query("SELECT jellyfin_total_users, max_members, plugin_online, last_sync_at FROM site_runtime_stats WHERE id = 1 LIMIT 1")
              ->fetch();

    $limits = getServerLimits();

    $total = (int) ($row['jellyfin_total_users'] ?? 0);
    $max = $limits['maxMembers'];

    $pluginOnline = ((int) ($row['plugin_online'] ?? 0)) === 1;
    $lastSync = $row['last_sync_at'] ?? null;
    $isFresh = false;
    if (!empty($lastSync)) {
        $ts = strtotime((string) $lastSync);
        $isFresh = $ts !== false && (time() - $ts) <= CAPACITY_STALE_SECONDS;
    }

    $known = $pluginOnline && $isFresh;
    return [
        'total' => $total,
        'max' => $max,
        'known' => $known,
        'full' => $known && $total >= $max,
    ];
}

function getRegistrationContext(): array {
    $capacity = getCapacitySnapshot();
    $jellyfinAvailable = JellyfinBridge::isAvailable();

    if (!$capacity['known']) {
        return [
            'open' => false,
            'reason' => 'unknown',
            'message' => 'Desole, l etat du serveur est indisponible pour le moment.',
            'capacity' => $capacity,
            'jellyfinAvailable' => true,
        ];
    }

    if ($capacity['full']) {
        return [
            'open' => false,
            'reason' => 'full',
            'message' => 'Serveur complet, desole il y a trop de personnes pour le moment.',
            'capacity' => $capacity,
            'jellyfinAvailable' => true,
        ];
    }

    if (!$jellyfinAvailable) {
        return [
            'open' => true,
            'reason' => 'degraded',
            'message' => 'Le service Jellyfin est momentanement indisponible. L inscription reste possible, la liaison Jellyfin sera finalisee des le retour du service.',
            'capacity' => $capacity,
            'jellyfinAvailable' => false,
        ];
    }

    return [
        'open' => true,
        'reason' => 'ok',
        'message' => '',
        'capacity' => $capacity,
        'jellyfinAvailable' => true,
    ];
}

// ===== CONSOMMER UN CODE =====
$consumeInvitationCode = function(string $code): bool {
    $db = db();
    $stmt = $db->prepare(
                "UPDATE invitation_codes SET used_count = used_count + 1
                 WHERE code = ? AND is_active = 1 AND used_count < max_uses
                     AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)"
    );
    $stmt->execute([$code]);
    return $stmt->rowCount() > 0;
};

// ===== VÉRIFICATION SIGNATURE PLUGIN =====
$verifyBridgeSignature = function(): void {
    $body = file_get_contents('php://input') ?: '';
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $query = parse_url($uri, PHP_URL_QUERY);
    $pathWithQuery = $path . ($query ? ('?' . $query) : '');

    // Protocole actuel plugin (X-Bridge-Key/Ts/Nonce/Signature)
    $key = $_SERVER['HTTP_X_BRIDGE_KEY'] ?? '';
    $ts = $_SERVER['HTTP_X_BRIDGE_TS'] ?? '';
    $nonce = $_SERVER['HTTP_X_BRIDGE_NONCE'] ?? '';
    $sig = $_SERVER['HTTP_X_BRIDGE_SIGNATURE'] ?? '';

    if ($key !== '' || $sig !== '') {
        if ($key !== PLUGIN_API_TOKEN || $ts === '' || $nonce === '' || $sig === '') {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $now = time();
        if (!ctype_digit($ts) || abs($now - (int) $ts) > 180) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $canonical = $method . "\n" . $pathWithQuery . "\n" . $ts . "\n" . $nonce . "\n" . $body;
        $expected = hash_hmac('sha256', $canonical, PLUGIN_SECRET);
        if (!hash_equals($expected, strtolower($sig))) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        return;
    }

    // Fallback protocole legacy
    $legacyToken = $_SERVER['HTTP_X_BRIDGE_TOKEN'] ?? '';
    $legacySig = $_SERVER['HTTP_X_BRIDGE_SIG'] ?? '';
    $legacyExpected = hash_hmac('sha256', $method . $path . $body, PLUGIN_SECRET);
    if (!hash_equals($legacyExpected, $legacySig) || $legacyToken !== PLUGIN_API_TOKEN) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
};

// ===== ROUTEUR =====
$method = $_SERVER['REQUEST_METHOD'];
$uri    = $_SERVER['REQUEST_URI'];
$path   = parse_url($uri, PHP_URL_PATH);

// Bloquer tout l'espace admin
if (str_starts_with($path, '/admin')) {
    redirect('/', 'Accès non autorisé.', 'error');
}

// ==== ROUTES ====

// ——— Page d'accueil ———
if ($path === '/' && $method === 'GET') {
    $flash = flash();
    $registration = getRegistrationContext();
    $capacity = $registration['capacity'];
    include __DIR__ . '/../views/home.php';
    exit;
}

if ($path === '/robots.txt' && $method === 'GET') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nDisallow: /\n\n";
    echo "User-agent: GPTBot\nDisallow: /\n";
    echo "User-agent: ChatGPT-User\nDisallow: /\n";
    echo "User-agent: Google-Extended\nDisallow: /\n";
    echo "User-agent: CCBot\nDisallow: /\n";
    exit;
}

// ——— Login/Logout (désactivés : accès direct Jellyfin) ———
if (($path === '/login' || $path === '/logout') && in_array($method, ['GET', 'POST'], true)) {
    if ($path === '/logout') {
        Auth::logout();
    }
    redirect('/go-jellyfin');
}

// ——— Register GET ———
if ($path === '/register' && $method === 'GET') {
    if (Auth::user()) redirect('/go-jellyfin');
    $flash = flash();
    $registration = getRegistrationContext();
    $capacity = $registration['capacity'];
    include __DIR__ . '/../views/auth/register.php';
    exit;
}

// ——— Register Success GET ———
if ($path === '/register/success' && $method === 'GET') {
    $registrationSuccess = $_SESSION['registration_success'] ?? null;
    if (!is_array($registrationSuccess)) {
        redirect('/register');
    }

    unset($_SESSION['registration_success']);
    include __DIR__ . '/../views/auth/success.php';
    exit;
}

// ——— Register POST ———
if ($path === '/register' && $method === 'POST') {
    // Anti brute-force : 10 tentatives max par IP par fenêtre de 15 min
    if (!rateLimitCheck('register', getRealIp(), 10, 900)) {
        redirect('/register', 'Trop de tentatives. Réessaie dans quelques minutes.', 'error');
    }
    // Vérification CSRF
    verifyCsrf();

    $registration = getRegistrationContext();
    if (!$registration['open']) {
        redirect('/register', $registration['message'], 'error');
    }

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $code     = strtoupper(trim($_POST['invite_code'] ?? ''));

    // Validation basique
    if (empty($username) || empty($email) || empty($password) || empty($code)) {
        redirect('/register', 'Tous les champs sont obligatoires.', 'error');
    }
    if (strlen($username) < 3 || strlen($username) > 50) {
        redirect('/register', 'Le pseudo doit faire entre 3 et 50 caractères.', 'error');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect('/register', 'Adresse email invalide.', 'error');
    }
    if (strlen($password) < 8) {
        redirect('/register', 'Le mot de passe doit faire au moins 8 caractères.', 'error');
    }

    $db = db();

    // Vérifier code valide
    $codeCheck = $db->prepare(
        "SELECT id FROM invitation_codes WHERE code = ? AND is_active = 1
         AND used_count < max_uses AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP) LIMIT 1"
    );
    $codeCheck->execute([$code]);
    if (!$codeCheck->fetch()) {
        redirect('/register', 'Code d\'invitation invalide ou expiré.', 'error');
    }

    // Vérifier unicité username/email
    $exists = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $exists->execute([$username, $email]);
    if ($exists->fetch()) {
        redirect('/go-jellyfin');
    }

    // Provisionner Jellyfin (best-effort)
    $jellyfinUserId = JellyfinBridge::provisionAccount($username, $password, $email);
    $provisionedOnJellyfin = !empty($jellyfinUserId);

    // Transaction : consommer le code + créer utilisateur
    $db->beginTransaction();
    $newUserId = null;
    try {
        $consume = $db->prepare(
                        "UPDATE invitation_codes SET used_count = used_count + 1
                         WHERE code = ? AND is_active = 1 AND used_count < max_uses
                             AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)"
        );
        $consume->execute([$code]);
        if ($consume->rowCount() === 0) throw new Exception('Code déjà utilisé.');

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins  = $db->prepare(
            "INSERT INTO users (username, email, password, status, jellyfin_user_id, membership_duration)
             VALUES (?, ?, ?, 'approved', ?, 'lifetime')"
        );
        $ins->execute([$username, $email, $hash, $jellyfinUserId]);
        $newUserId = (int) $db->lastInsertId();

        if (!$provisionedOnJellyfin) {
            $queue = $db->prepare(
                "INSERT INTO pending_jellyfin_provisioning (user_id, username, email, plain_password, status, attempt_count, updated_at)
                 VALUES (?, ?, ?, ?, 'pending', 0, CURRENT_TIMESTAMP)"
            );
            $queue->execute([$newUserId, $username, $email, $password]);
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        redirect('/register', 'Erreur lors de l\'inscription : ' . $e->getMessage(), 'error');
    }

    if ($newUserId) {
        $createdStmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $createdStmt->execute([$newUserId]);
        $createdMember = $createdStmt->fetch();
        if ($createdMember) {
            Auth::login($createdMember);
        }
    }

    $createdCheck = $db->prepare("SELECT username, status, jellyfin_user_id FROM users WHERE email = ? LIMIT 1");
    $createdCheck->execute([$email]);
    $createdUser = $createdCheck->fetch();
    if (!$createdUser || $createdUser['status'] !== 'approved') {
        redirect('/register', 'Le compte n\'a pas pu etre valide completement. Reessaie dans un instant.', 'error');
    }

    $_SESSION['registration_success'] = [
        'username' => $createdUser['username'],
        'access_url' => JELLYFIN_ACCESS_URL,
        'jellyfin_ready' => $provisionedOnJellyfin,
    ];

    if (!$provisionedOnJellyfin) {
        $_SESSION['flash'] = [
            'msg' => 'Ton compte est cree, mais la creation automatique Jellyfin est temporairement indisponible. Reessaie dans quelques minutes depuis le bouton Jellyfin.',
            'type' => 'info',
        ];
    }

    redirect('/register/success');
}

// ——— Accéder à Jellyfin ———
if ($path === '/go-jellyfin' && $method === 'GET') {
    $u = Auth::user();
    if ($u) {
        // Membre connecté : tentative SSO, sinon URL directe
        $ssoUrl = JellyfinBridge::resolveSsoUrl($u['id']);
        header('Location: ' . normalizeJellyfinBrowserUrl($ssoUrl ?: publicJellyfinBaseUrl()));
    } else {
        // Non connecté : aller directement sur Jellyfin, ils se connectent là-bas
        header('Location: ' . publicJellyfinBaseUrl());
    }
    exit;
}

// ——— Espace membre ———
if ($path === '/abonnement' && $method === 'GET') {
    $bridgeToken = trim((string) ($_GET['jf_token'] ?? ''));
    if ($bridgeToken !== '') {
        $jfUser = jellyfinUserFromToken($bridgeToken);
        if (!$jfUser) {
            redirect('/go-jellyfin', 'Session Jellyfin invalide. Reconnecte-toi puis reessaie.', 'error');
        }

        $member = ensureMemberForJellyfinIdentity(
            (string) $jfUser['Id'],
            (string) ($jfUser['Name'] ?? ''),
            (string) ($jfUser['Email'] ?? '')
        );

        if (!$member) {
            redirect('/go-jellyfin', 'Compte membre introuvable pour cet utilisateur Jellyfin.', 'error');
        }

        $isJellyfinAdmin = !empty($jfUser['Policy'])
            && !empty($jfUser['Policy']['IsAdministrator']);
        $newRole = $isJellyfinAdmin ? 'admin' : 'user';
        db()->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$newRole, $member['id']]);
        $member['role'] = $newRole;

        Auth::login($member);
        redirect('/abonnement');
    }

    $u = Auth::user();
    if (!$u) {
        redirect('/go-jellyfin');
    }

    $flash = flash();
    $capacity = getCapacitySnapshot();
    $limits = getServerLimits();
    $referralCodeLimit = $limits['maxReferralCodes'];
    $codesStmt = db()->prepare("SELECT * FROM invitation_codes WHERE created_by_user_id = ? ORDER BY created_at DESC");
    $codesStmt->execute([$u['id']]);
    $memberInvitationCodes = $codesStmt->fetchAll();
    $memberCanCreateCode = !empty($u['jellyfin_user_id'])
        && count($memberInvitationCodes) < $referralCodeLimit
        && !($capacity['known'] && $capacity['full']);

    include __DIR__ . '/../views/abonnement/index.php';
    exit;
}

// ——— Créer un code d'invitation ———
if ($path === '/abonnement/invitations/create' && $method === 'POST') {
    verifyCsrf();
    $u = Auth::user();
    if (!$u) {
        redirect('/go-jellyfin');
    }

    if (empty($u['jellyfin_user_id'])) {
        redirect('/abonnement', 'Ton compte Jellyfin n\'est pas encore lie.', 'error');
    }

    $capacity = getCapacitySnapshot();
    if ($capacity['known'] && $capacity['full']) {
        redirect('/abonnement', 'Le serveur est complet pour le moment.', 'error');
    }

    $db = db();
    $referralCodeLimit = getServerLimits()['maxReferralCodes'];
    $countStmt = $db->prepare("SELECT COUNT(*) FROM invitation_codes WHERE created_by_user_id = ?");
    $countStmt->execute([$u['id']]);
    $count = (int) $countStmt->fetchColumn();
    if ($count >= $referralCodeLimit) {
        redirect('/abonnement', 'Tu as deja atteint la limite de ' . $referralCodeLimit . ' codes.', 'error');
    }

    $newCode = 'INV-' . $u['id'] . '-' . strtoupper(bin2hex(random_bytes(3)));
    $db->prepare(
        "INSERT INTO invitation_codes (code, is_active, max_uses, created_by_user_id, created_source)
         VALUES (?, 1, 1, ?, 'site')"
    )->execute([$newCode, $u['id']]);

    redirect('/abonnement', 'Nouveau code cree : ' . $newCode, 'success');
}

// ——— Génération de code depuis Jellyfin (appel plugin signé) ———
if ($path === '/api/plugin-sync/invitation-create' && $method === 'POST') {
    $verifyBridgeSignature();

    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $jellyfinId = trim((string) ($data['jellyfinUserId'] ?? $data['jellyfin_user_id'] ?? ''));

    if ($jellyfinId === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'jellyfin_user_id_required']);
        exit;
    }

    $db = db();
    $memberStmt = $db->prepare("SELECT * FROM users WHERE jellyfin_user_id = ? AND status = 'approved' LIMIT 1");
    $memberStmt->execute([$jellyfinId]);
    $member = $memberStmt->fetch();

    if (!$member) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'member_not_found']);
        exit;
    }

    $capacity = getCapacitySnapshot();
    if ($capacity['known'] && $capacity['full']) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'server_full']);
        exit;
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM invitation_codes WHERE created_by_user_id = ?");
    $countStmt->execute([$member['id']]);
    $count = (int) $countStmt->fetchColumn();
    $referralCodeLimit = getServerLimits()['maxReferralCodes'];
    if ($count >= $referralCodeLimit) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'limit_reached', 'limit' => $referralCodeLimit]);
        exit;
    }

    $newCode = 'INV-' . $member['id'] . '-' . strtoupper(bin2hex(random_bytes(3)));
    $db->prepare(
        "INSERT INTO invitation_codes (code, is_active, max_uses, created_by_user_id, created_source)
         VALUES (?, 1, 1, ?, 'jellyfin')"
    )->execute([$newCode, $member['id']]);

    echo json_encode([
        'ok' => true,
        'message' => 'invitation_created',
        'code' => $newCode,
        'remaining' => max(0, $referralCodeLimit - ($count + 1)),
    ]);
    exit;
}

// ——— Génération de code via authentification Jellyfin ———
if ($path === '/api/jellyfin/invitations/create' && $method === 'POST') {
    header('Content-Type: application/json');

    $token = trim((string) ($_SERVER['HTTP_X_EMBY_TOKEN'] ?? $_SERVER['HTTP_X_MEDIABROWSER_TOKEN'] ?? ''));
    if ($token === '') {
        $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (stripos($auth, 'Bearer ') === 0) {
            $token = trim(substr($auth, 7));
        }
    }

    $jfUser = jellyfinUserFromToken($token);
    if (!$jfUser) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'invalid_jellyfin_token']);
        exit;
    }

    $jellyfinId = (string) $jfUser['Id'];
    $db = db();
    $member = ensureMemberForJellyfinIdentity(
        $jellyfinId,
        (string) ($jfUser['Name'] ?? ''),
        (string) ($jfUser['Email'] ?? '')
    );
    if (!$member) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'member_not_found']);
        exit;
    }

    $capacity = getCapacitySnapshot();
    if ($capacity['known'] && $capacity['full']) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'server_full']);
        exit;
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM invitation_codes WHERE created_by_user_id = ?");
    $countStmt->execute([$member['id']]);
    $count = (int) $countStmt->fetchColumn();
    $referralCodeLimit = getServerLimits()['maxReferralCodes'];
    if ($count >= $referralCodeLimit) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'limit_reached', 'limit' => $referralCodeLimit]);
        exit;
    }

    $newCode = 'INV-' . $member['id'] . '-' . strtoupper(bin2hex(random_bytes(3)));
    $db->prepare(
        "INSERT INTO invitation_codes (code, is_active, max_uses, created_by_user_id, created_source)
         VALUES (?, 1, 1, ?, 'jellyfin')"
    )->execute([$newCode, $member['id']]);

    echo json_encode([
        'ok' => true,
        'message' => 'invitation_created',
        'code' => $newCode,
        'remaining' => max(0, $referralCodeLimit - ($count + 1)),
        'jellyfinUserId' => $jellyfinId,
    ]);
    exit;
}

if ($path === '/serveur' && $method === 'GET') {
    $u = requireAdminUser();

    $flash = flash();
    $capacity = getCapacitySnapshot();
    $limits = getServerLimits();

    include __DIR__ . '/../views/serveur/index.php';
    exit;
}

if ($path === '/serveur' && $method === 'POST') {
    $u = requireAdminUser();
    verifyCsrf();

    $maxMembers = clampInt((int) ($_POST['max_members'] ?? DEFAULT_MAX_MEMBERS), 1, 100000);
    $maxReferralCodes = clampInt((int) ($_POST['max_referral_codes'] ?? DEFAULT_MAX_REFERRAL_CODES), 1, 50);

    db()->prepare(
        "UPDATE site_runtime_stats
         SET max_members = ?, max_referral_codes = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = 1"
    )->execute([$maxMembers, $maxReferralCodes]);

    redirect('/serveur', 'Parametres serveur mis a jour.', 'success');
}

// ——— Toutes les routes tickets → supprimées ———
if (str_starts_with($path, '/tickets')) {
    redirect('/go-jellyfin');
}

// ——— Contact GET ———
if ($path === '/contact' && $method === 'GET') {
    Auth::requireLogin();
    $u = Auth::user();
    $flash = flash();
    include __DIR__ . '/../views/contact.php';
    exit;
}

// ——— Contact POST ———
if ($path === '/contact' && $method === 'POST') {
    Auth::requireLogin();
    verifyCsrf();
    $u = Auth::user();
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (empty($subject) || strlen($subject) < 3) {
        redirect('/contact', 'Le sujet doit faire au moins 3 caractères.', 'error');
    }
    if (empty($message) || strlen($message) < 10) {
        redirect('/contact', 'Le message doit faire au moins 10 caractères.', 'error');
    }
    if (strlen($message) > 5000) {
        redirect('/contact', 'Le message est trop long (5000 caractères maximum).', 'error');
    }
    db()->prepare(
        "INSERT INTO contact_messages (user_id, username, subject, message) VALUES (?, ?, ?, ?)"
    )->execute([$u['id'], $u['username'], $subject, $message]);
    redirect('/contact', 'Ton message a bien été envoyé. On te répondra dès que possible depuis le serveur.', 'success');
}

// ——— Catalogue (redirect Jellyfin) ———
if ($path === '/catalogue' && $method === 'GET') {
    redirect('/go-jellyfin');
}

// ——— Statut serveur (public) ———
if ($path === '/statut' && $method === 'GET') {
    $capacity = getCapacitySnapshot();
    $statsRow = db()->query(
        "SELECT jellyfin_total_users, max_members, plugin_online, last_sync_at,
                movie_count, series_count, episode_count, recent_movies_json, media_updated_at
         FROM site_runtime_stats WHERE id = 1 LIMIT 1"
    )->fetch();
    $recentMovies = [];
    if (!empty($statsRow['recent_movies_json'])) {
        $recentMovies = json_decode((string) $statsRow['recent_movies_json'], true) ?: [];
    }
    // Info publique Jellyfin (sans auth)
    $jellyfinPublicInfo = null;
    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $infoJson = @file_get_contents(JELLYFIN_URL . '/System/Info/Public', false, $ctx);
    if ($infoJson !== false) {
        $jellyfinPublicInfo = json_decode($infoJson, true) ?: null;
    }
    $u = Auth::user();
    $flash = flash();
    include __DIR__ . '/../views/statut.php';
    exit;
}

// =========================================================
//  PLUGIN API — routes protégées par HMAC
// =========================================================

if ($path === '/api/plugin-sync/ping' && $method === 'GET') {
    $verifyBridgeSignature();
    if (!rateLimitCheck('api_plugin', getRealIp(), 60, 60)) {
        http_response_code(429);
        echo json_encode(['error' => 'Too Many Requests']);
        exit;
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok', 'site' => SITE_NAME]);
    exit;
}

if ($path === '/api/plugin-sync/user-deleted' && $method === 'POST') {
    $verifyBridgeSignature();
    $data = json_decode(file_get_contents('php://input'), true);
    $jellyfinId = $data['jellyfin_user_id'] ?? ($data['jellyfinUserId'] ?? '');
    if ($jellyfinId) {
        db()->prepare("UPDATE users SET jellyfin_user_id = NULL WHERE jellyfin_user_id = ?")
           ->execute([$jellyfinId]);
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($path === '/api/plugin-sync/user-upsert' && $method === 'POST') {
    $verifyBridgeSignature();
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $jellyfinId = $data['jellyfin_user_id'] ?? ($data['jellyfinUserId'] ?? '');
    $username   = trim((string) ($data['username'] ?? ''));
    $email      = strtolower(trim($data['email'] ?? ''));
    if ($jellyfinId && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL) && $username === '') {
        $username = $email;
        $email = '';
    }

    if ($jellyfinId && ($username || $email)) {
        ensureMemberForJellyfinIdentity((string) $jellyfinId, $username, $email);
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($path === '/api/plugin-sync/capacity' && $method === 'POST') {
    $verifyBridgeSignature();
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $total = (int) ($data['totalUsers'] ?? $data['total_users'] ?? 0);
    db()->prepare(
        "UPDATE site_runtime_stats
         SET jellyfin_total_users = ?, plugin_online = 1,
             last_sync_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
         WHERE id = 1"
    )->execute([$total]);

    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($path === '/api/plugin-sync/provisioning/next' && $method === 'POST') {
    $verifyBridgeSignature();

    $db = db();
    $select = $db->query(
        "SELECT id, user_id, username, email, plain_password, attempt_count
         FROM pending_jellyfin_provisioning
         WHERE status IN ('pending', 'retry')
         ORDER BY created_at ASC, id ASC
         LIMIT 1"
    );
    $row = $select->fetch();

    header('Content-Type: application/json');

    if (!$row) {
        echo json_encode(['ok' => true, 'pending' => false]);
        exit;
    }

    $db->prepare(
        "UPDATE pending_jellyfin_provisioning
         SET status = 'processing', attempt_count = attempt_count + 1, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
    )->execute([$row['id']]);

    echo json_encode([
        'ok' => true,
        'pending' => true,
        'requestId' => (int) $row['id'],
        'userId' => (int) $row['user_id'],
        'username' => (string) $row['username'],
        'email' => (string) $row['email'],
        'password' => (string) $row['plain_password'],
        'attemptCount' => (int) $row['attempt_count'] + 1,
    ]);
    exit;
}

if ($path === '/api/plugin-sync/provisioning/complete' && $method === 'POST') {
    $verifyBridgeSignature();

    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $requestId = (int) ($data['requestId'] ?? 0);
    $success = !empty($data['success']);
    $jellyfinUserId = trim((string) ($data['jellyfinUserId'] ?? $data['jellyfin_user_id'] ?? ''));
    $error = trim((string) ($data['error'] ?? ''));

    header('Content-Type: application/json');

    if ($requestId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'request_id_required']);
        exit;
    }

    $db = db();
    $pendingStmt = $db->prepare("SELECT * FROM pending_jellyfin_provisioning WHERE id = ? LIMIT 1");
    $pendingStmt->execute([$requestId]);
    $pending = $pendingStmt->fetch();

    if (!$pending) {
        echo json_encode(['ok' => true, 'message' => 'already_handled']);
        exit;
    }

    if ($success && $jellyfinUserId !== '') {
        $db->beginTransaction();
        try {
            $db->prepare(
                "UPDATE users
                 SET jellyfin_user_id = ?
                 WHERE id = ?"
            )->execute([$jellyfinUserId, $pending['user_id']]);

            $db->prepare("DELETE FROM pending_jellyfin_provisioning WHERE id = ?")
               ->execute([$requestId]);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(['ok' => false, 'message' => 'update_failed']);
            exit;
        }

        echo json_encode(['ok' => true, 'message' => 'provisioned']);
        exit;
    }

    $db->prepare(
        "UPDATE pending_jellyfin_provisioning
         SET status = 'retry', last_error = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
    )->execute([$error !== '' ? $error : 'unknown_error', $requestId]);

    echo json_encode(['ok' => true, 'message' => 'retry_scheduled']);
    exit;
}

if ($path === '/api/plugin-sync/media-stats' && $method === 'POST') {
    $verifyBridgeSignature();
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $movieCount   = (int) ($data['movieCount']   ?? 0);
    $seriesCount  = (int) ($data['seriesCount']  ?? 0);
    $episodeCount = (int) ($data['episodeCount'] ?? 0);
    $recentMovies = $data['recentMovies'] ?? [];
    $recentJson   = json_encode($recentMovies, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    db()->prepare(
        "UPDATE site_runtime_stats
         SET movie_count = ?, series_count = ?, episode_count = ?,
             recent_movies_json = ?, media_updated_at = CURRENT_TIMESTAMP
         WHERE id = 1"
    )->execute([$movieCount, $seriesCount, $episodeCount, $recentJson]);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'message' => 'media_stats_updated']);
    exit;
}

if ($path === '/api/subscription-check' && $method === 'POST') {
    $verifyBridgeSignature();
    $data = json_decode(file_get_contents('php://input'), true);
    $jellyfinId = $data['jellyfin_user_id'] ?? ($data['jellyfinUserId'] ?? '');
    $stmt = db()->prepare("SELECT status FROM users WHERE jellyfin_user_id = ? LIMIT 1");
    $stmt->execute([$jellyfinId]);
    $user = $stmt->fetch();
    header('Content-Type: application/json');
    echo json_encode([
        'allowed' => $user && $user['status'] === 'approved',
        'status'  => $user['status'] ?? 'unknown',
    ]);
    exit;
}

// ——— 404 ———
http_response_code(404);
$u = Auth::user();
include __DIR__ . '/../views/404.php';
exit;
