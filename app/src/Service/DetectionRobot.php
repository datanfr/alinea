<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Repérage grossier des robots par leur User-Agent. Sert à ne pas compter
 * leurs passages comme des consultations : ils parcourent tout le site et
 * fausseraient la priorisation IA (et chaque point est une écriture en
 * base). Un robot qui se fait passer pour un navigateur passe au travers :
 * c'est le rôle de Cloudflare de l'arrêter.
 */
final class DetectionRobot
{
    private const MOTIF = '/bot\b|bot\/|crawl|spider|slurp|scrap|python|curl|wget|java\/|go-http|okhttp|axios|node-fetch|headless|lighthouse|facebookexternalhit|ia_archiver|bytespider|gptbot|claudebot|perplexity|ccbot|semrush|ahrefs|mj12|petalbot|yandex|baidu|amazonbot|meta-externalagent/i';

    public static function estRobot(Request $request): bool
    {
        $agent = (string) $request->headers->get('User-Agent', '');

        return $agent === '' || preg_match(self::MOTIF, $agent) === 1;
    }
}
