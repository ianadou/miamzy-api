# REPONSES.md : Partie 1, Diagnostiquer

## Cas 1 : Les routes de l'intranet

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Les routes sont mal nommées et n'utilisent pas les bons verbes HTTP |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | Difficile pour les devs front de comprendre ce que fait chaque route donc le coût de mise en place ou de maintenance explose |
| 3 | Quel principe du cours s'applique ? | Architecture REST, des noms dans l'url et l'action dans le verbe |
| 4 | Réécris les cinq routes avec la bonne méthode HTTP. | GET /students<br>DELETE /students/4<br>GET /notes<br>PATCH /notes/{id}<br>GET /students/4/notes |
| 5 | Quel danger particulier cache la dernière route ? | C'est un GET qui supprime des données, un simple clic sur un lien ou un robot qui passe dessus peut effacer les notes d'un élève |

## Cas 2 : La place F7

| #   | Question                                                                                | Réponse                                                                                                                                                                                                                                                                                  |
| --- | --------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Où est le problème ?                                                                    | Code 200 alors que la requête échoue                                                                                                                                                                                                                                                     |
| 2   | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | On a là deux personnes qui se retrouvent avec deux billets pour une même place<br>Des clients mécontents et les organisateurs qui devront rembourser et dédommager ceux-ci                                                                                                               |
| 3   | Quel principe du cours s'applique ?                                                     | Les codes de statut HTTP ne sont pas respectés                                                                                                                                                                                                                                           |
| 4   | Réécris la réponse complète : code de statut, en-tête et corps.                         | HTTP/1.1 409 Conflict<br>Content-Type: application/problem+json<br>{<br>  "type": "https://api.cinema.fr/errors/seat-already-booked",<br>  "title": "Place déjà réservée",<br>  "status": 409,<br>  "detail": "La place F7 n'est plus disponible.",<br>  "instance": "/v1/bookings"<br>} |
| 5   | Que voulait dire E42, et qui était censé le savoir ?                                    | Sûrement que la place est déjà prise mais seul le dev back le sait, ni le front ni le client ne peuvent le deviner                                                                                                                                                                       |

## Cas 3 : La page d'accueil met 9 secondes

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Tous les produits sont renvoyés par l'api à chaque visite de la page pour seulement 12 affichés |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | Le serveur va ramer quand il y aura beaucoup d'utilisateurs et le prix de location du serveur va exploser |
| 3 | Quel principe du cours s'applique ? | Manque de pagination, pas de limit dans la requête |
| 4 | Écris la requête du front et la réponse de l'API. | Requête du front<br>GET /v1/products?page=1&limit=12<br><br>Réponse de l'api<br>{<br>  "data": [<br>    { "id": 1, "name": "Produit A", "price": 29.90 }<br>  ],<br>  "meta": {<br>    "page": 1,<br>    "limit": 12,<br>    "total": 80000,<br>    "totalPages": 6667<br>  }<br>} |
| 5 | Que fait l'API si le front demande 500 000 produits d'un coup ? | Elle ne doit jamais renvoyer autant, c'est le serveur qui fixe une limite max (100 par exemple) et il refuse ou plafonne la demande |

## Cas 4 : Trois dons de 20 €

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Concrètement la route POST n'est pas protégée contre les doublons |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | Léa est débitée 60€ au lieu de 20 et les gérants de la plateforme se retrouvent avec un litige à gérer |
| 3 | Quel principe du cours s'applique ? | L'idempotence, la même requête envoyée plusieurs fois doit avoir le même effet qu'une seule fois |
| 4 | Décris la solution étape par étape : côté appli, premier envoi, deuxième envoi. | L'appli génère un uuid pour le don et l'envoie dans le header Idempotency-Key, avec la même clé à chaque retry<br>Au premier envoi le serveur traite le don et stocke la clé avec la réponse<br>Au deuxième envoi il reconnaît la clé et renvoie la réponse stockée sans rien refaire |
| 5 | Que se passe-t-il si le débit échoue, vu l'ordre des opérations ? | Le don est enregistré en base avant le débit donc si le débit échoue la cagnotte affiche quand même 20€ qui n'ont jamais été payés |

