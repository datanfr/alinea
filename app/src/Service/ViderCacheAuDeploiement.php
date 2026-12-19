<?php

namespace App\Service;

use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Le proxy HTTP et le pool des pages vivent sous var/share, que cache:clear
 * ne touche pas : sans ceci, un déploiement continuerait de servir, jusqu'à
 * expiration, des pages rendues avec les anciens gabarits. Le réchauffage
 * du cache (cache:clear, cache:warmup, ou reconstruction du conteneur) les
 * vide donc à chaque mise en ligne.
 */
final class ViderCacheAuDeploiement implements CacheWarmerInterface
{
    public function __construct(private readonly CachePages $cachePages)
    {
    }

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $this->cachePages->vider();

        return [];
    }
}
