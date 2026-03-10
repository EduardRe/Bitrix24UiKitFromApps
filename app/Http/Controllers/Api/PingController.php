<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PingRequest;

final class PingController
{
    public function __invoke(): array
    {
        return $this->makeItems($_GET);
    }

    public function store(): array
    {
        $payload = $_POST;

        if ($payload === []) {
            $raw = (string) file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return $this->makeItems($payload);
    }

    /**
     * @param array<string, mixed> $payload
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
