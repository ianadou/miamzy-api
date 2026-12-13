# API Miamzy

[![CI](https://github.com/ianadou/miamzy-api/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ianadou/miamzy-api/actions/workflows/ci.yml)

API de commande de repas (Laravel, PostgreSQL, Redis), décrite par le contrat [`openapi.yaml`](openapi.yaml).
Projet du TP Web Services, partie 2 : choix dans [`DECISIONS.md`](DECISIONS.md), usage de l'IA dans [`PROMPTS.md`](PROMPTS.md), preuves dans [`preuves/`](preuves/).

## Prérequis

Docker avec Docker Compose. Rien d'autre à installer : PHP, PostgreSQL et Redis tournent dans des conteneurs.

## Lancer l'API

```bash
docker compose up --wait
```

Au premier lancement, la commande crée `.env` depuis `.env.example`, migre la base et la remplit (volumes dans [`config/miamzy.php`](config/miamzy.php)).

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

Toutes les routes, sauf l'inscription et la connexion, demandent un jeton. Pour en obtenir un (valable 15 minutes) :

```bash
PW=$(sed -n 's/^MIAMZY_DEMO_PASSWORD=//p' .env)
TOKEN=$(curl -s -X POST http://localhost:8080/v1/tokens -H 'Content-Type: application/json' \
  -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}" | jq -r .accessToken)
curl -s http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
```

Pour essayer à la main : collection [Bruno](https://www.usebruno.com/) dans [`bruno/`](bruno/), environnement `local` : renseigner `demoPassword` (variable secrète), lancer une requête du dossier `connexion`, et le jeton reçu sert à toutes les autres.

Démo de l'étape 9, deux livreurs simulés : `scripts/demo-livreurs.sh` (sur une autre adresse : `MIAMZY_API_URL=http://hôte:port/v1 scripts/demo-livreurs.sh`).

## Lancer les tests

```bash
docker compose exec app composer test
```

Seulement les 6 tests du filet de sécurité (étape 8) :

```bash
docker compose exec app composer test -- --group=filet
```

`docker compose exec app composer check` lance les mêmes vérifications que la CI ([`docs/ci.md`](docs/ci.md)).
