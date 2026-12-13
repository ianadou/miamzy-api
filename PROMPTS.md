# Journal des prompts (IA utilisée : Claude)

## Cadre imposé à l'IA

Avant tout code, j'ai donné à l'IA mes propres règles de travail, rédigées par moi au fil de mes projets. Elles fixent la façon dont elle doit coder et collaborer :

- l'architecture se discute avant d'écrire du code : l'IA propose 2 ou 3 options avec leurs coûts, c'est moi qui tranche ;
- après chaque modification, l'IA explique ce qu'elle a fait, pourquoi, ce qui aurait pu être mieux, et les concepts en jeu, avec les liens de documentation ;
- qualité de code : principes Clean Code (une responsabilité par classe, noms qui disent ce que fait le code, pas de code mort), zéro commentaire dans le code, conventions du framework, passe de simplification avant chaque commit ;
- tests : seulement ceux qui protègent une vraie règle, structure Arrange / Act / Assert, nommés `test_<résultat>_when_<condition>` ;
- c'est moi qui lance chaque commit, après relecture du diff.

## Étape 0: Choisir et décrire

**Ce que j'ai demandé à l'IA :** proposer une stack PHP et rédiger un premier contrat OpenAPI pour les 5 routes (unités des prix, format des dates, forme des erreurs), puis discuter de l'architecture complète avant d'écrire du code.

**Ce qu'elle a bien fait :** elle a rédigé un contrat OpenAPI complet avant le code (unités en centimes, dates ISO 8601 UTC, erreurs RFC 9457) et a présenté chaque choix d'architecture avec ses options et leurs coûts (Docker Compose, FrankenPHP, contrôleurs fins, Eloquent strict). Elle a aussi mis en place la CI qui lance `docker compose up --wait` puis les mêmes vérifications que `composer check` en local.

**Ce que j'ai dû corriger, et pourquoi :**
- Framework : elle proposait Slim, j'ai choisi Laravel. Je n'en avais jamais fait (je viens de Symfony) : ce projet me sert à découvrir le framework et ses notions, avec l'IA pour m'expliquer chaque élément.
- Base de données : elle partait sur SQLite (suggérée par le TP). Je lui ai demandé de justifier ce choix face à PostgreSQL ; après comparaison, j'ai retenu PostgreSQL dans Docker, avec PHP lui aussi en conteneur.
- Elle avait commencé à écrire des fichiers avant qu'on ait discuté de toute l'architecture : je l'ai arrêtée pour qu'on tranche d'abord chaque sujet.
- Nommage du JSON : j'ai imposé le camelCase. Après discussion, le camelCase s'applique au JSON et aux paramètres d'URL, le snake_case reste dans la base (convention de Laravel).
- Découpage du code : elle proposait des contrôleurs fins et deux classes pour les écritures. J'ai proposé de séparer lecture et écriture (CQRS léger) : `app/Queries/` pour les lectures, `app/Actions/` pour les écritures.
- Elle avait mis des tirets longs dans les journaux, contraires à mes règles : retirés.
- Outils : elle prévoyait k6 pour un test de charge. Je lui ai demandé si c'était vraiment utile : l'étape 6 demande ma propre boucle de 200 requêtes, k6 et le rapport de charge ont été retirés.
- Git : je lui ai imposé de discuter du nom de chaque branche avant de la créer, et une branche `dev` (jamais de commit direct sur `main`).
- Livraison : j'ai posé la question d'un CD qui fusionne `dev` dans `main`. Elle m'a expliqué le piège de la fusion automatique ; j'ai retenu une promotion à la fin de chaque étape, avec un tag semver par étape et un tag final.
- Elle ouvrait chaque pull request juste après le push, alors que la CI ne tournait que sur les pull requests : contraire à ma règle « pipeline vert avant la pull request ». La CI tourne maintenant à chaque push.

## Étape 1: Le modèle de données

**Ce que j'ai demandé à l'IA :** proposer les tables qui servent le contrat (utilisateurs, restaurants, plats, commandes, lignes, paiements), puis un jeu de données d'au moins 20 restaurants et 5000 commandes, chargé au premier démarrage.

