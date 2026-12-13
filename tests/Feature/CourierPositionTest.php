<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

final class CourierPositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_position_when_courier_sends_it(): void
    {
        $courier = $this->signInAsCourier();
        $this->freezeTime();

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertOk()->assertExactJson([
            'courierId' => $courier->id,
            'latitude' => 45.764,
            'longitude' => 4.8357,
            'updatedAt' => now()->toIso8601ZuluString(),
        ]);
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    public function test_returns_latest_position_when_client_reads_it(): void
    {
        $courier = $this->signInAsCourier();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.7578, 'longitude' => 4.832]);
        $this->signIn();

        $response = $this->getJson("/v1/couriers/{$courier->id}/position");

        $response->assertOk()
            ->assertJsonPath('latitude', 45.7578)
            ->assertJsonPath('longitude', 4.832);
        $this->assertMatchesContract($response->baseResponse, 'get', '/couriers/{courierId}/position');
    }

    public function test_reads_position_without_querying_couriers_when_position_is_recent(): void
    {
        $courier = $this->signInAsCourier();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        DB::enableQueryLog();

        $response = $this->getJson("/v1/couriers/{$courier->id}/position");

        $response->assertOk();
        $this->assertSame([], array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], '"couriers"')));
    }

    public function test_forgets_position_when_courier_stops_sending(): void
    {
        $courier = $this->signInAsCourier();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->travel(config()->integer('miamzy.courier_position_ttl_seconds') + 1)->seconds();

        $response = $this->getJson("/v1/couriers/{$courier->id}/position");

        $response->assertNotFound()->assertJsonPath('detail', "Ce livreur n'a pas envoyé de position récente.");
        $this->assertMatchesContract($response->baseResponse, 'get', '/couriers/{courierId}/position');
    }

    public function test_returns_not_found_problem_when_courier_does_not_exist(): void
    {
        $this->signInAsCourier();

        $response = $this->putJson('/v1/couriers/999/position', ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertNotFound()->assertJsonPath('type', 'https://miamzy.example/problems/not-found');
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    public function test_returns_not_found_problem_when_position_of_unknown_courier_is_read(): void
    {
        $this->signIn();
        $response = $this->getJson('/v1/couriers/999/position');

        $response->assertNotFound()->assertExactJson([
            'type' => 'https://miamzy.example/problems/not-found',
            'title' => 'Ressource introuvable',
            'status' => 404,
            'instance' => '/v1/couriers/999/position',
        ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/couriers/{courierId}/position');
    }

    public function test_returns_validation_problem_when_coordinates_are_out_of_range(): void
    {
        $courier = $this->signInAsCourier();

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 91, 'longitude' => -181]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'latitude', 'detail' => 'La latitude doit être comprise entre -90 et 90.'],
            ['field' => 'longitude', 'detail' => 'La longitude doit être comprise entre -180 et 180.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('incompleteCoordinates')]
    public function test_returns_validation_problem_when_coordinate_is_missing_or_not_a_number(array $body, string $detail): void
    {
        $courier = $this->signInAsCourier();

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", $body);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'latitude', 'detail' => $detail],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function incompleteCoordinates(): array
    {
        return [
            'absente' => [['longitude' => 4.8357], 'La latitude est obligatoire.'],
            'texte' => [['latitude' => 'nord', 'longitude' => 4.8357], 'La latitude doit être un nombre.'],
        ];
    }

    public function test_returns_too_many_requests_problem_when_courier_exceeds_position_limit(): void
    {
        config(['miamzy.rate_limit.positions' => 2]);
        $courier = $this->signInAsCourier();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertTooManyRequests()
            ->assertJsonPath('type', 'https://miamzy.example/problems/too-many-requests')
            ->assertHeader('Retry-After');
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    public function test_accepts_other_courier_from_same_address_when_first_courier_is_limited(): void
    {
        config(['miamzy.rate_limit.positions' => 1]);
        [$limitedCourier, $otherCourier] = Courier::factory()->count(2)->create();
        $this->signInAsCourier($limitedCourier);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->putJson("/v1/couriers/{$limitedCourier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->putJson("/v1/couriers/{$limitedCourier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->signInAsCourier($otherCourier);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->putJson("/v1/couriers/{$otherCourier->id}/position", ['latitude' => 45.7578, 'longitude' => 4.832]);

        $response->assertOk();
    }

    public function test_ignores_address_write_limit_when_couriers_send_positions(): void
    {
        config(['miamzy.rate_limit.writes' => 1]);
        [$firstCourier, $secondCourier] = Courier::factory()->count(2)->create();
        $this->signInAsCourier($firstCourier);
        $this->putJson("/v1/couriers/{$firstCourier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->signInAsCourier($secondCourier);

        $response = $this->putJson("/v1/couriers/{$secondCourier->id}/position", ['latitude' => 45.7578, 'longitude' => 4.832]);

        $response->assertOk();
    }

    public function test_refuses_position_without_querying_database_when_limit_is_exceeded(): void
    {
        config(['miamzy.rate_limit.positions' => 1]);
        $courier = $this->signInAsCourier();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        DB::enableQueryLog();

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertTooManyRequests();
        $this->assertSame([], DB::getQueryLog());
    }

    #[Group('attaque')]
    public function test_keeps_courier_quota_when_requests_without_token_flood_it(): void
    {
        config(['miamzy.rate_limit.positions' => 2]);
        $courier = Courier::factory()->create();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357])->assertUnauthorized();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357])->assertUnauthorized();
        $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);
        $this->signInAsCourier($courier);

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertOk();
    }
}
