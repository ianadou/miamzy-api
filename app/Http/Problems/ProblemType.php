<?php

namespace App\Http\Problems;

enum ProblemType: string
{
    case InvalidJson = 'invalid-json';
    case ValidationError = 'validation-error';
    case NotFound = 'not-found';
    case InternalError = 'internal-error';

    public function uri(): string
    {
        return config()->string('miamzy.problem_base_uri').$this->value;
    }

    public function status(): int
    {
        return match ($this) {
            self::InvalidJson => 400,
            self::ValidationError => 422,
            self::NotFound => 404,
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
        };
    }
}
