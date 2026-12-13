# Études de cas, bloc 2, Groupe : ..............

## Cas 1 : Le bulletin de Léa

- Le problème : la route vérifie que Léa est connectée mais pas que le bulletin demandé est le sien. Elle vérifie qui fait la requête (authentification) mais jamais ce qu'elle a le droit de lire (autorisation), l'id dans l'url suffit.
- Ce que l'attaquant peut faire, concrètement : en appelant `/v1/bulletins/2088` Léa reçoit le bulletin d'un autre élève, avec ses notes et ses appréciations. Les ids se suivent, donc un script qui boucle de 1 à 5000 récupère les bulletins de toute l'école en quelques minutes, et en quelques secondes s'il lance les appels en parallèle (aucune limite d'appels). C'est une fuite de données personnelles de mineurs, à déclarer à la CNIL.
- La règle du cours : être connecté ne donne pas le droit de tout lire, chaque objet demandé doit être vérifié par rapport à l'utilisateur (autorisation au niveau de l'objet, BOLA, OWASP API1).
- Notre correction : on cherche le bulletin de Léa, pas un bulletin. On renvoie une 404 quand le bulletin n'est pas le sien : avec une 403 l'api avoue que le bulletin 2088 existe, avec une 404 la réponse est la même que pour un bulletin qui n'existe pas, l'attaquant n'apprend rien. Des ids non devinables (UUID) compliquent la boucle mais ne remplacent pas la vérification.

```js
app.get('/v1/bulletins/:id', verifierJeton, async (req, res) => {
  const bulletin = await db.bulletins.findOne({ id: req.params.id, eleveId: req.user.id });
  if (!bulletin) return res.status(404).json({ title: 'Bulletin introuvable', status: 404 });
  res.json(bulletin);
});
```

## Cas 2 : Deux réponses, une nuit agitée

- Le problème : deux problèmes. D'abord aucune limite sur la route de connexion : 40 000 essais depuis la même adresse en 3 heures, c'est une attaque par force brute (ou du credential stuffing si l'attaquant teste des couples e-mail / mot de passe fuités ailleurs). Ensuite les messages d'erreur, et même les codes (401 et 404), ne sont pas les mêmes selon que le compte existe ou non : c'est une énumération de comptes.
- Ce que l'attaquant peut faire, concrètement : en comparant les deux réponses il sait si un e-mail a un compte (404 = pas de compte, 401 = compte existant). Il passe sa liste d'e-mails, garde seulement ceux qui existent, puis teste dessus les mots de passe les plus courants (azerty, 123456...) ou ceux des fuites d'autres sites. Il peut aussi envoyer du phishing ciblé aux vrais clients de la boutique.
- La règle du cours : authentification robuste (OWASP API2) : limiter les tentatives, et une réponse d'échec identique quelle que soit la raison, pour ne jamais dire si un compte existe. Pareil pour « mot de passe oublié » et l'inscription.
- Notre correction : trois protections
  1. Limite d'appels par adresse IP et par compte, par exemple 5 essais par e-mail toutes les 15 minutes, au-delà une 429 avec un `Retry-After`.
  2. Délai qui augmente après chaque échec sur un compte et e-mail d'alerte au titulaire (pas de blocage définitif, sinon l'attaquant peut bloquer les comptes des autres).
  3. Captcha après quelques échecs, et double authentification proposée aux clients.

  En plus le serveur prend le même temps pour répondre que le compte existe ou non (il calcule le hash même pour un e-mail inconnu), sinon le temps de réponse trahit le compte. Une fois protégée la route renvoie la même réponse pour un mauvais e-mail ou un mauvais mot de passe :

```http
HTTP/1.1 401 Unauthorized
Content-Type: application/problem+json

{
  "type": "https://api.boutique.fr/errors/invalid-credentials",
  "title": "Identifiants invalides",
  "status": 401,
  "detail": "E-mail ou mot de passe incorrect."
}
```

  Et quand la limite est atteinte :

