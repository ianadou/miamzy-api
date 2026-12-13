# REPONSES-BLOC2.md : Bloc 2, Études de cas

## Cas 1 : Le bulletin de Léa

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La route vérifie que Léa est connectée mais pas que le bulletin demandé est le sien, l'id dans l'url suffit pour lire n'importe quel bulletin |
| 2 | Ce que l'attaquant peut faire, concrètement | Changer l'id dans l'url et lire les notes et appréciations des autres élèves, puis aspirer toute l'école avec une boucle sur les ids |
| 3 | La règle du cours | Authentification n'est pas autorisation, chaque objet demandé doit être vérifié par rapport à l'utilisateur connecté (BOLA, OWASP API1) |
| 4 | Notre correction | app.get('/v1/bulletins/:id', verifierJeton, async (req, res) => {<br>  const bulletin = await db.bulletins.findOne({ id: req.params.id, eleveId: req.user.id });<br>  if (!bulletin) return res.status(404).json({ title: 'Bulletin introuvable', status: 404 });<br>  res.json(bulletin);<br>}); |
| 5 | Que reçoit Léa si elle appelle /v1/bulletins/2088 ? | Le bulletin d'un autre élève, avec un 200 |
| 6 | Qu'est-ce que cette route vérifie ? Qu'est-ce qu'elle ne vérifie pas ? | Elle vérifie le jeton, donc que Léa est connectée<br>Elle ne vérifie pas que le bulletin appartient à Léa |
| 7 | Combien de temps faut-il pour récupérer les bulletins de toute l'école ? | Les ids se suivent et il n'y a pas de limite d'appels, un script qui boucle de 1 à 5000 met quelques minutes, quelques secondes en parallèle |
| 8 | Quel code renvoyez-vous quand le bulletin n'est pas le sien, et pourquoi celui-là ? | 404, la même réponse que pour un bulletin qui n'existe pas<br>Avec une 403 l'api avoue que le bulletin 2088 existe, avec une 404 l'attaquant n'apprend rien |

## Cas 2 : Deux réponses, une nuit agitée

