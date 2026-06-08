<?php

declare(strict_types=1);

/**
 * Тонкая обёртка над PDO/SQLite со схемой и начальными данными.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $fresh = !file_exists(DB_PATH);
            self::$pdo = new PDO('sqlite:' . DB_PATH);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::migrate();
            if ($fresh) {
                self::seed();
            }
        }
        return self::$pdo;
    }

    private static function migrate(): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS pages (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            slug        TEXT UNIQUE NOT NULL,
            title       TEXT NOT NULL,
            content     TEXT NOT NULL DEFAULT '',
            infobox     TEXT NOT NULL DEFAULT '',
            theme       TEXT NOT NULL DEFAULT 'parchment',
            excerpt     TEXT NOT NULL DEFAULT '',
            created_at  TEXT NOT NULL,
            updated_at  TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS collections (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            slug        TEXT UNIQUE NOT NULL,
            name        TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            icon        TEXT NOT NULL DEFAULT '📜',
            page_slugs  TEXT NOT NULL DEFAULT '[]',
            created_at  TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS images (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            filename      TEXT NOT NULL,
            original_name TEXT NOT NULL,
            mime          TEXT NOT NULL,
            bytes         INTEGER NOT NULL,
            width         INTEGER NOT NULL DEFAULT 0,
            height        INTEGER NOT NULL DEFAULT 0,
            uploaded_at   TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS map_markers (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            title       TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            x           REAL NOT NULL,
            y           REAL NOT NULL,
            icon        TEXT NOT NULL DEFAULT 'city',
            page_slug   TEXT NOT NULL DEFAULT ''
        );
        SQL;

        self::$pdo->exec($sql);
    }

    private static function seed(): void
    {
        $now = date('c');
        $pdo = self::$pdo;

        $infoboxRealm = json_encode([
            'template' => 'Локация',
            'title'    => 'Королевство Вэлдмор',
            'image'    => '',
            'fields'   => [
                ['label' => 'Тип',       'value' => 'Королевство'],
                ['label' => 'Столица',   'value' => 'Среброшпиль'],
                ['label' => 'Правитель', 'value' => 'Королева Элисандра'],
                ['label' => 'Население', 'value' => '≈ 2 400 000'],
                ['label' => 'Валюта',    'value' => 'Золотой грифон'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $infoboxHero = json_encode([
            'template' => 'Персонаж',
            'title'    => 'Королева Элисандра',
            'image'    => '',
            'fields'   => [
                ['label' => 'Раса',      'value' => 'Полуэльф'],
                ['label' => 'Титул',     'value' => 'Хранительница Рассвета'],
                ['label' => 'Дом',       'value' => 'Дом Среброкрылых'],
                ['label' => 'Оружие',    'value' => 'Клинок Зари «Аурелин»'],
                ['label' => 'Статус',    'value' => 'Жива'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $stmt = $pdo->prepare(
            'INSERT INTO pages (slug, title, content, infobox, theme, excerpt, created_at, updated_at)
             VALUES (:slug, :title, :content, :infobox, :theme, :excerpt, :c, :u)'
        );

        $stmt->execute([
            'slug'    => 'velemir',
            'title'   => 'Королевство Вэлдмор',
            'content' => '<h2>Обзор</h2><p><strong>Вэлдмор</strong> — древнее королевство, раскинувшееся меж Сребряных гор и Сумеречного моря. Основанное беженцами Первой Эпохи, оно стало оплотом света в тёмные времена.</p><h2>История</h2><p>После падения Империи Тысячи Башен разрозненные кланы объединились под знаменем Дома Среброкрылых. Так зародилось королевство, чьи шпили видны за десятки лиг.</p><blockquote>«Пока горит маяк Среброшпиля — надежда не угаснет.»</blockquote><h2>География</h2><p>Земли богаты лесами, реками и залежами лунного серебра, из которого куют легендарные клинки.</p>',
            'infobox' => $infoboxRealm,
            'theme'   => 'parchment',
            'excerpt' => 'Древнее королевство меж Сребряных гор и Сумеречного моря.',
            'c'       => $now,
            'u'       => $now,
        ]);

        $stmt->execute([
            'slug'    => 'elisandra',
            'title'   => 'Королева Элисандра',
            'content' => '<h2>Биография</h2><p><strong>Элисандра Среброкрылая</strong> — нынешняя королева Вэлдмора, прозванная Хранительницей Рассвета за победу над Тенью Морхольда.</p><h2>Легендарный клинок</h2><p>Её меч <em>Аурелин</em> выкован из лунного серебра и пылает золотым светом в час нужды.</p>',
            'infobox' => $infoboxHero,
            'theme'   => 'royal',
            'excerpt' => 'Правительница Вэлдмора, Хранительница Рассвета.',
            'c'       => $now,
            'u'       => $now,
        ]);

        $stmt->execute([
            'slug'    => 'aurelin',
            'title'   => 'Клинок Зари «Аурелин»',
            'content' => '<h2>Описание</h2><p><strong>Аурелин</strong> — артефактный меч, выкованный архимагами Первой Эпохи. В руках достойного он рассекает саму тьму.</p>',
            'infobox' => json_encode([
                'template' => 'Артефакт',
                'title'    => 'Аурелин',
                'image'    => '',
                'fields'   => [
                    ['label' => 'Тип',      'value' => 'Длинный меч'],
                    ['label' => 'Материал', 'value' => 'Лунное серебро'],
                    ['label' => 'Редкость', 'value' => 'Артефакт'],
                    ['label' => 'Владелец', 'value' => 'Королева Элисандра'],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'theme'   => 'arcane',
            'excerpt' => 'Артефактный меч из лунного серебра.',
            'c'       => $now,
            'u'       => $now,
        ]);

        $cstmt = $pdo->prepare(
            'INSERT INTO collections (slug, name, description, icon, page_slugs, created_at)
             VALUES (:slug, :name, :desc, :icon, :pages, :c)'
        );
        $cstmt->execute([
            'slug'  => 'koroli-i-geroi',
            'name'  => 'Короли и герои',
            'desc'  => 'Великие личности, чьи имена вписаны в историю Этории.',
            'icon'  => '👑',
            'pages' => json_encode(['elisandra'], JSON_UNESCAPED_UNICODE),
            'c'     => $now,
        ]);
        $cstmt->execute([
            'slug'  => 'legendarnye-artefakty',
            'name'  => 'Легендарные артефакты',
            'desc'  => 'Предметы силы, которые ищут и страшатся.',
            'icon'  => '⚔️',
            'pages' => json_encode(['aurelin'], JSON_UNESCAPED_UNICODE),
            'c'     => $now,
        ]);
        $cstmt->execute([
            'slug'  => 'zemli-i-korolevstva',
            'name'  => 'Земли и королевства',
            'desc'  => 'Карта известного мира и его держав.',
            'icon'  => '🏰',
            'pages' => json_encode(['velemir'], JSON_UNESCAPED_UNICODE),
            'c'     => $now,
        ]);

        $mstmt = $pdo->prepare(
            'INSERT INTO map_markers (title, description, x, y, icon, page_slug)
             VALUES (:t, :d, :x, :y, :i, :s)'
        );
        $markers = [
            ['Среброшпиль', 'Столица королевства Вэлдмор.', 32.0, 38.0, 'capital', 'velemir'],
            ['Сумеречное море', 'Туманные воды на востоке.', 70.0, 55.0, 'water', ''],
            ['Сребряные горы', 'Источник лунного серебра.', 20.0, 22.0, 'mountain', ''],
            ['Морхольд', 'Павшая крепость, обитель Тени.', 58.0, 76.0, 'ruin', ''],
            ['Древолесье', 'Дом лесных эльфов.', 48.0, 30.0, 'forest', ''],
        ];
        foreach ($markers as $m) {
            $mstmt->execute(['t' => $m[0], 'd' => $m[1], 'x' => $m[2], 'y' => $m[3], 'i' => $m[4], 's' => $m[5]]);
        }
    }
}
