<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Currency;
use App\Repository\CurrencyRepository;

/**
 * Handles cross-currency exchange calculations.
 *
 * ECB convention (base = EUR):
 *   rate = how many units of FOREIGN per 1 EUR (e.g. USD/EUR = 1.08 means 1 EUR = 1.08 USD)
 *   foreign → base: baseAmount = amount * nominal / rate
 *   base → foreign: amount    = baseAmount * rate / nominal
 *
 * CBR convention (base = RUB):
 *   rate = how many RUB per nominal units of FOREIGN (e.g. 89.5 RUB per 1 USD)
 *   foreign → base: baseAmount = amount * rate / nominal
 *   base → foreign: amount    = baseAmount * nominal / rate
 *
 * Cross-currency (non-base to non-base) goes through the base:
 *   from_foreign → base → to_foreign
 */
class CurrencyExchangeProcessor
{
    private const SOURCE_CBR = 'CBR';

    public function __construct(
        private readonly CurrencyRepository $repository,
    ) {}

    public function run(string $from, string $to, float $amount, string $source): float
    {
        if ($from === $to) {
            return $amount;
        }

        $fromCurrency = $this->findOrFail($from, $source);
        $toCurrency   = $this->findOrFail($to, $source);

        $baseAmount = $this->convertToBaseCurrency(
            $amount,
            (float) $fromCurrency->getRate(),
            $fromCurrency->getNominal(),
            $source,
        );

        return $this->convertFromBaseCurrency(
            $baseAmount,
            (float) $toCurrency->getRate(),
            $toCurrency->getNominal(),
            $source,
        );
    }

    /**
     * Convert an amount in foreign currency to the base currency.
     *
     * ECB: base = amount * nominal / rate
     * CBR: base = amount * rate / nominal
     */
    public function convertToBaseCurrency(float $amount, float $rate, int $nominal, string $source): float
    {
        if ($rate === 0.0) {
            throw new \InvalidArgumentException('Currency rate cannot be zero.');
        }

        return $source === self::SOURCE_CBR
            ? $amount * $rate / $nominal
            : $amount * $nominal / $rate;
    }

    /**
     * Convert an amount in base currency to a foreign currency.
     *
     * ECB: foreign = baseAmount * rate / nominal
     * CBR: foreign = baseAmount * nominal / rate
     */
    public function convertFromBaseCurrency(float $baseAmount, float $rate, int $nominal, string $source): float
    {
        if ($nominal === 0) {
            throw new \InvalidArgumentException('Currency nominal cannot be zero.');
        }
        if ($rate === 0.0) {
            throw new \InvalidArgumentException('Currency rate cannot be zero.');
        }

        return $source === self::SOURCE_CBR
            ? $baseAmount * $nominal / $rate
            : $baseAmount * $rate / $nominal;
    }

    /**
     * Convert between two non-base currencies via the base currency.
     * Alias kept for clarity: this is what run() does internally.
     */
    public function convertRelativeCurrency(
        float  $amount,
        float  $fromRate,
        int    $fromNominal,
        float  $toRate,
        int    $toNominal,
        string $source,
    ): float {
        $base = $this->convertToBaseCurrency($amount, $fromRate, $fromNominal, $source);
        return $this->convertFromBaseCurrency($base, $toRate, $toNominal, $source);
    }

    private function findOrFail(string $currency, string $source): Currency
    {
        $entity = $this->repository->findByCodeAndType($currency, $source);

        if ($entity === null) {
            throw new \InvalidArgumentException(sprintf(
                'Currency "%s" not found for source "%s". Please run import first.',
                $currency,
                $source,
            ));
        }

        return $entity;
    }
}