**Ce qu'elle a bien fait :** elle a proposé de recopier le nom et le prix du plat dans chaque ligne de commande (un prix modifié plus tard ne change pas une commande passée) et de poser des garde-fous en base (`CHECK`, index unique sur `payments.order_id`). Le jeu de données s'insère par lots avec une graine fixe et ne se recharge pas s'il existe déjà.

**Ce que j'ai dû corriger, et pourquoi :**
- Je lui ai rappelé de travailler en TDD : elle allait écrire le seeder sans test. Les tests ont été écrits d'abord, vus en échec, puis le code ; chaque test a ensuite été vérifié en sabotant le code qu'il protège.
- Avec le TDD, le périmètre s'est resserré : les relations Eloquent et les factories arriveront avec les tests des routes qui en ont besoin.
- Routes : toujours en TDD, chaque test vu en échec puis vérifié par sabotage. Le premier test de route a révélé une erreur de l'IA dans la branche qualité : elle avait retiré `withMiddleware()` de `bootstrap/app.php` en le croyant vide, ce qui supprimait tous les middlewares ; remis.
- Sécurité : le relecteur automatique a signalé l'absence d'authentification (lecture de n'importe quelle commande, commande ou paiement au nom d'un autre). C'est le périmètre du TP ; j'ai demandé que le risque soit écrit dans DECISIONS plutôt que passé sous silence.

## Étape 2: Des erreurs véridiques

**Ce que j'ai demandé à l'IA :** des erreurs qui disent la vérité (404, 400 et 422 au bon endroit, jamais de 500 pour une faute du client), toutes sous une seule forme, selon la meilleure pratique.

**Ce qu'elle a bien fait :** elle a regroupé toutes les erreurs dans un seul point de rendu (`RenderProblem`) au format RFC 9457, et a justifié par la RFC 9110 le `422` pour une référence inexistante dans le corps. Une erreur inattendue renvoie un `500` sans détail même avec `APP_DEBUG=true`, l'exception restant dans les logs.

**Ce que j'ai dû corriger, et pourquoi :**
- Type de branche : elle proposait `feat/`, je lui ai demandé pourquoi pas `fix/`. Elle a distingué les deux : la couche d'erreurs est nouvelle (`feat`), les 500 existants sont des défauts (`fix`). J'ai retenu une seule branche `feat/erreurs-rfc9457`, chaque commit gardant son vrai type.
- Code d'erreur : je lui ai demandé de justifier le `422` plutôt que le `404` pour un utilisateur, un restaurant ou un plat inexistant dans le corps. Après son explication (RFC 9110 : `404` parle de l'URL), j'ai validé le `422` et le retrait du `404` du contrat.
- Langue : j'ai choisi des messages d'erreur en français, écrits dans les FormRequest.
- Preuves : elle avait mal échappé une apostrophe dans le nom d'une requête Bruno, visible sur les captures ; corrigé et captures refaites.

## Étape 3: Une pagination plafonnée

**Ce que j'ai demandé à l'IA :** une liste qui ne lit que la page demandée, avec une taille de page plafonnée, et la preuve que c'est bien le cas.

**Ce qu'elle a bien fait :** elle a choisi une pagination par curseur et l'a prouvée de deux façons : un test qui vérifie qu'une seule requête SQL part avec `limit n+1`, et un `EXPLAIN ANALYZE` qui montre 21 lignes lues sur 5000 grâce à l'index de la clé primaire.

**Ce que j'ai dû corriger, et pourquoi :**
- Nom de branche : elle proposait `feat/pagination-plafonnee`, j'ai choisi `feat/pagination`, plus court.
- Curseur invalide : entre ignorer le curseur et renvoyer la première page, ou répondre `422`, j'ai choisi le `422`, pour que le client sache que son lien est cassé.

## Étape 4: Un paiement qu'on peut rejouer

**Ce que j'ai demandé à l'IA :** que le même paiement envoyé plusieurs fois avec la même clé ne débite qu'une fois et renvoie la même réponse, qu'un paiement sans clé soit refusé avec un message clair, et les preuves demandées par le TP.

