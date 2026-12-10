# Intégration continue

Workflow : `.github/workflows/ci.yml` (GitHub Actions), lancé à chaque pull request et à chaque push sur `dev` et `main`. Un nouveau push sur la même branche annule l'exécution encore en cours.

## Jobs

- **Contrat OpenAPI** : `openapi.yaml` passe le `lint` de Redocly CLI.
- **Vérification** : `docker compose up --wait`, la même commande qu'en local, sur une machine propre, puis `composer check` dans le conteneur `app`. Le runner a l'UID 1001 : il le transmet à la construction de l'image par `HOST_UID` et `HOST_GID`. En cas d'échec, les logs des conteneurs sont affichés.

## Ce qui bloque une fusion

Sur `dev` et `main`, une pull request ne peut être fusionnée que si les deux jobs sont verts et si la branche est à jour avec sa cible. Aucun push direct sur ces deux branches, même pour l'administrateur. Aucune approbation n'est exigée : le projet est fait seul et GitHub interdit d'approuver sa propre pull request. Une faille connue dans une dépendance bloque donc aussi : `composer audit` fait partie de `composer check`.

## Ce qui ne bloque pas

- Les avertissements de Redocly (licence absente, serveur `localhost`) : seules les erreurs font échouer le job.
- GitGuardian : application externe, son résultat s'affiche dans la pull request sans être une vérification obligatoire. Il est relu avant chaque fusion.
