<?php

declare(strict_types=1);

namespace App\DTO;

class CreateCurrencyDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $currency,
        public readonly string $type,
        public readonly int $nominal,
        public readonly float $rate,
        public readonly ?string $numCode,
        public readonly \DateTimeImmutable $returnAt,
    ) {}
}
