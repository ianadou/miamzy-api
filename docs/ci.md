# Intégration continue

Workflow : `.github/workflows/ci.yml` (GitHub Actions), lancé à chaque push, sur toutes les branches. Une branche de travail est donc vérifiée avant l'ouverture de sa pull request, et GitHub reprend ce résultat dans la pull request, puisqu'il est rattaché au commit. Un nouveau push sur la même branche annule l'exécution encore en cours.

## Jobs

- **Contrat OpenAPI** : `openapi.yaml` passe le `lint` de Redocly CLI.
- **Vérification** : `docker compose up --wait`, la même commande qu'en local, sur une machine propre, puis quatre étapes dans le conteneur `app` : style (Pint), analyse statique (Larastan niveau 9), audit des dépendances (`composer audit`), tests (PHPUnit sur Postgres). Les quatre s'exécutent même si l'une échoue, pour voir d'un coup tout ce qui ne va pas ; en local, `composer check` enchaîne les mêmes outils. Le runner a l'UID 1001 : il le transmet à la construction de l'image par `HOST_UID` et `HOST_GID`. En cas d'échec, les logs des conteneurs sont affichés.

## Ce qui bloque une fusion

Sur `dev` et `main`, une pull request ne peut être fusionnée que si les deux jobs sont verts. Sur `dev`, la branche doit aussi être à jour avec sa cible ; pas sur `main`, qui ne reçoit que `dev` et dont les commits de fusion n'existent pas dans `dev`. Aucun push direct sur ces deux branches, même pour l'administrateur. Aucune approbation n'est exigée : le projet est fait seul et GitHub interdit d'approuver sa propre pull request. Une faille connue dans une dépendance bloque donc aussi.

## Promotion vers `main`

À la fin de chaque étape du TP, une pull request `dev` vers `main` est fusionnée une fois la CI verte, puis un tag annoté est posé sur `main` :

- `v0.1.0` pour l'étape 0, puis une version mineure de plus pour chaque étape qui ajoute une fonctionnalité (commit `feat`) ;
- une version de correctif (`v0.2.1`) si l'étape ne contient que des corrections ;
- `v1.0.0` à la fin du projet.

Bloc 2 (sécuriser l'API) : ses étapes ont été fusionnées dans `dev` une à une, puis promues ensemble dans `main` avec un seul tag, `v2.0.0`. C'est une version majeure, car toutes les routes du TP 1 demandent désormais un jeton (contrat `2.x`). Le projet étant rendu, `dev` et les branches de travail ont ensuite été supprimées : il ne reste que `main` et les tags, et chaque branche se retrouve dans le commit de fusion de sa pull request.

## Ce qui ne bloque pas

- Les avertissements de Redocly : seules les erreurs font échouer le job.
- GitGuardian : application externe, son résultat s'affiche dans la pull request sans être une vérification obligatoire. Il est relu avant chaque fusion. Au bloc 2, quatre alertes ne l'ont été qu'à la vérification finale : leur analyse est dans `DECISIONS.md` (étape 9).
- Les 2 alertes de `composer audit` ignorées dans `composer.json` (`config.policy.advisories.ignore-id`) : faux positifs de Packagist, justifiés dans `DECISIONS.md` (étape 9).
