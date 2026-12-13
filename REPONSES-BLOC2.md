# REPONSES-BLOC2.md : Bloc 2, Penser comme l'attaquant

## Cas 1 : Le bulletin de Léa

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La route vérifie que Léa est connectée mais pas que le bulletin demandé est le sien |
| 2 | Que peut faire l'attaquant, concrètement ? | Changer l'id dans l'url pour lire les notes des autres élèves, puis récupérer toute l'école avec une boucle |
| 3 | Quelle règle du cours s'applique ? | Authentification n'est pas autorisation, chaque objet demandé doit être vérifié par rapport à l'utilisateur connecté |
| 4 | Que reçoit Léa si elle appelle /v1/bulletins/2088 ? | Le bulletin d'un autre élève, avec un 200 |
| 5 | Qu'est-ce que cette route vérifie ? Qu'est-ce qu'elle ne vérifie pas ? | Elle vérifie le jeton donc que Léa est connectée, mais pas que le bulletin lui appartient |
| 6 | Combien de temps faut-il pour récupérer les bulletins de toute l'école ? | Quelques minutes, les ids se suivent et rien ne limite les appels, un script qui boucle sur les ids suffit |
| 7 | Écrivez la correction. Quel code renvoyez-vous quand le bulletin n'est pas le sien, et pourquoi celui-là ? | app.get('/v1/bulletins/:id', verifierJeton, async (req, res) => {<br>  const bulletin = await db.bulletins.findOne({ id: req.params.id, eleveId: req.user.id });<br>  if (!bulletin) return res.status(404).json({ title: 'Bulletin introuvable', status: 404 });<br>  res.json(bulletin);<br>});<br><br>Une 404 et pas une 403, sinon l'api avoue que le bulletin existe |

## Cas 2 : Deux réponses, une nuit agitée

_Ce cas contient deux problèmes : traite les questions 1 à 3 pour chacun._

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Aucune limite sur la route de connexion<br>Et une réponse différente selon que le compte existe ou non |
| 2 | Que peut faire l'attaquant, concrètement ? | Tester des milliers de mots de passe sur un compte<br>Et savoir quels e-mails ont un compte pour les attaquer ou leur envoyer du phishing |
| 3 | Quelle règle du cours s'applique ? | Limiter les tentatives de connexion<br>Et toujours renvoyer la même erreur, pour ne jamais dire si un compte existe |
| 4 | Que s'est-il passé cette nuit ? Donnez le nom de l'attaque. | Une attaque par force brute, 40 000 mots de passe essayés en 3 heures depuis la même adresse |
| 5 | Il y a deux problèmes dans cette route. Le second est dans les messages d'erreur : lequel ? | Un 401 « mot de passe incorrect » si le compte existe et un 404 « aucun compte » sinon |
| 6 | Qu'est-ce qu'un attaquant apprend en comparant les deux réponses ? | Si un e-mail a un compte sur la boutique, c'est une énumération de comptes |
| 7 | Proposez trois protections, et la réponse HTTP exacte que renvoie la route une fois protégée. | Une limite d'essais par compte et par adresse IP<br>Un blocage de 15 minutes après 5 échecs, avec un e-mail d'alerte au titulaire<br>Un captcha après quelques échecs<br><br>HTTP/1.1 401 Unauthorized<br>Content-Type: application/problem+json<br>{<br>  "type": "https://api.boutique.fr/errors/invalid-credentials",<br>  "title": "Identifiants invalides",<br>  "status": 401,<br>  "detail": "E-mail ou mot de passe incorrect."<br>}<br>La même pour un mauvais e-mail et un mauvais mot de passe, et une 429 avec un Retry-After pendant le blocage |

