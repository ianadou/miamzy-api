# Étape 6 : six tentatives sur le même compte

Cinq mauvais mots de passe sur `client2@miamzy.example`, puis le bon : le compte est bloqué pour 15 minutes, `429` avec `Retry-After`, même avec le bon mot de passe (`$PW`). Le blocage est vérifié avant le mot de passe (`app/Actions/LogIn.php`, `ensureNotLocked`), le compteur est tenu par compte dans Redis (`app/Auth/LoginAttempts.php`).

## Tentatives 1 à 5 : mauvais mot de passe, 401

```console
$ for i in 1 2 3 4 5; do curl -s -o /dev/null -w "tentative $i : %{http_code}\n" -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client2@miamzy.example\",\"password\":\"essai-$i\"}"; done
tentative 1 : 401
tentative 2 : 401
tentative 3 : 401
tentative 4 : 401
tentative 5 : 401
```

## Tentative 6 : le bon mot de passe, 429 quand même

```console
$ curl -si -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client2@miamzy.example\",\"password\":\"$PW\"}" | grep -v "^Date\|^X-Powered\|^Server"
HTTP/1.1 429 Too Many Requests
Cache-Control: no-cache, private
Content-Type: application/problem+json
Retry-After: 900
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 14
Content-Length: 229

{"type":"https:\/\/miamzy.example\/problems\/too-many-requests","title":"Trop de requ\u00eates","status":429,"instance":"\/v1\/tokens","detail":"Trop d'\u00e9checs de connexion pour ce compte : r\u00e9essayez dans 900 secondes."}
```

## Les autres comptes restent ouverts

```console
$ curl -s -o /dev/null -w "client1 : %{http_code}\n" -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}"
client1 : 200
```

