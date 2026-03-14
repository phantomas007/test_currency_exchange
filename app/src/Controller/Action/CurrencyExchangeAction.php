<?php

declare(strict_types=1);

namespace App\Controller\Action;

use App\Request\ExchangeCurrencyRequest;
use App\Resource\ExchangeCurrencyResource;
use App\Service\CurrencyExchangeProcessor;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/currency/exchange', name: 'currency_exchange', methods: ['POST'])]
class CurrencyExchangeAction
{
    public function __construct(
        private readonly ExchangeCurrencyRequest  $exchangeRequest,
        private readonly CurrencyExchangeProcessor $processor,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $this->exchangeRequest->fromRequest($request)->validate();
        } catch (UnprocessableEntityHttpException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = $this->processor->run(
                from:   $this->exchangeRequest->from,
                to:     $this->exchangeRequest->to,
                amount: $this->exchangeRequest->amount,
                source: $this->exchangeRequest->source,
            );
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $resource = new ExchangeCurrencyResource(
            from:   $this->exchangeRequest->from,
            to:     $this->exchangeRequest->to,
            amount: $this->exchangeRequest->amount,
            result: $result,
            source: $this->exchangeRequest->source,
        );

        return new JsonResponse($resource->toArray());
    }
}
