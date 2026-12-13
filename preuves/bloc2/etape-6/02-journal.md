# Étape 6 : le journal des échecs

Chaque échec est journalisé (sortie d'erreur du conteneur, `LOG_CHANNEL=stderr`) avec l'e-mail, l'adresse IP et le nombre d'échecs, jamais le mot de passe tenté. La dernière ligne est la tentative refusée pendant le blocage.

## Les lignes du journal pour client2

```console
$ docker compose logs app --no-log-prefix --since 15m | grep "client2@miamzy.example"
[2026-12-13 22:23:04] local.WARNING: Échec de connexion. {"email":"client2@miamzy.example","ip":"192.168.0.1","failures":1} 
[2026-12-13 22:23:04] local.WARNING: Échec de connexion. {"email":"client2@miamzy.example","ip":"192.168.0.1","failures":2} 
[2026-12-13 22:23:04] local.WARNING: Échec de connexion. {"email":"client2@miamzy.example","ip":"192.168.0.1","failures":3} 
[2026-12-13 22:23:05] local.WARNING: Échec de connexion. {"email":"client2@miamzy.example","ip":"192.168.0.1","failures":4} 
[2026-12-13 22:23:05] local.WARNING: Échec de connexion. {"email":"client2@miamzy.example","ip":"192.168.0.1","failures":5} 
[2026-12-13 22:23:05] local.WARNING: Connexion refusée : compte bloqué après trop d'échecs. {"email":"client2@miamzy.example","ip":"192.168.0.1"} 
```

## Aucun mot de passe tenté dans le journal (ni les cinq faux, ni le vrai)

```console
$ docker compose logs app --no-log-prefix --since 15m | grep -c -e "essai-[1-5]" -e "$PW"
0
```

