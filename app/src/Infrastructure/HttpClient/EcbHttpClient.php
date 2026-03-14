<?php

declare(strict_types=1);

namespace App\Infrastructure\HttpClient;

class EcbHttpClient extends AbstractHttpClient
{
    private const URL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

    public function fetch(): string
    {
        return $this->fetchXml(self::URL);
    }
}
