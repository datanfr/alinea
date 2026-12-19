<?php

namespace App\EventListener;

use App\Service\CachePages;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Les commandes qui changent ce que montrent les pages (imports, synchro
 * canutes, analyses IA générées sur place) vident le cache des pages en
 * se terminant avec succès.
 */
#[AsEventListener(event: ConsoleEvents::TERMINATE)]
final class ViderCacheApresCommande
{
    private const COMMANDES = '/^app:(sync|import):|^app:ia:analyser$/';

    public function __construct(private readonly CachePages $cachePages)
    {
    }

    public function __invoke(ConsoleTerminateEvent $event): void
    {
        $nom = $event->getCommand()?->getName();

        if ($nom !== null && $event->getExitCode() === Command::SUCCESS && preg_match(self::COMMANDES, $nom) === 1) {
            $this->cachePages->vider();
        }
    }
}
