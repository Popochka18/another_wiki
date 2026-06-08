<?php
/**
 * Конфигурация фэнтези-вики "Aethoria".
 */

declare(strict_types=1);

define('WIKI_NAME', 'Aethoria');
define('WIKI_TAGLINE', 'Хроники забытых земель');

define('ROOT_DIR', __DIR__);
define('DATA_DIR', ROOT_DIR . '/data');
define('UPLOAD_DIR', ROOT_DIR . '/uploads');
define('DB_PATH', DATA_DIR . '/wiki.sqlite');

define('UPLOAD_URL', 'uploads');

// Разрешённые типы изображений для импорта.
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
    'image/svg+xml' => 'svg',
];

const MAX_UPLOAD_BYTES = 8 * 1024 * 1024; // 8 МБ

// Гарантируем существование каталогов для данных и загрузок.
foreach ([DATA_DIR, UPLOAD_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

date_default_timezone_set('UTC');
