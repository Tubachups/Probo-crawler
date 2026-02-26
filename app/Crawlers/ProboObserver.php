<?php
namespace App\Crawlers;

use App\Services\CrawlerService;
use Spatie\Crawler\CrawlObservers\CrawlObserver;
use Symfony\Component\DomCrawler\Crawler as DomCrawler;
use Psr\Http\Message\UriInterface;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class ProboObserver extends CrawlObserver
{
    public function __construct(private CrawlerService $crawler_service)
    {
        throw new \Exception('Not implemented');
    }

    public function willCrawl(UriInterface $url, ?string $linkText): void
    {
        Log::debug('Probo crawl starting URL', [
            'url' => (string) $url,
            'link_text' => $linkText,
        ]);
    }

    public function crawled(
        UriInterface $url,
        ResponseInterface $response,
        ?UriInterface $foundOnUrl = null,
        ?string $linkText = null,
    ): void {
        $html  = (string) $response->getBody();
        $dom   = new DomCrawler($html);
        $path  = $url->getPath();

        // --- Product detail page ---
        if ($this->crawler_service->isProductPage($dom, $html)) {
            $this->crawler_service->scrapeProduct($url, $dom, $foundOnUrl);
            Log::debug('Probo product scraped', [
                'url' => (string) $url,
                'status' => $response->getStatusCode(),
                'found_on' => $foundOnUrl ? (string) $foundOnUrl : null,
            ]);
            return;
        }

        // --- Category page ---
        if ($this->crawler_service->isCategoryPage($dom, $path)) {
            $this->crawler_service->scrapeCategory($url, $dom, $path);
            Log::debug('Probo category scraped', [
                'url' => (string) $url,
                'status' => $response->getStatusCode(),
                'found_on' => $foundOnUrl ? (string) $foundOnUrl : null,
            ]);
            return;
        }

        Log::debug('Probo page crawled but not matched', [
            'url' => (string) $url,
            'status' => $response->getStatusCode(),
            'path' => $path,
            'signals' => [
                'product_info_main' => $dom->filter('.product-info-main')->count(),
                'page_title_h1' => $dom->filter('h1.page-title, main h1')->count(),
                'products_grid' => $dom->filter('.category-products, .products-grid, [data-role="products-grid"], .ais-Hits-list')->count(),
                'main_links' => $dom->filter('main a[href]')->count(),
            ],
        ]);
    }

    public function crawlFailed(
        UriInterface $url,
        RequestException $exception,
        ?UriInterface $foundOnUrl = null,
        ?string $linkText = null,
    ): void {
        Log::warning('Probo crawl failed', [
            'url' => (string) $url,
            'found_on' => $foundOnUrl ? (string) $foundOnUrl : null,
            'link_text' => $linkText,
            'message' => $exception->getMessage(),
        ]);
    }

}
