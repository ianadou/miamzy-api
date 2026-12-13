# Étape 9 : une installation neuve

Clone neuf de la branche, lancé dans un projet Docker Compose séparé (`-p miamzy-installneuve`, ports 18090 et 18091) pour ne pas toucher à l'installation locale. Aucun `.env` au départ : le service `secrets` le crée et tire chaque secret au hasard.

## Les services : secrets puis setup se terminent, les autres tournent

```console
$ docker compose -p miamzy-installneuve ps -a --format "{{.Service}} {{.State}} {{.ExitCode}}"
app running 0
db running 0
docs running 0
redis running 0
scheduler running 0
secrets exited 0
setup exited 0
```

## Les secrets générés (longueurs seulement) et les droits des fichiers

```console
$ awk -F= "/^(APP_KEY|JWT_SECRET|MIAMZY_DEMO_PASSWORD|DB_PASSWORD)=/ {print \$1, length(\$2) \" caractères\"}" .env; stat -c "%A %n" .env docker/secrets docker/secrets/db_password
APP_KEY 50 caractères
MIAMZY_DEMO_PASSWORD 24 caractères
JWT_SECRET 64 caractères
DB_PASSWORD 48 caractères
-rw------- .env
drwx------ docker/secrets
-rw------- docker/secrets/db_password
```

## Connexion admin avec le mot de passe tiré au hasard

```console
$ curl -s -o /dev/null -w "%{http_code}\n" -X POST http://localhost:18090/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"admin@miamzy.example\",\"password\":\"$(sed -n "s/^MIAMZY_DEMO_PASSWORD=//p" .env)\"}"
200
```