**Ce qu'elle a bien fait :** elle a traité les cas que le sujet ne citait pas : deux envois simultanés avec la même clé (`409` `request-in-progress`), la même clé avec un corps différent (`422`), une erreur `500` qui libère la clé, et la purge automatique des clés après 24 heures.

**Ce que j'ai dû corriger, et pourquoi :**
- Clé différente : le TP dit qu'une clé différente crée un nouveau paiement, ce qui contredit notre règle « une commande ne se paie qu'une fois ». J'ai gardé le `409` sur une commande déjà payée, et la démonstration de la nouvelle clé se fait sur une autre commande.

## Étape 5: Un profil sans fuite

**Ce que j'ai demandé à l'IA :** que le profil ne renvoie ni l'e-mail, ni le téléphone, ni le mot de passe, qu'aucune autre route ne renvoie un utilisateur complet, et qu'une colonne ajoutée plus tard ne puisse pas sortir par accident.

**Ce qu'elle a bien fait :** elle a proposé une liste blanche à trois niveaux (la Query ne lit que les colonnes publiques, la Resource nomme chaque champ, le contrat fermé par `additionalProperties: false`), et un test qui cherche l'e-mail, le téléphone et le hash dans toutes les valeurs des réponses.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé la liste blanche (Query, Resource, contrat fermé) plutôt qu'un `$hidden` sur le modèle.

## Étape 6: Un compteur à l'entrée

**Ce que j'ai demandé à l'IA :** refuser un client trop rapide avec un `429` qui dit quand réessayer, sans bloquer les autres clients ni toucher la base, et un compteur qui reste juste avec 3 serveurs.

**Ce qu'elle a bien fait :** elle a placé le compteur avant tout accès à la base, prouvé par un test qui vérifie un journal SQL vide sur un `429`, et a relevé le piège de `X-Forwarded-For` : il n'est lu que s'il vient d'un proxy de confiance listé dans `TRUSTED_PROXIES`.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé le comptage par adresse IP dans Redis, 120 lectures et 20 écritures par minute.

## Étape 7: Une évolution sans casse

**Ce que j'ai demandé à l'IA :** ajouter les codes promo sans casser les applis déjà installées : une commande avec code a un prix qui en tient compte, une commande sans code fonctionne exactement comme avant, aucun champ renommé ni supprimé, contrat mis à jour.

**Ce qu'elle a bien fait :** elle a gardé `totalCents` comme montant à payer et ajouté les nouveaux champs à côté, pour que les applis déjà installées affichent et paient le bon montant sans mise à jour ; le contrat passe en `1.1.0` sans `/v2`.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé un code invalide refusé en `422` plutôt qu'ignoré, et les nouveaux champs toujours présents dans la réponse.
- Façon de travailler : je lui ai demandé de créer directement les requêtes Bruno de preuve une fois le code vérifié, sans attendre mon accord.

## Étape 8: Le filet de sécurité

**Ce que j'ai demandé à l'IA :** choisir les 6 tests à garder si on n'avait le temps que pour 6, dire ce que chacun vérifie au-delà du statut, prouver qu'un sabotage les fait échouer, et écrire un README qui explique comment lancer l'API et les tests.

**Ce qu'elle a bien fait :** elle a remarqué que le double paiement est bloqué trois fois (middleware, `409`, index unique) et que le test qui compte les paiements ne pouvait donc pas rougir en retirant une seule protection ; elle a gardé à la place le test du rejeu, qui rougit dès que le middleware est retiré.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé les 6 tests, le groupe `filet` et un README limité au lancement de l'API et des tests.

## Étape 9: Le téléphone du livreur

**Ce que j'ai demandé à l'IA :** proposer la ressource et la méthode pour la position du livreur, décider s'il faut garder toutes les positions et quelle limite appliquer par livreur, puis prouver par une démo à deux livreurs qu'un livreur trop rapide reçoit des `429` sans ralentir les autres.

