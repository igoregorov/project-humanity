<?php
declare(strict_types=1);

namespace App\Http\Controllers;

// src/Http/Controllers/AbstractController.php

use App\Infrastructure\ContainerInterface;
use App\Http\ViewRenderer;
use App\View\TemplateDataInterface;
use Throwable;

abstract class AbstractController implements ControllerInterface
{
    protected ContainerInterface $container;
    protected ViewRenderer $viewRenderer;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->viewRenderer = new ViewRenderer(__DIR__ . '/../../../includes/', 'layout.php');
    }

    protected function renderPage(
        string $templateName,
        TemplateDataInterface $pageData,
        string $page,
        string $lang
    ): string {
        $pageDataService = $this->container->get('page_data_service');
        $preparedData = $pageDataService->prepareLayoutData($page, $lang);

        $siteData = $preparedData['site_data'];
        $navData = $preparedData['nav_data'];
        $footerData = $preparedData['footer_data'];
        $leftSidebarContent = $preparedData['left_sidebar_content'];
        $rightSidebarContent = $preparedData['right_sidebar_content'];

        $canonicalUrl = $this->buildCanonicalUrl($page, $lang);
        $hreflangUrls = $this->buildHreflangUrls($page);

        $finalPageTitle = $siteData['page_title'];
        $finalDescription = $siteData['description'];

        // Если объект данных содержит свой заголовок, берем его
        if (property_exists($pageData, 'title') && !empty($pageData->title)) {
            $finalPageTitle = $pageData->title;
        }
        if (property_exists($pageData, 'description') && !empty($pageData->description)) {
            $finalDescription = $pageData->description;
        }

        $layoutData = [
            'lang_code' => $siteData['lang_code'],
            'site_title' => $siteData['site_title'],
            'page_title' => $finalPageTitle,
            'description' => $finalDescription,
            'version' => $siteData['version'],
            'page' => $page,
            'canonical_url' => $canonicalUrl,
            'hreflang_urls' => $hreflangUrls,
            'nav_html' => $this->viewRenderer->renderWithoutLayout('nav.php', $navData),
            'left_sidebar_html' => $this->renderSidebar($leftSidebarContent, 'left'),
            'right_sidebar_html' => $this->renderSidebar($rightSidebarContent, 'right'),
            'footer_html' => $this->viewRenderer->renderWithoutLayout('footer.php', $footerData),
            'has_left_sidebar' => !empty($leftSidebarContent),
            'has_right_sidebar' => !empty($rightSidebarContent),
        ];

        return $this->viewRenderer->render($templateName, $pageData, $layoutData);
    }

    /**
     * Формирует canonical URL для страницы по строгим SEO-правилам.
     * Главная страница на языке по умолчанию (ru) всегда имеет чистый URL без параметров.
     */
    protected function buildCanonicalUrl(string $page, string $lang): string
    {
        // Убираем завершающий слеш для безопасной склейки
        $baseUrl = rtrim('https://projecthumanity.space', '/');

        // Главное правило SEO: главная страница на русском = чистый корень
        if ($page === 'home' && $lang === 'ru') {
            return $baseUrl . '/';
        }

        $params = [];

        // Добавляем page, только если это не главная страница
        if ($page !== 'home') {
            $params['page'] = $page;
        }

        // Добавляем lang, только если это не язык по умолчанию (ru)
        if ($lang !== 'ru') {
            $params['lang'] = $lang;
        }

        if (empty($params)) {
            return $baseUrl . '/';
        }

        return $baseUrl . '/?' . http_build_query($params);
    }

    /**
     * Формирует hreflang URL для всех языков.
     * Автоматически использует правильные canonical URL благодаря вызову buildCanonicalUrl.
     */
    protected function buildHreflangUrls(string $page): array
    {
        $config = $this->container->get('config');
        $allowedLanguages = $config['app']['allowed_languages'] ?? ['ru', 'en'];

        $urls = [];
        foreach ($allowedLanguages as $langCode) {
            $urls[$langCode] = $this->buildCanonicalUrl($page, $langCode);
        }

        // x-default всегда указывает на основную версию (русскую, чистый URL)
        $urls['x-default'] = $this->buildCanonicalUrl($page, 'ru');

        return $urls;
    }

    private function renderSidebar(?array $content, string $position): string
    {
        return $content
            ? $this->viewRenderer->renderWithoutLayout('sidebar.php', new \App\View\SidebarData($content, $position))
            : '';
    }
}