## Cas 3 : Qui es-tu ? Je te crois sur parole

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La fonction lit le jeton sans vérifier sa signature, et le jeton n'expire jamais |
| 2 | Que peut faire l'attaquant, concrètement ? | Modifier son jeton pour changer de rôle ou se faire passer pour un autre membre |
| 3 | Quelle règle du cours s'applique ? | Un jeton se vérifie avant d'être lu, et il a une durée de vie courte |
| 4 | Que fait exactement cette fonction avec le jeton ? Que ne fait-elle pas ? | Elle décode la partie du milieu en base64 et croit ce qu'elle lit<br>Elle ne vérifie ni la signature ni l'expiration |
| 5 | Un membre veut devenir coach. Décrivez précisément ce qu'il fait, étape par étape. | Il récupère son jeton dans l'onglet réseau<br>Il décode la partie du milieu : { "sub": 318, "role": "membre" }<br>Il remplace membre par coach et ré-encode en base64<br>Il renvoie le jeton avec l'ancienne signature, la fonction le croit coach |
| 6 | Regardez le contenu du jeton : quelle information manque ? Quel est le risque si un jeton est volé ? | La date d'expiration (exp)<br>Un jeton volé reste valable pour toujours |
| 7 | Que doit faire la fonction à la place ? Décrivez les vérifications, dans l'ordre. | 1. l'en-tête Authorization est présent, sinon 401<br>2. la signature est bonne avec la clé du serveur et un algorithme imposé, sinon 401<br>3. le jeton n'est pas expiré, sinon 401<br>4. l'utilisateur existe toujours en base, et on prend son rôle en base |

## Cas 4 : Le partenaire nutrition

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La clé de NutriApp ouvre les données de santé de tous les adhérents, sans leur accord |
| 2 | Que peut faire l'attaquant, concrètement ? | Boucler sur les ids et aspirer le poids, le rythme cardiaque et les blessures des 12 000 adhérents |
| 3 | Quelle règle du cours s'applique ? | Moindre privilège et consentement de l'utilisateur (OAuth 2.0), une clé d'api identifie une appli, pas un utilisateur |
| 4 | À combien d'adhérents NutriApp a-t-elle accès ? À combien devrait-elle avoir accès ? | À 12 000, alors qu'elle ne devrait voir que les 300 qui l'utilisent et ont dit oui |
| 5 | Qui a donné son accord pour que ces données sortent ? Est-ce un problème au regard du RGPD ? | Personne, la salle a décidé seule<br>Oui, ce sont des données de santé, il faut le consentement explicite de chaque adhérent |
| 6 | NutriApp se fait pirater et sa clé fuit. Que faut-il faire, et quelles sont les conséquences pour les 300 utilisateurs ? | Révoquer la clé, regarder dans les journaux ce qui a été lu et prévenir la CNIL sous 72 heures<br>Comme tout le monde partage la même clé, les 300 perdent NutriApp d'un coup et leurs données ont pu fuiter |
| 7 | Décrivez le fonctionnement qu'il aurait fallu : qui clique où, et que reçoit NutriApp ? | L'adhérent clique sur « Connecter ma salle » dans NutriApp<br>Il se connecte sur la page de la salle et clique sur « Autoriser » sous « NutriApp veut lire votre poids »<br>NutriApp reçoit un jeton à lui seul, limité à la lecture de ses données, que l'adhérent peut retirer |

## Cas 5 : Le bouton invisible

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La route vérifie que l'utilisateur est connecté mais pas qu'il est admin, seul le bouton est caché |
| 2 | Que peut faire l'attaquant, concrètement ? | Un vendeur appelle la route avec son propre jeton et récupère le fichier de tous les clients |
| 3 | Quelle règle du cours s'applique ? | La sécurité se fait côté serveur, le front n'est qu'un affichage |
| 4 | Un vendeur connecté peut-il obtenir l'export ? Comment trouve-t-il l'adresse ? | Oui, l'adresse est dans le code JavaScript du front, visible avec les outils de développement du navigateur |
| 5 | Où se trouve la règle de sécurité aujourd'hui ? Où devrait-elle être ? | Dans le front, qui cache le bouton<br>Elle devrait être dans l'api, sur la route |
| 6 | Quelle différence avec le cas 1 ? Les deux sont des problèmes d'autorisation, mais pas le même. | Au cas 1 Léa lit l'objet d'un autre avec une fonction qui lui est permise<br>Ici le vendeur utilise une fonction réservée à un rôle au-dessus du sien |
| 7 | Écrivez la correction, et la réponse HTTP reçue par le vendeur. | app.get('/v1/admin/export-clients', verifierJeton, exigerRole('admin'), async (req, res) => {<br>  res.json(await db.clients.findAll());<br>});<br><br>Le vendeur reçoit une 403 Forbidden, il est connecté mais n'a pas le droit |