```http
HTTP/1.1 429 Too Many Requests
Retry-After: 900
Content-Type: application/problem+json

{
  "type": "https://api.boutique.fr/errors/too-many-attempts",
  "title": "Trop de tentatives",
  "status": 429,
  "detail": "Réessayez dans 15 minutes."
}
```

## Cas 3 : Qui es-tu ? Je te crois sur parole

- Le problème : la fonction coupe le jeton, décode la partie du milieu en base64 et croit ce qu'elle lit. Elle ne vérifie jamais la signature, donc n'importe qui peut écrire le jeton qu'il veut. Le jeton n'a pas non plus de date d'expiration (`exp`) et n'est jamais renouvelé. Et si l'en-tête `Authorization` est absent, `split` plante et l'api renvoie une 500 au lieu d'une 401.
- Ce que l'attaquant peut faire, concrètement : pour devenir coach
  1. il se connecte normalement et récupère son jeton (onglet réseau ou stockage du navigateur) ;
  2. il coupe le jeton aux points et décode la 2e partie en base64 : `{ "sub": 318, "role": "membre" }` ;
  3. il remplace `"membre"` par `"coach"` et ré-encode en base64 ;
  4. il recolle `en-tête.partieModifiée.ancienneSignature` ;
  5. il envoie ce jeton, la fonction lit `role: coach` et le laisse passer.

  En changeant `sub` il peut aussi se faire passer pour n'importe quel membre. Côté expiration : un jeton volé reste valable pour toujours, la seule façon de couper l'accès est de changer la clé et de déconnecter tout le monde.
- La règle du cours : un jeton ne vaut que par sa signature, on vérifie avant de lire. Ne jamais faire confiance à ce que le client envoie. Un jeton a une durée de vie courte.
- Notre correction : dans l'ordre
  1. l'en-tête est présent et au format `Bearer <jeton>`, sinon 401 ;
  2. la signature est vérifiée avec la clé secrète du serveur et un algorithme imposé (on refuse `alg: none`), sinon 401 ;
  3. le jeton n'est pas expiré (`exp`), sinon 401 ;
  4. l'émetteur et le destinataire (`iss`, `aud`) sont les bons ;
  5. on recharge l'utilisateur en base avec `sub` : il existe toujours, n'est pas désactivé, et on prend le rôle de la base plutôt que celui du jeton.

  Jeton d'accès court (15 minutes) et jeton de rafraîchissement révocable pour ne pas reconnecter l'utilisateur sans arrêt.

```js
async function utilisateurCourant(req) {
  const [type, token] = (req.headers.authorization ?? '').split(' ');
  if (type !== 'Bearer' || !token) throw new NonAuthentifie();
  const contenu = jwt.verify(token, process.env.JWT_SECRET, {
    algorithms: ['HS256'], issuer: 'api.salle.fr', audience: 'appli-salle',
  });
  const user = await db.users.findById(contenu.sub);
  if (!user || user.desactive) throw new NonAuthentifie();
  return { id: user.id, role: user.role };
}
```

## Cas 4 : Le partenaire nutrition

- Le problème : la clé de NutriApp n'est liée à aucun adhérent, elle ouvre les données de santé des 12 000 adhérents alors que seuls 300 utilisent NutriApp. Personne n'a donné son accord, c'est la salle qui a décidé seule.
- Ce que l'attaquant peut faire, concrètement : NutriApp, ou quiconque récupère la clé, boucle sur les ids de 1 à 12 000 et aspire le poids, le rythme cardiaque et les blessures de tous les adhérents. Ces données se revendent bien (assurances, mutuelles, employeurs).
  - Accès : 12 000 adhérents aujourd'hui, il en faudrait 300, et seulement ceux qui ont dit oui.
  - RGPD : oui c'est un problème. Les données de santé sont une catégorie particulière (article 9), il faut le consentement explicite de chaque adhérent, et seulement les données utiles (minimisation : une appli de nutrition a-t-elle besoin des blessures ?). Ici 11 700 personnes voient leurs données sortir sans raison.
  - Si la clé fuit : on révoque la clé tout de suite, on lit les journaux pour savoir ce qui a été lu, on prévient la CNIL sous 72 heures et les adhérents concernés. Pour les 300 utilisateurs : comme tout le monde partage une seule clé, la couper coupe NutriApp pour les 300 en même temps jusqu'à ce qu'une nouvelle clé soit installée, et leurs données (comme celles des 12 000) ont pu fuiter.
