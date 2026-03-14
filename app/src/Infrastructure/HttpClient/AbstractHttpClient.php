<?php

declare(strict_types=1);

namespace App\Infrastructure\HttpClient;

use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract class AbstractHttpClient
{
    public function __construct(
        protected readonly HttpClientInterface $httpClient,
    ) {}

    protected function fetchXml(string $url): string
    {
        $response = $this->httpClient->request('GET', $url);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(sprintf(
                'Failed to fetch data from %s. HTTP status: %d',
                $url,
                $response->getStatusCode(),
            ));
        }

        return $response->getContent();
    }
}
