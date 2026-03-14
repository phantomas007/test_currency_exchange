<?php

declare(strict_types=1);

namespace App\Infrastructure\HttpClient;

class CbrHttpClient extends AbstractHttpClient
{
    private const URL = 'https://www.cbr.ru/scripts/XML_daily.asp';

    public function fetch(): string
    {
        return $this->fetchXml(self::URL);
    }
}