- La règle du cours : moindre privilège et délégation avec le consentement de l'utilisateur (OAuth 2.0). Une clé d'api identifie une appli, pas un utilisateur.
- Notre correction : le parcours OAuth 2.0 (code d'autorisation)
  1. dans NutriApp, l'adhérent clique sur « Connecter ma salle de sport » ;
  2. il est envoyé sur la page de connexion de la salle, il se connecte ;
  3. la salle lui affiche « NutriApp veut lire votre poids et votre rythme cardiaque » (scope `health:read`), il clique sur « Autoriser » ;
  4. il revient dans NutriApp avec un code à usage unique, que NutriApp échange (avec son propre secret) contre un jeton d'accès court et un jeton de rafraîchissement ;
  5. NutriApp appelle `GET /v1/me/health-data` avec `Authorization: Bearer <jeton>` et reçoit seulement les données de cet adhérent, et seulement les champs du scope.

  Un appel à `/v1/members/89` avec le jeton de l'adhérent 88 renvoie une 404. L'adhérent peut retirer l'accès depuis son espace. Si NutriApp se fait pirater, on révoque ses jetons, rien n'est lisible au-delà des 300, et chaque adhérent n'a qu'à ré-autoriser.

## Cas 5 : Le bouton invisible

- Le problème : la route vérifie que l'utilisateur est connecté mais pas qu'il est administrateur. La seule protection est le bouton caché dans le front.
- Ce que l'attaquant peut faire, concrètement : oui, un vendeur connecté obtient l'export. L'adresse est dans le code JavaScript du front que son navigateur a téléchargé (le bouton est caché mais l'appel est dans le fichier), il la trouve avec les outils de développement, en devinant (`/v1/admin/...`) ou dans la documentation. Il appelle la route avec son propre jeton et repart avec le fichier de tous les clients.
- La règle du cours : la sécurité se fait côté serveur, le front n'est qu'un affichage et tout ce qu'il vérifie se contourne. Aujourd'hui la règle est dans le front, elle doit être dans l'api, sur la route.
  - Différence avec le cas 1 : au cas 1 Léa utilise une fonction qui lui est permise (lire un bulletin) mais sur l'objet d'un autre, c'est une autorisation au niveau de l'objet (BOLA, OWASP API1). Ici le vendeur utilise une fonction réservée à un rôle au-dessus du sien, c'est une autorisation au niveau de la fonction (BFLA, OWASP API5), une élévation de privilèges.
- Notre correction : un middleware qui vérifie le rôle, lu en base ou dans un jeton vérifié. Le bouton caché reste, mais seulement pour le confort. On journalise chaque export (qui, quand).

```js
function exigerRole(role) {
  return (req, res, next) => {
    if (req.user.role !== role) return res.status(403).json({ title: 'Accès refusé', status: 403 });
    next();
  };
}

app.get('/v1/admin/export-clients', verifierJeton, exigerRole('admin'), async (req, res) => {
  res.json(await db.clients.findAll());
});
```

  Le vendeur reçoit une 403 Forbidden : il est bien connecté (sinon 401) mais n'a pas le droit. Ici pas besoin de cacher l'existence de la route comme au cas 1, la fonction d'export n'est pas un secret.

## Cas 6 : Le tarif qui n'existe pas

