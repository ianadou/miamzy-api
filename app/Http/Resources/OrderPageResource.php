<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderPageResource extends JsonResource
{
    /**
     * @param  CursorPaginator<int, Order>  $page
     */
    public function __construct(private readonly CursorPaginator $page)
    {
        parent::__construct($page);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => OrderResource::collection($this->page->items()),
            'meta' => [
                'perPage' => $this->page->perPage(),
                'nextCursor' => $this->page->nextCursor()?->encode(),
            ],
            'links' => [
                'next' => $this->page->nextPageUrl(),
            ],
        ];
    }
}