## Cas 5 : La fiche du conducteur

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | L'api renvoie toutes les infos du conducteur alors que l'écran affiche seulement le prénom et la note |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | N'importe quel passager peut récupérer l'adresse, le téléphone et l'iban du conducteur, gros problème de sécurité et de RGPD |
| 3 | Quel principe du cours s'applique ? | Exposition excessive des données, l'api renvoie seulement ce que l'écran affiche |
| 4 | Classe les 8 champs en trois colonnes : visibles par tous, réservés au conducteur, ne sortant jamais de l'API. | id, firstName et rating visibles par tous<br>phone, homeAddress, iban et licenseNumber réservés au conducteur<br>passwordHash ne sort jamais de l'api |
| 5 | Réponds à l'argument « le front ne les affiche pas ». | Le front ne les affiche pas mais elles sont quand même envoyées, n'importe qui peut les voir dans l'onglet réseau du navigateur |

## Cas 6 : La facture de mars

_Ce cas contient deux problèmes : traite les questions 1 à 3 pour chacun._

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Aucune limite d'appels sur une api ouverte à tous<br>Et chaque requête rappelle le fournisseur payant même pour la même ville |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | Un seul site partenaire suffit à multiplier la facture par 40<br>Et on paie plusieurs fois la même météo pour rien |
| 3 | Quel principe du cours s'applique ? | Rate limiting, il n'y a pas de compteur à l'entrée<br>Et pas de cache sur les réponses du fournisseur |
| 4 | Décris la protection : qui est compté, quelle limite, quelle réponse en cas de dépassement. | Une clé d'api par client, par exemple 60 requêtes par minute, au delà on renvoie une 429 Too Many Requests avec un Retry-After |
| 5 | Une école de 800 étudiants sort avec une seule adresse IP : que se passe-t-il ? | Ils sont tous comptés comme un seul client donc la limite est atteinte en quelques secondes et tout le monde est bloqué |
| 6 | La météo de Lyon change-t-elle toutes les secondes ? Qu'est-ce que cela suggère en plus ? | Non donc on peut garder la météo de chaque ville en cache quelques minutes et appeler le fournisseur une seule fois |

## Cas 7 : La mise à jour du 3 mars

_5 lignes de notes de version à évaluer._

| # | Question | Réponse |
|---|---|---|
| 1 | Pour chacune des 5 lignes : cassante ou non ? Place-toi du point de vue d'une appli installée il y a six mois. | Ligne 1 non cassante, l'ancienne appli ignore le nouveau champ<br>Ligne 2 cassante, l'appli ne trouve plus le solde<br>Ligne 3 cassante, l'écran qui affiche l'iban plante<br>Ligne 4 cassante, l'appli n'envoie pas reason donc le virement est refusé<br>Ligne 5 non cassante, c'est une nouvelle route que personne n'appelle encore |
| 2 | Quel dégât concret pour la banque ? | Les clients qui n'ont pas mis à jour l'appli ne voient plus leur solde et ne peuvent plus faire de virement, d'où les 4000 appels au support |
| 3 | Quel principe du cours s'applique ? | Versioning, on ajoute sans casser sinon nouvelle version |
| 4 | Réécris le plan : ce qui part en version 1, ce qui demande une version 2, et le devenir de la version 1. | En v1 les lignes 1 et 5, on ajoute availableBalance sans retirer balance et reason devient optionnel<br>En v2 les lignes 2, 3 et 4<br>La v1 reste en place, elle est dépréciée avec une date de fin annoncée |
| 5 | Comment obtenir le même résultat métier pour la ligne 2 sans rien casser ? | On ajoute availableBalance à côté de balance avec la même valeur et on retire balance seulement en v2 |

