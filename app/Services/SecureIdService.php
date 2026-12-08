<?php

namespace App\Services;

use Vinkla\Hashids\Facades\Hashids;

class SecureIdService
{
    /**
     * Encode database ID into secure ID.
     */
    public function encode(int $id): string
    {
        return Hashids::encode($id);
    }

    /**
     * Decode secure ID into database ID.
     */
    public function decode(string $secureId): ?int
    {
        $decoded = Hashids::decode($secureId);

        if (empty($decoded)) {
            return null;
        }

        return (int) $decoded[0];
    }
}
