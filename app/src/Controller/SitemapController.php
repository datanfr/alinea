<?php

namespace App\Controller;

use App\Repository\LoiRepository;
use App\Service\CachePages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SitemapController extends AbstractController
{
    /**
     * Sitemap XML : accueil, une entrée par loi et les pages fixes.
     *
     * Chaque loi porte un <lastmod> (dernière analyse IA, à défaut date du
     * texte) pour que les robots ne repassent que sur les pages qui ont
     * bougé. Ids et dates passent par le cache des pages, vidé à l'arrivée
     * d'analyses ; les URL absolues sont générées à chaque rendu pour suivre
     * l'hôte et le schéma réellement servis.
     */
    #[Route('/sitemap.xml', name: 'sitemap', methods: ['GET', 'HEAD'], format: 'xml')]
    public function index(LoiRepository $lois, CachePages $cachePages): Response
    {
        $donnees = $cachePages->donnees('sitemap', static fn (): array => [
            'ids' => $lois->findIdsPourSitemap(),
            'dates' => $lois->datesModificationPourSitemap(),
        ]);

        $response = $this->render('sitemap.xml.twig', $donnees);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $cachePages->publique($response);
    }
}
