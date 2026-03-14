<?php

declare(strict_types=1);

namespace App\Resource;

class ExchangeCurrencyResource
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly float $amount,
        public readonly float $result,
        public readonly string $source,
    ) {}

    public function toArray(): array
    {
        return [
            'from'   => $this->from,
            'to'     => $this->to,
            'amount' => $this->amount,
            'result' => round($this->result, 4),
            'source' => $this->source,
        ];
    }
}
