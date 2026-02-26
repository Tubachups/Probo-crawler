<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use Symfony\Component\DomCrawler\Crawler as DomCrawler;
use Psr\Http\Message\UriInterface;

class CrawlerService
{
    
    public function isProductPage(DomCrawler $dom, string $html): bool
    {
        if ($this->hasAnySelector($dom, [
            '.product-info-main',
            '[data-role="priceBox"]',
            'form[data-role="tocart-form"]',
            '.product.attribute.description .value',
        ])) {
            return true;
        }

        return str_contains($html, '"@type":"Product"') || str_contains($html, '"@type": "Product"');
    }

    public function isCategoryPage(DomCrawler $dom, string $path): bool
    {
        if ($this->hasAnySelector($dom, [
            '.category-products',
            '.products-grid',
            '[data-role="products-grid"]',
            '.ais-Hits-list',
        ])) {
            return true;
        }

        $looksLikeCategoryPath = preg_match('#^/(buitenreclame|binnenreclame|vlaggen|beurs-evenement|interieur-inrichting|stickers-drukwerk|materialen|accessoires)(/|$)#', $path) === 1;

        return $looksLikeCategoryPath && $dom->filter('main a[href]')->count() >= 12;
    }

    public function scrapeProduct(UriInterface $url, DomCrawler $dom, ?UriInterface $foundOnUrl): void
    {
        $name = $this->firstText($dom, [
            'h1.page-title',
            'main h1',
            'h1',
        ]);

        $description = $this->firstText($dom, [
            '.product.attribute.description .value',
            '[data-tab="description"]',
            'main [itemprop="description"]',
        ]);

        $subCategoryId = $this->resolveSubCategoryId($foundOnUrl);

        Product::updateOrCreate(
            ['url' => (string) $url],
            [
                'sub_category_id' => $subCategoryId,
                'name'        => $name,
                'description' => $description,
                'delivery'    => $this->firstText($dom, ['.delivery-time', '[class*="delivery"]']),
                'breadcrumb'  => $dom->filter('.breadcrumbs li, nav[aria-label*="breadcrumb" i] li')->each(
                    fn($node) => trim($node->text())
                ),
                'raw_html'    => $dom->html(), // store raw for later re-parsing
            ]
        );
    }

    public function scrapeCategory(UriInterface $url, DomCrawler $dom, string $path): void
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        if (count($segments) === 0) {
            return;
        }

        $categorySlug = $segments[0];
        $categoryUrl = 'https://www.probo.nl/'.$categorySlug;
        $categoryName = $this->firstText($dom, ['h1.page-title', 'main h1', 'h1']) ?: ucfirst(str_replace('-', ' ', $categorySlug));

        $category = Category::updateOrCreate(
            ['slug' => $categorySlug],
            [
                'name' => $categoryName,
                'url' => $categoryUrl,
            ]
        );

        if (count($segments) < 2) {
            return;
        }

        $subCategorySlug = $segments[1];
        SubCategory::updateOrCreate(
            ['url' => (string) $url],
            [
                'category_id' => $category->id,
                'name' => $this->firstText($dom, ['h1.page-title', 'main h1', 'h1']) ?: ucfirst(str_replace('-', ' ', $subCategorySlug)),
                'slug' => $subCategorySlug,
            ]
        );
    }

    public function hasAnySelector(DomCrawler $dom, array $selectors): bool
    {
        foreach ($selectors as $selector) {
            if ($dom->filter($selector)->count() > 0) {
                return true;
            }
        }

        return false;
    }

    public function firstText(DomCrawler $dom, array $selectors): string
    {
        foreach ($selectors as $selector) {
            $nodes = $dom->filter($selector);
            if ($nodes->count() > 0) {
                return trim($nodes->first()->text(''));
            }
        }

        return '';
    }

    public function resolveSubCategoryId(?UriInterface $foundOnUrl): ?int
    {
        if (! $foundOnUrl) {
            return null;
        }

        $path = trim($foundOnUrl->getPath(), '/');
        if ($path === '') {
            return null;
        }

        $subCategory = SubCategory::where('url', 'https://www.probo.nl/'.$path)->first();
        if ($subCategory) {
            return $subCategory->id;
        }

        $segments = array_values(array_filter(explode('/', $path)));
        if (count($segments) < 2) {
            return null;
        }

        $category = Category::where('slug', $segments[0])->first();
        if (! $category) {
            return null;
        }

        $created = SubCategory::firstOrCreate(
            [
                'category_id' => $category->id,
                'slug' => $segments[1],
            ],
            [
                'name' => ucfirst(str_replace('-', ' ', $segments[1])),
                'url' => 'https://www.probo.nl/'.$segments[0].'/'.$segments[1],
            ]
        );

        return $created->id;
    }

}