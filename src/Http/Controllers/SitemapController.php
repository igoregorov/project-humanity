<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Infrastructure\ContainerInterface;

// src/Http/Controllers/SitemapController.php

class SitemapController implements ControllerInterface
{
    private ContainerInterface $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    public function handle(string $page, string $lang): string
    {
        header('Content-Type: application/xml; charset=UTF-8');

        $router = $this->container->get('router');
        $config = $this->container->get('config');
        $allowedLanguages = $config['app']['allowed_languages'] ?? ['ru', 'en'];
        $defaultLang = $allowedLanguages[0] ?? 'ru';

        $routes = $router->getAllRoutes();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
        $xml .= '        xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        foreach ($routes as $pageName => $routeConfig) {
            // Пропускаем сам sitemap
            if ($pageName === 'sitemap') {
                continue;
            }

            // Получаем список URL для данной страницы (теперь по одному блоку <url> на каждый язык)
            $urls = $this->getUrlsForPage($pageName, $allowedLanguages, $defaultLang);

            foreach ($urls as $urlData) {
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . $this->escapeXml($urlData['url']) . "</loc>\n";
                $xml .= "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
                $xml .= "    <changefreq>" . $urlData['changefreq'] . "</changefreq>\n";
                $xml .= "    <priority>" . $urlData['priority'] . "</priority>\n";

                // Hreflang для всех языковых версий (для текущего набора параметров, например, doc=book)
                foreach ($allowedLanguages as $hreflang) {
                    $href = $this->buildUrl($pageName, $hreflang, $urlData['params'] ?? []);
                    $xml .= '    <xhtml:link rel="alternate" hreflang="'
                        . $this->escapeXml($hreflang)
                        . '" href="'
                        . $this->escapeXml($href)
                        . "\" />\n";
                }

                // x-default на основной язык
                $defaultHref = $this->buildUrl($pageName, $defaultLang, $urlData['params'] ?? []);
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'
                    . $this->escapeXml($defaultHref)
                    . "\" />\n";

                $xml .= "  </url>\n";
            }
        }

        $xml .= "</urlset>\n";

        return $xml;
    }

    /**
     * Возвращает список URL для страницы.
     * Теперь генерирует отдельный элемент для каждого языка.
     */
    private function getUrlsForPage(string $pageName, array $allowedLanguages, string $defaultLang): array
    {
        $priority = $this->getPriority($pageName);
        $changefreq = $this->getChangefreq($pageName);

        if ($pageName === 'license') {
            return $this->getLicenseUrls($priority, $changefreq, $allowedLanguages, $defaultLang);
        }

        // Для обычных страниц генерируем отдельный <url> блок для каждого языка
        $urls = [];
        foreach ($allowedLanguages as $lang) {
            $urls[] = [
                'url' => $this->buildUrl($pageName, $lang),
                'priority' => $priority,
                'changefreq' => $changefreq,
                'params' => [], // Базовые параметры уже обрабатываются внутри buildUrl
            ];
        }

        return $urls;
    }

    /**
     * Для страницы license генерируем URL для каждого документа на каждом языке.
     */
    private function getLicenseUrls(string $priority, string $changefreq, array $allowedLanguages, string $defaultLang): array
    {
        $docs = ['overview', 'book', 'site', 'code', 'dmca'];
        $urls = [];

        foreach ($docs as $doc) {
            foreach ($allowedLanguages as $lang) {
                $urls[] = [
                    'url' => $this->buildUrl('license', $lang, ['doc' => $doc]),
                    'priority' => $priority,
                    'changefreq' => $changefreq,
                    'params' => ['doc' => $doc],
                ];
            }
        }

        return $urls;
    }

    /**
     * Формирует URL для страницы.
     * ЛОГИКА ЗЕРКАЛЬНО ИДЕНТИЧНА AbstractController::buildCanonicalUrl()
     */
    private function buildUrl(string $page, string $lang, array $extraParams = []): string
    {
        $baseUrl = 'https://projecthumanity.space'; // Без слеша на конце для безопасной склейки

        // 1. Главная на русском = чистый корень
        if ($page === 'home' && $lang === 'ru') {
            return $baseUrl . '/';
        }

        $params = [];

        // 2. Добавляем page, только если это не главная
        if ($page !== 'home') {
            $params['page'] = $page;
        }

        // 3. Добавляем lang, только если это не язык по умолчанию (ru)
        if ($lang !== 'ru') {
            $params['lang'] = $lang;
        }

        // 4. Добавляем дополнительные параметры (например, doc для license)
        $params = array_merge($params, $extraParams);

        // 5. Если параметров нет, возвращаем корень
        if (empty($params)) {
            return $baseUrl . '/';
        }

        return $baseUrl . '/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    private function getPriority(string $page): string
    {
        return match ($page) {
            'home' => '1.0',
            'about', 'principles', 'living_book', 'books' => '0.8',
            'license' => '0.5',
            'auth' => '0.3',
            default => '0.5',
        };
    }

    private function getChangefreq(string $page): string
    {
        return match ($page) {
            'home', 'living_book' => 'weekly',
            'about', 'principles', 'books' => 'monthly',
            'license', 'auth' => 'yearly',
            default => 'weekly',
        };
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}