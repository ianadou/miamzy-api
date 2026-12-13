# Étape 6 : des essais envoyés en parallèle

Défaut trouvé par la relecture de sécurité : le blocage était vérifié avant bcrypt, mais l'échec n'était compté qu'après. 15 requêtes parties en même temps passaient donc toutes le contrôle, et 15 mots de passe étaient vérifiés au lieu de 5. Maintenant, chaque essai est réservé (compteur Redis incrémenté de façon atomique) avant bcrypt ; au-delà de 5, `429` sans vérifier le mot de passe. Les journaux ne contiennent plus l'e-mail, seulement son empreinte (`account`) : la preuve `02-journal.md`, antérieure, montre encore l'ancien format.

Une première version de la correction remettait le compteur à zéro au moment du blocage : les requêtes déjà passées repartaient de 1 et 10 essais sur 15 étaient vérifiés. Vu sur ce test en direct, couvert par un test automatique, corrigé (le compteur expire seul, une connexion réussie le remet à zéro).

## 15 essais simultanés sur un même compte : 5 vérifiés, 10 refusés sans bcrypt

```console
$ for i in $(seq 15); do curl -s -o /dev/null -w "%{http_code}\n" -X POST http://localhost:8080/v1/tokens -H "Content-Type: application/json" -d "{\"email\":\"rafale2@miamzy.example\",\"password\":\"essai-$i\"}" & done | sort | uniq -c
      5 401
     10 429
```

## Le journal : 5 échecs vérifiés, 10 refus, et jamais l'e-mail en clair

```console
$ docker compose logs app --no-log-prefix --since 1m | grep -c "Échec de connexion"; docker compose logs app --no-log-prefix --since 1m | grep -c "compte bloqué"; docker compose logs app --no-log-prefix --since 1m | grep -c "rafale2@"; docker compose logs app --no-log-prefix --since 1m | grep "Échec de connexion" | tail -1
5
10
0
[2026-12-13 22:50:00] local.WARNING: Échec de connexion. {"account":"89f9420ee7968d64db6d9965c421c518275914af7e3843a07761158eeb821f5a","ip":"192.168.0.1","failures":4} 
```

