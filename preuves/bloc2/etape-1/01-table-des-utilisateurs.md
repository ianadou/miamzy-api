# Étape 1 : la table des utilisateurs

Les 5 comptes de démo (2 clients, 2 livreurs, 1 administrateur) et la répartition des rôles. La colonne `password` ne contient que des empreintes bcrypt (`$2y$12$...`), chacune avec son propre sel : aucun mot de passe lisible, et deux comptes au même mot de passe n'ont pas la même empreinte.

## Comptes de démo

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -c "SELECT id, name, email, role, password FROM users WHERE email LIKE '%@miamzy.example' ORDER BY id;"
 id  |     name      |          email          |  role   |                           password                           
-----+---------------+-------------------------+---------+--------------------------------------------------------------
 201 | Alice Martin  | client1@miamzy.example  | client  | $2y$12$mqZwUfymP47shYHEXS5xFOTtopDjjx3fejxXACydV6yoDoR/F2bYG
 202 | Bastien Leroy | client2@miamzy.example  | client  | $2y$12$48s7YbMktooa9Z0ZT1vBsuU0ysuKaDnhEhZ.cDNK/z/csaMUZ/XRS
 203 | Chloé Garnier | livreur1@miamzy.example | courier | $2y$12$sJ4Tzf2naMy3E6ZeW3cpYO9eaBAk703BDuMejgSOQ8GbJa4ka.KSq
 204 | Driss Benali  | livreur2@miamzy.example | courier | $2y$12$BRUgEJfBEIPKuCqluXC0pOYTDcdL.jGo22DEZBAYO6yXq.oUH359e
 205 | Emma Admin    | admin@miamzy.example    | admin   | $2y$12$EudLiUHlcp9aPIrOuphIVe1kThdgb61ybWf/mwQk5CdMlhUF3mGSa
(5 rows)

```

## Répartition des rôles

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -c "SELECT role, count(*) FROM users GROUP BY role ORDER BY role;"
  role   | count 
---------+-------
 admin   |     1
 client  |   202
 courier |     2
(3 rows)

```

## Livreurs reliés à leur compte

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -c "SELECT c.id AS courier_id, c.name AS courier_name, u.email FROM couriers c JOIN users u ON u.id = c.user_id ORDER BY c.id;"
 courier_id | courier_name |          email          
------------+--------------+-------------------------
          1 | Chloé        | livreur1@miamzy.example
          2 | Driss        | livreur2@miamzy.example
(2 rows)

```

## Toutes les empreintes sont des bcrypt

```console
$ docker compose exec -T db psql -U miamzy -d miamzy -c "SELECT count(*) AS total, count(*) FILTER (WHERE password LIKE '\$2y\$12\$%') AS bcrypt FROM users;"
 total | bcrypt 
-------+--------
   205 |    205
(1 row)

```

