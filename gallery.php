<?php

require_once __DIR__ . '/includes/config.php';

$galleryUrl = BASE_URL . 'latest.php?tab=gallery';
$requestedCategory = $_GET['cat'] ?? null;
if (is_string($requestedCategory) && $requestedCategory !== '') {
    $galleryUrl .= '&cat=' . rawurlencode($requestedCategory);
}

header('Location: ' . $galleryUrl, true, 301);
exit;
