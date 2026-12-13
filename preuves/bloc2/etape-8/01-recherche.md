# Étape 8 : la recherche de restaurants

`GET /v1/restaurants?q=` est publique (pas de jeton). Base locale recréée par `php artisan migrate:fresh --seed` pour avoir les nouveaux noms de restaurants du seeder.

## La ligne de code qui construit la requête

```console
$ grep -n "whereLike\|escapeLikeWildcards\|str_replace" app/Queries/SearchRestaurants.php
19:            ->when($term !== null, fn (Builder $query) => $query->whereLike('name', '%'.$this->escapeLikeWildcards((string) $term).'%'))
26:    private function escapeLikeWildcards(string $term): string
28:        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
```

## 1. ?q=piz : les pizzerias

```console
$ curl -s "http://localhost:8080/v1/restaurants?q=piz" -w "\n%{http_code}\n"
{"data":[{"id":2,"name":"La Pizza de Marco"},{"id":1,"name":"Pizzeria Bella Napoli"},{"id":3,"name":"Pizzeria du Vieux Lyon"}]}
200
```

## 2. ?q=' OR '1'='1 : aucun résultat

```console
$ curl -s -G http://localhost:8080/v1/restaurants --data-urlencode "q=' OR '1'='1" -w "\n%{http_code}\n"
{"data":[]}
200
```

## 3. La variante du cas 7, %' OR '1'='1 : aucun résultat non plus

```console
$ curl -s -G http://localhost:8080/v1/restaurants --data-urlencode "q=%' OR '1'='1" -w "\n%{http_code}\n"
{"data":[]}
200
```

## La requête SQL réellement envoyée à PostgreSQL : le texte reçu n'y figure pas, il voyage à part (bindings)

```console
$ docker compose exec -T app php scripts/sql-recherche.php "' OR '1'='1"
{
    "query": "select \"id\", \"name\" from \"restaurants\" where \"name\"::text ilike ? order by \"name\" asc, \"id\" asc limit 20",
    "bindings": [
        "%' OR '1'='1%"
    ],
    "time": 15.38,
    "readWriteType": "write"
}
```

