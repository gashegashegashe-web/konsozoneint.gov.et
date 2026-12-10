<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($requestPath)) {
    http_response_code(400);
    return true;
}

$decodedPath = rawurldecode($requestPath);
if (str_contains($decodedPath, "\0") || str_contains($decodedPath, '\\')) {
    http_response_code(400);
    return true;
}

$segments = array_values(array_filter(explode('/', trim($decodedPath, '/')), 'strlen'));
foreach ($segments as $segment) {
    if ($segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
        http_response_code(404);
        return true;
    }
}

$lowerSegments = array_map('strtolower', $segments);
if (
    in_array('database', $lowerSegments, true)
    || in_array('includes', $lowerSegments, true)
    || in_array('scripts', $lowerSegments, true)
    || in_array('info', $lowerSegments, true)
    || in_array('paragraph', $lowerSegments, true)
    || in_array('dev-router.php', $lowerSegments, true)
    || (count($lowerSegments) >= 2 && $lowerSegments[0] === 'uploads' && $lowerSegments[1] === 'research')
) {
    http_response_code(404);
    return true;
}

$relativePath = implode(DIRECTORY_SEPARATOR, $segments);
$targetPath = realpath(__DIR__ . ($relativePath === '' ? '' : DIRECTORY_SEPARATOR . $relativePath));
if ($targetPath === false) {
    http_response_code(404);
    return true;
}

if (is_dir($targetPath) && $segments !== []) {
    http_response_code(404);
    return true;
}

return false;
