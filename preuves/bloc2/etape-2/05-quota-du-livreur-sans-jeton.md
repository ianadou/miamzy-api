# Étape 2 : le quota du livreur n'est pas consommé sans jeton

Défaut trouvé par la relecture de sécurité : la limite par livreur (30 positions par minute) passait avant l'authentification et ne comptait que le livreur visé. 30 requêtes sans jeton bloquaient donc le vrai livreur. La limite compte maintenant chaque envoyeur : le sujet d'un jeton dont la signature est vérifiée (sans lire la base), sinon l'adresse IP.

## 31 envois sans jeton sur la position du livreur 1

```console
$ for i in $(seq 31); do curl -s -o /dev/null -w "%{http_code}\n" -X PUT http://localhost:8080/v1/couriers/1/position -H "Content-Type: application/json" -d "{\"latitude\":45.76,\"longitude\":4.83}"; done | sort | uniq -c
     30 401
      1 429
```

## Juste après, le livreur 1 avec son jeton : 200

```console
$ curl -s -w "\n%{http_code}\n" -X PUT http://localhost:8080/v1/couriers/1/position -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d "{\"latitude\":45.764,\"longitude\":4.8357}"
{"courierId":1,"latitude":45.764,"longitude":4.8357,"updatedAt":"2026-12-13T22:07:00Z"}
200
```

