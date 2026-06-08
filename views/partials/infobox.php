<?php
/**
 * Рендер инфобокса.
 * @var array $infobox  ['template','title','image','fields'=>[['label','value']]]
 */
if (empty($infobox)) {
    return;
}
$fields = $infobox['fields'] ?? [];
?>
<aside class="infobox" data-template="<?= e($infobox['template'] ?? '') ?>">
    <div class="infobox-header">
        <span class="infobox-template"><?= e($infobox['template'] ?? '') ?></span>
        <h2 class="infobox-title"><?= e($infobox['title'] ?? '') ?></h2>
    </div>
    <?php if (!empty($infobox['image'])): ?>
        <figure class="infobox-image">
            <img src="<?= e($infobox['image']) ?>" alt="<?= e($infobox['title'] ?? '') ?>">
        </figure>
    <?php endif; ?>
    <?php if ($fields): ?>
        <table class="infobox-fields">
            <tbody>
            <?php foreach ($fields as $f): ?>
                <?php if (trim((string)($f['label'] ?? '')) === '' && trim((string)($f['value'] ?? '')) === '') continue; ?>
                <tr>
                    <th><?= e($f['label'] ?? '') ?></th>
                    <td><?= e($f['value'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <div class="infobox-footer"><span class="infobox-seal">✦</span></div>
</aside>