**Ce qu'elle a bien fait :** elle a découvert pendant la démo que des requêtes vraiment simultanées dépassent la limite (environ 37 sur 30) et l'a expliqué et documenté au lieu de le cacher. Elle a aussi repéré que les 2 alertes de `composer audit` étaient des faux positifs de Packagist, en comparant avec les fiches GitHub.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé le `PUT` sur la position courante, la dernière position seule gardée 2 minutes, et la limite de 30 positions par minute comptée par livreur.

# Bloc 2 : sécuriser l'API

## Cadre du bloc 2

**Ce que j'ai demandé à l'IA :** réaliser les étapes du bloc 2 en autonomie, avec plusieurs agents si utile, de façon sécurisée et propre : mêmes règles que le TP 1 (TDD, sabotage de chaque test, contrat OpenAPI à jour, une branche par étape, CI verte avant chaque fusion), décisions prises dans la continuité de mes choix du TP 1 et écrites dans DECISIONS.md, commits et fusions à mon nom.

**Ce que j'ai dû corriger, et pourquoi :**
- Les premiers commits portaient une ligne `Co-Authored-By` de l'IA, et GitHub l'affichait comme contributrice : je lui ai demandé de la retirer, les commits sont à mon seul nom. L'usage de l'IA est décrit ici, comme le demande le TP.

## Réponses du bloc 2 (partie 1)

**Ce que j'ai demandé à l'IA :** rédiger REPONSES-BLOC2.md comme j'avais rédigé REPONSES.md pour le premier exercice.

**Ce qu'elle a bien fait :** elle a vérifié les requêtes SQL du cas 7 au lieu de répondre de mémoire : avec `%' OR '1'='1`, c'est `LIKE '%%'` qui renvoie toute la table, `'1'='1%'` étant faux.

**Ce que j'ai dû corriger, et pourquoi :**
- Première version en listes à puces, alors que mon fichier de la partie 1 est en tableaux : refaite.
- Deuxième version en tableaux, mais avec des lignes en double et des réponses trop longues : je lui ai remontré mon fichier. La version finale suit la même construction : les trois questions communes (problème, attaquant, règle), puis les questions du cas, des réponses courtes.

## Étape 1: Comptes et rôles

**Ce que j'ai demandé à l'IA :** les rôles client, livreur et administrateur, une inscription qui crée toujours un client, des mots de passe hachés et jamais renvoyés, et les comptes de démo.

**Ce qu'elle a bien fait :** la capture de la table a montré que les cinq comptes de démo avaient la même empreinte (un seul calcul bcrypt pour tous, ce qui révèle des mots de passe identiques) : elle l'a vu et corrigé avant le commit. Le mot de passe de démo est tiré au hasard au premier lancement au lieu d'être écrit dans le dépôt. Chaque test a été vu en échec, puis vérifié par sabotage (SHA-256 à la place de bcrypt, rôle lu dans la requête).

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur le code de cette étape.

## Étape 2: Une connexion qui rend un jeton

**Ce que j'ai demandé à l'IA :** une connexion qui rend un jeton signé de 15 minutes au plus, la même erreur que le compte existe ou non, et toutes les routes du TP 1 fermées sans jeton.

**Ce qu'elle a bien fait :** elle a lu le code de Laravel avant d'écrire le middleware et vu que la garde garde l'utilisateur d'une requête à l'autre dans les tests : un test changeait de jeton et restait connecté avec le premier. Elle a écrit ce test, puis la correction. Elle a aussi plafonné la durée de vie dans le code et égalisé le temps de réponse pour un e-mail inconnu. Sa première capture du jeton expiré était fausse (variable non exportée, ligne absente de mon `.env`) : elle l'a repérée et refaite. Elle a ensuite fait relire les étapes 1 et 2 par un second agent, sans lui donner ses conclusions : il a trouvé que 30 requêtes sans jeton bloquaient un livreur (la limite par livreur passait avant l'authentification), corrigé avec un test avant la fusion.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur le code de cette étape.

## Étape 3: Un jeton qu'on ne peut pas modifier

**Ce que j'ai demandé à l'IA :** rejouer l'incident 3 du cours contre mon API : un rôle changé à la main, un jeton sans signature et un jeton signé avec une autre clé doivent recevoir `401`.

**Ce qu'elle a bien fait :** elle a ajouté des attaques que le sujet ne citait pas (un autre algorithme avec notre clé, un jeton signé sans date d'expiration, une autre audience) et a prouvé l'utilité des tests par sabotage, en remettant dans le code le bug exact du cas 3 (décoder le jeton sans le vérifier) : 5 tests au rouge.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 4: Chacun ses données

