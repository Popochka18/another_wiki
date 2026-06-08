<?php

declare(strict_types=1);

/** Экранирование для вывода в HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Транслитерация заголовка в URL-совместимый slug. */
function slugify(string $text): string
{
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh',
        'з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o',
        'п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts',
        'ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'page-' . substr(md5((string) microtime(true)), 0, 6);
}

/** Ссылка на маршрут приложения. */
function url(string $route = '', array $params = []): string
{
    $base = '?r=' . rawurlencode($route);
    foreach ($params as $k => $v) {
        $base .= '&' . rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
    }
    return $base === '?r=' ? '?r=home' : $base;
}

/** Возврат JSON-ответа и завершение запроса. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Чтение JSON-тела POST-запроса. */
function read_json_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Очистка пользовательского HTML из визуального редактора:
 * вырезаем скрипты, обработчики событий и опасные атрибуты.
 */
function sanitize_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }

    $allowed = '<h1><h2><h3><h4><p><br><hr><strong><b><em><i><u><s>'
        . '<ul><ol><li><blockquote><a><img><figure><figcaption>'
        . '<table><thead><tbody><tr><th><td><span><div><code><pre><mark>';

    $html = strip_tags($html, $allowed);

    // Убираем on*-обработчики и javascript:-ссылки.
    $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/(href|src)\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', '$1="#"', $html) ?? $html;

    return trim($html);
}

/** Форматирование даты ISO в человекочитаемый вид. */
function human_date(string $iso): string
{
    try {
        return (new DateTimeImmutable($iso))->format('d.m.Y H:i');
    } catch (Throwable) {
        return $iso;
    }
}

/** Доступные темы оформления страниц. */
function page_themes(): array
{
    return [
        'parchment' => 'Пергамент',
        'royal'     => 'Королевский',
        'arcane'    => 'Аркана',
        'forest'    => 'Лесной',
        'shadow'    => 'Тень',
        'flame'     => 'Пламя',
    ];
}

/** Шаблоны инфобоксов и их типовые поля. */
function infobox_templates(): array
{
    return [
        'Персонаж' => ['Раса', 'Титул', 'Дом', 'Статус', 'Оружие'],
        'Локация'  => ['Тип', 'Столица', 'Правитель', 'Население', 'Валюта'],
        'Артефакт' => ['Тип', 'Материал', 'Редкость', 'Владелец'],
        'Существо' => ['Тип', 'Среда обитания', 'Опасность', 'Размер'],
        'Событие'  => ['Эпоха', 'Дата', 'Участники', 'Итог'],
        'Организация' => ['Тип', 'Лидер', 'Штаб', 'Девиз'],
    ];
}
