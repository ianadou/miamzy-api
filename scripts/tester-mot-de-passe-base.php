<?php

$password = $argv[1] ?? '';

try {
    new PDO('pgsql:host=db;dbname=miamzy', 'miamzy', $password);
    echo 'accepté', PHP_EOL;
} catch (PDOException $exception) {
    echo 'refusé : ', $exception->getMessage(), PHP_EOL;
}
