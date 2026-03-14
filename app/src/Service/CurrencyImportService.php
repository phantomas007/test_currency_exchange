<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateCurrencyDto;
use App\Entity\Currency;
use App\Infrastructure\Provider\ProviderInterface;
use App\Repository\CurrencyRepository;

class CurrencyImportService
{
    public function __construct(
        private readonly CurrencyRepository $repository,
    ) {}

    public function import(ProviderInterface $provider): int
    {
        $items   = $provider->prepareData();
        $counter = 0;

        foreach ($items as $dto) {
            $currency = $this->buildEntity($dto);
            $this->repository->upsert($currency);
            ++$counter;
        }

        return $counter;
    }

    private function buildEntity(CreateCurrencyDto $dto): Currency
    {
        $currency = new Currency();
        $currency->setName($dto->name);
        $currency->setCurrency($dto->currency);
        $currency->setType($dto->type);
        $currency->setNominal($dto->nominal);
        $currency->setRate((string) $dto->rate);
        $currency->setNumCode($dto->numCode);
        $currency->setReturnAt($dto->returnAt);

        return $currency;
    }
}
