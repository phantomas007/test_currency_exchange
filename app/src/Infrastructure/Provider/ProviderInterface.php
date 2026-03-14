<?php

declare(strict_types=1);

namespace App\Infrastructure\Provider;

use App\DTO\CreateCurrencyDto;

interface ProviderInterface
{
    /**
     * @return CreateCurrencyDto[]
     */
    public function prepareData(): array;
}