_Ce cas contient deux problèmes._

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | Aucune limite sur la route de connexion<br>Et des réponses différentes (401 ou 404, deux messages) selon que le compte existe ou non |
| 2 | Ce que l'attaquant peut faire, concrètement | Tester des milliers de mots de passe sur un compte sans être freiné<br>Trier une liste d'e-mails pour ne garder que les vrais clients de la boutique, puis les attaquer ou leur envoyer du phishing ciblé |
| 3 | La règle du cours | Authentification robuste (OWASP API2) : limiter les tentatives et toujours renvoyer la même réponse d'échec, pour ne jamais dire si un compte existe |
| 4 | Notre correction | HTTP/1.1 401 Unauthorized<br>Content-Type: application/problem+json<br>{<br>  "type": "https://api.boutique.fr/errors/invalid-credentials",<br>  "title": "Identifiants invalides",<br>  "status": 401,<br>  "detail": "E-mail ou mot de passe incorrect."<br>}<br><br>Et après 5 échecs sur le compte : 429 Too Many Requests avec Retry-After: 900 |
| 5 | Que s'est-il passé cette nuit ? Donnez le nom de l'attaque. | Une attaque par force brute : 40 000 essais de mots de passe en 3 heures depuis la même adresse (du credential stuffing si ce sont des couples e-mail / mot de passe fuités ailleurs) |
| 6 | Le second problème est dans les messages d'erreur : lequel ? | Le code et le message ne sont pas les mêmes quand le compte existe (401 « mot de passe incorrect ») et quand il n'existe pas (404 « aucun compte ») |
| 7 | Qu'est-ce qu'un attaquant apprend en comparant les deux réponses ? | Si un e-mail a un compte ou non, c'est une énumération de comptes |
| 8 | Proposez trois protections, et la réponse HTTP exacte que renvoie la route une fois protégée. | Une limite d'essais par compte et par adresse IP, avec une 429 et un Retry-After<br>Un blocage temporaire après 5 échecs et un e-mail d'alerte au titulaire (pas définitif, sinon l'attaquant bloque les comptes des autres)<br>Un captcha après quelques échecs et la double authentification<br>La réponse : la 401 de la ligne 4, identique pour un mauvais e-mail et un mauvais mot de passe, avec le même temps de réponse |

## Cas 3 : Qui es-tu ? Je te crois sur parole

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La fonction décode le jeton mais ne vérifie jamais sa signature, elle croit ce qu'elle lit<br>Et le jeton n'a pas de date d'expiration |
| 2 | Ce que l'attaquant peut faire, concrètement | Réécrire son jeton pour devenir coach ou admin, ou mettre l'id d'un autre membre dans sub et se faire passer pour lui |
| 3 | La règle du cours | Un jeton ne vaut que par sa signature, on le vérifie avant de le lire, et il a une durée de vie courte |
| 4 | Notre correction | async function utilisateurCourant(req) {<br>  const [type, token] = (req.headers.authorization ?? '').split(' ');<br>  if (type !== 'Bearer' \|\| !token) throw new NonAuthentifie();<br>  const contenu = jwt.verify(token, process.env.JWT_SECRET, { algorithms: ['HS256'] });<br>  const user = await db.users.findById(contenu.sub);<br>  if (!user) throw new NonAuthentifie();<br>  return { id: user.id, role: user.role };<br>} |
| 5 | Que fait exactement cette fonction avec le jeton ? Que ne fait-elle pas ? | Elle coupe le jeton aux points et décode la partie du milieu en base64<br>Elle ne vérifie ni la signature, ni l'expiration, et plante en 500 si l'en-tête est absent |
| 6 | Un membre veut devenir coach. Décrivez précisément ce qu'il fait, étape par étape. | Il se connecte et récupère son jeton dans l'onglet réseau<br>Il décode la 2e partie : { "sub": 318, "role": "membre" }<br>Il remplace "membre" par "coach" et ré-encode en base64<br>Il recolle en-tête.partieModifiée.ancienneSignature<br>Il envoie ce jeton, la fonction lit role coach et le laisse passer |
| 7 | Quelle information manque dans le jeton ? Quel est le risque si un jeton est volé ? | La date d'expiration (exp)<br>Un jeton volé reste valable pour toujours, la seule façon de couper l'accès est de changer la clé et de déconnecter tout le monde |
| 8 | Que doit faire la fonction à la place ? Décrivez les vérifications, dans l'ordre. | 1. l'en-tête est présent et au format Bearer, sinon 401<br>2. la signature est bonne avec la clé du serveur et un algorithme imposé (alg none refusé), sinon 401<br>3. le jeton n'est pas expiré, sinon 401<br>4. l'émetteur et le destinataire sont les bons<br>5. l'utilisateur existe toujours en base, et on prend son rôle en base |

## Cas 4 : Le partenaire nutrition

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La clé de NutriApp n'est liée à aucun adhérent, elle ouvre les données de santé de tout le monde, sans l'accord de personne |
| 2 | Ce que l'attaquant peut faire, concrètement | NutriApp, ou quiconque récupère la clé, boucle sur les ids et aspire le poids, le rythme cardiaque et les blessures des 12 000 adhérents |
| 3 | La règle du cours | Moindre privilège et délégation avec le consentement de l'utilisateur (OAuth 2.0) : une clé d'api identifie une appli, pas un utilisateur |
| 4 | Notre correction | Un jeton par adhérent, délivré après son accord, limité à ses données et à la lecture (scope health:read), qu'il peut retirer à tout moment |
| 5 | À combien d'adhérents NutriApp a-t-elle accès ? À combien devrait-elle avoir accès ? | Aux 12 000 adhérents<br>Seulement aux 300 qui utilisent NutriApp et qui ont dit oui |
| 6 | Qui a donné son accord pour que ces données sortent ? Est-ce un problème au regard du RGPD ? | Personne, la salle a décidé seule<br>Oui, ce sont des données de santé (article 9), il faut le consentement explicite de chaque adhérent et seulement les données utiles |
| 7 | NutriApp se fait pirater et sa clé fuit. Que faut-il faire, et quelles sont les conséquences pour les 300 utilisateurs ? | Révoquer la clé tout de suite, lire les journaux pour savoir ce qui a été lu, prévenir la CNIL sous 72 heures et les adhérents<br>Comme tout le monde partage une seule clé, la couper coupe NutriApp pour les 300 en même temps, et leurs données ont pu fuiter |
| 8 | Décrivez le fonctionnement qu'il aurait fallu : qui clique où, et que reçoit NutriApp ? | L'adhérent clique sur « Connecter ma salle » dans NutriApp<br>Il se connecte sur la page de la salle, qui affiche « NutriApp veut lire votre poids et votre rythme cardiaque », il clique sur Autoriser<br>NutriApp reçoit un code qu'elle échange contre un jeton court, lié à cet adhérent et à ce scope<br>Avec ce jeton elle ne lit que GET /v1/me/health-data de cet adhérent |

## Cas 5 : Le bouton invisible

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La route vérifie que l'utilisateur est connecté mais pas qu'il est admin, la seule protection est le bouton caché dans le front |
| 2 | Ce que l'attaquant peut faire, concrètement | N'importe quel vendeur connecté appelle la route avec son propre jeton et repart avec le fichier de tous les clients |
| 3 | La règle du cours | La sécurité se fait côté serveur, le front n'est qu'un affichage (contrôle d'accès par fonction, BFLA, OWASP API5) |
| 4 | Notre correction | app.get('/v1/admin/export-clients', verifierJeton, exigerRole('admin'), async (req, res) => {<br>  res.json(await db.clients.findAll());<br>});<br><br>Le vendeur reçoit une 403 Forbidden : il est connecté mais n'a pas le droit |
| 5 | Un vendeur connecté peut-il obtenir l'export ? Comment trouve-t-il l'adresse ? | Oui<br>L'adresse est dans le code JavaScript du front que son navigateur a téléchargé, il la trouve avec les outils de développement, ou en devinant /v1/admin/... |
| 6 | Où se trouve la règle de sécurité aujourd'hui ? Où devrait-elle être ? | Dans le front, qui cache le bouton<br>Dans l'api, sur la route |
| 7 | Quelle différence avec le cas 1 ? | Au cas 1 Léa utilise une fonction permise sur l'objet d'un autre (autorisation au niveau de l'objet)<br>Ici le vendeur utilise une fonction réservée à un rôle au-dessus du sien (autorisation au niveau de la fonction, élévation de privilèges) |
| 8 | Écrivez la correction, et la réponse HTTP reçue par le vendeur. | La route de la ligne 4 et une 403 Forbidden en problem+json<br>Ici pas besoin de cacher la route avec une 404 comme au cas 1, la fonction d'export n'est pas un secret |

## Cas 6 : Le tarif qui n'existe pas

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La route enregistre tout le corps de la requête tel quel avec ...req.body |
| 2 | Ce que l'attaquant peut faire, concrètement | Voyager gratuitement avec un billet déjà validé, et écrire n'importe quelle autre colonne de la table |
| 3 | La règle du cours | Ne jamais faire confiance au client, tout se valide côté serveur, liste blanche des champs acceptés (mass assignment, OWASP API3) |
| 4 | Notre correction | const TARIFS = { plein: 1, jeune: 0.7, senior: 0.8 };<br>app.post('/v1/billets', verifierJeton, async (req, res) => {<br>  const { trajet, tarif } = req.body;<br>  if (!(tarif in TARIFS)) return res.status(422).json({ title: 'Tarif inconnu', status: 422 });<br>  const leTrajet = await db.trajets.findById(trajet);<br>  if (!leTrajet) return res.status(422).json({ title: 'Trajet inconnu', status: 422 });<br>  const billet = await db.billets.insert({ trajet: leTrajet.id, tarif, prix: Math.round(leTrajet.prixPleinCents * TARIFS[tarif]), valide: false, userId: req.user.id });<br>  res.status(201).json(billet);<br>}); |
| 5 | Qu'est-ce que la requête reçue hier contient d'anormal ? Il y a trois choses. | Le tarif "agent" qui n'est pas dans la liste<br>Un prix envoyé par le client, à 0<br>"valide": true, un champ interne que le client n'a pas à toucher |
| 6 | Pourquoi la liste déroulante n'a-t-elle rien empêché ? | Elle n'existe que dans l'appli, l'attaquant écrit sa requête lui-même (curl, onglet réseau) et le serveur ne sait pas d'où elle vient |
| 7 | Quels champs le client a-t-il le droit d'envoyer ? Lesquels doivent être calculés par le serveur ? | Le client envoie trajet et tarif (plein, jeune ou senior)<br>Le serveur calcule le prix, valide (faux à la création), userId (depuis le jeton), l'id et la date |
| 8 | Écrivez la correction, et la réponse HTTP pour un tarif inconnu. | La route de la ligne 4<br>HTTP/1.1 422 Unprocessable Content<br>Content-Type: application/problem+json<br>{<br>  "type": "https://api.train.fr/errors/unknown-fare",<br>  "title": "Tarif inconnu",<br>  "status": 422,<br>  "detail": "Le tarif \"agent\" n'existe pas. Tarifs possibles : plein, jeune, senior."<br>} |

## Cas 7 : La recherche

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | Le texte tapé par l'utilisateur est collé dans la requête SQL, c'est une injection SQL, sur une route ouverte sans compte |
| 2 | Ce que l'attaquant peut faire, concrètement | Lire tout le catalogue, puis les autres tables de la base (adhérents, mots de passe), et selon les droits du compte de la base modifier ou supprimer des tables |
| 3 | La règle du cours | Ne jamais concaténer une entrée de l'utilisateur dans une requête SQL, on utilise des requêtes paramétrées |
| 4 | Notre correction | app.get('/v1/livres', async (req, res) => {<br>  const q = String(req.query.q ?? '').slice(0, 100);<br>  const sql = 'SELECT id, titre, auteur FROM livres WHERE titre ILIKE $1 LIMIT 20';<br>  res.json(await db.query(sql, ['%' + q + '%']));<br>}); |
| 5 | Écrivez la requête SQL réellement envoyée quand q vaut harry. | SELECT * FROM livres WHERE titre LIKE '%harry%' |
| 6 | Écrivez-la quand q vaut %' OR '1'='1. Que renvoie la base ? | SELECT * FROM livres WHERE titre LIKE '%%' OR '1'='1%'<br>LIKE '%%' est vrai pour tous les titres, la base renvoie tout le catalogue |
| 7 | La table adherents est-elle en danger ? Pourquoi ? | Oui, l'attaquant ajoute sa propre requête avec un UNION :<br>%' UNION SELECT id, nom, email, mot_de_passe FROM adherents --<br>et les adhérents s'affichent dans les résultats de recherche |
| 8 | Écrivez la correction. Si l'équipe utilisait un ORM, serait-elle protégée d'office ? | La route de la ligne 4<br>Pas d'office : l'ORM paramètre ses requêtes normales, mais le SQL brut (query, raw, whereRaw) reste vulnérable si on y colle une entrée, comme un nom de colonne ou un tri qui vient de l'url |

## Cas 8 : « C'est bon, je l'ai retirée »

_Ce cas contient deux problèmes._

| # | Question | Réponse |
|---|---|---|
| 1 | Le problème | La clé est toujours dans l'historique Git, le commit suivant ne l'efface pas<br>Et le mot de passe de la base est admin123, faible, et écrit en dur dans le code |
| 2 | Ce que l'attaquant peut faire, concrètement | Envoyer du spam ou du phishing au nom de la startup avec sa clé d'envoi d'e-mails, qui paie la facture et finit en liste noire<br>Tenter admin123 sur la base si elle est joignable |
| 3 | La règle du cours | Aucun secret dans le code ni dans Git, un secret poussé une fois est un secret compromis |
| 4 | Notre correction | Révoquer la clé chez le fournisseur et changer le mot de passe de la base<br>Ranger les secrets dans un .env ignoré par Git, avec un .env.example sans valeurs, et config.js qui lit process.env |
| 5 | La clé est-elle encore accessible ? Comment ? | Oui, avec git show 7be0d13:config.js ou sur la page du commit sur GitHub<br>Des robots fouillent les dépôts publics et la trouvent en quelques minutes, et les clones ont déjà une copie |
| 6 | Il y a un second problème dans ce fichier, indépendant de Git. Lequel ? | DB_PASSWORD vaut admin123, un mot de passe faible qu'on trouve dans toutes les listes, écrit en dur dans le code |
| 7 | Quelle est la première chose à faire, avant même de toucher au dépôt ? | Révoquer la clé et en créer une nouvelle, changer le mot de passe de la base, puis regarder si la clé a servi<br>Nettoyer l'historique vient après et ne suffit jamais seul |
| 8 | Comment l'équipe aurait-elle dû ranger ces deux valeurs ? | Dans des variables d'environnement : un .env dans le .gitignore, un .env.example avec les noms sans les valeurs, et en production les secrets de l'hébergeur ou un coffre<br>Un mot de passe de base long et aléatoire, et un scanner de secrets dans la CI |

## Cas 9 : Neuf lignes, combien de failles ?

_Liste ouverte : au moins cinq failles de sécurité et deux défauts vus au bloc 1. Lignes numérotées dans l'ordre de l'extrait (1 = app.post, 10 = la fermeture)._

| # | Question | Réponse |
|---|---|---|
| 1 | Listez chaque faille : la ligne concernée, la règle du cours, et ce qu'un attaquant peut faire. | Ligne 2, jwt.decode lit le jeton sans vérifier la signature, vérifier avant de lire : l'attaquant écrit le jeton qu'il veut, et comme moi ne sert à rien il n'a même pas besoin de jeton<br>Lignes 4 à 6, les champs sont collés dans le SQL, requêtes paramétrées : { "bio": "x', role='admin" } écrit role='admin' en base<br>Lignes 6 et 9, req.body.id collé dans le WHERE, requêtes paramétrées : "id": "0 OR 1=1" modifie tous les comptes d'un coup<br>Ligne 4, n'importe quel champ est modifiable, liste blanche des champs : envoyer role ou solde<br>Ligne 6, l'utilisateur modifié vient du corps et pas du jeton, BOLA : changer l'e-mail de l'admin pour le sien puis faire « mot de passe oublié »<br>Ligne 8, la clé secrète des jetons part dans les journaux, aucun secret dans les logs : qui lit les logs signe de vrais jetons pour n'importe qui<br>Ligne 9, SELECT * renvoie le hash du mot de passe, exposition des données : casser les hash hors ligne<br><br>Défauts du bloc 1 :<br>Ligne 1, POST /api/updateUser : verbe dans l'url, mauvaise méthode, pas de version<br>Si fields est absent ça plante en 500, et un id inexistant renvoie 200 avec [] au lieu d'une 404<br>Pas de limite d'appels sur une route qui écrit |
| 2 | Laquelle est la plus grave, selon vous ? Justifiez. | L'injection SQL, elle contient toutes les autres : pas besoin de jeton puisqu'il n'est jamais vérifié, une seule requête anonyme modifie tous les comptes ou lit n'importe quelle table |
| 3 | Réécrivez la route, en pseudo-code ou dans votre langage. | const CHAMPS = { firstName: 'first_name', lastName: 'last_name', bio: 'bio' };<br>app.patch('/v1/users/me', verifierJeton, rateLimit, async (req, res) => {<br>  const noms = Object.keys(req.body ?? {});<br>  if (noms.length === 0 \|\| noms.some((nom) => !(nom in CHAMPS))) return res.status(422).json({ title: 'Champs invalides', status: 422 });<br>  const set = noms.map((nom, i) => CHAMPS[nom] + ' = $' + (i + 1)).join(', ');<br>  await db.query('UPDATE users SET ' + set + ' WHERE id = $' + (noms.length + 1), [...noms.map((nom) => req.body[nom]), req.user.id]);<br>  logger.info('profil modifié', { userId: req.user.id, champs: noms });<br>  const [user] = await db.query('SELECT id, first_name, last_name, bio FROM users WHERE id = $1', [req.user.id]);<br>  res.status(200).json(user);<br>});<br><br>verifierJeton fait le jwt.verify du cas 3, l'id vient du jeton, les noms de colonnes viennent de la liste blanche et les valeurs partent en paramètres |
| 4 | Quelles consignes auriez-vous données à une IA pour qu'elle ne produise pas ce code ? | Lui dire que la route est exposée sur internet et sera attaquée<br>Vérifier le jeton avec jwt.verify, jamais jwt.decode<br>Prendre l'utilisateur dans le jeton, jamais dans le corps ou l'url<br>Aucune concaténation dans le SQL, requêtes paramétrées et noms de colonnes en liste blanche<br>Liste blanche des champs en entrée et en sortie, jamais de SELECT *<br>Aucun secret dans le code ni dans les logs<br>Respecter REST, /v1, les bons codes et le format RFC 9457<br>Écrire d'abord les tests d'attaque et les voir échouer, comme dans notre PROMPTS.md |
