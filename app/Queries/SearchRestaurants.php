<?php

namespace App\Queries;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class SearchRestaurants
{
    private const int LIMIT = 20;

    /**
     * @return Collection<int, Restaurant>
     */
    public function handle(?string $term): Collection
    {
        return Restaurant::query()
            ->when($term !== null, fn (Builder $query) => $query->whereLike('name', '%'.$this->escapeLikeWildcards((string) $term).'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get(['id', 'name']);
    }

    private function escapeLikeWildcards(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }
}
