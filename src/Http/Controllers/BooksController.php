<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Books\BookRepositoryInterface;
use App\View\BooksData;
use RuntimeException;

final class BooksController extends AbstractController
{
    public function handle(string $page, string $lang): string
    {
        $action = $_GET['action'] ?? 'index';
        if (!is_string($action)) {
            $action = 'index';
        }

        $repository = $this->container->get('catalog_book_repository');
        if (!$repository instanceof BookRepositoryInterface) {
            throw new RuntimeException('catalog_book_repository is not configured.');
        }

        if ($action === 'read') {
            $slug = $_GET['book'] ?? '';

            if (!is_string($slug) || $slug === '') {
                return $this->renderNotFound($page, $lang);
            }

            $reader = $repository->findReader($slug, $lang);
            if ($reader === null) {
                return $this->renderNotFound($page, $lang);
            }

            $data = new BooksData(
                lang_code: $lang,
                reader: true,
                title: $reader->title,
                toc: $reader->tocHtml,
                chapters: $reader->chapters,
                author: $reader->author,
                description: $reader->description,
                coverUrl: $reader->coverUrl,
                updatedAt: $reader->updatedAt,
                formats: $reader->formats,
            );

            return $this->renderPage('page_books.php', $data, $page, $lang);
        }

        $books = $repository->findAll($lang);

        $data = new BooksData(
            lang_code: $lang,
            books: $books,
        );

        return $this->renderPage('page_books.php', $data, $page, $lang);
    }

    private function renderNotFound(string $page, string $lang): string
    {
        http_response_code(404);

        $data = new BooksData(
            lang_code: $lang,
            message: 'Книга не найдена.',
        );

        return $this->renderPage('page_books.php', $data, $page, $lang);
    }

    protected function buildCanonicalUrl(string $page, string $lang): string
    {
        // Если это режим чтения, добавляем параметры книги в canonical
        if (isset($_GET['action'], $_GET['book']) && $_GET['action'] === 'read') {
            $bookSlug = urlencode($_GET['book']);
            return 'https://projecthumanity.space/?page=' . urlencode($page) .
                '&book=' . $bookSlug .
                '&action=read&lang=' . urlencode($lang);
        }

        return parent::buildCanonicalUrl($page, $lang);
    }

    protected function buildHreflangUrls(string $page): array
    {
        // Если это режим чтения, генерируем hreflang с параметрами книги для всех языков
        if (isset($_GET['action'], $_GET['book']) && $_GET['action'] === 'read') {
            $config = $this->container->get('config');
            $allowedLanguages = $config['app']['allowed_languages'] ?? ['ru', 'en'];
            $bookSlug = urlencode($_GET['book']);
            $pageEncoded = urlencode($page);

            $urls = [];
            foreach ($allowedLanguages as $langCode) {
                $urls[$langCode] = 'https://projecthumanity.space/?page=' . $pageEncoded .
                    '&book=' . $bookSlug .
                    '&action=read&lang=' . urlencode($langCode);
            }
            $urls['x-default'] = 'https://projecthumanity.space/?page=' . $pageEncoded .
                '&book=' . $bookSlug .
                '&action=read&lang=ru';

            return $urls;
        }

        return parent::buildHreflangUrls($page);
    }
}