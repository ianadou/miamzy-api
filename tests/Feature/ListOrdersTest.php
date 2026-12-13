<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

final class ListOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_newest_orders_first_when_orders_exist(): void
    {
        $owner = $this->signIn();
        Order::factory()->recycle($owner)->create();
        $middle = Order::factory()->recycle($owner)->create();
        $newest = Order::factory()->recycle($owner)->create();

        $response = $this->getJson('/v1/orders?perPage=2');

        $response->assertOk()
            ->assertJsonPath('data.*.id', [$newest->id, $middle->id])
            ->assertJsonPath('meta.perPage', 2);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_keeps_page_size_when_following_next_link(): void
    {
        $owner = $this->signIn();
        $orders = Order::factory()->recycle($owner)->count(5)->create();
        $nextLink = $this->getJson('/v1/orders?perPage=2')->json('links.next');
        $this->assertIsString($nextLink);

        $response = $this->getJson($nextLink);

        $response->assertOk()->assertJsonPath('data.*.id', [$orders[2]->id, $orders[1]->id]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_returns_no_next_link_when_last_page_is_reached(): void
    {
        $owner = $this->signIn();
        Order::factory()->recycle($owner)->create();

        $response = $this->getJson('/v1/orders?perPage=2');

        $response->assertOk()
            ->assertJsonPath('meta.nextCursor', null)
            ->assertJsonPath('links.next', null);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    #[Group('filet')]
    public function test_caps_page_size_when_per_page_exceeds_maximum(): void
    {
        $this->signIn();
        $response = $this->getJson('/v1/orders?perPage=500');

        $response->assertOk()->assertJsonPath('meta.perPage', 100);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_reads_only_requested_page_when_listing_orders(): void
    {
        $owner = $this->signIn();
        Order::factory()->recycle($owner)->count(5)->create();
        DB::enableQueryLog();

        $this->getJson('/v1/orders?perPage=2');

        $orderQueries = array_values(array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], '"orders"')));
        $this->assertCount(1, $orderQueries);
        $this->assertStringEndsWith('limit 3', $orderQueries[0]['query']);
    }

    #[DataProvider('invalidPageSizes')]
    public function test_returns_validation_problem_when_per_page_is_invalid(string $perPage, string $detail): void
    {
        $this->signIn();
        $response = $this->getJson("/v1/orders?perPage={$perPage}");

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'perPage', 'detail' => $detail],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidPageSizes(): array
    {
        return [
            'zéro' => ['0', 'Le nombre de commandes par page doit valoir au moins 1.'],
            'négatif' => ['-5', 'Le nombre de commandes par page doit valoir au moins 1.'],
            'texte' => ['abc', 'Le nombre de commandes par page doit être un entier.'],
            'décimal' => ['2.5', 'Le nombre de commandes par page doit être un entier.'],
            'vide' => ['', 'Le nombre de commandes par page doit être un entier.'],
        ];
    }

    #[DataProvider('invalidCursors')]
    public function test_returns_validation_problem_when_cursor_is_invalid(string $cursor): void
    {
        $this->signIn();
        $response = $this->getJson("/v1/orders?cursor={$cursor}");

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'cursor', 'detail' => 'Ce curseur est invalide.'],
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCursors(): array
    {
        return [
            'illisible' => ['nimportequoi'],
            'identifiant non entier' => [(new Cursor(['id' => 'abc']))->encode()],
            'sans identifiant' => [(new Cursor(['user_id' => 1]))->encode()],
        ];
    }
}
