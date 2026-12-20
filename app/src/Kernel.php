<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * En-tête qu'une règle de transformation Cloudflare ajoute, avec le
     * secret ORIGINE_CLOUDFLARE_SECRET, à chaque requête vers Alinea.
     */
    public const EN_TETE_ORIGINE = 'X-Alinea-Origine';

    /**
     * Refuse les requêtes qui n'arrivent pas par Cloudflare : un scraper qui
     * connaît l'IP du serveur N0C contournerait sinon toutes ses règles.
     *
     * Le contrôle se fait ici, avant parent::handle(), parce que le proxy
     * HTTP de Symfony (framework.http_cache) répond aux pages en cache sans
     * jamais lancer les écouteurs kernel.request. Il ne se fait pas dans le
     * .htaccess : le secret n'a pas sa place dans le dépôt, et une liste
     * d'IP Cloudflare dépendrait de la façon dont LiteSpeed réécrit
     * l'adresse du client. Désactivé tant que le secret est vide.
     */
    public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
    {
        $secret = (string) ($_SERVER['ORIGINE_CLOUDFLARE_SECRET'] ?? $_ENV['ORIGINE_CLOUDFLARE_SECRET'] ?? '');

        if ($type === self::MAIN_REQUEST && $secret !== ''
            && !hash_equals($secret, (string) $request->headers->get(self::EN_TETE_ORIGINE, ''))) {
            return new Response('Accès direct refusé.', Response::HTTP_FORBIDDEN, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return parent::handle($request, $type, $catch);
    }

    /**
     * @return list<string> An array of allowed values for APP_ENV
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
