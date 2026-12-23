<?php

declare(strict_types=1);

namespace DumpLoader\Demo;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'doctrine:migrations:migrate')]
final class FakeMigrationsCommand extends Command
{
    private const array MIGRATIONS = [
        'Version20261202093412' => 'add a loyalty tier to customers',
        'Version20261209151007' => 'index orders by placed_at',
        'Version20261216110245' => 'split order_lines.price into net and tax',
    ];

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach (self::MIGRATIONS as $version => $summary) {
            usleep(700_000);
            $output->writeln(\sprintf('[notice] Migrating up to DoctrineMigrations\\%s (%s)', $version, $summary));
        }

        $output->writeln('[notice] finished in 2.1s, used 24M memory, 3 migrations executed, 11 sql queries');

        return Command::SUCCESS;
    }
}
