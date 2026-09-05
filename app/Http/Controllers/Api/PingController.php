<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PingRequest;
use Symfony\Component\HttpFoundation\Request;

final class PingController
{
    public function __invoke(Request $request): array
    {
        return $this->makeItems($request->query->all());
    }

    public function store(Request $request): array
    {
        return $this->makeItems($request->getPayload()->all());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, int|string>>
     */
    private function makeItems(array $payload): array
    {
        $validated = PingRequest::validate($payload);
        $limit = (int) $validated['limit'];
        $status = (string) $validated['status'];

        $items = [];
        for ($i = 1; $i <= $limit; $i++) {
            $items[] = [
                'id' => 100 + $i,
                'title' => "Demo item #{$i}",
                'status' => $status,
                'value' => random_int(1, 100),
                'random' => random_int(1000, 9999),
            ];
        }

        return $items;
    }
}
