<?php

namespace App\Console\Commands;

use App\Crawlers\MyCrawlObserver;
use App\Crawlers\CrawlerProfile;
use Illuminate\Console\Command;
use Spatie\Crawler\Crawler;

class RunCrawler extends Command
{
    protected $signature = 'crawl:run {url}';
    protected $description = 'Crawl a website';

    public function handle()
    {
        $url = $this->argument('url');

        Crawler::create()
            ->setCrawlObserver(new MyCrawlObserver())
            ->setCrawlProfile(new CrawlerProfile())
            ->setMaximumDepth(1)
            ->setDelayBetweenRequests(800) 
            ->setConcurrency(5)
            ->startCrawling($url);

        $this->info('Done!');
    }
}
