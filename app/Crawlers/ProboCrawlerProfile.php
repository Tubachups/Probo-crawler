<?php

namespace App\Crawlers;

use Spatie\Crawler\CrawlProfiles\CrawlProfile;
use Psr\Http\Message\UriInterface;

class ProboCrawlerProfile extends CrawlProfile
{
    protected array $allowedPrefixes = [
        '/buitenreclame', '/vlaggen', '/binnenreclame', '/beurs-evenement',
        '/interieur-inrichting', '/stickers-drukwerk', '/materialen', '/accessoires',
    ];

    protected array $blockedExactPaths = [
        '/materialen/papier/hv-gesatineerd-mc',
        '/materialen/papier/hv-halfmat-mc',
    ];

    public function shouldCrawl(UriInterface $url): bool
    {
        if ($url->getHost() !== 'www.probo.nl') {
            return false;
        }

        $path = $url->getPath();
        $normalizedPath = rtrim($path, '/');

        foreach ($this->blockedExactPaths as $blockedPath) {
            if ($normalizedPath === rtrim($blockedPath, '/')) {
                return false;
            }
        }
        if (preg_match('#^/materialen/papier/[^/]+$#', $normalizedPath) === 1) {
            return false;
        }

        if ($path === '/' || $path === '') {
            return true;
        }

        foreach ($this->allowedPrefixes as $allowedPrefix) {
            if (str_starts_with($path, $allowedPrefix)) {
                return true;
            }
        }

        return false;
    }
}
