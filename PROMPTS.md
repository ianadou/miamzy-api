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

**Ce qu'elle a bien fait :** _à compléter_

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

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Je lui ai rappelé de travailler en TDD : elle allait écrire le seeder sans test. Les tests ont été écrits d'abord, vus en échec, puis le code ; chaque test a ensuite été vérifié en sabotant le code qu'il protège.
- Avec le TDD, le périmètre s'est resserré : les relations Eloquent et les factories arriveront avec les tests des routes qui en ont besoin.
- Routes : toujours en TDD, chaque test vu en échec puis vérifié par sabotage. Le premier test de route a révélé une erreur de l'IA dans la branche qualité : elle avait retiré `withMiddleware()` de `bootstrap/app.php` en le croyant vide, ce qui supprimait tous les middlewares ; remis.
- Sécurité : le relecteur automatique a signalé l'absence d'authentification (lecture de n'importe quelle commande, commande ou paiement au nom d'un autre). C'est le périmètre du TP ; j'ai demandé que le risque soit écrit dans DECISIONS plutôt que passé sous silence.

## Étape 2: Des erreurs véridiques

**Ce que j'ai demandé à l'IA :** des erreurs qui disent la vérité (404, 400 et 422 au bon endroit, jamais de 500 pour une faute du client), toutes sous une seule forme, selon la meilleure pratique.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Type de branche : elle proposait `feat/`, je lui ai demandé pourquoi pas `fix/`. Elle a distingué les deux : la couche d'erreurs est nouvelle (`feat`), les 500 existants sont des défauts (`fix`). J'ai retenu une seule branche `feat/erreurs-rfc9457`, chaque commit gardant son vrai type.
- Code d'erreur : je lui ai demandé de justifier le `422` plutôt que le `404` pour un utilisateur, un restaurant ou un plat inexistant dans le corps. Après son explication (RFC 9110 : `404` parle de l'URL), j'ai validé le `422` et le retrait du `404` du contrat.
- Langue : j'ai choisi des messages d'erreur en français, écrits dans les FormRequest.
- Preuves : elle avait mal échappé une apostrophe dans le nom d'une requête Bruno, visible sur les captures ; corrigé et captures refaites.

## Étape 3: Une pagination plafonnée

**Ce que j'ai demandé à l'IA :** une liste qui ne lit que la page demandée, avec une taille de page plafonnée, et la preuve que c'est bien le cas.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Nom de branche : elle proposait `feat/pagination-plafonnee`, j'ai choisi `feat/pagination`, plus court.
- Curseur invalide : entre ignorer le curseur et renvoyer la première page, ou répondre `422`, j'ai choisi le `422`, pour que le client sache que son lien est cassé.

## Étape 4: Un paiement qu'on peut rejouer

**Ce que j'ai demandé à l'IA :** que le même paiement envoyé plusieurs fois avec la même clé ne débite qu'une fois et renvoie la même réponse, qu'un paiement sans clé soit refusé avec un message clair, et les preuves demandées par le TP.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Clé différente : le TP dit qu'une clé différente crée un nouveau paiement, ce qui contredit notre règle « une commande ne se paie qu'une fois ». J'ai gardé le `409` sur une commande déjà payée, et la démonstration de la nouvelle clé se fait sur une autre commande.

## Étape 5: Un profil sans fuite

**Ce que j'ai demandé à l'IA :** que le profil ne renvoie ni l'e-mail, ni le téléphone, ni le mot de passe, qu'aucune autre route ne renvoie un utilisateur complet, et qu'une colonne ajoutée plus tard ne puisse pas sortir par accident.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé la liste blanche (Query, Resource, contrat fermé) plutôt qu'un `$hidden` sur le modèle.

## Étape 6: Un compteur à l'entrée

**Ce que j'ai demandé à l'IA :** refuser un client trop rapide avec un `429` qui dit quand réessayer, sans bloquer les autres clients ni toucher la base, et un compteur qui reste juste avec 3 serveurs.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé le comptage par adresse IP dans Redis, 120 lectures et 20 écritures par minute.

## Étape 7: Une évolution sans casse

**Ce que j'ai demandé à l'IA :** ajouter les codes promo sans casser les applis déjà installées : une commande avec code a un prix qui en tient compte, une commande sans code fonctionne exactement comme avant, aucun champ renommé ni supprimé, contrat mis à jour.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé un code invalide refusé en `422` plutôt qu'ignoré, et les nouveaux champs toujours présents dans la réponse.
- Façon de travailler : je lui ai demandé de créer directement les requêtes Bruno de preuve une fois le code vérifié, sans attendre mon accord.

## Étape 8: Le filet de sécurité

**Ce que j'ai demandé à l'IA :** choisir les 6 tests à garder si on n'avait le temps que pour 6, dire ce que chacun vérifie au-delà du statut, prouver qu'un sabotage les fait échouer, et écrire un README qui explique comment lancer l'API et les tests.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé les 6 tests, le groupe `filet` et un README limité au lancement de l'API et des tests.

## Étape 9: Le téléphone du livreur

**Ce que j'ai demandé à l'IA :** proposer la ressource et la méthode pour la position du livreur, décider s'il faut garder toutes les positions et quelle limite appliquer par livreur, puis prouver par une démo à deux livreurs qu'un livreur trop rapide reçoit des `429` sans ralentir les autres.

**Ce qu'elle a bien fait :** _à compléter_

**Ce que j'ai dû corriger, et pourquoi :**
- Rien à corriger sur cette étape : j'ai validé le `PUT` sur la position courante, la dernière position seule gardée 2 minutes, et la limite de 30 positions par minute comptée par livreur.
