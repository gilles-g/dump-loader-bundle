<?php

declare(strict_types=1);

namespace DumpLoader\Demo;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:anonymize-customers')]
final class AnonymizeCustomersCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach (['customer' => 4_000, 'address' => 6_212, 'order' => 12_000] as $table => $rows) {
            usleep(600_000);
            $output->writeln(\sprintf('%s: %d rows anonymized', $table, $rows));
        }

        return Command::SUCCESS;
    }
}
