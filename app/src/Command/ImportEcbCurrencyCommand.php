<?php

declare(strict_types=1);

namespace App\Command;

use App\Infrastructure\Provider\EcbProvider;
use App\Service\CurrencyImportService;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'currency:import:ecb',
    description: 'Import currency rates from European Central Bank (ECB)',
)]
class ImportEcbCurrencyCommand extends AbstractImportCommand
{
    public function __construct(
        CurrencyImportService $importService,
        EcbProvider $provider,
    ) {
        parent::__construct($importService, $provider);
    }

    protected function getProviderName(): string
    {
        return 'ECB (European Central Bank)';
    }
}
