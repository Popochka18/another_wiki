<?php
/**
 * JSON-API фэнтези-вики. Подключается из index.php при наличии ?api=.
 * Действия задаются параметром ?api=<action>.
 */

declare(strict_types=1);

$action = $_GET['api'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($action) {
        // --- Страницы --------------------------------------------------
        case 'save_page':
            require_post($method);
            $body = read_json_body();
            $slug = Page::save($body);
            json_response(['ok' => true, 'slug' => $slug, 'url' => url('view', ['slug' => $slug])]);

        case 'delete_page':
            require_post($method);
            $body = read_json_body();
            Page::delete((string) ($body['slug'] ?? ''));
            json_response(['ok' => true]);

        case 'list_pages':
            $pages = array_map(
                static fn($p) => ['slug' => $p['slug'], 'title' => $p['title'], 'excerpt' => $p['excerpt']],
                Page::all()
            );
            json_response(['ok' => true, 'pages' => $pages]);

        case 'search':
            $q = trim((string) ($_GET['q'] ?? ''));
            json_response(['ok' => true, 'results' => $q === '' ? [] : Page::search($q)]);

        // --- Изображения -----------------------------------------------
        case 'upload_image':
            require_post($method);
            if (!empty($_FILES['file'])) {
                $result = ImageStore::storeUploaded($_FILES['file']);
            } else {
                $body = read_json_body();
                $result = ImageStore::storeDataUri((string) ($body['data'] ?? ''), (string) ($body['name'] ?? 'image'));
            }
            json_response($result, $result['ok'] ? 200 : 400);

        case 'list_images':
            $images = array_map(static function ($img) {
                $img['url'] = ImageStore::publicUrl($img);
                return $img;
            }, ImageStore::all());
            json_response(['ok' => true, 'images' => $images]);

        case 'delete_image':
            require_post($method);
            $body = read_json_body();
            ImageStore::delete((int) ($body['id'] ?? 0));
            json_response(['ok' => true]);

        // --- Коллекции -------------------------------------------------
        case 'save_collection':
            require_post($method);
            $slug = Collection::save(read_json_body());
            json_response(['ok' => true, 'slug' => $slug]);

        case 'delete_collection':
            require_post($method);
            $body = read_json_body();
            Collection::delete((string) ($body['slug'] ?? ''));
            json_response(['ok' => true]);

        // --- Карта -----------------------------------------------------
        case 'save_marker':
            require_post($method);
            $id = MapMarker::save(read_json_body());
            json_response(['ok' => true, 'id' => $id]);

        case 'delete_marker':
            require_post($method);
            $body = read_json_body();
            MapMarker::delete((int) ($body['id'] ?? 0));
            json_response(['ok' => true]);

        case 'list_markers':
            json_response(['ok' => true, 'markers' => MapMarker::all()]);

        default:
            json_response(['ok' => false, 'error' => 'Неизвестное действие API.'], 404);
    }
} catch (Throwable $ex) {
    json_response(['ok' => false, 'error' => $ex->getMessage()], 500);
}

function require_post(string $method): void
{
    if ($method !== 'POST') {
        json_response(['ok' => false, 'error' => 'Требуется метод POST.'], 405);
    }
}
