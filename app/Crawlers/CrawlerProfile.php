<?php

namespace App\Crawlers;

use Spatie\Crawler\CrawlProfiles\CrawlProfile;
use Psr\Http\Message\UriInterface;

class CrawlerProfile extends CrawlProfile
{
    public function shouldCrawl(UriInterface $url): bool
    {
        return str_contains($url->getHost(), 'www.probo.nl');
    }
}
