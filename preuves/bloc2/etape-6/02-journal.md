# Étape 6 : le journal des échecs

Chaque échec est journalisé (sortie d'erreur du conteneur, `LOG_CHANNEL=stderr`) avec l'empreinte du compte (SHA-256 de l'e-mail en minuscules), l'adresse IP et le nombre d'échecs, jamais le mot de passe tenté ni l'e-mail en clair. Preuve refaite après la relecture de sécurité, qui a remplacé l'e-mail par son empreinte. La dernière ligne est la tentative refusée pendant le blocage, avec le bon mot de passe.

## Cinq mauvais mots de passe, puis le bon, sur client2

```console
$ for i in 1 2 3 4 5; do curl -s -o /dev/null -w "%{http_code} " -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client2@miamzy.example\",\"password\":\"essai-$i\"}"; done; curl -s -o /dev/null -w "%{http_code}\n" -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"client2@miamzy.example\",\"password\":\"$PW\"}"
401 401 401 401 401 429
```

## Les lignes du journal pour l'empreinte de client2

```console
$ H=$(printf %s client2@miamzy.example | sha256sum | cut -d" " -f1); docker compose logs app --no-log-prefix --since 2m | grep "$H"
[2026-12-13 23:05:45] local.WARNING: Échec de connexion. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1","failures":1} 
[2026-12-13 23:05:45] local.WARNING: Échec de connexion. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1","failures":2} 
[2026-12-13 23:05:45] local.WARNING: Échec de connexion. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1","failures":3} 
[2026-12-13 23:05:46] local.WARNING: Échec de connexion. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1","failures":4} 
[2026-12-13 23:05:46] local.WARNING: Échec de connexion. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1","failures":5} 
[2026-12-13 23:05:46] local.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"account":"bafd30d0e8e87c9d253d332c4440a791ad57a7988a882771c4315b7652f2f3e8","ip":"192.168.0.1"} 
```

## Ni l'e-mail ni aucun mot de passe tenté (les cinq faux et le vrai) dans le journal

```console
$ docker compose logs app --no-log-prefix --since 2m | grep -c -e "client2@miamzy.example" -e "essai-[1-5]" -e "$PW"
0
```

