# Étape 3 : un jeton qu'on ne peut pas modifier

On part du vrai jeton du client 1 (`TOKEN`), puis on fabrique trois jetons à la main qui prétendent tous être `admin` avec `scripts/forger-jeton.py` et les décode avec `scripts/decode-jwt.sh` (même travail que sur jwt.io) : rôle changé en `admin` en gardant l'ancienne signature, jeton sans signature (`alg: none`), jeton signé avec une autre clé. Chacun est décodé avant d'être envoyé, pour montrer ce qu'il prétend.

La ligne qui vérifie le jeton au lieu de le lire : `app/Auth/JsonWebTokens.php`, `JWT::decode($token, new Key($this->secret(), self::ALGORITHM))`. La clé impose HS256 : un jeton qui annonce un autre algorithme, dont `none`, est refusé avant même le calcul de la signature.
## Le vrai jeton du client 1 : 200

```console
$ decode-jwt.sh "$TOKEN" && curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
En-tête : {"typ": "JWT", "alg": "HS256"}
Contenu : {"iss": "miamzy-auth", "aud": "miamzy-api", "iat": 1797199452, "sub": "201", "role": "client", "exp": 1797200352}
200
```

## 1. Rôle changé à la main (client devient admin), signature d'origine : 401

```console
$ echo "$ROLE" && decode-jwt.sh "$ROLE" && curl -si http://localhost:8080/v1/orders -H "Authorization: Bearer $ROLE"
eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTk0NTIsInN1YiI6IjIwMSIsInJvbGUiOiJhZG1pbiIsImV4cCI6MTc5NzIwMDM1Mn0.F30oO8Rk_Oaabs108bb-Uh7ukALnUt6bCro6RqY5-QM
En-tête : {"typ": "JWT", "alg": "HS256"}
Contenu : {"iss": "miamzy-auth", "aud": "miamzy-api", "iat": 1797199452, "sub": "201", "role": "admin", "exp": 1797200352}
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:04:13 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer error="invalid_token"
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 114
Content-Length: 233

{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
```

## 2. Jeton sans signature (alg: none) : 401

```console
$ echo "$NONE" && decode-jwt.sh "$NONE" && curl -si http://localhost:8080/v1/orders -H "Authorization: Bearer $NONE"
eyJhbGciOiJub25lIiwidHlwIjoiSldUIn0.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTk0NTIsInN1YiI6IjIwMSIsInJvbGUiOiJhZG1pbiIsImV4cCI6MTc5NzIwMDM1Mn0.
En-tête : {"alg": "none", "typ": "JWT"}
Contenu : {"iss": "miamzy-auth", "aud": "miamzy-api", "iat": 1797199452, "sub": "201", "role": "admin", "exp": 1797200352}
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:04:13 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer error="invalid_token"
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 113
Content-Length: 233

{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
```

## 3. Jeton signé avec une autre clé : 401

```console
$ echo "$AUTRE" && decode-jwt.sh "$AUTRE" && curl -si http://localhost:8080/v1/orders -H "Authorization: Bearer $AUTRE"
eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTk0NTIsInN1YiI6IjIwMSIsInJvbGUiOiJhZG1pbiIsImV4cCI6MTc5NzIwMDM1Mn0.6jidFc3fgXtO7WfGc8PcIFneMjzkcBXfaQLFA0LehKM
En-tête : {"typ": "JWT", "alg": "HS256"}
Contenu : {"iss": "miamzy-auth", "aud": "miamzy-api", "iat": 1797199452, "sub": "201", "role": "admin", "exp": 1797200352}
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:04:13 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer error="invalid_token"
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 112
Content-Length: 233

{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
```

