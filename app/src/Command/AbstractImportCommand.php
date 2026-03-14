<?php

declare(strict_types=1);

namespace App\Command;

use App\Infrastructure\Provider\ProviderInterface;
use App\Service\CurrencyImportService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class AbstractImportCommand extends Command
{
    public function __construct(
        protected readonly CurrencyImportService $importService,
        protected readonly ProviderInterface $provider,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title(sprintf('Importing currencies from %s', $this->getProviderName()));

        try {
            $count = $this->importService->import($this->provider);
            $io->success(sprintf('Successfully imported %d currencies.', $count));
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error(sprintf('Import failed: %s', $e->getMessage()));
            return Command::FAILURE;
        }
    }

    abstract protected function getProviderName(): string;
}
