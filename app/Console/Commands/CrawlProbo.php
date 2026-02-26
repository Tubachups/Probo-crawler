<?php

namespace App\Console\Commands;

use App\Crawlers\ProboObserver;
use App\Crawlers\ProboCrawlerProfile;
use App\Models\Product;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\RequestOptions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Spatie\Crawler\Crawler;

class CrawlProbo extends Command
{
    protected $signature   = 'probo:crawl {--fresh : Clear existing data first}';
    protected $description = 'Crawl and scrape Probo.nl product catalogue';

    public function handle(): void
    {
        $startedAt = microtime(true);
        $handlerStack = HandlerStack::create();
        $handlerStack->push(Middleware::retry(
            function (
                int $retries,
                RequestInterface $request,
                ?ResponseInterface $response = null,
                ?RequestException $exception = null
            ): bool {
                if ($retries >= 3) {
                    Log::debug('Probo retry limit reached', [
                        'url' => (string) $request->getUri(),
                        'retries' => $retries,
                    ]);
                    return false;
                }

                if ($exception instanceof ConnectException) {
                    Log::debug('Probo retry on connect exception', [
                        'url' => (string) $request->getUri(),
                        'retries' => $retries + 1,
                        'message' => $exception->getMessage(),
                    ]);
                    return true;
                }

                if ($exception instanceof RequestException) {
                    $message = strtolower($exception->getMessage());

                    if (str_contains($message, 'curl error 28') || str_contains($message, 'timed out')) {
                        Log::debug('Probo retry on timeout', [
                            'url' => (string) $request->getUri(),
                            'retries' => $retries + 1,
                            'message' => $exception->getMessage(),
                        ]);
                        return true;
                    }
                }

                if ($response !== null) {
                    $shouldRetry = in_array($response->getStatusCode(), [429, 500, 502, 503, 504], true);
                    if ($shouldRetry) {
                        Log::debug('Probo retry on HTTP status', [
                            'url' => (string) $request->getUri(),
                            'retries' => $retries + 1,
                            'status' => $response->getStatusCode(),
                        ]);
                    }

                    return $shouldRetry;
                }

                return false;
            },
            fn (int $retries): int => 1000 * (2 ** $retries)
        ));

        if ($this->option('fresh')) {
            \App\Models\Product::query()->delete();
            \App\Models\SubCategory::query()->delete();
            \App\Models\Category::query()->delete();
            $this->info('Cleared existing data.');
        }

        $this->info('Starting Probo crawl...');
        Log::debug('Probo crawl configuration', [
            'fresh' => (bool) $this->option('fresh'),
            'connect_timeout' => 15,
            'timeout' => 45,
            'read_timeout' => 45,
            'delay_ms' => 1200,
            'concurrency' => 1,
            'max_depth' => 3,
            'base_url' => 'https://www.probo.nl/',
        ]);

        Crawler::create([
            RequestOptions::COOKIES => true,
            RequestOptions::ALLOW_REDIRECTS => true,
            RequestOptions::CONNECT_TIMEOUT => 15,
            RequestOptions::TIMEOUT => 45,
            RequestOptions::READ_TIMEOUT => 45,
            'handler' => $handlerStack,
            RequestOptions::HEADERS => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                'Accept-Language' => 'nl-NL,nl;q=0.9,en;q=0.8',
            ],
        ])
            ->setCrawlObserver(new ProboObserver())
            ->setCrawlProfile(new ProboCrawlerProfile())
            ->executeJavaScript()              // Required — Magento is JS-heavy
            ->setMaximumDepth(3)               // homepage > category > product
            ->setDelayBetweenRequests(1200)    // be polite, avoid rate limiting
            ->setConcurrency(1)                // lower pressure to reduce timeout risk
            ->startCrawling('https://www.probo.nl/');

        Log::debug('Probo crawl finished', [
            'products_count' => Product::count(),
            'duration_seconds' => round(microtime(true) - $startedAt, 2),
        ]);
        $this->info('Done! Products: ' . Product::count());
    }
}
