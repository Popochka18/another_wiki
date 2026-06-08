<?php

declare(strict_types=1);

/** Репозиторий меток интерактивной карты. */
final class MapMarker
{
    public static function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM map_markers ORDER BY id')
            ->fetchAll();
    }

    public static function save(array $data): int
    {
        $pdo = Database::pdo();
        $title = trim((string) ($data['title'] ?? 'Метка')) ?: 'Метка';
        $desc  = trim((string) ($data['description'] ?? ''));
        $x = max(0.0, min(100.0, (float) ($data['x'] ?? 50)));
        $y = max(0.0, min(100.0, (float) ($data['y'] ?? 50)));
        $icon = (string) ($data['icon'] ?? 'city');
        $slug = trim((string) ($data['page_slug'] ?? ''));
        $id = (int) ($data['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE map_markers SET title=:t, description=:d, x=:x, y=:y, icon=:i, page_slug=:s WHERE id=:id'
            );
            $stmt->execute(['t' => $title, 'd' => $desc, 'x' => $x, 'y' => $y, 'i' => $icon, 's' => $slug, 'id' => $id]);
            return $id;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO map_markers (title, description, x, y, icon, page_slug) VALUES (:t,:d,:x,:y,:i,:s)'
        );
        $stmt->execute(['t' => $title, 'd' => $desc, 'x' => $x, 'y' => $y, 'i' => $icon, 's' => $slug]);
        return (int) $pdo->lastInsertId();
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM map_markers WHERE id = ?')->execute([$id]);
    }
}
