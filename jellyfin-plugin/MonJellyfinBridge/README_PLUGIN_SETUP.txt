MonJellyfin Bridge Plugin (base)

Objectif:
- Exposer un endpoint local que le site PHP appelle pour provisionner un compte Jellyfin.

Important:
- Cette base contient le squelette plugin.
- L'endpoint API doit etre adapte a la version exacte de Jellyfin et compile avec les bonnes references serveur.

Flux prevu:
1) Site PHP valide demande admin.
2) Site appelle endpoint plugin avec X-Bridge-Key.
3) Plugin cree ou met a jour utilisateur Jellyfin.
4) Plugin renvoie { ok: true, jellyfinUserId: "..." }.

SECURITE RECOMMANDEE (obligatoire en production):
- N'accepter que des requetes signees HMAC venant du site.
- Headers attendus:
	- X-Bridge-Key: cle API plugin
	- X-Bridge-Ts: timestamp unix
	- X-Bridge-Nonce: nonce unique
	- X-Bridge-Signature: HMAC SHA-256
- Canonical string a verifier:
	METHOD + "\n" + PATH_WITH_QUERY + "\n" + TS + "\n" + NONCE + "\n" + BODY
- Secret HMAC: bridge_shared_secret (meme secret cote site et plugin)
- Refuser si horodatage trop ancien ou nonce deja vu (anti-rejeu).

SYNC BIDIRECTIONNELLE:
- Le site expose des endpoints plugin -> site, eux aussi signes HMAC:
	- GET  /api/subscription-check?jellyfin_user_id=...
	- GET  /api/plugin-sync/ping
	- POST /api/plugin-sync/user-deleted
	- POST /api/plugin-sync/user-upsert
- Le plugin doit appeler user-deleted quand un admin Jellyfin supprime un compte.
- Le plugin doit appeler user-upsert quand un compte est cree/modifie cote Jellyfin.

ENDPOINTS PLUGIN CATALOGUE (pour la page /catalogue du site):
- GET /MonJellyfinBridge/catalog/overview (payload complet recommande)
	ou fallback:
	- GET /MonJellyfinBridge/catalog/stats
	- GET /MonJellyfinBridge/catalog/categories
	- GET /MonJellyfinBridge/catalog/latest?type=movie|series&animated=0|1&limit=12

Securite:
- Ne pas exposer le port Jellyfin publiquement sans reverse proxy.
- Changer BridgeApiKey.
