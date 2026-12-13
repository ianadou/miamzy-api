# Étape 2 : un jeton expiré

> Signature des jetons masquée après coup (alerte GitGuardian) : ces jetons, expirés, avaient été signés avec la clé de l'époque, changée depuis. L'en-tête et le contenu restent lisibles.

Pour ne pas attendre 15 minutes, la durée de vie est réglable par `MIAMZY_JWT_TTL_SECONDS` (plafonnée à 900 dans le code). On la passe à 5 secondes dans `.env`, on se connecte, on remet 900, on attend 6 secondes et on réutilise le jeton.

## Durée de vie réglée à 5 secondes

```console
$ sed -i 's/^MIAMZY_JWT_TTL_SECONDS=.*/MIAMZY_JWT_TTL_SECONDS=5/' .env && grep MIAMZY_JWT_TTL_SECONDS .env
MIAMZY_JWT_TTL_SECONDS=5
```

## Connexion : jeton valable 5 secondes

```console
$ export TOKEN=$(curl -s -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client1@miamzy.example\",\"password\":\"$PW\"}" | tee /dev/stderr | jq -r .accessToken)
{"accessToken":"eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJtaWFtenktYXV0aCIsImF1ZCI6Im1pYW16eS1hcGkiLCJpYXQiOjE3OTcxOTkyNTMsInN1YiI6IjIwMSIsInJvbGUiOiJjbGllbnQiLCJleHAiOjE3OTcxOTkyNTh9.(signature-masquée)","tokenType":"Bearer","expiresIn":5}
```

## Aussitôt : 200

```console
$ curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
200
```

## Durée de vie remise à 900 secondes

```console
$ sed -i 's/^MIAMZY_JWT_TTL_SECONDS=.*/MIAMZY_JWT_TTL_SECONDS=900/' .env && grep MIAMZY_JWT_TTL_SECONDS .env
MIAMZY_JWT_TTL_SECONDS=900
```

## Six secondes plus tard : 401, jeton expiré

```console
$ sleep 6 && curl -si http://localhost:8080/v1/orders -H "Authorization: Bearer $TOKEN"
HTTP/1.1 401 Unauthorized
Cache-Control: no-cache, private
Content-Type: application/problem+json
Date: Sun, 13 Dec 2026 22:00:59 GMT
Server: FrankenPHP Caddy
Www-Authenticate: Bearer error="invalid_token"
X-Powered-By: PHP/8.5.13
X-Ratelimit-Limit: 120
X-Ratelimit-Remaining: 118
Content-Length: 233

{"type":"https:\/\/miamzy.example\/problems\/unauthenticated","title":"Authentification requise","status":401,"instance":"\/v1\/orders","detail":"Jeton d'acc\u00e8s invalide ou expir\u00e9 : reconnectez-vous avec POST \/v1\/tokens."}
```

