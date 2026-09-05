<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Bootstrap\Core\Validation\Validator;

final class PingRequest
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{limit:mixed,status:mixed}
     */
    public static function validate(array $input): array
    {
        /** @var array{limit:mixed,status:mixed} $validated */
        $validated = Validator::validate($input, [
            'limit' => 'required|integer|min:1|max:10',
            'status' => 'required|in:ready,processing,failed',
        ]);

        return $validated;
    }
}