## Cas 6 : Le tarif qui n'existe pas

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La route enregistre tout le corps de la requête tel quel |
| 2 | Que peut faire l'attaquant, concrètement ? | Choisir son tarif et son prix, et voyager gratuitement avec un billet déjà validé |
| 3 | Quelle règle du cours s'applique ? | Ne jamais faire confiance au client, on valide côté serveur et on n'accepte que les champs prévus |
| 4 | Qu'est-ce que la requête reçue hier contient d'anormal ? Il y a trois choses. | Le tarif "agent" qui n'est pas dans la liste<br>Un prix à 0 envoyé par le client<br>"valide": true, un champ que le client n'a pas à envoyer |
| 5 | Pourquoi la liste déroulante n'a-t-elle rien empêché ? | Elle n'existe que dans l'appli, l'attaquant écrit sa requête lui-même et le serveur ne sait pas d'où elle vient |
| 6 | Quels champs le client a-t-il le droit d'envoyer ? Lesquels doivent être calculés par le serveur ? | Le client envoie le trajet et le tarif<br>Le serveur calcule le prix, valide, l'utilisateur (depuis le jeton) et la date |
| 7 | Écrivez la correction, et la réponse HTTP pour un tarif inconnu. | app.post('/v1/billets', verifierJeton, async (req, res) => {<br>  const { trajet, tarif } = req.body;<br>  if (!['plein', 'jeune', 'senior'].includes(tarif)) return res.status(422).json({ title: 'Tarif inconnu', status: 422 });<br>  const prix = await calculerPrix(trajet, tarif);<br>  const billet = await db.billets.insert({ trajet, tarif, prix, valide: false, userId: req.user.id });<br>  res.status(201).json(billet);<br>});<br><br>Un tarif inconnu reçoit une 422 Unprocessable Content |

## Cas 7 : La recherche

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Le texte de la recherche est collé directement dans la requête SQL |
| 2 | Que peut faire l'attaquant, concrètement ? | Sans compte, lire toutes les tables de la base, et même les modifier selon les droits de l'api |
| 3 | Quelle règle du cours s'applique ? | Injection SQL, on n'assemble jamais une requête avec du texte reçu, on utilise des requêtes paramétrées |
| 4 | Écrivez la requête SQL réellement envoyée à la base quand q vaut harry. | SELECT * FROM livres WHERE titre LIKE '%harry%' |
| 5 | Écrivez-la quand q vaut %' OR '1'='1. Que renvoie la base ? | SELECT * FROM livres WHERE titre LIKE '%%' OR '1'='1%'<br>Tous les livres, car LIKE '%%' est vrai pour tous les titres |
| 6 | La même base contient une table adherents. Est-elle en danger ? Pourquoi ? | Oui, l'attaquant ajoute un UNION SELECT sur adherents et les adhérents s'affichent dans les résultats |
| 7 | Écrivez la correction. Si l'équipe utilisait un ORM, serait-elle protégée d'office ? | app.get('/v1/livres', async (req, res) => {<br>  const sql = 'SELECT id, titre, auteur FROM livres WHERE titre LIKE $1 LIMIT 20';<br>  res.json(await db.query(sql, ['%' + req.query.q + '%']));<br>});<br><br>Pas d'office, l'ORM protège ses requêtes normales mais pas le SQL brut qu'on écrit soi-même |

## Cas 8 : « C'est bon, je l'ai retirée »

