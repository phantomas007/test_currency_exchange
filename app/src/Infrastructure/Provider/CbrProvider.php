<?php

declare(strict_types=1);

namespace App\Infrastructure\Provider;

use App\DTO\CreateCurrencyDto;
use App\Infrastructure\HttpClient\CbrHttpClient;

/**
 * Parses CBR XML_daily.asp.
 * Base currency is RUB, rates represent how many RUB per nominal units of foreign currency.
 * We also add RUB itself with rate=1 and nominal=1 for cross-currency calculations.
 */
class CbrProvider extends AbstractProvider
{
    public const TYPE = 'CBR';

    public function __construct(
        private readonly CbrHttpClient $httpClient,
    ) {}

    public function prepareData(): array
    {
        $xml  = $this->httpClient->fetch();
        $root = $this->parseXml($xml);

        $dateStr  = (string) $root['Date'];
        $returnAt = $this->parseDate($dateStr, 'd.m.Y');

        $result = [];

        // Add RUB as base currency (rate = 1)
        $result[] = new CreateCurrencyDto(
            name:     'Russian Ruble',
            currency: 'RUB',
            type:     self::TYPE,
            nominal:  1,
            rate:     1.0,
            numCode:  '643',
            returnAt: $returnAt,
        );

        foreach ($root->Valute as $valute) {
            $rateStr = str_replace(',', '.', (string) $valute->Value);

            $result[] = new CreateCurrencyDto(
                name:     (string) $valute->Name,
                currency: (string) $valute->CharCode,
                type:     self::TYPE,
                nominal:  (int) $valute->Nominal,
                rate:     (float) $rateStr,
                numCode:  (string) $valute->NumCode,
                returnAt: $returnAt,
            );
        }

        return $result;
    }
}
