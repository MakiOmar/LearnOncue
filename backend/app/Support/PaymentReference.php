<?php

namespace App\Support;

class PaymentReference
{
    public static function normalize(string $reference): string
    {
        $normalized = mb_strtolower(trim($reference));
        $normalized = str_replace([' ', '-', '_'], '', $normalized);

        return $normalized;
    }
}