- Le problème : la route enregistre tout le corps de la requête tel quel (`...req.body`). La requête d'hier contient trois choses anormales : le tarif `"agent"` qui n'est pas dans la liste, un `prix` envoyé par le client (à 0), et `valide: true`, un champ interne que le client n'a pas à toucher.
- Ce que l'attaquant peut faire, concrètement : voyager gratuitement avec un billet déjà validé. La liste déroulante n'a rien empêché parce qu'elle n'existe que dans l'appli : l'attaquant envoie sa requête lui-même (curl, Postman, ou en modifiant celle de l'onglet réseau) et met ce qu'il veut. Il peut aussi écrire n'importe quelle autre colonne de la table (statut, remboursé, date...).
- La règle du cours : ne jamais faire confiance au client, tout se valide côté serveur. Liste blanche des champs acceptés (mass assignment, OWASP API3).
  - Le client a le droit d'envoyer : `trajet` et `tarif` (parmi plein, jeune, senior).
  - Le serveur calcule : `prix` (à partir du trajet et du tarif), `valide` (faux à la création), `userId` (depuis le jeton), l'id et la date. Pour les tarifs jeune et senior le serveur vérifie aussi l'âge ou la carte.
- Notre correction : on lit seulement les champs attendus, on refuse le reste.

```js
const TARIFS = { plein: 1, jeune: 0.7, senior: 0.8 };

app.post('/v1/billets', verifierJeton, async (req, res) => {
  const { trajet, tarif } = req.body;
  if (!(tarif in TARIFS)) {
    return res.status(422).json({ title: 'Tarif inconnu', status: 422, detail: `Le tarif "${tarif}" n'existe pas.` });
  }
  const leTrajet = await db.trajets.findById(trajet);
  if (!leTrajet) return res.status(422).json({ title: 'Trajet inconnu', status: 422 });
  const billet = await db.billets.insert({
    trajet: leTrajet.id,
    tarif,
    prix: Math.round(leTrajet.prixPleinCents * TARIFS[tarif]),
    valide: false,
    userId: req.user.id,
  });
  res.status(201).json(billet);
});
```

  Pour un tarif inconnu :

```http
HTTP/1.1 422 Unprocessable Content
Content-Type: application/problem+json

{
  "type": "https://api.train.fr/errors/unknown-fare",
  "title": "Tarif inconnu",
  "status": 422,
  "detail": "Le tarif \"agent\" n'existe pas. Tarifs possibles : plein, jeune, senior."
}
```

## Cas 7 : La recherche

- Le problème : le texte tapé par l'utilisateur est collé directement dans la requête SQL. C'est une injection SQL, sur une route ouverte à tout internet, sans compte.
- Ce que l'attaquant peut faire, concrètement :
  - avec `q = harry` la base reçoit : `SELECT * FROM livres WHERE titre LIKE '%harry%'`, tout va bien ;
  - avec `q = %' OR '1'='1` la base reçoit : `SELECT * FROM livres WHERE titre LIKE '%%' OR '1'='1%'`. `LIKE '%%'` est vrai pour tous les titres, donc la base renvoie tout le catalogue : l'attaquant vient de prouver qu'il écrit dans la requête ;
  - la table `adherents` est en danger : l'attaquant ajoute sa propre requête avec un `UNION`, par exemple `q = %' UNION SELECT id, nom, email, mot_de_passe FROM adherents --`, et la liste des adhérents s'affiche dans les résultats de recherche. Il lui suffit de tâtonner sur le nombre de colonnes. Selon les droits de l'utilisateur de la base il peut aussi modifier ou supprimer des tables.
- La règle du cours : ne jamais concaténer une entrée de l'utilisateur dans une requête SQL, on utilise des requêtes paramétrées. Le compte de la base n'a que les droits nécessaires (lecture seule sur `livres` pour cette route).
- Notre correction : la valeur part à part de la requête, la base la traite comme du texte et jamais comme du SQL. On en profite pour ne renvoyer que les colonnes utiles et limiter le nombre de résultats (bloc 1).

```js
app.get('/v1/livres', async (req, res) => {
  const q = String(req.query.q ?? '').slice(0, 100);
  const sql = 'SELECT id, titre, auteur FROM livres WHERE titre ILIKE $1 LIMIT 20';
  res.json(await db.query(sql, [`%${q}%`]));
});
```

  Avec un ORM l'équipe serait protégée pour les requêtes normales (`where('titre', 'like', ...)`), parce que l'ORM paramètre tout seul. Mais pas d'office : les fonctions de SQL brut (`query`, `raw`, `whereRaw`, `DB::raw` dans Laravel) restent vulnérables si on y concatène une entrée, tout comme un nom de colonne ou un sens de tri qui viennent de l'url.

