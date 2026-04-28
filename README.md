# Mon Jellyfin

Système complet pour gérer un **serveur Jellyfin partagé** avec un site web compagnon : inscriptions, abonnements, parrainage, tickets de support, et synchronisation automatique des comptes utilisateurs entre le site et Jellyfin.

> Auteur : [@Univers4craft](https://github.com/Univers4craft)

---

## 🧩 Composants

Ce dépôt contient **deux briques** qui fonctionnent ensemble :

### 1. `jellyfin-plugin/MonJellyfinBridge/` — Plugin C# pour Jellyfin

Plugin serveur Jellyfin (.NET) qui sert de **pont sécurisé** entre l'instance Jellyfin et le site web.

**Rôle :**
- Synchronise les comptes utilisateurs Jellyfin vers le site (création, modification, suppression).
- Reçoit du site les ordres de provisioning (créer/désactiver un user, changer mot de passe, etc.).
- Communique avec le site via requêtes HTTP **signées HMAC-SHA256** (clé partagée + timestamp + nonce anti-rejeu).
- Expose la configuration via l'UI admin de Jellyfin (URL du site, clé API, intervalle de sync…).

**Fichiers clés :**
- `Plugin.cs` — point d'entrée du plugin Jellyfin.
- `PluginConfiguration.cs` — paramètres persistés (URL site, clé HMAC, timeouts…).
- `BridgeService.cs` — logique HTTP signée + helpers de sync.
- `BridgeRequest.cs` — modèles de requêtes/réponses.
- `SyncEntryPoint.cs` — déclenche la sync périodique au démarrage de Jellyfin.
- `ServiceRegistrator.cs` — enregistrement des services DI.

### 2. `site-web/` — Site web PHP compagnon

Site web public où les utilisateurs s'inscrivent, gèrent leur abonnement et leur compte Jellyfin.

**Stack :** PHP 8+ pur (sans framework), SQLite, routeur single-file dans `public/index.php`.

**Fonctionnalités :**
- 🔐 **Authentification** — inscription, connexion, sessions sécurisées (HttpOnly, SameSite, strict mode).
- 🎫 **Tickets de support** — création / affichage / suivi.
- 💳 **Abonnements** — gestion d'accès Jellyfin par utilisateur.
- 🤝 **Parrainage** — codes de parrainage avec quota configurable.
- 📊 **Page de statut** — état du serveur Jellyfin en direct.
- 🛡️ **Sécurité** — headers CSP/X-Frame-Options/Referrer-Policy, anti-indexation, validation HMAC sur les webhooks plugin.

**Structure :**
```
site-web/
├── public/          # Document root (index.php = routeur)
│   ├── index.php
│   ├── theme/       # Thème JellySkin custom
│   └── views/
├── views/           # Templates PHP
│   ├── auth/        # login, register, success
│   ├── abonnement/
│   ├── tickets/
│   ├── serveur/
│   ├── partials/
│   └── home.php, contact.php, statut.php, 404.php
├── assets/          # CSS/JS/images
└── database/        # SQLite (vide par défaut, créé au 1er run)
```

---

## 🔄 Comment ça marche ensemble

```
┌──────────────┐       HMAC signed HTTP       ┌──────────────────┐
│   Site Web   │ ◄──────────────────────────► │ Plugin Jellyfin  │
│    (PHP)     │   X-Bridge-Key / Ts / Sig    │  (MonJellyfin    │
│              │                              │   Bridge .NET)   │
└──────┬───────┘                              └────────┬─────────┘
       │                                               │
       ▼                                               ▼
   SQLite DB                                    Jellyfin Server
 (users, tickets,                              (users, libraries,
  abonnements)                                  policies)
```

1. Un visiteur s'inscrit sur le **site web** → un compte est créé en DB.
2. Le site appelle le **plugin** (signé HMAC) pour provisionner le user dans Jellyfin.
3. Le plugin pousse périodiquement vers le site la liste des users Jellyfin pour réconciliation.
4. L'utilisateur peut ensuite se connecter directement sur Jellyfin avec ses identifiants.

---

## 🚀 Installation

### Plugin Jellyfin

```bash
cd jellyfin-plugin/MonJellyfinBridge
dotnet build -c Release
```

Copier le `.dll` produit dans le dossier `plugins/MonJellyfinBridge/` de votre instance Jellyfin, puis redémarrer.
Voir aussi `jellyfin-plugin/MonJellyfinBridge/README_PLUGIN_SETUP.txt`.

### Site web

```bash
cd site-web
php -S 127.0.0.1:8000 -t public
```

Variables d'environnement à définir :

| Variable             | Description                                  |
|----------------------|----------------------------------------------|
| `SITE_NAME`          | Nom affiché du service                       |
| `SITE_URL`           | URL publique du site                         |
| `JELLYFIN_URL`       | URL interne du serveur Jellyfin              |
| `JELLYFIN_ACCESS_URL`| URL publique d'accès Jellyfin pour les users |
| `PLUGIN_SECRET`      | Secret HMAC partagé avec le plugin           |
| `PLUGIN_API_TOKEN`   | Token API du plugin                          |

> ⚠️ **Important** : `PLUGIN_SECRET` et `PLUGIN_API_TOKEN` doivent être identiques côté site et côté plugin (configurables dans l'UI admin Jellyfin).

---

## 🔒 Sécurité

- Toutes les communications site ↔ plugin sont signées **HMAC-SHA256** avec timestamp + nonce.
- Le site applique des headers de sécurité stricts (CSP, X-Frame-Options DENY, anti-indexation IA).
- Sessions PHP en `strict_mode` + `HttpOnly` + `SameSite=Lax`.
- Aucune donnée sensible (DB, secrets, builds) n'est versionnée — voir `.gitignore`.

---

## 📜 Licence

Projet personnel — utilisation et adaptation libres. Voir [LICENSE](LICENSE).
