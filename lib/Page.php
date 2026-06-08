<?php

declare(strict_types=1);

/** Репозиторий статей вики. */
final class Page
{
    public static function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM pages ORDER BY title COLLATE NOCASE')
            ->fetchAll();
    }

    public static function find(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM pages WHERE slug = ?');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function search(string $q): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT slug, title, excerpt FROM pages
             WHERE title LIKE :q OR content LIKE :q
             ORDER BY title COLLATE NOCASE LIMIT 25'
        );
        $stmt->execute(['q' => '%' . $q . '%']);
        return $stmt->fetchAll();
    }

    /** Создание или обновление страницы по slug. Возвращает итоговый slug. */
    public static function save(array $data): string
    {
        $pdo = Database::pdo();
        $title = trim((string) ($data['title'] ?? 'Без названия'));
        if ($title === '') {
            $title = 'Без названия';
        }
        $slug    = trim((string) ($data['slug'] ?? '')) ?: slugify($title);
        $content = sanitize_html((string) ($data['content'] ?? ''));
        $infobox = self::normalizeInfobox($data['infobox'] ?? null);
        $theme   = (string) ($data['theme'] ?? 'parchment');
        if (!array_key_exists($theme, page_themes())) {
            $theme = 'parchment';
        }
        $excerpt = self::makeExcerpt($content);
        $now = date('c');

        $existing = self::find($slug);
        if ($existing) {
            $stmt = $pdo->prepare(
                'UPDATE pages SET title=:title, content=:content, infobox=:infobox,
                 theme=:theme, excerpt=:excerpt, updated_at=:u WHERE slug=:slug'
            );
            $stmt->execute([
                'title' => $title, 'content' => $content, 'infobox' => $infobox,
                'theme' => $theme, 'excerpt' => $excerpt, 'u' => $now, 'slug' => $slug,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO pages (slug, title, content, infobox, theme, excerpt, created_at, updated_at)
                 VALUES (:slug, :title, :content, :infobox, :theme, :excerpt, :c, :u)'
            );
            $stmt->execute([
                'slug' => $slug, 'title' => $title, 'content' => $content, 'infobox' => $infobox,
                'theme' => $theme, 'excerpt' => $excerpt, 'c' => $now, 'u' => $now,
            ]);
        }
        return $slug;
    }

    public static function delete(string $slug): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM pages WHERE slug = ?');
        $stmt->execute([$slug]);
    }

    /** Декодирование сохранённого инфобокса в массив (или null). */
    public static function decodeInfobox(array $page): ?array
    {
        $raw = (string) ($page['infobox'] ?? '');
        if (trim($raw) === '') {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) && !empty($data['fields'] ?? []) || is_array($data) && !empty($data['title'] ?? '')
            ? $data
            : null;
    }

    private static function normalizeInfobox(mixed $infobox): string
    {
        if (is_string($infobox)) {
            $infobox = json_decode($infobox, true);
        }
        if (!is_array($infobox) || empty($infobox['fields'] ?? []) && empty($infobox['title'] ?? '')) {
            return '';
        }
        $fields = [];
        foreach (($infobox['fields'] ?? []) as $f) {
            $label = trim((string) ($f['label'] ?? ''));
            $value = trim((string) ($f['value'] ?? ''));
            if ($label !== '' || $value !== '') {
                $fields[] = ['label' => $label, 'value' => $value];
            }
        }
        return json_encode([
            'template' => (string) ($infobox['template'] ?? 'Персонаж'),
            'title'    => trim((string) ($infobox['title'] ?? '')),
            'image'    => trim((string) ($infobox['image'] ?? '')),
            'fields'   => $fields,
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function makeExcerpt(string $html): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');
        return mb_substr($text, 0, 180, 'UTF-8');
    }
}