## Cas 8 : « C'est bon, je l'ai retirée »

- Le problème : Git garde tout l'historique. Retirer la clé dans le commit suivant ne l'efface pas, elle est toujours dans le commit `7be0d13`. Second problème, indépendant de Git : le mot de passe de la base est `admin123`, un mot de passe faible qu'on trouve dans toutes les listes, et les deux secrets sont écrits en dur dans le code.
- Ce que l'attaquant peut faire, concrètement : oui la clé est encore accessible, avec `git show 7be0d13:config.js` comme dans l'énoncé, ou directement sur la page du commit sur GitHub. Des robots fouillent les dépôts publics en permanence et repèrent ce genre de clé (`SG.` = SendGrid) en quelques minutes, et les clones et forks en ont déjà une copie. Avec la clé il envoie du spam ou du phishing au nom de la startup, qui paie la facture et voit son domaine finir en liste noire. Avec `admin123` il tente sa chance sur la base si elle est joignable.
- La règle du cours : aucun secret dans le code ni dans Git. Un secret poussé une fois est un secret compromis.
- Notre correction :
  1. D'abord, avant de toucher au dépôt : révoquer la clé chez SendGrid et en créer une nouvelle, changer le mot de passe de la base, puis lire les journaux d'utilisation de la clé pour voir si elle a servi. Nettoyer l'historique (`git filter-repo` puis push forcé) vient après et ne suffit jamais seul, les copies existent déjà.
  2. Ranger les valeurs : un fichier `.env` ignoré par Git (dans le `.gitignore`), un `.env.example` versionné avec les noms des variables sans les valeurs, et `config.js` qui lit `process.env.MAIL_API_KEY` et `process.env.DB_PASSWORD`. En production les secrets sont dans les variables de l'hébergeur ou un coffre (GitHub Secrets, Vault). Le mot de passe de la base est long, aléatoire, et différent par environnement.
  3. Un scanner de secrets (gitleaks, protection des push de GitHub) en pre-commit et dans la CI bloque la prochaine erreur avant qu'elle parte.

## Cas 9 : Neuf lignes, combien de failles ?

Lignes numérotées dans l'ordre de l'extrait (1 = `app.post`, 10 = `});`).

### Les failles

| Ligne | Faille | Règle du cours | Ce que l'attaquant peut faire |
|---|---|---|---|
| 2 | `jwt.decode` lit le jeton sans vérifier la signature, et `moi` ne sert ensuite à rien | Un jeton se vérifie avant d'être lu (cas 3) | Écrire le jeton qu'il veut, et même ne pas envoyer de jeton du tout : la route ne bloque personne |
| 4 à 6 | Les noms et les valeurs des champs sont collés dans le SQL | Requêtes paramétrées, jamais de concaténation (cas 7) | `{ "bio": "x', role='admin" }` donne `SET bio='x', role='admin'`, il écrit ce qu'il veut dans la base |
| 6 et 9 | `req.body.id` collé dans le `WHERE` | Requêtes paramétrées (cas 7) | `"id": "0 OR 1=1"` avec `{ "password_hash": "..." }` change le mot de passe de tous les comptes en une requête, et le `SELECT` renvoie toute la table |
| 4 | N'importe quel champ est modifiable | Liste blanche des champs (mass assignment, cas 6) | Envoyer `{ "role": "admin" }` ou `{ "solde": 99999 }` |
| 6 | L'utilisateur modifié est pris dans le corps, jamais comparé à celui du jeton | Autorisation au niveau de l'objet (BOLA, cas 1) | Changer l'e-mail du compte admin pour le sien, faire « mot de passe oublié », et prendre le compte |
| 8 | La clé secrète des jetons et le contenu du jeton sont écrits dans les journaux | Aucun secret dans le code ni dans les journaux (cas 8) | Toute personne qui lit les journaux (hébergeur, outil de logs, stagiaire) peut signer de vrais jetons pour n'importe qui, même après correction de la ligne 2 |
| 9 | `SELECT *` renvoie tout l'utilisateur, hash du mot de passe compris | Exposition excessive des données (bloc 1, cas 5) | Récupérer les hash et les casser hors ligne |

