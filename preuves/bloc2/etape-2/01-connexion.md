# Étape 2 : la connexion

> Signature des jetons masquée après coup (alerte GitGuardian) : ces jetons, expirés, avaient été signés avec la clé de l'époque, changée depuis. L'en-tête et le contenu restent lisibles.

Le mot de passe de démo est lu dans `.env` (`PW=$(sed -n 's/^MIAMZY_DEMO_PASSWORD=//p' .env)`) : il n'apparaît pas dans les commandes. Le jeton reçu est décodé sans clé pour montrer son contenu : `sub`, `role`, `iss`, `aud`, `iat`, `exp`, aucune donnée personnelle, et `exp - iat = 900` secondes.

## Bons identifiants : 200 et un jeton

```console
$ curl -si -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}"
HTTP/1.1 200 OK
Cache-Control: no-cache, private
Content-Type: application/json
Date: Sun, 13 Dec 2026 22:00:04 GMT
Server: FrankenPHP Caddy
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 16
Content-Length: 272

{"accessToken":"eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTkyMDQsInN1YiI6IjIwMSIsInJvbGUiOiJjbGllbnQiLCJleHAiOjE3OTcyMDAxMDR9.(signature-masquée)","tokenType":"Bearer","expiresIn":900}
```

## Contenu du jeton (décodé, pas vérifié)

```console
$ decode-jwt.sh eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTkyMDQsInN1YiI6IjIwMSIsInJvbGUiOiJjbGllbnQiLCJleHAiOjE3OTcyMDAxMDR9.(signature-masquée)
En-tête : {"typ": "JWT", "alg": "HS256"}
Contenu : {"iss": "miamzy-auth", "aud": "miamzy-api", "iat": 1797199204, "sub": "201", "role": "client", "exp": 1797200104}
```

## Mauvais mot de passe : 401

```console
$ curl -si -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"mauvais-mot-de-passe\"}"
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:00:05 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 14
Content-Length: 183

{"type":"https:\/\/miamzy.example\/problems\/invalid-credentials","title":"Identifiants invalides","status":401,"instance":"\/v1\/tokens","detail":"E-mail ou mot de passe incorrect."}
```

## Compte inconnu : exactement la même réponse 401

```console
$ curl -si -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"inconnu@miamzy.example\",\"password\":\"mauvais-mot-de-passe\"}"
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:00:05 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 20
X-Ratelimit-Remaining: 13
Content-Length: 183

{"type":"https:\/\/miamzy.example\/problems\/invalid-credentials","title":"Identifiants invalides","status":401,"instance":"\/v1\/tokens","detail":"E-mail ou mot de passe incorrect."}
```

## Les deux corps comparés octet par octet

```console
$ diff <(curl -s -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"mauvais\"}") <(curl -s -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"inconnu@miamzy.example\",\"password\":\"mauvais\"}") && echo "corps identiques"
corps identiques
```

