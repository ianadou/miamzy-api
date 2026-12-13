# Étape 9 : aucun secret dans le dépôt ni dans son historique

Recherches sur tout l'historique git, toutes branches confondues (`git log --all -p`). Les vraies valeurs sont lues dans le `.env` local et comparées sans jamais être affichées : seul le nombre d'occurrences est montré.

## 1. Les vraies valeurs du .env local n'apparaissent dans aucun commit (DB_PASSWORD : après son changement, fichier suivant)

```console
$ for name in APP_KEY JWT_SECRET MIAMZY_DEMO_PASSWORD DB_PASSWORD; do value=$(sed -n "s/^$name=//p" .env); printf "%s : %s occurrence(s)\n" "$name" "$(git log --all -p | grep -cF -- "$value")"; done
APP_KEY : 0 occurrence(s)
JWT_SECRET : 0 occurrence(s)
MIAMZY_DEMO_PASSWORD : 0 occurrence(s)
DB_PASSWORD : 0 occurrence(s)
```

## 2. Toute ligne qui a donné une valeur à un secret, dans tout l'historique

Seul apparaît l'ancien mot de passe de développement de la base, `miamzy`, ajouté au TP 1 puis retiré par cette étape (`-`). Il n'est plus utilisé nulle part : voir le fichier suivant. `REDIS_PASSWORD=null` est la valeur « pas de mot de passe » de Laravel (Redis n'est pas exposé hors du réseau Docker).

```console
$ git log --all -p --format= | grep -E "^[+-](APP_KEY|JWT_SECRET|MIAMZY_DEMO_PASSWORD|DB_PASSWORD|REDIS_PASSWORD)=." | sort | uniq -c
      1 +DB_PASSWORD=miamzy
      1 -DB_PASSWORD=miamzy
      1 +REDIS_PASSWORD=null
      1 -REDIS_PASSWORD=null
```

## 3. Les mêmes noms dans le code et la configuration : jamais de valeur écrite en dur

```console
$ git grep -nE "env\('(APP_KEY|JWT_SECRET|MIAMZY_DEMO_PASSWORD|DB_PASSWORD)'" -- app config
config/app.php:100:    'key' => env('APP_KEY'),
config/database.php:54:            'password' => env('DB_PASSWORD', ''),
config/database.php:74:            'password' => env('DB_PASSWORD', ''),
config/database.php:94:            'password' => env('DB_PASSWORD', ''),
config/database.php:109:            'password' => env('DB_PASSWORD', ''),
config/miamzy.php:25:        'secret' => env('JWT_SECRET'),
config/miamzy.php:29:    'demo_password' => env('MIAMZY_DEMO_PASSWORD'),
```

## 4. Mots de passe ou clés écrits en dur dans le code PHP

```console
$ git grep -nIiE "(password|secret|api_?key|token)['\"]? *(=>|=) *['\"][^'\"]{6,}" -- app config routes database bootstrap || echo aucun
aucun
```

## 5. Le fichier des secrets est ignoré, un modèle vide est versionné

```console
$ git check-ignore -v .env docker/secrets/db_password; git ls-files | grep -E "(^|/)\.env|secrets/" ; grep -E "^(APP_KEY|JWT_SECRET|MIAMZY_DEMO_PASSWORD|DB_PASSWORD)=" .env.example
.gitignore:3:.env	.env
docker/secrets/.gitignore:1:*	docker/secrets/db_password
.env.example
docker/secrets/.gitignore
APP_KEY=
MIAMZY_DEMO_PASSWORD=
JWT_SECRET=
DB_PASSWORD=
```

