# Étape 9 : le mot de passe de la base

Jusqu'ici, `compose.yaml` et `.env.example` donnaient à la base le mot de passe `miamzy`, visible dans l'historique (recherche n° 2 du fichier précédent). On ne réécrit pas l'historique : on change le mot de passe. Une installation neuve en reçoit un aléatoire (service `secrets`), et une installation existante le change sans perdre ses données avec `scripts/changer-mot-de-passe-base.sh`.

## Avant : l'installation locale utilise encore l'ancien mot de passe connu

```console
$ grep -c "^DB_PASSWORD=miamzy$" .env
1
```

## Changement du mot de passe, données conservées

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -Atc "select count(*) from orders"; scripts/changer-mot-de-passe-base.sh; docker compose exec -T db psql -U miamzy -d miamzy -Atc "select count(*) from orders"
5000
 Container miamzy-app-1 Restarting 
 Container miamzy-scheduler-1 Restarting 
 Container miamzy-app-1 Started 
 Container miamzy-scheduler-1 Started 
Mot de passe de la base remplacé (48 caractères), enregistré dans .env et docker/secrets/db_password.
5000
```

## Après : depuis le conteneur de l'API, comme l'API se connecte, l'ancien mot de passe est refusé et le nouveau accepté

```console
$ docker compose exec -T app php scripts/tester-mot-de-passe-base.php miamzy; docker compose exec -T app php scripts/tester-mot-de-passe-base.php "$(sed -n "s/^DB_PASSWORD=//p" .env)"
refusé : SQLSTATE[08006] [7] connection to server at "db" (192.168.0.5), port 5432 failed: FATAL:  password authentication failed for user "miamzy"
accepté
```

## L'API tourne avec le nouveau mot de passe

```console
$ curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8080/v1/restaurants?q=piz"
200
```

## Longueur des secrets générés (valeurs non affichées) et droits des fichiers

```console
$ awk -F= "/^(APP_KEY|JWT_SECRET|MIAMZY_DEMO_PASSWORD|DB_PASSWORD)=/ {print \$1, length(\$2) \" caractères\"}" .env; stat -c "%A %n" .env docker/secrets docker/secrets/db_password
APP_KEY 50 caractères
DB_PASSWORD 48 caractères
MIAMZY_DEMO_PASSWORD 24 caractères
JWT_SECRET 64 caractères
-rw------- .env
drwx------ docker/secrets
-rw------- docker/secrets/db_password
```