### Les défauts du bloc 1

| Ligne | Défaut | Principe |
|---|---|---|
| 1 | `POST /api/updateUser` : verbe dans l'url, mauvaise méthode, pas de version | Architecture REST (`PATCH /v1/users/me`) et versioning |
| 4, 9 | Si `fields` est absent, `Object.entries(undefined)` plante en 500. Si l'utilisateur n'existe pas, la route renvoie 200 avec `[]` | Codes de statut : 422 pour un corps invalide, 404 pour un utilisateur absent, jamais de 500 pour une faute du client |
| 1 | Aucune limite d'appels sur une route qui écrit | Rate limiting |

### La plus grave

L'injection SQL (lignes 4 à 6 et 9). Elle contient toutes les autres : pas besoin de jeton puisqu'il n'est jamais vérifié, pas besoin de deviner un id, une seule requête anonyme suffit pour modifier tous les comptes d'un coup (`id = 0 OR 1=1`) ou lire n'importe quelle table de la base. Le secret dans les journaux est grave aussi mais demande d'abord un accès aux journaux.

### La route réécrite

```js
const CHAMPS_MODIFIABLES = { firstName: 'first_name', lastName: 'last_name', bio: 'bio' };

app.patch('/v1/users/me', verifierJeton, rateLimit, async (req, res) => {
  const champs = req.body ?? {};
  const noms = Object.keys(champs);
  const refuses = noms.filter((nom) => !(nom in CHAMPS_MODIFIABLES));
  if (noms.length === 0 || refuses.length > 0) {
    return res.status(422).json({ title: 'Champs invalides', status: 422, detail: `Non modifiables : ${refuses.join(', ')}` });
  }
  const erreurs = valider(champs);
  if (erreurs) return res.status(422).json({ title: 'Champs invalides', status: 422, errors: erreurs });

  const set = noms.map((nom, i) => `${CHAMPS_MODIFIABLES[nom]} = $${i + 1}`).join(', ');
  await db.query(`UPDATE users SET ${set} WHERE id = $${noms.length + 1}`, [...Object.values(champs), req.user.id]);

  logger.info('profil modifié', { userId: req.user.id, champs: noms });
  const user = await db.query('SELECT id, first_name, last_name, bio FROM users WHERE id = $1', [req.user.id]);
  res.status(200).json(user[0]);
});
```

- `verifierJeton` fait le `jwt.verify` du cas 3 (signature, algorithme imposé, expiration, utilisateur rechargé en base).
- L'id vient du jeton (`/users/me`), plus jamais du corps : impossible de viser un autre compte.
- Les noms de colonnes viennent de notre liste blanche, les valeurs partent en paramètres.
- Le `SELECT` ne lit que les colonnes publiques, les journaux ne contiennent ni secret ni données personnelles.

### Les consignes à donner à une IA

- « Cette route est exposée sur internet, des utilisateurs vont essayer de l'attaquer » : sans ce contexte l'IA écrit du code qui marche, pas du code qui résiste.
- Vérifier le jeton avec `jwt.verify` (signature, algorithme imposé, expiration), jamais `jwt.decode`.
- L'utilisateur courant vient du jeton, jamais du corps ni de l'url, et chaque objet lu ou modifié est vérifié par rapport à lui.
- Aucune concaténation dans le SQL : requêtes paramétrées ou ORM, noms de colonnes dans une liste blanche.
- Liste blanche des champs acceptés en entrée et des champs renvoyés en sortie, jamais de `SELECT *` ni de corps enregistré tel quel.
- Aucun secret dans le code ni dans les journaux.
- Respecter le contrat : REST, `/v1`, bons verbes, bons codes de statut, erreurs au format RFC 9457.
- Écrire d'abord les tests d'attaque et les voir échouer (TDD, comme dans notre journal [`PROMPTS.md`](PROMPTS.md)) : jeton modifié → 401, champ `role` → 422, autre utilisateur → 404, injection dans une valeur → aucun effet.
- Relire le code produit avec l'OWASP API Top 10 : « les tests manuels passent » ne prouve rien sur la sécurité.
