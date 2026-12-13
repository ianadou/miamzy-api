# Journal de décisions: API Miamzy

**Langage et framework choisis :** PHP 8.5 + Laravel 13

**Base de données choisie :** PostgreSQL

| Étape | Date | Contexte | Décision | Pourquoi | Alternative écartée | PR |
|---|---|---|---|---|---|---|
| 0 | 2026-12-10 | Choix du framework, libre | Laravel 13 | Je viens de Symfony et je n'ai jamais fait de Laravel : le projet sert à découvrir le framework. Il fournit ce que demande le TP (validation, rendu centralisé des erreurs, limiteur de requêtes, outils de test). | Slim (tout à recoder à la main) ; Symfony (déjà connu, pas d'apprentissage) | [#1] |
| 0 | 2026-12-10 | Base de données | PostgreSQL | Écritures concurrentes avec verrou par ligne (`SELECT ... FOR UPDATE` pour le paiement), base partageable entre plusieurs serveurs, typage strict, même moteur en test et en production. | SQLite (une écriture à la fois, fichier non partageable entre 3 serveurs, typage souple) | [#1] |
| 0 | 2026-12-10 | Lancement du projet | Tout en Docker Compose, PHP compris, une seule commande `docker compose up` | Rien à installer à part Docker, environnement identique pour tous. | PHP installé sur la machine (extensions différentes selon les postes) | [#1] |
| 0 | 2026-12-10 | Serveur PHP | FrankenPHP en mode classique | Un seul conteneur, presque sans configuration ; le mode classique repart de zéro à chaque requête, aucun état partagé entre requêtes. | `php artisan serve` (un seul processus, outil de dev) ; nginx + php-fpm (deux conteneurs et deux configurations) ; mode worker (état partagé entre requêtes) | [#1] |
| 0 | 2026-12-10 | Style d'architecture | Monolithe | Une application, une base, un déploiement : la commande et le paiement restent dans la même transaction. | Microservices (appels réseau et transactions distribuées pour 5 routes) | [#1] |
| 0 | 2026-12-10 | Contrat | OpenAPI 3.0.3 (`openapi.yaml`) écrit avant le code | Lisible par Bruno, Postman et Redoc ; les tests valident chaque réponse contre lui. 3.0.3 car le validateur utilisé (`league/openapi-psr7-validator`) ne gère pas la 3.1. Risque connu : ce validateur est peu maintenu. | OpenAPI 3.1 (non validable) ; tableau Markdown (non exploitable par les outils) | [#1] |
| 0 | 2026-12-10 | Conventions | Préfixe `/v1`, JSON et paramètres en camelCase, colonnes en snake_case, prix en centimes entiers, dates ISO 8601 UTC | camelCase courant côté clients JS et mobile ; snake_case attendu par Eloquent ; les centimes évitent les erreurs d'arrondi (`0.1 + 0.2 != 0.3`) ; ISO 8601 UTC est lisible et sans fuseau ambigu. | Prix décimaux en euros ; timestamps Unix ; camelCase en base | [#1] |
| 0 | 2026-12-10 | Format des erreurs | RFC 9457 Problem Details (`application/problem+json`) | Standard IETF reconnu par les clients HTTP plutôt qu'un format inventé. | Format maison `{"error": {...}}` | [#1] |
| 0 | 2026-12-10 | Organisation du code | Séparation lecture / écriture : `app/Queries` (lectures), `app/Actions` (écritures), contrôleurs fins, API Resources | La logique délicate (transaction, idempotence) est nommée et isolée ; les lectures ne modifient jamais rien. | Logique dans les contrôleurs ; CQRS complet avec bus et modèle de lecture séparé (trop lourd) ; dossier `app/Commands` (confusion avec les commandes Artisan) | [#1] |
| 0 | 2026-12-10 | ORM | Eloquent en mode strict (`Model::shouldBeStrict()`), relations chargées d'avance par les Queries | ORM natif de Laravel, attendu par la pagination, les factories et Larastan ; le mode strict transforme un N+1 oublié en exception. | Doctrine via `laravel-doctrine/orm` (à contre-courant du framework) | [#1] |
| 0 | 2026-12-10 | Périmètre | Les 5 routes du TP seulement | Ce qui est demandé, rien à justifier en plus. | Routes de lecture des restaurants et des plats | [#1] |
| 0 | 2026-12-10 | Qualité | Pint, Larastan niveau 9, PHPUnit, `composer audit`, regroupés dans `composer check` ; CI GitHub Actions | Une commande vérifie tout ; la CI prouve que le projet passe sur une machine propre. | Larastan niveau 10 (lutte contre la magie de Laravel pour peu de gain) ; Pest (mon nommage de tests suit PHPUnit) ; pas de CI | [#1] |
| 0 | 2026-12-10 | Environnement de la CI | Le job de vérification lance `docker compose up --wait` puis `composer check`, l'UID du runner passé par `HOST_UID` / `HOST_GID` | La CI prouve que la commande unique fonctionne sur une machine propre ; une seule façon de construire l'image, en local comme en CI. | `setup-php` et service Postgres de GitHub (second environnement) ; construction séparée avec cache GitHub (deux recettes pour une image, une à deux minutes gagnées seulement) | [#5] |
| 0 | 2026-12-10 | Git | Branche `dev`, une branche par sujet (`type/nom-en-francais`), `main` protégée et alimentée seulement par fusion de `dev` | `main` reste toujours stable. | Commits directs sur `main` | [#1] |
| 0 | 2026-12-10 | Déclenchement de la CI | À chaque push, sur toutes les branches | Une branche est vérifiée avant l'ouverture de sa pull request ; le résultat, rattaché au commit, vaut pour la pull request. | Déclenchement sur les pull requests (la CI ne tourne qu'une fois la pull request ouverte) | [#7] |
| 0 | 2026-12-10 | Promotion vers `main` | Manuelle à la fin de chaque étape : pull request `dev` vers `main` avec CI verte, puis tag semver (`v0.1.0` pour l'étape 0, `v1.0.0` à la fin) | `main` ne contient que des étapes terminées, et chaque tag permet de retrouver l'état exact du projet à une étape. | Fusion automatique de `dev` dans `main` à chaque CI verte (`main` devient une copie de `dev`, et il faut un jeton personnel pour relancer la CI sur `main`) | [#7] |
| 0 | 2026-12-10 | GitGuardian signale `DB_PASSWORD` dans `.env.example` et `compose.yaml` | Mot de passe de développement assumé, incidents marqués « identifiant de test » dans GitGuardian | Postgres n'expose aucun port : seuls les conteneurs du réseau Docker l'atteignent ; garder un mot de passe par défaut permet le lancement en une commande. | Authentification `trust` (base sans mot de passe) ; `.env` obligatoire avant le lancement (plus de commande unique) | [#4] |
| 1 | 2026-12-10 | Lignes de commande | Nom et prix unitaire du plat copiés dans `order_items` au moment de la commande | Une commande passée ne change pas quand le restaurant modifie sa carte. | Jointure vers `dishes` (l'historique suivrait les prix du jour) | [#6] |
| 1 | 2026-12-10 | Garde-fous en base | Statuts et moyens de paiement en contraintes `CHECK`, `payments.order_id` unique, clés étrangères en `restrict`, index seulement sur `order_items.order_id` | La base refuse une donnée incohérente même si le code se trompe ; Postgres n'indexe pas les clés étrangères, seul `order_items.order_id` sert à une lecture prévue. | Contrôles seulement en PHP ; un index sur chaque clé étrangère (écritures plus lentes sans lecture qui en profite) | [#6] |
| 1 | 2026-12-10 | Valeurs des enums dans les migrations | Valeurs recopiées en dur dans les migrations, pas lues dans les enums PHP | Une migration est un historique figé : ajouter un cas à l'enum ne doit pas changer après coup ce qu'une ancienne migration crée. | `OrderStatus::cases()` dans la migration (une source, mais un historique qui bouge) | [#6] |
| 1 | 2026-12-10 | Jeu de données | Seeder par insertions groupées, graine Faker fixe, mélanges par `shuffle()` natif, lancé à chaque démarrage mais sans effet si des restaurants existent | Même jeu de données sur toute machine, captures reproductibles ; un redémarrage n'efface rien. En Laravel 13, `Collection::shuffle()` et `Arr::random()` ignorent toute graine (Larastan l'a révélé). | Factories une ligne à la fois (environ 17 000 requêtes) ; `migrate:fresh --seed` à chaque démarrage (perte des données) | [#6] |
| 1 | 2026-12-10 | Devise | Colonne `currency` sur chaque commande et paiement, valeur prise dans `MIAMZY_CURRENCY` (EUR par défaut) | Un changement de configuration ne réécrit pas la devise des commandes passées ; le paiement reprend celle de sa commande. | Devise seulement en configuration | [#6] |
| 1 | 2026-12-10 | Pas d'authentification | Routes publiques, conformément au TP (`security: []` dans le contrat) ; risque assumé : la liste expose les commandes de tous les utilisateurs, toute commande est lisible par son identifiant, n'importe qui peut commander au nom de n'importe quel utilisateur (le client fournit `userId`) ou payer la commande d'un autre, et les identifiants se suivent, donc se devinent (faille IDOR) | Le TP ne demande pas d'authentification ; le risque est écrit plutôt que caché. Correction possible en bonus (étape 9) : authentification Sanctum, propriétaire déduit du jeton au lieu de `userId`, commandes limitées à leur propriétaire, identifiants non devinables (UUID). | Authentification dès l'étape 1 (hors périmètre du TP) | [#10] |
| 1 | 2026-12-10 | Paiement simulé | Aucun prestataire de paiement : le paiement est enregistré directement avec le statut `succeeded`, pour le montant et la devise de la commande | Le TP porte sur l'API, pas sur l'encaissement ; le contrat ne prévoit que `succeeded`. Un vrai paiement passerait par un statut en attente, confirmé ensuite par le prestataire (webhook signé). | Intégration d'un prestataire (hors périmètre) | [#10] |
| 2 | 2026-12-10 | Format des erreurs | RFC 9457 (`application/problem+json`) pour toutes les erreurs, mis en forme à un seul endroit : `RenderProblem`, branché dans `withExceptions` ; réponse JSON même sans en-tête `Accept` | Une seule forme d'erreur, standard et documentée : le client la traite sans cas particulier. | Format JSON par défaut de Laravel (`message` et `errors` par champ) | [#12] |
| 2 | 2026-12-10 | Référence inexistante dans le corps | `422` (`validation-error`) qui nomme le champ fautif dans `errors` ; `404` réservé à la ressource de l'URL ; `404` retiré de `POST /v1/orders` (contrat 1.0.1) | RFC 9110 : `404` parle de la ressource cible, c'est-à-dire l'URL ; `422` d'un contenu compris mais impossible à traiter. Le client sait quel champ corriger. | `404` pour un restaurant inexistant | [#12] |
| 2 | 2026-12-10 | JSON illisible | Middleware `RejectMalformedJson` sur le groupe `api` : `400` (`invalid-json`) si le corps se déclare en JSON, n'est pas vide et que `json_validate()` le refuse | Laravel transforme en silence un JSON cassé en tableau vide, ce qui donnait un `422` trompeur (« champ obligatoire »). | Laisser la validation répondre `422` | [#12] |
| 2 | 2026-12-10 | Erreur inattendue | `500` (`internal-error`) sans aucun détail, même avec `APP_DEBUG=true` ; l'exception reste journalisée | Le message d'une exception peut contenir du SQL et des noms de tables : c'était le cas pour un utilisateur inexistant. | Page de débogage de Laravel en local | [#12] |
| 2 | 2026-12-10 | Erreurs HTTP sans type dédié | `type: about:blank` et titre HTTP standard (`405 Method Not Allowed`), en-têtes conservés (`Allow`) | C'est la règle de la RFC 9457 quand aucun type précis n'est défini. | Un type inventé pour chaque code HTTP | [#12] |
| 2 | 2026-12-10 | Vérification des plats | Une seule requête dans `after()` du FormRequest, lancée seulement si le restaurant et le panier sont valides ; panier limité à 20 lignes | Une règle `exists` par ligne coûtait une requête par ligne, même pour un panier refusé : environ 1000 requêtes pour 1000 lignes, 2 maintenant. | `Rule::exists` sur `items.*.dishId` | [#12] |
| 2 | 2026-12-10 | Messages d'erreur | En français, écrits dans `messages()` de chaque FormRequest, avec les placeholders `:max` et `:min` | Peu de règles, aucune dépendance ajoutée. Risque assumé : une règle ajoutée sans message répondrait en anglais. | Paquet laravel-lang et `APP_LOCALE=fr` | [#12] |
| 3 | 2026-12-10 | Pagination | Par curseur, tri par `id` décroissant, 20 par défaut, maximum 100, valeur plus grande ramenée à 100 | `WHERE id < ? LIMIT 21` : la requête ne lit que la page demandée et ne donne pas de doublons quand des commandes arrivent. | Par numéro de page (`OFFSET` lit puis jette les lignes précédentes) ; refuser au-delà de 100 | [#1] |
| 3 | 2026-12-10 | Valeur de `perPage` invalide | `422` pour zéro, un nombre négatif, un décimal, du texte ou une valeur vide ; `bail` pour n'afficher qu'un message | Avant, ces valeurs retombaient en silence sur le défaut des modèles Laravel (15), et `-5` supprimait la limite : toute la table était lue. | Remplacer toute valeur invalide par le défaut 20 | [#14] |
| 3 | 2026-12-10 | Curseur | Validé avant la requête par la règle `OrderCursor` : seule une position `id` entière est acceptée, sinon `422` sur `cursor` ; colonne de tri déclarée une seule fois (`ListOrders::SORT_KEY`) et curseur passé explicitement à la Query | Laravel ignore en silence un curseur illisible (première page renvoyée) et injecte un curseur fabriqué dans le `WHERE`, ce qui donnait une `500`. | Ignorer un curseur invalide et renvoyer la première page | [#14] |
| 3 | 2026-12-10 | Preuve de lecture de la seule page | Un test vérifie dans le journal SQL qu'une seule requête part, terminée par `limit n+1` ; `EXPLAIN ANALYZE` montre `Index Scan Backward` sur la clé primaire et 21 lignes lues sur 5000 | Le test empêche une régression ; le plan d'exécution montre ce que fait réellement PostgreSQL. | Mesurer un temps de réponse, qui dépend de la machine | [#14] |
| 4 | 2026-12-10 | Paiement rejouable | Clé `Idempotency-Key` générée par le client, table `idempotency_keys` (empreinte du corps, état, réponse exacte), conservée 24 h, verrou `SELECT ... FOR UPDATE` sur la commande | Réponse rejouée à l'identique, corps différent détecté, requête simultanée bloquée ; codes 400 / 422 / 409 du brouillon IETF « Idempotency-Key ». Une nouvelle clé sur une commande déjà payée donne 409 : règle métier, une commande ne se paie qu'une fois. | Colonne unique dans `payments` (réponse reconstruite, pas de détection de corps différent, clé gardée pour toujours) | [#1] |
| 4 | 2026-12-10 | Place de l'idempotence | Middleware de route `EnsureIdempotency`, posé seulement sur `POST /orders/{orderId}/payments` | La clé est un en-tête HTTP et la réponse rejouée est une réponse HTTP : l'action `PayOrder` reste métier. | Gérer la clé dans l'action `PayOrder` | [#16] |
| 4 | 2026-12-10 | Envois simultanés avec la même clé | La clé est réservée par `createOrFirst` sur l'index unique avant le paiement ; l'envoi qui arrive pendant ce temps reçoit `409` (`request-in-progress`) | La base tranche seule entre deux requêtes, sans verrou applicatif ; prouvé par deux `curl` lancés en même temps (201 et 409). | Verrou Redis ; attendre la fin de la première requête | [#16] |
| 4 | 2026-12-10 | Empreinte de la requête | SHA-256 de la méthode, du chemin et du corps brut | Un client qui réessaie renvoie les mêmes octets ; le chemin compte, donc la même clé sur une autre commande donne `422`. | Corps JSON normalisé (ordre des clés, espaces) | [#16] |
| 4 | 2026-12-10 | Réponses enregistrées | Code, `Content-Type` et corps de toute réponse sous 500 ; une erreur 500 supprime la clé | Une 4xx dépend seulement de la requête, la rejouer est juste ; après une 500 la transaction du paiement est annulée, le client doit pouvoir réessayer. | N'enregistrer que les succès | [#16] |
| 4 | 2026-12-10 | Purge des clés | Modèle `MassPrunable`, `model:prune` planifié toutes les heures, service `scheduler` (`schedule:work`) dans Compose, durée réglée par `MIAMZY_IDEMPOTENCY_TTL_HOURS` (24) | Mécanisme natif de Laravel ; une clé vit au plus 25 h, ce qui ne change pas le résultat : elle rejoue une réponse juste. | Purge à chaque requête ; cron système | [#16] |
| 4 | 2026-12-10 | Clé restée en cours | Si le processus meurt en plein paiement, la clé répond `409` jusqu'à sa purge | Cas rare ; le client peut payer avec une nouvelle clé, et la commande reste protégée par son verrou. | Délai de reprise configurable sur les clés sans réponse | [#16] |
| 4 | 2026-12-10 | Commande déjà payée | `PayOrder` lève une exception métier, traduite en `409` (`conflict`) par `$exceptions->map()` ; « une clé différente crée un nouveau paiement » se montre sur une autre commande | Payer deux fois la même commande est le double débit que l'étape doit empêcher ; l'action ne dépend pas de HTTP et l'erreur n'encombre pas les logs. | Autoriser plusieurs paiements par commande | [#16] |
| 5 | 2026-12-10 | Champs des utilisateurs | La table contient `name`, `email`, `phone` (ajouté, E.164, facultatif) et `password` (haché bcrypt) ; seuls `id`, `displayName` (prénom et initiale) et `memberSince` sortent, aucune route ne renvoie `email`, `phone` ni `password` | Ce qu'un autre client voit d'un membre : son prénom et son ancienneté ; l'e-mail et le téléphone servent au compte, le hash ne sort jamais. | Renvoyer l'e-mail à son propriétaire (pas d'authentification dans ce TP) | [#18] |
| 5 | 2026-12-10 | Garantie contre une fuite | Liste blanche à trois niveaux : la Query ne lit que `id`, `name`, `created_at` (le mode strict d'Eloquent bloque toute autre lecture), la Resource nomme chaque champ, le contrat 1.0.2 ferme toutes les réponses (`additionalProperties: false`, `Order` écrit à plat) | Une colonne ajoutée demain ne sort pas toute seule ; si quelqu'un l'ajoute par erreur à une Resource, le test de contrat de la route échoue. OWASP API3:2023. | Liste noire `$hidden` sur le modèle : une colonne oubliée dans la liste fuirait | [#18] |
| 5 | 2026-12-10 | Preuve de l'absence de fuite | `PrivateUserFieldsTest` cherche l'e-mail, le téléphone et le hash dans toutes les valeurs des réponses du profil et des commandes, et le contrat fermé est vérifié sur chaque route ; sabotages : `email` ou `phone` ajouté à la Resource, champ ajouté aux commandes | Les valeurs sont cherchées dans le JSON décodé : dans le JSON brut, les `/` du hash sont échappés et une fuite passerait. | Comparer seulement les noms des clés | [#18] |
| 6 | 2026-12-10 | Limite de requêtes | Par adresse IP, stockée dans Redis, 120 lectures et 20 écritures par minute, vérifiée avant tout accès à la base | Sans authentification, l'IP est la seule clé ; Redis est partagé entre 3 serveurs (sinon 3 fois la limite) et une requête refusée ne touche pas PostgreSQL. | Compteur en base (la requête refusée toucherait la base) ; compteur en mémoire par serveur ; limite unique | [#1] |
| 6 | 2026-12-10 | Place du compteur | `throttleApi()` place le limiteur en tête du groupe `api` ; un seul limiteur `api` choisit la limite selon la méthode (GET et HEAD comptent comme lectures) et garde deux compteurs par IP, réglés par `MIAMZY_RATE_LIMIT_READS` et `MIAMZY_RATE_LIMIT_WRITES` | Toute route ajoutée est limitée sans y penser ; la requête refusée s'arrête avant la lecture du JSON, l'idempotence et le contrôleur (test : journal SQL vide). Les écritures épuisées ne bloquent pas les lectures. | Deux limiteurs posés par groupe de routes (une route rangée hors des groupes ne serait pas limitée) | [#20] |
| 6 | 2026-12-10 | Stockage du compteur | Limiteur standard de Laravel sur le cache, qui est Redis (`CACHE_STORE=redis`) | Les 3 serveurs lisent le même compteur, incrémenté de façon atomique par Redis ; les tests tournent sur le cache en mémoire, sans Redis. Coût mesuré : 5 allers-retours Redis par requête au lieu de 1, moins d'une milliseconde. | `throttleWithRedis()` (un script Lua par requête, mais un vrai Redis obligatoire pendant les tests) | [#20] |
| 6 | 2026-12-10 | Réponse 429 | Problème RFC 9457 `too-many-requests`, `detail` en français avec le délai, en-têtes `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining` et `X-RateLimit-Reset` ; l'exception de Laravel est traduite par `$exceptions->map()` en `ProblemException`, qui porte maintenant des en-têtes | Même forme que toutes les autres erreurs, et le client sait quand réessayer. Le rendu des erreurs ne connaît aucun cas particulier. | Branche dédiée dans `RenderProblem` ; réponse fabriquée par le limiteur (`Limit::response()`, hors du format commun) | [#20] |
| 6 | 2026-12-10 | Adresse IP derrière un répartiteur de charge | Liste des proxys de confiance dans `TRUSTED_PROXIES`, vide par défaut : `X-Forwarded-For` n'est lu que s'il vient d'un proxy listé | Derrière un répartiteur, toutes les requêtes portent son IP : le premier client trop rapide bloquerait tout le monde. Sans liste, un client pourrait choisir lui-même son IP en envoyant l'en-tête. | Faire confiance à tous les proxys (`*`) | [#20] |
| 6 | 2026-12-10 | IP partagée | Limite connue : les clients derrière une même IP publique (une école, un réseau d'entreprise) partagent les 120 lectures par minute | Sans authentification, rien d'autre ne distingue deux clients. Avec des comptes, le compteur passerait par utilisateur. | Monter la limite pour tous | [#20] |
| 6 | 2026-12-10 | Preuve | 200 lectures donnent 120 réponses `200` et 80 `429` ; un client d'une autre IP reçoit `200` pendant ce temps ; un compteur par IP visible dans Redis ; 9 tests, chacun vérifié par sabotage | La boucle montre la limite exacte, les tests empêchent une régression. | | [#20] |
| 7 | 2026-12-10 | Code promo | Champ optionnel `promoCode`, champs de réponse ajoutés, `totalCents` inchangé, pas de `/v2` ; remise en pourcentage ou montant fixe | Ajouter un champ optionnel ne casse aucun client existant. | Version 2 de l'API ; pourcentage seul | [#1] |
| 7 | 2026-12-10 | Ce qui change dans l'API | Requête : `promoCode` facultatif sur `POST /v1/orders`. Réponse `Order` et `OrderSummary` : `subtotalCents`, `discountCents` et `promoCode` ajoutés, toujours présents (`0` et `null` sans code). Aucun champ renommé ni supprimé ; `totalCents` garde son sens, le montant à payer, que le paiement débite | Un ancien corps reste valide et une ancienne appli lit les mêmes champs avec les mêmes valeurs : rien n'est cassant, la v1 continue. Les champs toujours présents donnent une forme stable. | `totalCents` avant remise et un nouveau champ pour le montant à payer (les applis installées afficheraient et paieraient le mauvais montant) | [#22] |
| 7 | 2026-12-10 | Version du contrat | `1.0.2` passe à `1.1.0`, pas de `/v2` | Semver : un ajout compatible monte le numéro du milieu. Les réponses fermées à l'étape 5 (`additionalProperties: false`) protègent le serveur contre une fuite, elles ne promettent pas aux clients une liste de champs figée : un client ignore les champs qu'il ne connaît pas (Zalando, règle 108). | Version 2 de l'API avec la v1 maintenue à côté (deux versions à faire vivre pour un ajout) | [#22] |
| 7 | 2026-12-10 | Calcul de la remise | Enum `DiscountType` (`percent` ou `fixed`) : pourcentage arrondi à l'inférieur, remise plafonnée au sous-total ; le sous-total n'est pas stocké, il vaut `totalCents + discountCents` | Calcul en centimes entiers, sans flottant ; un total ne passe jamais sous zéro. Ne stocker que la remise et le total évite deux colonnes qui pourraient se contredire. | Colonne `subtotal_cents` remplie par la migration (recopie de 5000 lignes et une égalité à garder vraie à la main) | [#22] |
| 7 | 2026-12-10 | Codes et commandes existantes | Table `promo_codes` (code unique, type, valeur, expiration facultative) ; le code est recopié sur la commande ; les commandes existantes gardent `discount_cents = 0` par défaut | Comme le nom et le prix des plats, la commande garde ce qui a été appliqué même si le code change ou disparaît ; aucune donnée existante n'est réécrite. | Clé étrangère vers `promo_codes` (l'historique dépendrait du code actuel) | [#22] |
| 7 | 2026-12-10 | Code invalide | `422` sur `promoCode` pour un code inconnu ou expiré ; casse indifférente (le code est mis en majuscules) ; la règle « utilisable » est un scope `redeemable()` du modèle, utilisé par la validation et par l'action | Ignorer un mauvais code laisserait croire au client qu'il a une remise. Une seule définition de « non expiré ». | Ignorer le code et créer la commande au prix plein | [#22] |
| 7 | 2026-12-10 | Preuve | La même commande (2 × plat 1) sans code (`4500`, remise `0`) puis avec `BIENVENUE10` (`4500`, remise `450`, total `4050`), code expiré en `422` ; 7 tests fonctionnels et 2 unitaires, chacun vérifié par sabotage | Montre le prix qui tient compte du code et la commande sans code identique à avant. | | [#22] |
| 7 | 2026-12-10 | Hors périmètre | Pas de limite d'utilisation (une fois par client, nombre maximal) ni d'administration des codes | Non demandé par l'étape ; s'ajouterait sans changer le contrat. | | [#22] |
| 8 | 2026-12-10 | Les 6 tests du filet | Groupe PHPUnit `filet` (`composer test -- --group=filet`), un test par dégât évité ; la suite complète (`composer test`) garde tous les autres | Rejeu du paiement : double débit. Liste plafonnée : table entière lue. Profil : données personnelles exposées. 404 : erreur qui ment. Limite : base saturée. Promo : mauvais montant débité. | Un test par route (couvre les routes, pas les protections) | [#24] |
| 8 | 2026-12-10 | Ce que vérifie chaque test, au-delà du statut | Rejeu : corps identique à la première réponse, donc même paiement. Liste : 100 éléments et `meta.perPage` à 100. Profil : e-mail, téléphone et hash absents de toutes les valeurs, réponse conforme au contrat fermé. 404 : corps RFC 9457 exact et `Content-Type: application/problem+json`. Limite : journal SQL vide. Promo : `amountCents` égal au total remisé | Un statut correct peut cacher une mauvaise réponse ; chaque test vérifie la donnée que la protection garantit. | Vérifier le statut seul | [#24] |
| 8 | 2026-12-10 | Test du double paiement | Le filet garde le test de rejeu, pas celui qui compte les paiements | Le double débit est bloqué trois fois (middleware d'idempotence, `409` « commande déjà payée », index unique sur `payments.order_id`). Sans le middleware, une seule ligne reste en base : le test qui compte les paiements reste vert, le rejeu passe au rouge. La règle `409` est gardée par `test_returns_conflict_problem_when_order_is_already_paid`, dans la suite complète. | Compter les lignes de `payments` (ne rougit qu'en retirant les trois protections) | [#24] |
| 8 | 2026-12-10 | Preuve du sabotage | Retirer `->middleware(EnsureIdempotency::class)` de la route `POST orders/{orderId}/payments` dans `routes/api.php`, lancer le filet : 1 rouge (le rejeu reçoit `409` au lieu de la réponse rejouée), 5 verts, puis remettre la ligne ; chaque test du filet avait déjà été vérifié par sabotage dans son étape | Un test qui ne peut pas échouer ne protège rien ; le geste tient en une ligne et se refait à la main. | Script de sabotage versionné (un outil qui réécrit le code n'a pas sa place dans le dépôt) | [#24] |
| 8 | 2026-12-10 | README | Remplace celui de Laravel : prérequis, une commande, tests, liens vers les autres documents | Ce que demande l'étape : lancer l'API et les tests sans rien installer d'autre que Docker, sans répéter ce que disent déjà DECISIONS et la doc de la CI. | | [#24] |
| 8 | 2026-12-10 | Base des tests | Base Postgres `testing` (convention de Laravel Sail), créée par `migrate` au démarrage ; `RefreshDatabase` rejoue chaque test dans une transaction annulée | Même moteur qu'en développement ; Laravel crée lui-même une base Postgres manquante, y compris sur un volume existant. Le nom `testing` est écrit dans `phpunit.xml` et `docker/setup.sh`. | SQLite en mémoire (autre moteur) ; script d'initialisation Postgres (ne tourne que sur un volume vide) ; fichier `.env.testing` (duplique toute la configuration) | [#4] |
| 8 | 2026-12-10 | Tests | PHPUnit, une règle par test, réponses validées contre `openapi.yaml` | Le contrat et le code ne peuvent pas diverger sans que les tests échouent. | Tests de comportement seuls | [#1] |
| 9 | 2026-12-10 | Ressource et méthode | `PUT /v1/couriers/{courierId}/position` pour envoyer, `GET` sur la même adresse pour lire | Un livreur n'a qu'une position courante : la requête la remplace, elle ne crée rien. `PUT` est idempotent (RFC 9110, 9.2.2) : un envoi répété après une coupure réseau ne change rien. | `POST /v1/couriers/{courierId}/positions` (une ressource créée par envoi, qu'on ne relit jamais) | [#26] |
| 9 | 2026-12-10 | Garder toutes les positions ? | Non : seule la dernière est gardée, dans le cache (Redis en production), oubliée après 2 minutes sans envoi | Toutes les 5 secondes, c'est 17 280 lignes par livreur et par jour, que personne ne lit. Une position est une donnée personnelle : on ne garde que ce qui sert (RGPD, minimisation). L'expiration fait disparaître un livreur qui a coupé son téléphone (`404`). | Table `courier_positions` dans PostgreSQL (une écriture SQL toutes les 5 secondes par livreur, un historique à purger) | [#26] |
| 9 | 2026-12-10 | Limite par livreur | 30 positions par minute et par livreur (limiteur `positions`, compté par `courierId`), réglable par `MIAMZY_RATE_LIMIT_POSITIONS` ; la limite par adresse IP de l'étape 6 est retirée de cette route | 30, c'est 2,5 fois le rythme normal (12 par minute) : les renvois après une coupure passent. Des livreurs en 4G partagent souvent la même adresse IP publique : compter par IP bloquerait les autres livreurs, comme l'école de la ligne « IP partagée » de l'étape 6. | Compter par IP (bloque les voisins) ; garder les deux limites (20 écritures par minute et par IP : deux livreurs derrière la même IP se bloquent dès la première minute) | [#26] |
| 9 | 2026-12-10 | Livreurs | Table `couriers` (id, nom), 10 livreurs dans les données de démo ; un livreur inconnu reçoit `404` ; la lecture prend d'abord la position dans le cache et n'interroge la base que si elle est absente | Sans table, n'importe quel identifiant serait accepté et remplirait le cache de positions. Le client relit toutes les 5 secondes : une position présente prouve déjà que le livreur existe, la lecture courante ne touche donc pas PostgreSQL. L'envoi, lui, fait un `SELECT` par position. | Vérifier le livreur en base à chaque lecture ; garder en cache la liste des livreurs (à invalider quand un livreur part) | [#26] |
| 9 | 2026-12-10 | Limite connue : pas d'authentification | N'importe qui peut envoyer une position pour n'importe quel livreur, et tout le monde peut la lire ; un client qui change d'identifiant à chaque envoi n'est freiné par aucune limite | Comme pour les autres routes, l'authentification est hors du périmètre du TP ; il faudrait qu'un livreur ne puisse écrire que sa position et qu'un client ne lise que celle du livreur de sa commande en cours. Une deuxième limite large par IP fermerait le contournement, au prix d'une valeur de plus à régler. | | [#26] |
| 9 | 2026-12-10 | Limite connue : rafale simultanée | 50 requêtes envoyées exactement en même temps en laissent passer environ 37 au lieu de 30 | Le limiteur de Laravel lit le compteur puis l'incrémente en deux temps. Un téléphone envoie ses positions l'une après l'autre ; la démo aussi, et obtient exactement 30 `200` et 20 `429`. | `throttleWithRedis` (compteur atomique, mais Redis obligatoire dans les tests et la CI) | [#26] |
| 9 | 2026-12-10 | Version du contrat | `1.1.0` passe à `1.2.0` | Deux routes ajoutées, rien de modifié : ajout compatible. | | [#26] |
| 9 | 2026-12-10 | Preuve | Script `scripts/demo-livreurs.sh` : le livreur 2 envoie sa position, le livreur 1 en envoie 50 d'un coup, le livreur 2 continue toutes les 5 secondes, puis un client lit sa position ; autre adresse d'API par `MIAMZY_API_URL` | La démo demandée par le sujet, rejouable par le correcteur en une commande. | Requêtes Bruno seules (pas de deux livreurs dans la même démo) | [#26] |
| 9 | 2026-12-10 | `composer audit` en échec sur 2 alertes | Les 2 alertes ignorées par identifiant GHSA dans `composer.json` (`config.policy.advisories.ignore-id`) ; toutes les autres bloquent toujours la CI | Faux positifs : chez Packagist, les bornes sont jointes par `\|` (« ou »), ce qui couvre toutes les versions. D'après GitHub, GHSA-5wcm-3v2w-8362 est corrigée en 13.27.0 et GHSA-78fx-h6xr-vch4 ne touche que les versions antérieures à 12.1.1 : notre v13.46 n'est pas concernée. Problème déjà signalé à Packagist ([composer/packagist#2042](https://github.com/composer/packagist/issues/2042)) ; les 2 lignes seront retirées quand le ticket sera fermé. | Ignorer par sévérité (laisserait passer toutes les vraies alertes moyennes) ; désactiver l'audit dans la CI (perd la protection) ; attendre la correction (CI rouge d'ici là) | [#26] |
| 9 | 2026-12-10 | Licence | MIT : fichier `LICENSE`, déclarée aussi dans `composer.json` et dans `info.license` du contrat | Licence courte et permissive, celle du squelette Laravel ; un correcteur sait ce qu'il a le droit de faire du code. | Aucune licence (tous droits réservés par défaut) | [#28] |
| 9 | 2026-12-10 | Adresse du serveur dans le contrat | `servers` avec des variables `scheme`, `host` et `port`, qui valent par défaut l'adresse du lancement local ; contrat `1.2.1` | L'adresse n'est plus écrite en dur : les outils qui lisent le contrat (clients générés, Swagger UI) laissent choisir l'hôte et le port. Changement de documentation seul : version de correctif. | Une entrée `servers` par environnement (aucun environnement de production dans le TP) | [#28] |

[#1]: https://github.com/ianadou/miamzy-api/pull/1
[#4]: https://github.com/ianadou/miamzy-api/pull/4
[#5]: https://github.com/ianadou/miamzy-api/pull/5
[#6]: https://github.com/ianadou/miamzy-api/pull/6
[#7]: https://github.com/ianadou/miamzy-api/pull/7
[#10]: https://github.com/ianadou/miamzy-api/pull/10
[#12]: https://github.com/ianadou/miamzy-api/pull/12
[#14]: https://github.com/ianadou/miamzy-api/pull/14
[#16]: https://github.com/ianadou/miamzy-api/pull/16
[#18]: https://github.com/ianadou/miamzy-api/pull/18
[#20]: https://github.com/ianadou/miamzy-api/pull/20
[#22]: https://github.com/ianadou/miamzy-api/pull/22
[#24]: https://github.com/ianadou/miamzy-api/pull/24
[#26]: https://github.com/ianadou/miamzy-api/pull/26
[#28]: https://github.com/ianadou/miamzy-api/pull/28

# Journal de décisions, bloc 2 : Groupe Eddin ADOU

## Rôles et droits

Tableau écrit avant le code de l'étape 1, puis tenu à jour. « 404 » veut dire que la ressource d'un autre est traitée comme inexistante (étape 4), « 403 » que la route est connue mais refusée à ce rôle (étape 5). Sans jeton, toute route autre que l'inscription, la connexion et la recherche répond `401`.

| Route | Client | Livreur | Admin | Jeton partenaire |
|---|---|---|---|---|
| `POST /v1/users` (inscription) | public | public | public | public |
| `POST /v1/tokens` (connexion) | public | public | public | public |
| `GET /v1/restaurants?q=` (recherche) | public | public | public | public |
| `GET /v1/users/{id}` | le sien, sinon 404 | le sien, sinon 404 | tous | 403 |
| `PATCH /v1/users/{id}` | le sien, sinon 404 | le sien, sinon 404 | le sien, sinon 404 | 403 |
| `GET /v1/orders` | les siennes | 403 | 403 | 403 |
| `POST /v1/orders` | pour lui-même | 403 | 403 | 403 |
| `GET /v1/orders/{id}` | la sienne, sinon 404 | payée ou livrée, sinon 404 | toutes | 403 |
| `POST /v1/orders/{id}/payments` | la sienne, sinon 404 | 403 | 403 | 403 |
| `PATCH /v1/orders/{id}` (statut `delivered`) | 403 | une commande payée | 403 | 403 |
| `PUT /v1/couriers/{id}/position` | 403 | la sienne, sinon 403 | 403 | 403 |
| `GET /v1/couriers/{id}/position` | oui | oui | oui | 403 |
| `GET /v1/admin/orders` | 403 | 403 | oui | 403 |
| `POST /v1/admin/partner-tokens`, `DELETE /v1/admin/partner-tokens/{id}` | 403 | 403 | oui | 403 |
| `GET /v1/restaurants/{id}/orders` | 403 | 403 | 403 | son restaurant, sinon 403 |

## Étape 1 : Comptes et rôles

- Ce qu'on a décidé :
  - Trois rôles dans une colonne `users.role` (`client`, `courier`, `admin`, contrainte `CHECK`, `client` par défaut) et l'enum PHP `Role`. Un livreur est un compte `courier` relié à sa ligne de `couriers` par `couriers.user_id` (unique).
  - Inscription par `POST /v1/users` (`name`, `email`, `password`) : l'action `RegisterUser` écrit chaque champ un par un et pose `Role::Client` elle-même. Un champ `role` envoyé est ignoré, comme tout champ inconnu ; la réponse `201` est le profil (`id`, `displayName`, `role`, `memberSince`) avec l'en-tête `Location`.
  - Mot de passe haché avec bcrypt (`Hash::make`, coût 12, le défaut de Laravel), au moins 12 caractères et au plus 72 octets ; l'e-mail est enregistré en minuscules.
  - Aucune route ne crée de livreur ni d'administrateur, et aucune ne change un rôle : ces comptes se créent sur le serveur (seeder, console). Les comptes de démo (2 clients, 2 livreurs, 1 admin, adresses `@miamzy.example`) sont créés par `DemoAccountSeeder` à chaque démarrage, même sur une base déjà remplie, avec le mot de passe `MIAMZY_DEMO_PASSWORD` tiré au hasard par `docker/setup.sh` dans `.env` au premier lancement.
  - Contrat `1.3.0` : route `POST /users` et champ `role` ajoutés au profil.
- Pourquoi :
  - bcrypt est lent exprès et sale chaque empreinte : un attaquant qui vole la table ne peut tester que quelques milliers de mots de passe par seconde et par carte graphique, et doit recommencer pour chaque compte. SHA-256 est conçu pour être rapide (des milliards d'essais par seconde sur une carte graphique) et, sans sel, deux mots de passe identiques donnent la même empreinte : les tables précalculées les retrouvent tout de suite.
  - La limite de 72 octets est celle de bcrypt : au-delà, il ignore la fin du mot de passe en silence.
  - Le rôle n'est jamais lu dans la requête : c'est la seule façon de garantir qu'une inscription ne fabrique pas un administrateur (affectation de masse, OWASP API3). Écrire les champs un par un rend la liste visible dans l'action.
  - Un mot de passe de démo écrit dans le dépôt ouvrirait le compte admin de toute installation ; tiré au hasard, il est propre à chaque machine et ne quitte jamais `.env`.
  - Une empreinte par compte de démo : avec un seul calcul pour les cinq, la capture montrait cinq empreintes identiques, ce qui révèle que les mots de passe sont les mêmes.
- Ce qu'on a écarté, et pourquoi :
  - SHA-256, même salé : trop rapide, il ne freine pas une attaque par force brute.
  - Argon2id : recommandé en premier par l'OWASP et disponible dans notre PHP, mais il demande de régler la mémoire selon le serveur, et bcrypt au coût 12 reste dans les recommandations de l'OWASP. Le changement se fera par `Hash::needsRehash` à la connexion si besoin.
  - Le cast `hashed` d'Eloquent : il n'est pas appliqué par l'insertion groupée des seeders, et il accepte tel quel une valeur qui ressemble déjà à une empreinte bcrypt. `Hash::make` dans l'action est explicite.
  - Une route admin qui crée des administrateurs : un compte admin volé pourrait en créer d'autres ; rien dans le TP ne le demande.
  - Refuser l'inscription d'un e-mail déjà pris sans le dire : il faudrait un e-mail de confirmation (réponse identique dans les deux cas). Limite connue : la réponse `422` « adresse déjà utilisée » révèle qu'un compte existe ; la limite de 20 écritures par minute et par IP freine ce test en série.
  - Hacher séparément les 200 clients générés : 200 calculs bcrypt ajouteraient environ une minute au premier lancement ; ils gardent une empreinte commune d'un mot de passe tiré au hasard que personne ne connaît, et ne servent pas à se connecter.

## Étape 2 : Une connexion qui rend un jeton

- Ce qu'on a décidé :
  - `POST /v1/tokens` (`email`, `password`) renvoie `200` et `{ accessToken, tokenType: "Bearer", expiresIn }`. Le jeton est un JWT signé en HS256 par `firebase/php-jwt` (`JsonWebTokens`), avec `iss`, `aud`, `iat`, `exp`, `sub` (identifiant de l'utilisateur) et `role`.
  - Durée de vie : `MIAMZY_JWT_TTL_SECONDS` (900 par défaut), plafonnée à 900 secondes dans le code (`UserTokens::MAX_TTL_SECONDS`) : la configuration peut raccourcir la durée, jamais l'allonger. À l'expiration, le client reçoit `401` et se reconnecte : pas de jeton de rafraîchissement.
  - Mauvais mot de passe et e-mail inconnu donnent la même réponse : `401` `invalid-credentials`, « E-mail ou mot de passe incorrect. », même en-tête `WWW-Authenticate`. Pour un e-mail inconnu, l'action vérifie quand même le mot de passe contre une empreinte bcrypt fixe de même coût, pour que le temps de réponse ne trahisse pas le compte.
  - Toutes les routes sont fermées par défaut : le middleware `RequireAuthentication`, ajouté au groupe `api`, refuse toute requête sans jeton valide (`401` `unauthenticated`, `WWW-Authenticate: Bearer`, ou `Bearer error="invalid_token"` pour un jeton refusé, selon la RFC 6750). Seuls les contrôleurs marqués de l'attribut `#[PublicEndpoint]` (inscription et connexion, puis la recherche de restaurants à l'étape 8) y échappent.
  - Le serveur relit l'utilisateur en base à chaque requête (garde `jwt` de Laravel par `Auth::viaRequest`) : un compte supprimé perd l'accès tout de suite, et c'est le rôle en base qui fait foi, pas celui du jeton. Le middleware oublie l'utilisateur de la requête précédente (`Auth::forgetGuards()`) : sans cela, un test qui change de jeton gardait le premier utilisateur.
  - La clé `JWT_SECRET` (64 caractères hexadécimaux, 256 bits) est tirée au hasard dans `.env` par `docker/setup.sh` ; sous 32 caractères, l'API refuse de signer ou de vérifier.
  - Contrat `2.0.0` : schéma `bearerAuth` appliqué à toutes les routes sauf `POST /tokens` et `POST /users`, réponse `401` ajoutée partout.
- Pourquoi :
  - Le contenu d'un JWT est lisible par quiconque le détient (il est seulement encodé en base64) : on n'y met que ce qui sert à reconnaître l'utilisateur, jamais l'e-mail, le nom, le téléphone ni bien sûr le mot de passe ou son empreinte.
  - HS256 : un seul programme signe et vérifie les jetons, une clé partagée suffit ; la bibliothèque impose l'algorithme attendu (`new Key($secret, 'HS256')`), ce qui ferme `alg: none` et la confusion d'algorithmes.
  - 15 minutes limitent la durée d'utilisation d'un jeton volé, puisqu'un JWT ne se révoque pas.
  - Un `401` identique empêche l'énumération des comptes (cas 2 du bloc 2).
  - Fermer par défaut : une route ajoutée demain est protégée sans y penser ; il faut un geste visible (`#[PublicEndpoint]`) pour l'ouvrir.
  - L'authentification passe après le compteur de requêtes : un client qui dépasse la limite est refusé avant toute lecture en base (le test de l'étape 6 du TP 1 reste vrai).
  - Rendre l'authentification obligatoire casse tous les clients existants : c'est un changement majeur du contrat (semver), d'où `2.0.0`.
- Ce qu'on a écarté, et pourquoi :
  - RS256 (clé privée et clé publique) : utile quand d'autres services vérifient nos jetons sans pouvoir en signer ; ici l'API est seule.
  - Laravel Sanctum : ses jetons sont des chaînes opaques stockées en base, pas des JWT ; le TP demande un jeton signé qu'on peut décoder et modifier à la main (étape 3).
  - Faire confiance au `role` du jeton sans relire la base : un rôle retiré resterait valable jusqu'à 15 minutes. Coût de la relecture : une requête par clé primaire à chaque appel ; la lecture de la position d'un livreur (étape 9 du TP 1) ne touche plus seulement Redis, son test vérifie maintenant qu'elle ne lit pas la table `couriers`.
  - Jeton de rafraîchissement : il faudrait le stocker, le révoquer et le faire tourner ; hors du périmètre, le client se reconnecte.
  - Passer en `/v2` : aucune appli n'est déployée avec la v1, et le TP demande que les routes du TP 1 répondent `401`. Le préfixe reste `/v1`, la version du contrat signale la rupture.
  - Un message différent pour un jeton absent et un jeton refusé ? Gardé, car il n'apprend rien à un attaquant (il sait s'il a envoyé un jeton) et aide le client à savoir s'il doit se reconnecter.
- Après relecture de sécurité (agent indépendant) :
  - La limite par livreur de l'étape 9 du TP 1 passe avant l'authentification et ne comptait que `courierId` : 30 requêtes sans jeton bloquaient le vrai livreur. Elle compte maintenant chaque envoyeur : `courierId` plus le `sub` d'un jeton dont la signature est vérifiée (sans lire la base, le refus reste sans requête SQL), sinon l'adresse IP. Test et preuve ajoutés.
  - Les comptes de démo, admin compris, partagent un mot de passe et étaient recréés à chaque démarrage : ils ne sont plus créés en production (`app()->isProduction()`).
  - Les paramètres `$password` des actions portent `#[\SensitiveParameter]` : un mot de passe n'apparaît jamais dans la trace d'une exception journalisée.
  - Limites connues, gardées : le `422` « adresse déjà utilisée » de l'inscription révèle qu'un compte existe (voir étape 1) ; deux inscriptions simultanées avec la même adresse donnent une `500` à l'une d'elles (l'index unique tranche) ; `404`, `405` et `OPTIONS` répondent sans jeton, car le routeur de Laravel tranche avant les middlewares (le contrat est public de toute façon).

## Étape 3 : Un jeton qu'on ne peut pas modifier

- Ce qu'on a décidé :
  - Le code vérifie le jeton, il ne se contente pas de le lire : la seule ligne qui ouvre un jeton est `JWT::decode($token, new Key($this->secret(), self::ALGORITHM))` dans `app/Auth/JsonWebTokens.php`. Elle recalcule la signature HS256 avec notre clé et la compare à celle du jeton, contrôle `exp`, `iat` et `nbf`, puis le code exige en plus `iss`, `aud` et `exp`.
  - Un jeton sans signature (`alg: none`) est refusé : l'objet `Key` fixe l'algorithme attendu à HS256, et la bibliothèque rejette tout jeton qui en annonce un autre, `none` compris, avant même de calculer la signature.
  - Huit tests d'attaque (`TamperedTokenTest`) : rôle changé à la main, utilisateur changé à la main, `alg: none`, autre clé, autre algorithme avec notre clé (HS512), jeton signé sans `exp`, jeton signé pour une autre audience, et un témoin signé correctement qui passe. Les deux outils de la preuve, `scripts/forger-jeton.py` et `scripts/decode-jwt.sh`, sont dans le dépôt pour rejouer l'attaque.
- Pourquoi :
  - Changer un seul caractère du contenu change la signature attendue : sans la clé, impossible de la recalculer. C'est exactement ce qui manquait dans le cas 3 du cours, qui décodait le jeton en base64 et le croyait.
  - Accepter l'algorithme annoncé par le jeton lui-même serait laisser l'attaquant choisir comment on le vérifie (`none`, ou confusion entre algorithmes) : l'algorithme est donc fixé côté serveur.
  - Un jeton signé sans date d'expiration serait valable pour toujours s'il fuyait : on le refuse même si sa signature est bonne.
  - Les tests ont été vérifiés par sabotage : avec un simple décodage base64 à la place de `JWT::decode`, 5 tests passent au rouge ; en rendant `exp` facultatif, le test du jeton sans expiration passe au rouge.
- Ce qu'on a écarté, et pourquoi :
  - Écrire notre propre vérification de signature : `hash_hmac` et une comparaison à temps constant suffisent en théorie, mais une bibliothèque maintenue et auditée gère déjà les cas pièges (en-tête mal formé, `kid`, algorithmes).
  - Lire l'algorithme dans l'en-tête du jeton pour choisir la clé (`kid`, liste de clés) : une seule clé et un seul algorithme suffisent ici, et c'est la configuration la plus difficile à mal utiliser.

## Étape 4 : Chacun ses données

- Ce qu'on a décidé :
  - L'identité vient toujours du jeton : les contrôleurs reçoivent l'utilisateur connecté (`#[CurrentUser] User $user`) et le passent aux requêtes et aux actions. Le `userId` du corps de `POST /v1/orders` n'est plus lu : la commande appartient à l'utilisateur du jeton.
  - Le filtre est dans la requête SQL, pas après : `Order::ownedBy($user)` (les siennes) pour la liste et le paiement, `Order::visibleTo($user)` pour la lecture (les siennes, toutes pour un administrateur). `ShowUserProfile` fait de même pour les profils.
  - La commande ou le profil d'un autre donne `404`, la même réponse, au mot près, qu'un identifiant qui n'existe pas.
  - Payer la commande d'un autre donne `404` et ne paie rien.
  - Les clés d'idempotence appartiennent à un utilisateur (colonne `user_id`, unicité sur `user_id` et `key`).
  - Contrat `2.1.0` : `userId` retiré de `CreateOrderRequest`, règles de visibilité décrites sur chaque route.
- Pourquoi :
  - C'est le cas 1 du bloc 2 (IDOR) : une route qui fait confiance à l'identifiant reçu laisse lire les commandes des autres en changeant un nombre dans l'URL.
  - `404` plutôt que `403` : un `403` confirmerait que la commande existe et laisserait compter les commandes de la plateforme ; le `404` ne dit rien de plus qu'une commande inexistante.
  - Filtrer dans la requête, c'est une seule règle pour lire et payer : impossible d'oublier le contrôle dans un contrôleur, et la commande d'un autre n'est même jamais chargée en mémoire.
  - Les clés d'idempotence étaient globales : un autre client qui rejouait la même clé sur la même URL avec le même corps recevait la réponse enregistrée du premier, donc son paiement. Un test le prouve.
  - Un index (`user_id`, `id`) sur `orders` sert la liste paginée « mes commandes » sans parcourir la table.
- Ce qu'on a écarté, et pourquoi :
  - Une Policy Laravel (`$this->authorize('view', $order)`) : il faut d'abord charger la commande, puis penser à appeler la règle dans chaque contrôleur ; le filtre dans la requête ne s'oublie pas.
  - Garder `userId` obligatoire et vérifier qu'il est égal à l'utilisateur du jeton : un champ qui ne peut prendre qu'une valeur ne sert à rien.
  - Faire de la vérification en `403` pour l'administrateur : il voit tout, la question ne se pose pas pour lui ; les refus par rôle sont l'étape 5.
  - La migration vide les clés d'idempotence existantes : elles ne vivent que 24 heures et n'avaient pas de propriétaire à qui les rattacher.

## Étape 5 : Des routes réservées à certains rôles

- Ce qu'on a décidé :
  - Chaque contrôleur déclare qui peut l'appeler, avec l'attribut `#[AllowRoles(...)]`, par exemple `#[AllowRoles(Role::Admin)]` sur `ListAllOrdersController`. Un middleware global du groupe `api`, `AuthorizeRole`, placé juste après l'authentification, compare le rôle de l'utilisateur (lu en base) à cette liste.
  - Refus par défaut : une route sans `#[AllowRoles]` ni `#[PublicEndpoint]` répond `403` à tout le monde, administrateur compris. Un test parcourt toutes les routes `/v1` et échoue si l'une d'elles ne déclare rien ; un autre enregistre une route sans attribut et vérifie le `403`.
  - Les droits suivent le tableau « Rôles et droits » plus haut. `GET /v1/admin/orders` donne la liste de toutes les commandes, même pagination que `GET /v1/orders`, réservée à l'administrateur.
  - `PATCH /v1/orders/{id}` avec `{"status": "delivered"}` : réservé au livreur, seulement pour une commande payée. Il fait passer la commande au nouveau statut `delivered`, ajouté à l'énumération et à la contrainte `CHECK` de la colonne.
  - Refus du `PATCH` : une deuxième livraison donne `409` ; tout autre statut, connu (`pending`) ou non (`volee`), donne `422`.
  - Un livreur voit les commandes payées ou livrées (`visibleTo`) et n'envoie que sa propre position : celle d'un autre livreur donne `403`.
  - Le refus est un `403` au format problème (`forbidden`, « Accès refusé »). Contrat `2.2.0`.
- Pourquoi :
  - C'est le cas 5 du bloc 2 : une route d'administration protégée seulement par l'authentification est ouverte à tout compte client. La règle doit être vérifiée par le serveur, pas par l'interface qui cache le bouton.
  - La règle est écrite à côté du code qu'elle protège : en ouvrant un contrôleur, on voit qui peut l'appeler. Avec le refus par défaut, oublier l'attribut ferme la route au lieu de l'ouvrir, et le test le signale.
  - Le `403` est ici honnête : la route existe et est documentée, cacher son existence n'apporterait rien. C'est la différence avec l'étape 4, où le `404` cache l'existence d'une ressource qui appartient à quelqu'un.
  - Pour la position d'un livreur, on répond `403` et pas `404` : les positions sont lisibles par tous les rôles, l'existence du livreur n'est pas un secret.
  - Un livreur ne voit pas les commandes en attente de paiement : elles ne sont pas encore à livrer.
- Ce qu'on a écarté, et pourquoi :
  - Un middleware `role:admin` ajouté route par route dans `routes/api.php` : une route où on l'oublie reste ouverte (autorisation par défaut).
  - Les Gates et Policies de Laravel pour les rôles : elles s'appellent dans chaque contrôleur et ne refusent rien si on oublie l'appel. Elles restent utiles pour des règles sur une ressource, que l'étape 4 a mises dans les requêtes.
  - Laisser le client choisir n'importe quel statut : une machine à états limitée à « payée vers livrée » suffit au sujet et ferme les retours en arrière.

## Étape 6 : Résister à la force brute

- Ce qu'on a décidé :
  - Les échecs de connexion sont comptés par compte, dans Redis (`RateLimiter` de Laravel, `app/Auth/LoginAttempts.php`). La clé est l'empreinte SHA-256 de l'e-mail en minuscules.
  - Au 5e échec en moins de 15 minutes, le compte est bloqué 15 minutes : `429` (`too-many-requests`) avec `Retry-After` en secondes. Réglable par `MIAMZY_LOGIN_MAX_FAILURES` et `MIAMZY_LOGIN_LOCKOUT_SECONDS`.
  - Le blocage est vérifié avant le mot de passe : pendant le blocage, même le bon mot de passe reçoit `429`. Une connexion réussie remet le compteur à zéro.
  - Un e-mail inconnu est compté et bloqué exactement comme un compte existant.
  - Chaque échec est journalisé (niveau `warning`) avec l'empreinte du compte (SHA-256 de l'e-mail), l'adresse IP et le nombre d'échecs, de même que chaque tentative refusée pendant le blocage. Le mot de passe tenté n'est jamais journalisé, et le paramètre `$password` porte `#[\SensitiveParameter]` (étape 2) pour ne pas apparaître dans une trace d'exception.
- Pourquoi :
  - C'est le cas 2 du bloc 2 : la limite par adresse IP du TP 1 (20 écritures par minute) n'empêche pas un attaquant qui change d'adresse de tester des milliers de mots de passe sur un même compte. Compter par compte l'arrête à 5 essais toutes les 15 minutes, quel que soit le nombre d'adresses.
  - Vérifier le blocage avant le mot de passe : sinon l'attaquant continuerait à tester pendant le blocage et saurait qu'il a trouvé quand la réponse change.
  - Compter aussi les e-mails inconnus : sinon le `429` n'apparaîtrait que pour les comptes existants, et l'énumération fermée à l'étape 2 rouvrirait.
  - L'empreinte de l'e-mail comme clé : Redis ne contient pas la liste des adresses visées.
  - Le journal permet de repérer une attaque (beaucoup d'échecs, beaucoup de comptes, une même adresse IP) ; y écrire le mot de passe tenté ferait du journal une liste de mots de passe, parfois les vrais avec une faute de frappe.
- Ce qu'on a écarté, et pourquoi :
  - Compter par adresse IP seulement : c'est ce que fait déjà la limite d'écriture, et c'est ce que l'attaque contourne.
  - Compter par couple compte et adresse IP : le vrai propriétaire ne serait pas gêné par un attaquant, mais un attaquant qui change d'adresse retrouverait 5 essais à chaque fois. Le prix du choix retenu : quelqu'un peut bloquer le compte d'un autre 15 minutes en se trompant exprès. On l'accepte, le blocage est court et ne divulgue rien.
  - Un blocage définitif qui demande un administrateur : déni de service trop facile.
  - Un CAPTCHA après quelques échecs : hors du périmètre d'une API sans interface.
- Après relecture de sécurité (agent indépendant, étapes 3 à 10) :
  - Les essais envoyés en parallèle passaient tous le contrôle : l'échec n'était compté qu'après bcrypt, et 15 requêtes simultanées vérifiaient 15 mots de passe. Chaque essai est maintenant réservé avant bcrypt par une incrémentation atomique du compteur Redis ; au-delà de 5, `429` sans vérifier le mot de passe. Test et preuve (`04-essais-en-parallele.md`) ajoutés.
  - Le journal contenait l'e-mail tel que saisi : une donnée personnelle, et parfois un mot de passe collé dans le mauvais champ. Il contient maintenant l'empreinte du compte ; pour enquêter sur un compte, on calcule l'empreinte de son e-mail.
  - Limites connues, gardées : n'importe qui peut bloquer un compte, administrateur compris, 15 minutes avec 5 requêtes (voir plus haut) ; un livreur peut marquer livrée n'importe quelle commande payée, car le modèle ne rattache pas une commande à un livreur (ce serait la prochaine étape, avec une affectation) ; le jeton partenaire voit le `userId` et le code promo des commandes, plus que ce dont un restaurant a besoin.

## Étape 7 : Seuls les champs autorisés

- Ce qu'on a décidé :
  - Chaque route d'écriture a une `FormRequest` qui nomme les champs acceptés. Les actions lisent ces champs un par un et les affectent un par un (`$user->name = $name`). Jamais de `create($request->all())` ni de `fill($request->all())`.
  - Les champs non prévus sont ignorés en silence. Les champs prévus mais invalides donnent `422` avec le champ fautif dans `errors`.
  - `PATCH /v1/users/{id}` modifie son propre profil. Il ne lit que `name`, obligatoire, 100 caractères au plus ; `role`, `email` et `password` envoyés sont ignorés. Le profil d'un autre donne `404`, comme en lecture (étape 4).
  - Contrat `2.4.0`.
  - Ce que le TP 1 faisait déjà, maintenant couvert par des tests d'attaque :
    - prix lu dans la carte en base, jamais dans le corps ;
    - quantité entre 1 et 50 ;
    - statut d'une nouvelle commande toujours `pending` ;
    - statut d'un `PATCH` limité à `delivered` (étape 5).
- Pourquoi :
  - C'est le cas 6 du bloc 2 (affectation de masse) : `update($request->all())` laisse le client écrire n'importe quelle colonne, `role` compris. On passe ainsi de client à administrateur avec une seule requête.
  - Ignorer plutôt que refuser les champs inconnus : un client à jour avec une future version du contrat ne casse pas, et l'attaquant n'apprend rien sur les colonnes qui existent.
  - Les modèles gardent aussi une liste `#[Fillable]` : si quelqu'un écrit un jour `fill($request->all())`, `role` n'y figure pas. C'est une deuxième barrière, pas la première.
  - Un test qui passe dès son écriture ne prouve rien : les quatre protections déjà en place ont été vérifiées par sabotage (corps copié dans le modèle, prix lu dans le corps, minimum de quantité retiré, statut libre), et chaque sabotage fait passer un test au rouge.
- Ce qu'on a écarté, et pourquoi :
  - Répondre `422` à tout champ inconnu (`additionalProperties: false` côté requête) : plus strict, mais le contrat devient cassant pour les clients. L'important est que le serveur ne lise pas ces champs.
  - Une route de changement de rôle pour l'administrateur : le sujet ne la demande pas, et la seule façon de devenir livreur ou administrateur reste les comptes de démo.

## Étape 8 : Une recherche sans injection SQL

- Ce qu'on a décidé :
  - `GET /v1/restaurants?q=` cherche `q` n'importe où dans le nom, sans distinction de casse. C'est une route publique (`#[PublicEndpoint]`), limitée à 20 résultats par ordre alphabétique ; `q` fait 100 caractères au plus, sinon `422`.
  - La requête est construite par Eloquent : `whereLike('name', '%'.$terme.'%')` dans `app/Queries/SearchRestaurants.php`. Le texte reçu part vers PostgreSQL comme paramètre lié (`ilike ?`), jamais collé dans la chaîne SQL.
  - `%`, `_` et `\` sont échappés dans le terme : ce sont des caractères ordinaires, pas des jokers.
  - Pour la démonstration, le seeder donne aux 20 restaurants des noms par type de cuisine, dont trois pizzerias.
  - Contrat `2.5.0`.
  - `scripts/sql-recherche.php` affiche la requête et ses paramètres réellement envoyés à la base.
- Pourquoi :
  - C'est le cas 7 du bloc 2 : en collant le texte dans la requête, `' OR '1'='1` ferme la chaîne et ajoute une condition toujours vraie, et l'attaquant écrit la fin de notre requête.
  - Avec un paramètre lié, la base reçoit la requête et le texte séparément : `' OR '1'='1` est cherché tel quel dans les noms, et aucun nom ne le contient.
  - Échapper les jokers : sans cela, `?q=%` ou `?q=_` renverraient toute la table. Ce n'est pas une injection, mais c'est une recherche qui ne fait pas ce qu'on lui demande.
  - Un test vérifie que le texte reçu n'apparaît pas dans la requête SQL mais dans ses paramètres. Remettre le code du cas 7 (`whereRaw` avec concaténation) fait passer 4 tests au rouge.
- Ce qu'on a écarté, et pourquoi :
  - Filtrer les caractères dangereux (apostrophes, mots-clés SQL) : une liste noire est toujours incomplète, et elle refuserait des noms légitimes comme « L'Atelier ».
  - La recherche plein texte de PostgreSQL (`tsvector`) : plus puissante, mais inutile pour 20 restaurants et une recherche par morceau de nom.
  - `whereRaw` avec des `?` : sûr lui aussi, mais Eloquent écrit déjà la requête sans SQL à la main.

## Étape 9 : Aucun secret dans le dépôt

- Ce qu'on a décidé :
  - Tous les secrets sont lus dans l'environnement (`.env`, ignoré par git). `.env.example` les nomme sans valeur : `APP_KEY`, `JWT_SECRET`, `MIAMZY_DEMO_PASSWORD`, `DB_PASSWORD`.
  - Un service Docker `secrets` passe avant tous les autres (`docker/secrets.sh`). Il crée `.env` s'il manque et tire au hasard chaque secret vide : 24 octets pour la base, 32 pour la clé de signature (64 caractères hexadécimaux), 12 pour les comptes de démo. `.env` passe en `600`.
  - Postgres ne reçoit plus son mot de passe par une variable écrite dans `compose.yaml` (`${DB_PASSWORD:-miamzy}`). Il le lit dans `docker/secrets/db_password`, fichier en `600` dans un dossier en `700`, ignoré par git. Le point d'entrée du conteneur le lit en `root` avant de lancer Postgres.
  - L'ancien mot de passe par défaut, `miamzy`, reste dans l'historique : on ne réécrit pas l'historique, on change le mot de passe. Une installation neuve en tire un au hasard. Une installation existante le change sans perdre ses données avec `scripts/changer-mot-de-passe-base.sh` (`ALTER ROLE` envoyé à `psql` par l'entrée standard, pour que le mot de passe n'apparaisse pas dans la liste des processus, puis mise à jour de `.env` et du fichier).
  - La clé de signature fait au moins 32 caractères, sinon l'API refuse de signer comme de vérifier (étape 2).
  - Des tests vérifient que `.env.example` ne contient aucune valeur secrète, que `.env` et le dossier des secrets sont ignorés, et que `compose.yaml` ne contient pas de mot de passe.
- Pourquoi :
  - C'est le cas 8 du bloc 2 : un secret poussé une fois reste dans l'historique et dans tous les clones, même effacé au commit suivant. Retirer le fichier ne suffit pas, il faut changer le secret.
  - Générer au premier lancement : personne n'a à inventer un mot de passe (il serait faible ou réutilisé), et deux installations n'ont jamais les mêmes secrets.
  - `miamzy` était un mot de passe de développement, sur une base que Docker n'expose pas hors de son réseau. La règle reste la même : un secret connu de tous se remplace, il ne se cache pas. Réécrire l'historique (`git filter-repo`) casserait les clones et les tags existants sans rendre le secret à nouveau secret.
  - Un fichier plutôt qu'une variable pour Postgres : la variable de `compose.yaml` apparaît dans `docker inspect` et dans la configuration affichée par `docker compose config`.
  - `root` lit le fichier : le script d'entrée de l'image Postgres le relit après être passé sous l'utilisateur `postgres`, qui ne pourrait pas lire un fichier en `600`. La relecture automatique de sécurité a signalé la première version, où le fichier était lisible par tous (`644`).
  - La preuve compare les vraies valeurs de `.env` à tout l'historique sans les afficher : on ne prouve pas l'absence d'une fuite en provoquant une fuite.
- Ce qu'on a écarté, et pourquoi :
  - Les `secrets:` de Docker Compose : hors Swarm, ils montent simplement le fichier de l'hôte dans le conteneur ; on retombe sur le même problème de droits.
  - Réécrire l'historique pour effacer `miamzy` : voir plus haut.
  - Un coffre à secrets (Vault, gestionnaire du fournisseur cloud) : la bonne réponse en production, disproportionnée pour un projet qui tourne sur un poste avec Docker.
  - Un outil d'analyse comme gitleaks : il n'est pas installé dans le projet ; la recherche par `git log --all -p` couvre les noms et les vraies valeurs.
- Vérification finale, avant la promotion dans `main` :
  - GitGuardian avait levé quatre alertes sur les pull requests du bloc 2, qui n'avaient pas été relues avant la fusion. Analyse de chaque alerte :
    - deux « mots de passe » dans `bruno/` (`azerty`, `mauvais-N`) : faux positifs, ce sont des valeurs fausses exprès, pour les tests du mot de passe trop court et de la force brute ;
    - les jetons de la preuve de l'étape 3 : fabriqués par l'attaquant (rôle changé, `alg: none`, autre clé), refusés par l'API, c'est le sujet de la preuve ;
    - quatre vrais jetons dans les preuves de l'étape 2, signés avec la clé de l'API : expirés depuis longtemps (15 minutes et 5 secondes), et la clé a 256 bits d'aléa, donc impossible à retrouver à partir d'eux. Un jeton signé reste un échantillon de la clé : leur signature est masquée dans les preuves et la clé de signature a été changée (`05-verification-finale.md`).
  - Les vraies valeurs actuelles de `.env` sont absentes de tout l'historique, et aucun fichier sensible n'est suivi par git.
  - Écarté : réécrire l'historique pour effacer ces jetons, pour la même raison que `miamzy` ; avec la clé changée, ils ne valent plus rien.

## Étape 10 : Un jeton partenaire

- Ce qu'on a décidé :
  - Un jeton partenaire est une chaîne aléatoire opaque : `mzp_` suivi de 32 octets aléatoires en hexadécimal. Il est créé par l'administrateur (`POST /v1/admin/partner-tokens`, avec `name` et `restaurantId`) et rendu une seule fois, avec `Cache-Control: no-store`.
  - La table `partner_tokens` n'en garde que l'empreinte SHA-256 (`token_hash`, unique), le restaurant, le nom du partenaire et `revoked_at`.
  - La garde d'authentification essaie d'abord un JWT d'utilisateur, puis, pour un jeton qui commence par `mzp_`, cherche son empreinte parmi les jetons non révoqués. Le partenaire devient alors le « principal » de la requête, comme un utilisateur.
  - Il n'a accès qu'aux routes marquées `#[AllowPartners]`, et une seule l'est : `GET /v1/restaurants/{id}/orders`, en lecture seule, pour son restaurant. Toute autre route lui répond `403`, grâce au refus par défaut de l'étape 5.
  - Un autre restaurant donne `403`, comme le prévoit le tableau des rôles. Les utilisateurs reçoivent `403` sur cette route.
  - Révocation : `DELETE /v1/admin/partner-tokens/{id}` remplit `revoked_at`. Le jeton reçoit `401` dès la requête suivante, et les autres jetons, même pour le même restaurant, ne changent pas.
  - Contrat `2.6.0`. Un index (`restaurant_id`, `id`) sur `orders` sert la liste paginée d'un restaurant.
- Pourquoi :
  - C'est le cas 4 du bloc 2 : une clé d'API qui ouvre toute l'API est un passe-partout. Le jeton partenaire est réduit à une action (lire), sur un périmètre (un restaurant), et on peut le couper à tout moment.
  - Opaque plutôt que JWT : un partenaire garde son jeton des mois, il faut pouvoir le révoquer, donc le chercher en base à chaque appel. Un JWT n'apporterait rien, puisque sa signature ne dispense pas de cette recherche.
  - L'empreinte seule en base : une fuite de la base ne donne aucun jeton utilisable. SHA-256 suffit, sans bcrypt : le jeton a 256 bits d'aléa, il ne se devine pas comme un mot de passe.
  - Le préfixe `mzp_` : il évite une requête en base pour les jetons qui ne sont pas partenaires, et il permet aux outils de détection de secrets de reconnaître un jeton qui fuit.
  - Un attribut à part, `#[AllowPartners]`, plutôt qu'un rôle « partenaire » dans l'énumération des rôles : un partenaire n'est pas un utilisateur et ne doit jamais passer une règle écrite pour les clients ou les administrateurs.
  - `403` pour un autre restaurant plutôt que `404` : la liste des restaurants est publique (étape 8), le refus ne révèle rien.
- Ce qu'on a écarté, et pourquoi :
  - Un JWT partenaire de longue durée sans table : impossible à révoquer avant son expiration.
  - OAuth 2 complet (`client_credentials`, portées multiples) : le bon outil si les partenaires étaient nombreux, mais un serveur d'autorisation pour une portée unique serait disproportionné. La réponse indique quand même `scope: orders:read` pour le jour où il y en aurait d'autres.
  - Une date d'expiration pour les jetons partenaires : utile, mais le sujet demande la révocation. C'est la prochaine amélioration (rotation, avec deux jetons valides pendant le changement).

## Étape 11 : Des tests d'attaque automatisés

- Ce qu'on a décidé :
  - 90 tests d'attaque, marqués `#[Group('attaque')]`, rejouent chaque attaque du bloc 2 contre l'API. Ils sont dans des classes nommées d'après l'attaque (`TamperedTokenTest`, `OwnershipTest`, `RoleAccessTest`, `BruteForceTest`, `MassAssignmentTest`, `SearchRestaurantsTest`, `PartnerTokenTest`, `SecretsTest`), plus quelques tests de `AuthenticationTest` et `CourierPositionTest`.
  - Une commande pour eux seuls : `docker compose exec app composer test:attaques`. Une commande pour tout, TP 1 compris : `composer test`. La CI lance toute la suite à chaque push.
  - Chaque test d'attaque a été vu en échec avant le code qui le fait passer, ou, quand la protection existait déjà (étape 7), vérifié par sabotage : on remet la faille dans le code, au moins un test passe au rouge.
  - Les réponses de refus sont aussi validées contre le contrat (`assertMatchesContract`) : un `401`, `403` ou `429` doit avoir la forme promise par `openapi.yaml`.
  - Le README explique comment lancer l'API, lancer les tests et utiliser les comptes de démo, avec un tableau attaque, classe de test, réponse attendue.
- Pourquoi :
  - Une faille corrigée sans test revient au prochain changement. Le test d'attaque garde la correction en vie, et son nom dit ce qu'il protège (`test_returns_forbidden_problem_when_client_calls_admin_route`).
  - Un groupe plutôt qu'une suite PHPUnit à part : une suite dupliquerait ces tests quand on lance tout ; le groupe les sélectionne sans les déplacer.
  - Un test qui ne peut pas échouer ne protège rien : d'où le sabotage systématique, noté dans les preuves de chaque étape.
- Ce qu'on a écarté, et pourquoi :
  - Un scanner automatique (OWASP ZAP) : utile en complément, mais il ne connaît pas nos règles métier (à qui appartient une commande, qui peut livrer).
  - Lancer la collection Bruno en CI : elle sert à la démonstration à la main ; les mêmes scénarios sont déjà couverts par PHPUnit.
