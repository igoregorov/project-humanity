<?php
// layout.php
declare(strict_types=1);

// Ожидаем, что $layoutData и $contentHtml будут переданы сюда из ViewRenderer
// extract() в render() уже передал переменные

/** @var array $layoutData */
/** @var string $contentHtml */

$lang_code = (string) ($layoutData['lang_code'] ?? 'ru');
$site_title = (string) ($layoutData['site_title'] ?? 'Проект Человечество');
$page_title = (string) ($layoutData['page_title'] ?? '');
$description = (string) ($layoutData['description'] ?? '');
$version = (string) ($layoutData['version'] ?? '1.0');
$page = (string) ($layoutData['page'] ?? 'home');

$navHtml = $layoutData['nav_html'] ?? '';
$footerHtml = $layoutData['footer_html'] ?? '';
$left_sidebar_html = $layoutData['left_sidebar_html'] ?? '';
$right_sidebar_html = $layoutData['right_sidebar_html'] ?? '';
$has_left_sidebar = (bool) ($layoutData['has_left_sidebar'] ?? false);
$has_right_sidebar = (bool) ($layoutData['has_right_sidebar'] ?? false);

$hreflangUrls = (array) ($layoutData['hreflang_urls'] ?? []);

// ---------------------------------------------------------
// 1. ЖЕЛЕЗОБЕТОННАЯ ГЕНЕРАЦИЯ CANONICAL URL
// ---------------------------------------------------------
// Если контроллер передал правильный URL, используем его.
// Если нет — генерируем его сами по строгим SEO-правилам.
$baseUrl = 'https://projecthumanity.space'; // В идеале брать из $config['app']['base_url']

if (!empty($layoutData['canonical_url'])) {
    $canonicalUrl = (string) $layoutData['canonical_url'];
} else {
    // Главное правило SEO: главная страница на русском = чистый корень
    if ($page === 'home' && $lang_code === 'ru') {
        $canonicalUrl = $baseUrl . '/';
    } else {
        $canonParams = [];
        if ($page !== 'home') {
            $canonParams['page'] = $page;
        }
        if ($lang_code !== 'ru') {
            $canonParams['lang'] = $lang_code;
        }

        if (empty($canonParams)) {
            $canonicalUrl = $baseUrl . '/';
        } else {
            $canonicalUrl = $baseUrl . '/?' . http_build_query($canonParams);
        }
    }
}

// ---------------------------------------------------------
// 2. УМНАЯ ГЕНЕРАЦИЯ ССЫЛОК ДЛЯ ПЕРЕКЛЮЧЕНИЯ ЯЗЫКА
// ---------------------------------------------------------
$queryParams = $_GET;
unset($queryParams['lang']);

// Не добавляем page=home, чтобы URL оставался чистым
if ($page !== 'home') {
    $queryParams['page'] = $page;
}

// Ссылка на RU
if ($page === 'home' && $lang_code === 'ru') {
    $ruHref = '/'; // Абсолютно чистый URL
} else {
    $ruParams = $queryParams;
    $ruParams['lang'] = 'ru';
    $ruHref = '/?' . http_build_query($ruParams);
}

// Ссылка на EN
$enParams = $queryParams;
$enParams['lang'] = 'en';
$enHref = '/?' . http_build_query($enParams);

$escapeAttr = static fn (string $value): string =>
htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $escapeAttr($lang_code) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escapeAttr($page_title) ?> — <?= $escapeAttr($site_title) ?></title>
    <meta name="description" content="<?= $escapeAttr($description) ?>">

    <!-- Canonical URL -->
    <link rel="canonical" href="<?= $escapeAttr($canonicalUrl) ?>">

    <!-- Hreflang для мультиязычности -->
    <?php foreach ($hreflangUrls as $hreflang => $href): ?>
        <link rel="alternate" hreflang="<?= $escapeAttr($hreflang) ?>" href="<?= $escapeAttr($href) ?>">
    <?php endforeach; ?>

    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="/styles/styles.css">
    <link rel="stylesheet" href="/styles/living-book-graph.css">
</head>
<body>
<div class="container">
    <header>
        <h1><?= $escapeAttr($site_title) ?></h1>
        <p class="tagline"><?= $escapeAttr($description) ?></p>
        <p><small><?= $escapeAttr($version) ?></small></p>
        <?= $navHtml ?>

        <div class="lang-switch">
            <a href="<?= $escapeAttr($ruHref) ?>"<?= $lang_code === 'ru' ? ' style="opacity: 1; font-weight: bold;"' : '' ?>>RU</a>
            <a href="<?= $escapeAttr($enHref) ?>"<?= $lang_code === 'en' ? ' style="opacity: 1; font-weight: bold;"' : '' ?>>EN</a>
        </div>
    </header>

    <div class="layout">
        <?php if ($has_left_sidebar && !empty($left_sidebar_html)): ?>
            <aside class="sidebar sidebar-left">
                <?= $left_sidebar_html ?>
            </aside>
        <?php endif; ?>

        <main class="main-content">
            <?= $contentHtml ?>
        </main>

        <?php if ($has_right_sidebar && !empty($right_sidebar_html)): ?>
            <aside class="sidebar sidebar-right">
                <?= $right_sidebar_html ?>
            </aside>
        <?php endif; ?>
    </div>

    <?= $footerHtml ?>
</div>

<script src="/scripts/vis-network.min.js" defer></script>
<script src="/scripts/living-book-graph.js" defer></script>
<script src="/scripts/avatar.js" defer></script>
</body>
</html>