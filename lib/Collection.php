<?php

declare(strict_types=1);

/** Репозиторий коллекций (тематических подборок страниц). */
final class Collection
{
    public static function all(): array
    {
        $rows = Database::pdo()
            ->query('SELECT * FROM collections ORDER BY name COLLATE NOCASE')
            ->fetchAll();
        foreach ($rows as &$row) {
            $row['pages'] = json_decode($row['page_slugs'] ?: '[]', true) ?: [];
        }
        return $rows;
    }

    public static function find(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM collections WHERE slug = ?');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['pages'] = json_decode($row['page_slugs'] ?: '[]', true) ?: [];
        return $row;
    }

    public static function save(array $data): string
    {
        $pdo = Database::pdo();
        $name = trim((string) ($data['name'] ?? 'Коллекция'));
        if ($name === '') {
            $name = 'Коллекция';
        }
        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify($name);
        $desc = trim((string) ($data['description'] ?? ''));
        $icon = trim((string) ($data['icon'] ?? '📜')) ?: '📜';
        $pages = $data['pages'] ?? [];
        if (!is_array($pages)) {
            $pages = [];
        }
        $pages = array_values(array_unique(array_filter(array_map('strval', $pages))));
        $pageJson = json_encode($pages, JSON_UNESCAPED_UNICODE);

        if (self::find($slug)) {
            $stmt = $pdo->prepare(
                'UPDATE collections SET name=:name, description=:desc, icon=:icon, page_slugs=:pages WHERE slug=:slug'
            );
            $stmt->execute(['name' => $name, 'desc' => $desc, 'icon' => $icon, 'pages' => $pageJson, 'slug' => $slug]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO collections (slug, name, description, icon, page_slugs, created_at)
                 VALUES (:slug, :name, :desc, :icon, :pages, :c)'
            );
            $stmt->execute([
                'slug' => $slug, 'name' => $name, 'desc' => $desc, 'icon' => $icon,
                'pages' => $pageJson, 'c' => date('c'),
            ]);
        }
        return $slug;
    }

    public static function delete(string $slug): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM collections WHERE slug = ?');
        $stmt->execute([$slug]);
    }
}
