<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('attaque')]
final class SearchRestaurantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_matching_restaurants_whatever_the_case_when_query_is_part_of_name(): void
    {
        $napoli = Restaurant::factory()->create(['name' => 'Pizzeria Napoli']);
        $roma = Restaurant::factory()->create(['name' => 'La Pizza de Roma']);
        Restaurant::factory()->create(['name' => 'Sushi Kyo']);

        $response = $this->getJson('/v1/restaurants?q=piz');

        $response->assertOk()->assertExactJson(['data' => [
            ['id' => $roma->id, 'name' => 'La Pizza de Roma'],
            ['id' => $napoli->id, 'name' => 'Pizzeria Napoli'],
        ]]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/restaurants');
    }

    public function test_returns_no_restaurant_when_query_is_sql_injection(): void
    {
        Restaurant::factory()->count(3)->create();

        $response = $this->getJson('/v1/restaurants?q='.rawurlencode("' OR '1'='1"));

        $response->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_returns_no_restaurant_when_query_tries_to_close_like_pattern(): void
    {
        Restaurant::factory()->count(3)->create();

        $response = $this->getJson('/v1/restaurants?q='.rawurlencode("%' OR '1'='1"));

        $response->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_treats_like_wildcards_as_plain_characters(): void
    {
        $percent = Restaurant::factory()->create(['name' => 'Le 100% maison']);
        Restaurant::factory()->create(['name' => 'Bistrot du port']);

        $this->getJson('/v1/restaurants?q='.rawurlencode('%'))->assertExactJson(['data' => [['id' => $percent->id, 'name' => 'Le 100% maison']]]);
        $this->getJson('/v1/restaurants?q=_')->assertExactJson(['data' => []]);
    }

    public function test_binds_query_text_as_parameter(): void
    {
        DB::enableQueryLog();

        $this->getJson('/v1/restaurants?q='.rawurlencode("piz'--"))->assertOk();

        $search = collect(DB::getQueryLog())->first(fn (array $query) => str_contains($query['query'], '"restaurants"'));
        $this->assertIsArray($search);
        $this->assertStringNotContainsString('piz', $search['query']);
        $this->assertContains("%piz'--%", $search['bindings']);
    }

    public function test_serves_search_when_request_has_no_token(): void
    {
        Restaurant::factory()->create(['name' => 'Pizzeria Napoli']);

        $response = $this->getJson('/v1/restaurants?q=napoli');

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_returns_first_restaurants_by_name_when_query_is_missing(): void
    {
        Restaurant::factory()->count(25)->create();

        $response = $this->getJson('/v1/restaurants');

        $response->assertOk()->assertJsonCount(20, 'data');
        $this->assertMatchesContract($response->baseResponse, 'get', '/restaurants');
    }

    public function test_returns_validation_problem_when_query_is_too_long(): void
    {
        $response = $this->getJson('/v1/restaurants?q='.str_repeat('a', 101));

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'q', 'detail' => 'La recherche ne peut pas dépasser 100 caractères.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/restaurants');
    }
}
