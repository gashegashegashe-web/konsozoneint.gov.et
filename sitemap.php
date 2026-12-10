<?php
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$siteRoot = rtrim(OFFICE_WEBSITE_URL, '/') . '/';
$publicRoutes = [
    ['path' => '', 'params' => []],
    ['path' => 'about.php', 'params' => []],
    ['path' => 'history.php', 'params' => []],
    ['path' => 'mission_vision.php', 'params' => []],
    ['path' => 'mint_alignment.php', 'params' => []],
    ['path' => 'directorates.php', 'params' => []],
    ['path' => 'experts.php', 'params' => []],
    ['path' => 'services.php', 'params' => []],
    ['path' => 'service_request.php', 'params' => []],
    ['path' => 'projects.php', 'params' => []],
    ['path' => 'research.php', 'params' => []],
    ['path' => 'news.php', 'params' => []],
    ['path' => 'latest.php', 'params' => []],
    ['path' => 'latest.php', 'params' => ['tab' => 'news']],
    ['path' => 'latest.php', 'params' => ['tab' => 'gallery']],
    ['path' => 'latest.php', 'params' => ['tab' => 'announcement']],
    ['path' => 'latest.php', 'params' => ['tab' => 'vacancy']],
    ['path' => 'contact.php', 'params' => []],
    ['path' => 'with-us.php', 'params' => []],
    ['path' => 'woreda-offices.php', 'params' => []],
    ['path' => 'zone-departments.php', 'params' => []],
    ['path' => 'digital-id.php', 'params' => []],
    ['path' => 'five-million-ethiopian-coders.php', 'params' => []],
    ['path' => 'mesob.php', 'params' => []],
];
$escapeXml = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

foreach ($publicRoutes as $route) {
    $languageUrls = [];
    foreach (['en', 'am'] as $language) {
        $params = $route['params'];
        $params['lang'] = $language;
        $query = http_build_query($params);
        $languageUrls[$language] = $siteRoot . $route['path'] . '?' . $query;
    }

    foreach ($languageUrls as $language => $url) {
        echo "  <url>\n";
        echo '    <loc>' . $escapeXml($url) . "</loc>\n";
        foreach ($languageUrls as $alternateLanguage => $alternateUrl) {
            echo '    <xhtml:link rel="alternate" hreflang="' . $alternateLanguage
                . '" href="' . $escapeXml($alternateUrl) . "\" />\n";
        }
        echo "  </url>\n";
    }
}

echo "</urlset>\n";
