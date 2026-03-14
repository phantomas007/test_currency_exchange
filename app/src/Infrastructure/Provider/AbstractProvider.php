<?php

declare(strict_types=1);

namespace App\Infrastructure\Provider;

use App\DTO\CreateCurrencyDto;

abstract class AbstractProvider implements ProviderInterface
{
    protected function parseDate(string $date, string $format = 'Y-m-d'): \DateTimeInterface
    {
        $dt = \DateTimeImmutable::createFromFormat($format, $date);

        if ($dt === false) {
            throw new \InvalidArgumentException(sprintf(
                'Cannot parse date "%s" with format "%s"',
                $date,
                $format,
            ));
        }

        return $dt->setTime(0, 0, 0);
    }

    protected function parseXml(string $xml): \SimpleXMLElement
    {
        libxml_use_internal_errors(true);
        $element = simplexml_load_string($xml);

        if ($element === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            throw new \RuntimeException('Failed to parse XML: ' . implode('; ', array_map(
                fn(\LibXMLError $e) => trim($e->message),
                $errors,
            )));
        }

        return $element;
    }

    /**
     * @return CreateCurrencyDto[]
     */
    abstract public function prepareData(): array;
}