**Ce que j'ai demandé à l'IA :** qu'un client ne voie, ne paie et ne lise que ses propres commandes et son propre profil, et que la ressource d'un autre réponde comme si elle n'existait pas.

**Ce qu'elle a bien fait :** elle a trouvé une fuite que le sujet ne citait pas : les clés d'idempotence étaient partagées entre tous les clients, donc rejouer la clé d'un autre renvoyait sa réponse de paiement. Elle a aussi vu qu'un ancien test (« cache les champs privés dans la liste ») devenait vrai pour rien une fois la liste filtrée (une liste vide ne montre rien), et l'a réécrit pour qu'il vérifie une vraie commande.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 5: Des routes réservées à certains rôles

**Ce que j'ai demandé à l'IA :** une route d'administration refusée aux clients, la livraison réservée aux livreurs, et un refus par défaut.

**Ce qu'elle a bien fait :** elle a mis le refus par défaut dans le code (une route sans déclaration répond `403`) et l'a fait vérifier par un test qui parcourt toutes les routes, plutôt que de compter sur la vigilance. Elle a aussi refermé la position des livreurs, qu'un client pouvait encore modifier, et vérifié chaque règle par sabotage.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 6: Résister à la force brute

**Ce que j'ai demandé à l'IA :** bloquer un compte après 5 échecs, même avec le bon mot de passe pendant le blocage, et journaliser les échecs sans le mot de passe.

**Ce qu'elle a bien fait :** elle a compté aussi les e-mails inconnus, pour que le blocage ne rouvre pas l'énumération des comptes. Elle a remarqué que mon journal partait sur la sortie d'erreur du conteneur (`LOG_CHANNEL=stderr`) et non dans un fichier, et a pris la preuve au bon endroit. Un de ses sabotages était mal conçu (il ne testait rien) : elle l'a vu et l'a remplacé par celui qui compte, vérifier le blocage seulement après un mauvais mot de passe.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 7: Seuls les champs autorisés

**Ce que j'ai demandé à l'IA :** qu'un `role: admin` envoyé ne change rien, qu'une quantité négative ou un statut inconnu donnent `422`, et qu'un prix envoyé soit ignoré.

**Ce qu'elle a bien fait :** trois protections existaient déjà depuis le TP 1, donc leurs tests passaient dès leur écriture. Plutôt que de s'en contenter, elle a remis chaque faille dans le code (corps copié dans le modèle, prix lu dans le corps, minimum de quantité retiré, statut libre) pour prouver que chaque test la détecte.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 8: Une recherche sans injection SQL

**Ce que j'ai demandé à l'IA :** une recherche de restaurants qui trouve les pizzerias avec `piz` et rien avec `' OR '1'='1`, sans concaténer le texte reçu.

**Ce qu'elle a bien fait :** elle a vu que les restaurants générés s'appelaient tous « Chez <prénom> », donc la preuve « piz trouve les pizzerias » était impossible : elle a donné des noms par cuisine aux restaurants du seeder. Elle a aussi échappé `%` et `_`, que le sujet ne citait pas, et montré dans la preuve la requête SQL réellement envoyée, avec le texte à part dans les paramètres.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 9: Aucun secret dans le dépôt

**Ce que j'ai demandé à l'IA :** aucun secret dans le code ni dans l'historique, un `.env.example`, une clé de signature d'au moins 32 caractères.

