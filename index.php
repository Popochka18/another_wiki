<?php
/**
 * Фронт-контроллер фэнтези-вики «Aethoria».
 * Все запросы маршрутизируются через параметр ?r=<route>.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/Database.php';
require __DIR__ . '/lib/Page.php';
require __DIR__ . '/lib/Collection.php';
require __DIR__ . '/lib/ImageStore.php';
require __DIR__ . '/lib/MapMarker.php';

// API обрабатывается отдельно, без HTML-обвязки.
if (isset($_GET['api'])) {
    require __DIR__ . '/api.php';
    exit;
}

$route = $_GET['r'] ?? 'home';

$views = [
    'home'        => 'views/home.php',
    'view'        => 'views/view.php',
    'edit'        => 'views/edit.php',
    'collections' => 'views/collections.php',
    'collection'  => 'views/collection.php',
    'map'         => 'views/map.php',
    'pages'       => 'views/pages.php',
    'search'      => 'views/search.php',
];

$viewFile = $views[$route] ?? null;

// Данные для шапки/боковой панели нужны почти всегда.
$navCollections = Collection::all();

ob_start();
if ($viewFile && file_exists(__DIR__ . '/' . $viewFile)) {
    require __DIR__ . '/' . $viewFile;
} else {
    http_response_code(404);
    require __DIR__ . '/views/404.php';
}
$content = ob_get_clean();

require __DIR__ . '/views/layout.php';
