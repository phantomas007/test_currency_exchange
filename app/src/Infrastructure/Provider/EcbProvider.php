<?php

declare(strict_types=1);

namespace App\Infrastructure\Provider;

use App\DTO\CreateCurrencyDto;
use App\Infrastructure\HttpClient\EcbHttpClient;

/**
 * Parses ECB eurofxref-daily.xml.
 * Base currency is EUR, all rates are expressed against EUR.
 * We also add EUR itself with rate=1 and nominal=1 for cross-currency calculations.
 */
class EcbProvider extends AbstractProvider
{
    public const TYPE = 'ECB';

    public function __construct(
        private readonly EcbHttpClient $httpClient,
    ) {}

    public function prepareData(): array
    {
        $xml = $this->httpClient->fetch();
        $root = $this->parseXml($xml);

        $root->registerXPathNamespace('gesmes', 'http://www.gesmes.org/xml/2002-08-01');
        $root->registerXPathNamespace('ecb', 'http://www.ecb.int/vocabulary/2002-08-01/eurofxref');

        $cubeNodes = $root->xpath('//ecb:Cube[@time]');
        if (empty($cubeNodes)) {
            throw new \RuntimeException('No date cube found in ECB XML');
        }

        /** @var \SimpleXMLElement $dateCube */
        $dateCube = $cubeNodes[0];
        $dateStr  = (string) $dateCube['time'];
        $returnAt = $this->parseDate($dateStr);

        $result = [];

        // Add EUR as base currency (rate = 1)
        $result[] = new CreateCurrencyDto(
            name:     'Euro',
            currency: 'EUR',
            type:     self::TYPE,
            nominal:  1,
            rate:     1.0,
            numCode:  '978',
            returnAt: $returnAt,
        );

        $rateCubes = $root->xpath('//ecb:Cube[@currency]');
        foreach ($rateCubes as $cube) {
            $result[] = new CreateCurrencyDto(
                name:     (string) $cube['currency'],
                currency: (string) $cube['currency'],
                type:     self::TYPE,
                nominal:  1,
                rate:     (float) $cube['rate'],
                numCode:  null,
                returnAt: $returnAt,
            );
        }

        return $result;
    }
}
