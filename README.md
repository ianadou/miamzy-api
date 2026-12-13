# API Miamzy

[![CI](https://github.com/ianadou/miamzy-api/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ianadou/miamzy-api/actions/workflows/ci.yml)

API de commande de repas (Laravel, PostgreSQL, Redis), décrite par le contrat [`openapi.yaml`](openapi.yaml).
Projet du TP Web Services, partie 2, puis bloc 2 (sécuriser l'API) : choix dans [`DECISIONS.md`](DECISIONS.md), usage de l'IA dans [`PROMPTS.md`](PROMPTS.md), preuves dans [`preuves/`](preuves/) (bloc 2 : [`preuves/bloc2/`](preuves/bloc2/)), réponses aux cas d'attaque dans [`REPONSES-BLOC2.md`](REPONSES-BLOC2.md).

## Prérequis

Docker avec Docker Compose. Rien d'autre à installer : PHP, PostgreSQL et Redis tournent dans des conteneurs.

## Lancer l'API

```bash
docker compose up --wait
```

Au premier lancement, la commande crée `.env` depuis `.env.example` en tirant les secrets au hasard (voir plus bas), migre la base et la remplit (volumes dans [`config/miamzy.php`](config/miamzy.php)).

| Service | Adresse par défaut |
|---|---|
| API | http://localhost:8080/v1 |
| Documentation du contrat (Redoc) | http://localhost:8081 |

Les ports se changent avec `APP_PORT` et `DOCS_PORT`. Sous Linux, si votre utilisateur n'a pas l'UID 1000, lancez avec `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up --wait`.

### Secrets

Aucun secret n'est versionné : `.env` est ignoré par git, `.env.example` n'en contient que les noms. Au premier lancement, le service `secrets` crée `.env` et tire au hasard ce qui manque : mot de passe de la base (`DB_PASSWORD`), clé de signature des jetons (`JWT_SECRET`, 64 caractères), mot de passe des comptes de démo. La base reçoit son mot de passe par `docker/secrets/db_password` (droits `600`, ignoré par git).

Installation créée avant le bloc 2 (mot de passe `miamzy` dans `.env`) : `scripts/changer-mot-de-passe-base.sh` le remplace par un mot de passe aléatoire, sans perdre les données. Pour repartir de zéro à la place : `docker compose down -v`, vider `DB_PASSWORD=` dans `.env`, puis `docker compose up --wait`.

## Comptes de démo

Créés à chaque démarrage (jamais en production), avec le même mot de passe, tiré au hasard dans `.env` au premier lancement :

```bash
grep MIAMZY_DEMO_PASSWORD .env
```

| Rôle | E-mail |
|---|---|
| client | `client1@miamzy.example`, `client2@miamzy.example` |
| livreur | `livreur1@miamzy.example` (livreur 1), `livreur2@miamzy.example` (livreur 2) |
| admin | `admin@miamzy.example` |

Un nouveau compte client se crée avec `POST /v1/users` ; aucune route ne crée de livreur ni d'administrateur.

Toutes les routes, sauf l'inscription, la connexion et la recherche de restaurants, demandent un jeton. Pour en obtenir un (valable 15 minutes) :

```bash
PW=$(sed -n 's/^MIAMZY_DEMO_PASSWORD=//p' .env)
TOKEN=$(curl -s -X POST http://localhost:8080/v1/tokens -H 'Content-Type: application/json' \
  -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}" | jq -r .accessToken)
curl -s http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
```

Qui peut appeler quoi : tableau « Rôles et droits » en tête du bloc 2 de [`DECISIONS.md`](DECISIONS.md). En bref :

| Rôle | Peut |
|---|---|
| client | créer, voir, lister et payer ses commandes ; voir et modifier son profil |
| livreur | voir les commandes payées et les marquer livrées (`PATCH /v1/orders/{id}`) ; envoyer sa propre position |
| admin | lister toutes les commandes (`GET /v1/admin/orders`) ; créer et révoquer les jetons partenaires |
| jeton partenaire | lire les commandes d'un seul restaurant (`GET /v1/restaurants/{id}/orders`) |

Un jeton partenaire se crée avec le jeton admin (il n'est affiché qu'une fois) :

```bash
ADMIN=$(curl -s -X POST http://localhost:8080/v1/tokens -H 'Content-Type: application/json' \
  -d "{\"email\":\"admin@miamzy.example\",\"password\":\"$PW\"}" | jq -r .accessToken)
curl -s -X POST http://localhost:8080/v1/admin/partner-tokens -H "Authorization: Bearer $ADMIN" \
  -H 'Content-Type: application/json' -d '{"name":"Caisse","restaurantId":1}'
```

Pour essayer à la main : collection [Bruno](https://www.usebruno.com/) dans [`bruno/`](bruno/), environnement `local` : renseigner `demoPassword` (variable secrète), lancer une requête du dossier `connexion`, et le jeton reçu sert à toutes les autres.

Démo de l'étape 9, deux livreurs simulés : `scripts/demo-livreurs.sh` (sur une autre adresse : `MIAMZY_API_URL=http://hôte:port/v1 scripts/demo-livreurs.sh`).

## Lancer les tests

```bash
docker compose exec app composer test
```

Seulement les tests d'attaque du bloc 2 (88 tests, une commande) :

```bash
docker compose exec app composer test:attaques
```

| Attaque rejouée | Classe de test | Réponse attendue |
|---|---|---|
| Route du TP 1 sans jeton, jeton expiré, jeton qui n'est pas un JWT | `AuthenticationTest` | `401` |
| Rôle changé à la main, jeton sans signature (`alg: none`), autre clé, autre algorithme, sans `exp` | `TamperedTokenTest` | `401` |
| Lire, payer la commande d'un autre ; lire le profil d'un autre ; rejouer sa clé d'idempotence ; `userId` d'un autre dans le corps | `OwnershipTest` | `404`, rien de payé |
| Client sur la route admin, client qui marque livrée, livreur sur la position d'un autre, route sans rôle déclaré | `RoleAccessTest` | `403` |
| Six mots de passe sur un même compte, bon mot de passe pendant le blocage, e-mail inconnu | `BruteForceTest` | `429` avec `Retry-After` |
| `role: admin` dans le profil, quantité négative, prix envoyé, statut inconnu | `MassAssignmentTest` | ignoré ou `422` |
| `' OR '1'='1` et `%' OR '1'='1` dans la recherche, jokers `%` et `_` | `SearchRestaurantsTest` | `0` résultat, texte en paramètre lié |
| Jeton partenaire qui crée, paie, lit un autre restaurant, jeton révoqué ou inventé | `PartnerTokenTest` | `403`, `401` |
| Secret dans `.env.example` ou `compose.yaml`, clé de signature trop courte | `SecretsTest`, `AuthenticationTest` | échec du test, refus de signer |

Seulement les 6 tests du filet de sécurité (étape 8 du TP 1) :

```bash
docker compose exec app composer test -- --group=filet
```

`docker compose exec app composer check` lance les mêmes vérifications que la CI ([`docs/ci.md`](docs/ci.md)).
