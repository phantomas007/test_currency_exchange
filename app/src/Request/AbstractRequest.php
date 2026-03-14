<?php

declare(strict_types=1);

namespace App\Request;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class AbstractRequest
{
    public function __construct(
        protected readonly ValidatorInterface $validator,
    ) {}

    public function validate(): void
    {
        $violations = $this->validator->validate($this);

        if (count($violations) > 0) {
            throw new UnprocessableEntityHttpException($this->formatViolations($violations));
        }
    }

    abstract public function fromRequest(Request $request): static;

    private function formatViolations(ConstraintViolationListInterface $violations): string
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
        }

        return implode('; ', $errors);
    }
}
