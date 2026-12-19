<?php

namespace App\Command;

use App\Service\CachePages;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:cache:vider', description: 'Vide le cache des pages (proxy HTTP et données des pages de lois)')]
class ViderCachePagesCommand extends Command
{
    public function __construct(private readonly CachePages $cachePages)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->cachePages->vider();
        $output->writeln('Cache des pages vidé.');

        return Command::SUCCESS;
    }
}
