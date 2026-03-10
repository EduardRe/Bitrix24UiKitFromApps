<?php

declare(strict_types=1);

namespace Bootstrap\Core\Routing;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(
        private readonly int $status,
        private readonly array $payload,
    ) {
        parent::__construct('HTTP exception', $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function payload(): array
    {
        return $this->payload;
    }
}
