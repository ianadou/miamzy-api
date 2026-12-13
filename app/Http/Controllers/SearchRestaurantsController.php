<?php

namespace App\Http\Controllers;

use App\Http\Attributes\PublicEndpoint;
use App\Http\Requests\SearchRestaurantsRequest;
use App\Http\Resources\RestaurantResource;
use App\Queries\SearchRestaurants;
use Illuminate\Http\JsonResponse;

#[PublicEndpoint]
final class SearchRestaurantsController
{
    public function __invoke(SearchRestaurantsRequest $request, SearchRestaurants $searchRestaurants): JsonResponse
    {
        return new JsonResponse(['data' => RestaurantResource::collection($searchRestaurants->handle($request->term()))->resolve($request)]);
    }
}
