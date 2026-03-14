<?php

declare(strict_types=1);

namespace App\Request;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ExchangeCurrencyRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'Currency code must be 3 uppercase letters (e.g. USD, EUR).')]
    public string $from = '';

    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^[A-Z]{3}$/', message: 'Currency code must be 3 uppercase letters (e.g. USD, EUR).')]
    public string $to = '';

    #[Assert\NotBlank]
    #[Assert\Type('numeric')]
    #[Assert\GreaterThan(0, message: 'Amount must be greater than zero.')]
    public float|int $amount = 0;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['ECB', 'CBR'], message: 'Source must be either ECB or CBR.')]
    public string $source = 'ECB';

    public function __construct(ValidatorInterface $validator)
    {
        parent::__construct($validator);
    }

    public function fromRequest(Request $request): static
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $this->from   = strtoupper((string) ($data['from']   ?? ''));
        $this->to     = strtoupper((string) ($data['to']     ?? ''));
        $this->amount = (float) ($data['amount'] ?? 0);
        $this->source = strtoupper((string) ($data['source'] ?? 'ECB'));

        return $this;
    }
}
