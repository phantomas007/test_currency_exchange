<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Currency;
use App\Repository\CurrencyRepository;
use App\Service\CurrencyExchangeProcessor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CurrencyExchangeProcessorTest extends TestCase
{
    private CurrencyRepository&MockObject $repository;
    private CurrencyExchangeProcessor $processor;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(CurrencyRepository::class);
        $this->processor  = new CurrencyExchangeProcessor($this->repository);
    }

    // ─── convertToBaseCurrency (ECB) ──────────────────────────────────────────

    #[Test]
    public function convertToBaseCurrencyEcb(): void
    {
        // ECB: foreign → EUR = amount * nominal / rate
        // 108 USD, rate=1.08, nominal=1 → 108 * 1 / 1.08 = 100 EUR
        $result = $this->processor->convertToBaseCurrency(108.0, 1.08, 1, 'ECB');
        $this->assertEqualsWithDelta(100.0, $result, 0.0001);
    }

    #[Test]
    public function convertFromBaseCurrencyEcb(): void
    {
        // ECB: EUR → foreign = base * rate / nominal
        // 100 EUR, rate=1.08, nominal=1 → 100 * 1.08 / 1 = 108 USD
        $result = $this->processor->convertFromBaseCurrency(100.0, 1.08, 1, 'ECB');
        $this->assertEqualsWithDelta(108.0, $result, 0.0001);
    }

    // ─── convertToBaseCurrency (CBR) ──────────────────────────────────────────

    #[Test]
    public function convertToBaseCurrencyCbr(): void
    {
        // CBR: foreign → RUB = amount * rate / nominal
        // 1 USD, rate=89.5, nominal=1 → 1 * 89.5 / 1 = 89.5 RUB
        $result = $this->processor->convertToBaseCurrency(1.0, 89.5, 1, 'CBR');
        $this->assertEqualsWithDelta(89.5, $result, 0.0001);
    }

    #[Test]
    public function convertFromBaseCurrencyCbr(): void
    {
        // CBR: RUB → foreign = base * nominal / rate
        // 89.5 RUB, rate=89.5, nominal=1 → 89.5 * 1 / 89.5 = 1 USD
        $result = $this->processor->convertFromBaseCurrency(89.5, 89.5, 1, 'CBR');
        $this->assertEqualsWithDelta(1.0, $result, 0.0001);
    }

    #[Test]
    public function convertToBaseThrowsOnZeroRate(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->processor->convertToBaseCurrency(100.0, 0.0, 1, 'ECB');
    }

    #[Test]
    public function convertFromBaseThrowsOnZeroNominal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->processor->convertFromBaseCurrency(100.0, 1.08, 0, 'ECB');
    }

    // ─── run() via ECB (base = EUR) ───────────────────────────────────────────

    #[Test]
    public function runEurToUsdEcb(): void
    {
        // 100 EUR → USD: toBase(100, 1.0, 1, ECB) = 100 → fromBase(100, 1.08, 1, ECB) = 108
        $eur = $this->makeCurrency('EUR', 'ECB', 1.0, 1);
        $usd = $this->makeCurrency('USD', 'ECB', 1.08, 1);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['EUR', 'ECB', $eur], ['USD', 'ECB', $usd],
        ]);

        $result = $this->processor->run('EUR', 'USD', 100.0, 'ECB');
        $this->assertEqualsWithDelta(108.0, $result, 0.0001);
    }

    #[Test]
    public function runUsdToGbpCrossEcb(): void
    {
        // ECB: USD → GBP (both non-base, via EUR)
        // USD rate=1.08, GBP rate=0.85
        // 100 USD → EUR: 100 * 1 / 1.08 = 92.5926 → GBP: 92.5926 * 0.85 / 1 = 78.7037
        $usd = $this->makeCurrency('USD', 'ECB', 1.08, 1);
        $gbp = $this->makeCurrency('GBP', 'ECB', 0.85, 1);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['USD', 'ECB', $usd], ['GBP', 'ECB', $gbp],
        ]);

        $result   = $this->processor->run('USD', 'GBP', 100.0, 'ECB');
        $expected = (100.0 / 1.08) * 0.85;
        $this->assertEqualsWithDelta($expected, $result, 0.0001);
    }

    // ─── run() via CBR (base = RUB) ───────────────────────────────────────────

    #[Test]
    public function runUsdToRubCbr(): void
    {
        // CBR: USD → RUB
        // USD rate=89.5, nominal=1 → RUB rate=1, nominal=1
        // 100 USD → RUB: toBase = 100 * 89.5 / 1 = 8950 RUB
        // RUB → RUB: fromBase = 8950 * 1 / 1 = 8950
        $usd = $this->makeCurrency('USD', 'CBR', 89.5, 1);
        $rub = $this->makeCurrency('RUB', 'CBR', 1.0, 1);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['USD', 'CBR', $usd], ['RUB', 'CBR', $rub],
        ]);

        $result = $this->processor->run('USD', 'RUB', 100.0, 'CBR');
        $this->assertEqualsWithDelta(8950.0, $result, 0.0001);
    }

    #[Test]
    public function runUsdToEurCrossCbr(): void
    {
        // CBR: USD → EUR (both non-base, via RUB)
        // USD: rate=89.5, nominal=1  → 1 USD = 89.5 RUB
        // EUR: rate=97.2, nominal=1  → 1 EUR = 97.2 RUB
        // 100 USD → RUB: 100 * 89.5 / 1 = 8950 RUB
        // 8950 RUB → EUR: 8950 * 1 / 97.2 = 92.078... EUR
        $usd = $this->makeCurrency('USD', 'CBR', 89.5, 1);
        $eur = $this->makeCurrency('EUR', 'CBR', 97.2, 1);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['USD', 'CBR', $usd], ['EUR', 'CBR', $eur],
        ]);

        $result   = $this->processor->run('USD', 'EUR', 100.0, 'CBR');
        $expected = (100.0 * 89.5 / 1) / 97.2;
        $this->assertEqualsWithDelta($expected, $result, 0.0001);
    }

    #[Test]
    public function runWithNominalGreaterThanOne(): void
    {
        // CBR: JPY nominal=100, rate=55.0 (55 RUB per 100 JPY)
        //      CNY nominal=10,  rate=11.5 (11.5 RUB per 10 CNY)
        // 1000 JPY:
        //   toBase   = 1000 * 55.0 / 100 = 550 RUB
        //   fromBase = 550 * 10 / 11.5 = 478.26... CNY
        $jpy = $this->makeCurrency('JPY', 'CBR', 55.0, 100);
        $cny = $this->makeCurrency('CNY', 'CBR', 11.5, 10);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['JPY', 'CBR', $jpy], ['CNY', 'CBR', $cny],
        ]);

        $result   = $this->processor->run('JPY', 'CNY', 1000.0, 'CBR');
        $expected = (1000.0 * 55.0 / 100) * 10 / 11.5;
        $this->assertEqualsWithDelta($expected, $result, 0.0001);
    }

    // ─── Edge cases ────────────────────────────────────────────────────────────

    #[Test]
    public function runIdenticalCurrenciesReturnsOriginalAmount(): void
    {
        $result = $this->processor->run('USD', 'USD', 100.0, 'ECB');
        $this->assertEqualsWithDelta(100.0, $result, 0.0001);
    }

    #[Test]
    public function runWithZeroAmountReturnsZero(): void
    {
        $usd = $this->makeCurrency('USD', 'ECB', 1.08, 1);
        $gbp = $this->makeCurrency('GBP', 'ECB', 0.85, 1);

        $this->repository->method('findByCodeAndType')->willReturnMap([
            ['USD', 'ECB', $usd], ['GBP', 'ECB', $gbp],
        ]);

        $result = $this->processor->run('USD', 'GBP', 0.0, 'ECB');
        $this->assertEqualsWithDelta(0.0, $result, 0.0001);
    }

    #[Test]
    public function runThrowsWhenCurrencyNotFound(): void
    {
        $this->repository->method('findByCodeAndType')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/not found/');

        $this->processor->run('USD', 'GBP', 100.0, 'ECB');
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function makeCurrency(string $code, string $type, float $rate, int $nominal): Currency
    {
        $c = new Currency();
        $c->setCurrency($code);
        $c->setType($type);
        $c->setRate((string) $rate);
        $c->setNominal($nominal);
        $c->setName($code);
        $c->setReturnAt(new \DateTimeImmutable('today'));

        return $c;
    }
}
