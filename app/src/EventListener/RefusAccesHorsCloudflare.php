<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Refuse les requêtes qui n'arrivent pas par Cloudflare. Un scraper qui
 * connaît l'IP du serveur N0C contournerait sinon toutes les règles
 * Cloudflare. Une règle de transformation Cloudflare ajoute l'en-tête
 * X-Alinea-Origine avec un secret à chaque requête vers alinea.remikel.fr ;
 * sans lui, réponse 403 immédiate, avant le routage et la base.
 *
 * Le contrôle se fait ici et non dans le .htaccess : le secret ne doit pas
 * finir dans le dépôt, et une liste d'IP Cloudflare dans le .htaccess
 * dépendrait de la façon dont LiteSpeed réécrit l'adresse du client.
 *
 * Désactivé tant que ORIGINE_CLOUDFLARE_SECRET est vide (dev, tests).
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 512)]
final class RefusAccesHorsCloudflare
{
    public const EN_TETE = 'X-Alinea-Origine';

    public function __construct(
        #[Autowire(env: 'ORIGINE_CLOUDFLARE_SECRET')] private readonly string $secret,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($this->secret === '' || !$event->isMainRequest()) {
            return;
        }

        $recu = (string) $event->getRequest()->headers->get(self::EN_TETE, '');

        if (!hash_equals($this->secret, $recu)) {
            $event->setResponse(new Response('Accès direct refusé.', Response::HTTP_FORBIDDEN, ['Content-Type' => 'text/plain; charset=UTF-8']));
        }
    }
}
