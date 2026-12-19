<?php

namespace App\Service;

use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Cache des pages publiques, en deux étages :
 *
 *   - le proxy HTTP de Symfony (framework.http_cache, actif en prod) garde
 *     les réponses marquées publiques() sur disque et les resert sans
 *     démarrer de contrôleur ni toucher la base : pages d'amendements,
 *     liste des amendements, accueil, pages fixes. Cloudflare peut les
 *     garder aussi (règle de cache sur /loi/*) ;
 *   - la page d'une loi porte des formulaires (jetons CSRF liés à la
 *     session), des messages flash et l'état du traitement IA : elle reste
 *     rendue à chaque requête, mais ses données lourdes passent par
 *     donnees() (pool « cache.pages »).
 *
 * Les deux étages se vident ensemble via vider() : à l'arrivée d'analyses
 * IA (API) et à la fin des commandes d'import/synchro et d'analyse. Le
 * déploiement (cache:clear) les vide aussi, le proxy vivant sous var/cache.
 */
final class CachePages
{
    /** Durée de vie côté serveur (proxy HTTP, Cloudflare, données). */
    public const DUREE = 21600;

    /** Durée de vie côté navigateur, courte : une analyse arrivée doit se voir vite. */
    private const DUREE_NAVIGATEUR = 300;

    public function __construct(
        #[Autowire(service: 'cache.pages')] private readonly AdapterInterface&CacheInterface $pool,
        #[Autowire('%kernel.share_dir%/http_cache')] private readonly string $dossierProxy,
    ) {
    }

    /**
     * Rend une réponse cachable par le proxy HTTP et par Cloudflare. À ne
     * poser que sur une page identique pour tous les visiteurs (ni jeton
     * CSRF, ni message flash, ni état propre à la session).
     */
    public function publique(Response $response): Response
    {
        $response->setPublic();
        $response->setMaxAge(self::DUREE_NAVIGATEUR);
        $response->setSharedMaxAge(self::DUREE);

        return $response;
    }

    /**
     * @template T
     *
     * @param callable(): T $calcul
     *
     * @return T
     */
    public function donnees(string $cle, callable $calcul): mixed
    {
        return $this->pool->get($cle, static fn (): mixed => $calcul());
    }

    public function vider(): void
    {
        $this->pool->clear();

        // Le proxy n'offre pas de purge globale : on retire son dossier. Le
        // renommage d'abord, atomique, pour qu'une requête en cours ne lise
        // jamais un dossier à moitié supprimé.
        if (is_dir($this->dossierProxy)) {
            $corbeille = $this->dossierProxy . '.purge-' . bin2hex(random_bytes(4));
            if (@rename($this->dossierProxy, $corbeille)) {
                (new Filesystem())->remove($corbeille);
            }
        }
    }
}
