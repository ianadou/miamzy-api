<?php

namespace App\Http\Problems;

enum ProblemType: string
{
    case InvalidJson = 'invalid-json';
    case ValidationError = 'validation-error';
    case NotFound = 'not-found';
    case InternalError = 'internal-error';
    case MissingIdempotencyKey = 'missing-idempotency-key';
    case IdempotencyKeyReused = 'idempotency-key-reused';
    case RequestInProgress = 'request-in-progress';
    case Conflict = 'conflict';
    case TooManyRequests = 'too-many-requests';
    case Unauthenticated = 'unauthenticated';
    case InvalidCredentials = 'invalid-credentials';
    case Forbidden = 'forbidden';

    public function uri(): string
    {
        return config()->string('miamzy.problem_base_uri').$this->value;
    }

    public function status(): int
    {
        return match ($this) {
            self::InvalidJson, self::MissingIdempotencyKey => 400,
            self::Unauthenticated, self::InvalidCredentials => 401,
            self::Forbidden => 403,
            self::NotFound => 404,
            self::RequestInProgress, self::Conflict => 409,
            self::ValidationError, self::IdempotencyKeyReused => 422,
            self::TooManyRequests => 429,
            self::InternalError => 500,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::InvalidJson => 'JSON illisible',
            self::ValidationError => 'Requête invalide',
            self::NotFound => 'Ressource introuvable',
            self::InternalError => 'Erreur interne',
            self::MissingIdempotencyKey => "Clé d'idempotence manquante",
            self::IdempotencyKeyReused => "Clé d'idempotence déjà utilisée",
            self::RequestInProgress => 'Requête en cours de traitement',
            self::Conflict => 'Conflit',
            self::TooManyRequests => 'Trop de requêtes',
            self::Unauthenticated => 'Authentification requise',
            self::InvalidCredentials => 'Identifiants invalides',
            self::Forbidden => 'Accès refusé',
        };
    }
}
