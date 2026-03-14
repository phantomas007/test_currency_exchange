<?php

declare(strict_types=1);

namespace App\Command;

use App\Infrastructure\Provider\CbrProvider;
use App\Service\CurrencyImportService;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'currency:import:cbr',
    description: 'Import currency rates from Central Bank of Russia (CBR)',
)]
class ImportCbrCurrencyCommand extends AbstractImportCommand
{
    public function __construct(
        CurrencyImportService $importService,
        CbrProvider $provider,
    ) {
        parent::__construct($importService, $provider);
    }

    protected function getProviderName(): string
    {
        return 'CBR (Central Bank of Russia)';
    }
}
