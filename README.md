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

Pour essayer à la main : collection [Bruno](https://www.usebruno.com/) dans [`bruno/`](bruno/), environnement `local`.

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