_Ce cas contient deux problèmes : traite les questions 1 à 3 pour chacun._

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | La clé est toujours dans l'historique Git<br>Et le mot de passe de la base est faible et écrit dans le code |
| 2 | Que peut faire l'attaquant, concrètement ? | Envoyer des e-mails au nom de la startup avec sa clé<br>Et se connecter à la base avec admin123 |
| 3 | Quelle règle du cours s'applique ? | Aucun secret dans le code ni dans Git, un secret poussé est un secret compromis |
| 4 | La clé est-elle encore accessible ? Comment ? | Oui, avec git show 7be0d13:config.js ou sur la page du commit sur GitHub |
| 5 | Il y a un second problème dans ce fichier, indépendant de Git. Lequel ? | DB_PASSWORD vaut admin123, un mot de passe faible qu'on trouve dans toutes les listes |
| 6 | Quelle est la première chose à faire, avant même de toucher au dépôt ? | Révoquer la clé chez le fournisseur et changer le mot de passe de la base |
| 7 | Comment l'équipe aurait-elle dû ranger ces deux valeurs ? | Dans un fichier .env ignoré par Git, avec un .env.example sans les valeurs, et un mot de passe long et aléatoire |

## Cas 9 : Neuf lignes, combien de failles ?

_Liste ouverte : au moins cinq failles de sécurité et deux défauts du bloc 1. Lignes comptées de 1 (app.post) à 10 (la fermeture)._

| # | Question | Réponse |
|---|---|---|
| 1 | Listez chaque faille : la ligne concernée, la règle du cours, et ce qu'un attaquant peut faire. | Ligne 2, jwt.decode ne vérifie pas la signature, un jeton se vérifie : n'importe qui fabrique son jeton<br>Lignes 4 à 6, les champs sont collés dans le SQL, injection SQL : il écrit ce qu'il veut en base<br>Ligne 6, req.body.id collé dans le WHERE, injection SQL : "0 OR 1=1" modifie tous les comptes<br>Ligne 4, tous les champs sont modifiables, liste blanche : il se donne le rôle admin<br>Ligne 6, l'id vient du corps et pas du jeton, autorisation : il modifie le compte d'un autre<br>Ligne 8, la clé secrète est écrite dans les logs, aucun secret dans les logs : qui lit les logs signe des jetons<br>Ligne 9, SELECT * renvoie le mot de passe haché, exposition des données<br><br>Défauts du bloc 1 :<br>Ligne 1, verbe dans l'url et pas de version, architecture REST et versioning<br>Pas de 404 si l'utilisateur n'existe pas et une 500 si fields manque, codes de statut |
| 2 | Laquelle est la plus grave, selon vous ? Justifiez. | L'injection SQL, une seule requête avec un jeton fabriqué (jwt.decode ne vérifie rien) suffit pour modifier tous les comptes ou lire toute la base |
| 3 | Réécrivez la route, en pseudo-code ou dans votre langage. | app.patch('/v1/users/me', verifierJeton, rateLimit, async (req, res) => {<br>  const { firstName, lastName } = req.body;<br>  if (!firstName \|\| !lastName) return res.status(422).json({ title: 'Champs invalides', status: 422 });<br>  await db.query('UPDATE users SET first_name = $1, last_name = $2 WHERE id = $3', [firstName, lastName, req.user.id]);<br>  const user = await db.query('SELECT id, first_name, last_name FROM users WHERE id = $1', [req.user.id]);<br>  res.status(200).json(user);<br>}); |
| 4 | Quelles consignes auriez-vous données à une IA pour qu'elle ne produise pas ce code ? | Vérifier le jeton avec jwt.verify, jamais jwt.decode<br>Prendre l'utilisateur dans le jeton, jamais dans le corps<br>Aucun texte reçu collé dans le SQL, requêtes paramétrées<br>N'accepter et ne renvoyer que les champs prévus<br>Aucun secret dans le code ni dans les logs<br>Écrire d'abord les tests d'attaque |
