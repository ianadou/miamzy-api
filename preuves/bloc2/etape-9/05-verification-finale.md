# Étape 9 : vérification finale avant la promotion dans `main`

Les vraies valeurs de `.env` (et le fichier du mot de passe de la base) sont comparées à tout l'historique de toutes les branches sans être affichées. La clé de signature des jetons vient d'être changée : quatre jetons signés avec l'ancienne, expirés, apparaissaient dans les preuves de l'étape 2 (alerte GitGuardian, analyse dans `DECISIONS.md`).

## Chaque secret actuel dans tout l'historique

```console
$ for k in APP_KEY DB_PASSWORD JWT_SECRET MIAMZY_DEMO_PASSWORD; do v=$(sed -n "s/^$k=//p" .env | sed "s/^base64://"); echo "$k (${#v} caractères) : $(git log --all -p --no-color | grep -cF -- "$v") occurrence(s)"; done; echo "db_password : $(git log --all -p --no-color | grep -cF -- "$(cat docker/secrets/db_password)") occurrence(s)"
APP_KEY (44 caractères) : 0 occurrence(s)
DB_PASSWORD (48 caractères) : 0 occurrence(s)
JWT_SECRET (64 caractères) : 0 occurrence(s)
MIAMZY_DEMO_PASSWORD (24 caractères) : 0 occurrence(s)
db_password : 0 occurrence(s)
```

## Aucun fichier sensible suivi par git

```console
$ git ls-files | grep -cE '(^|/)\.env$|db_password|\.pem$|\.key$|id_rsa'
0
```

## Droits des fichiers de secrets

```console
$ stat -c "%a %n" .env docker/secrets docker/secrets/db_password
600 .env
700 docker/secrets
600 docker/secrets/db_password
```

## Un jeton publié dans l'historique, signé avec l'ancienne clé, est refusé

```console
$ OLD=$(git show 64493ce:preuves/bloc2/etape-2/01-connexion.md | grep -oE "eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+" | head -1); curl -s -w "\n%{http_code}\n" http://localhost:8080/v1/orders -H "Authorization: Bearer $OLD"
{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
401
```

## Plus aucun jeton signé avec une clé de l'API dans les fichiers actuels : il ne reste que ceux de l'étape 3, fabriqués par l'attaquant

```console
$ git grep -lE 'eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]{20,}' -- .
preuves/bloc2/etape-3/01-jetons-modifies.md
```