## Cas 8 : La conversation

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Le format de la réponse n'a jamais été écrit nulle part, chacun a fait sa version |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | Trois semaines de front à refaire et des prix faux sur tous les écrans (2490€ au lieu de 24,90€) |
| 3 | Quel principe du cours s'applique ? | Pas de contrat d'api, le contrat doit être fait avant le code |
| 4 | Décris le document qu'il aurait fallu produire le premier jour et ce qu'il contient pour cette route. | Un contrat OpenAPI fait ensemble avant de coder avec le nom des champs, leur type et leur format<br>Par exemple amount_cents en entier (centimes), currency en "EUR" et created_at en date ISO 8601 |
| 5 | Relève tous les malentendus de la conversation (au moins quatre). | Le nom des champs, price et date au lieu de amount_cents et created<br>Le prix en euros pour Sarah, en centimes pour Tom<br>La date lisible pour Sarah, un timestamp pour Tom<br>"En gros" pris comme une spec par Sarah<br>Le renommage annoncé à Karim et pas à Sarah |

## Cas 9 : Le test qui dit toujours oui

| # | Question | Réponse |
|---|---|---|
| 1 | Où est le problème ? | Le test vérifie juste que ça renvoie 200, pas le montant |
| 2 | Quel dégât concret (prix, sécurité ou scalabilité) ? Donne un exemple ou une situation. | La remise est appliquée deux fois, 4,50€ perdus par panier de 50€ pendant deux mois sans que personne ne le voie |
| 3 | Quel principe du cours s'applique ? | Tests d'api, un test doit vérifier le résultat et pas juste le code |
| 4 | Réécris le test pour qu'il détecte le bug. | test('le panier applique la remise de 10 %', async () => {<br>  await createCart(7, { total: 50 });<br>  const res = await api.post('/v1/carts/7/checkout', { promoCode: 'BIENVENUE10' });<br>  expect(res.status).toBe(200);<br>  expect(res.body.total).toBe(45);<br>}); |
| 5 | Cite deux autres cas à tester sur cette route. | Un code promo invalide ou expiré doit renvoyer une erreur sans toucher au total<br>Le même code envoyé deux fois doit appliquer la remise une seule fois |

## Cas 10 : Sept lignes, combien de problèmes ?

_Liste ouverte : au moins six problèmes sur une seule route._

| # | Question | Réponse |
|---|---|---|
| 1 | Liste tous les problèmes, avec le principe concerné pour chacun. | Verbe dans l'url, architecture REST pas respectée<br>Pas de version dans l'url, pas de versioning<br>Si l'user n'existe pas ça plante au lieu d'une 404, codes de statut<br>Renvoie tout le user (mot de passe, email...), exposition des données<br>Toutes les commandes sans limite, pas de pagination<br>N'importe qui peut voir les commandes de n'importe qui en changeant l'id, sécurité<br>Pas de limite d'appels, pas de rate limiting |
| 2 | Que se passe-t-il si l'identifiant demandé n'existe pas ? Suis le code ligne par ligne. | findById renvoie null<br>user.id plante car user est null<br>L'erreur n'est pas gérée donc le client ne reçoit rien ou une 500, et le serveur peut même crasher |
| 3 | Classe les problèmes du plus grave au moins grave, en justifiant le classement. | 1. N'importe qui voit les données de n'importe qui, c'est une fuite de données<br>2. Le user renvoyé en entier, ça aggrave la fuite<br>3. Le crash si l'user n'existe pas, ça peut faire tomber l'api<br>4. Pas de pagination, le serveur rame avec beaucoup de commandes<br>5. Pas de rate limiting, ça laisse passer les abus<br>6. Pas de version et url mal nommée, gênant mais pas de dégât direct |
| 4 | Réécris la route entière. | app.get('/v1/users/:id/orders', auth, rateLimit, async (req, res) => {<br>  if (req.user.id !== Number(req.params.id)) return res.status(403).json({ title: 'Accès refusé', status: 403 });<br>  const user = await db.users.findById(req.params.id);<br>  if (!user) return res.status(404).json({ title: 'Utilisateur introuvable', status: 404 });<br>  const limit = Math.min(Number(req.query.limit ?? 12), 100);<br>  const page = Number(req.query.page ?? 1);<br>  const orders = await db.orders.find({ userId: user.id }, { limit, skip: (page - 1) * limit });<br>  res.status(200).json({ user: { id: user.id, firstName: user.firstName }, data: orders, meta: { page, limit } });<br>}); |