**Ce qu'elle a bien fait :** elle a trouvé le seul secret de l'historique, le mot de passe `miamzy` de la base, et l'a changé au lieu de réécrire l'historique. Elle a aussi écrit un script qui change ce mot de passe sur mon installation sans perdre mes données, plutôt que de tout effacer. Deux de ses propres erreurs ont été repérées en route : la relecture de sécurité automatique a signalé un fichier de mot de passe lisible par tous (`644`), corrigé en `600` ; et son premier test « l'ancien mot de passe est refusé » ne prouvait rien (Postgres fait confiance aux connexions locales du conteneur). Elle l'a refait depuis le conteneur de l'API, là où le mot de passe est vraiment vérifié. Elle a testé l'installation neuve dans une copie à part, sans toucher à mon installation.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 10: Un jeton partenaire

**Ce que j'ai demandé à l'IA :** un jeton partenaire qui lit les commandes d'un seul restaurant, refusé partout ailleurs, et révocable sans gêner les autres partenaires.

**Ce qu'elle a bien fait :** elle a gardé seulement l'empreinte du jeton en base, et réutilisé le refus par défaut de l'étape 5 pour que le partenaire soit refusé sur toutes les autres routes sans règle de plus. Dans sa première preuve, elle avait mal masqué le jeton (52 caractères sur 64 restaient visibles) : elle l'a vu avant de committer, a révoqué ce jeton et a refait la preuve avec le jeton entièrement masqué.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Étape 11: Des tests d'attaque automatisés

**Ce que j'ai demandé à l'IA :** au moins 6 tests d'attaque automatisés, une seule commande pour tout lancer, et un README qui explique le lancement, les tests et les comptes de démo.

**Ce qu'elle a bien fait :** les tests d'attaque étaient écrits au fil des étapes, avant le code (88 au total, 90 après la relecture de sécurité). Elle les a regroupés sous une commande, `composer test:attaques`, sur le modèle du groupe `filet` que j'avais créé au TP 1, et ajouté au README un tableau qui relie chaque attaque à sa classe de test et à la réponse attendue.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette étape.

## Relecture de sécurité des étapes 3 à 10

**Ce que j'ai demandé à l'IA :** travailler de façon sécurisée et qualitative.

**Ce qu'elle a bien fait :** avant de fusionner l'étape 10, elle a fait relire les étapes 3 à 10 par un agent indépendant, qui ne connaissait pas ses conclusions. Il n'a pas trouvé de faille grave, mais trois défauts réels : le blocage de connexion contournable par des essais en parallèle (15 au lieu de 5), l'e-mail en clair dans les journaux, et le mot de passe de la base visible dans la liste des processus pendant le script de changement. Elle les a corrigés avec des tests. Sa première correction du blocage était elle-même fausse : elle remettait le compteur à zéro au moment du blocage, et 10 essais sur 15 passaient. Elle l'a vu en rejouant l'attaque en direct, puis l'a couverte par un test avant de la corriger.

**Ce que j'ai dû corriger, et pourquoi :**
- Rien sur cette relecture.

## Vérification finale avant le rendu

**Ce que j'ai demandé à l'IA :** nettoyer le dépôt, ne garder que `main` avec un tag final, et vérifier avant que la sécurité et les attentes du sujet sont respectées.

**Ce qu'elle a bien fait :** elle a fait vérifier chaque étape par un agent indépendant, avec la liste des attentes du sujet, et a relu les alertes GitGuardian des pull requests. Elle a refait les preuves fautives et changé la clé de signature, car quatre vrais jetons (expirés) figuraient dans les preuves de l'étape 2.

**Ce que j'ai dû corriger, et pourquoi :**
- La preuve de l'étape 2 « routes du TP 1 sans jeton » montrait des `404` au lieu des `401` : la commande `curl` passait le chemin séparément de l'adresse. L'IA ne l'avait pas vu en générant la preuve ; la vérification finale l'a trouvé et la preuve a été refaite.
- Le journal de l'étape 6 montrait encore l'e-mail en clair, alors que la relecture de sécurité l'avait remplacé par son empreinte : preuve refaite.
- Trois renvois aux cas du bloc 2 étaient faux dans `DECISIONS.md` (étapes 5, 7 et 10) : corrigés.
- Les GitGuardian en échec n'avaient pas été relus avant la fusion, contrairement à la règle de `docs/ci.md` : analysés après coup, voir `DECISIONS.md` (étape 9).
