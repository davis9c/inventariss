<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title) ?></title>
    <style>
        @page { margin: 32px 34px 42px 34px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; line-height: 1.4; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .subtitle { color: #555; font-size: 10px; margin-bottom: 14px; }
        .meta { color: #555; font-size: 9px; margin-bottom: 14px; }
        .clear { clear: both; }
        .photo { float: right; margin: 0 0 10px 16px; }
        .photo img { max-width: 180px; max-height: 140px; border: 1px solid #ccc; padding: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .details th { width: 26%; text-align: left; font-weight: normal; color: #444; padding: 4px 8px 4px 0; vertical-align: top; }
        .details td { padding: 4px 0; vertical-align: top; word-wrap: break-word; }
        .section-title { font-size: 11px; font-weight: bold; margin: 14px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #999; }
        .data th { background: #eee; border: 1px solid #999; padding: 5px 6px; text-align: left; font-size: 9px; }
        .data td { border: 1px solid #bbb; padding: 5px 6px; vertical-align: top; word-wrap: break-word; }
        .data tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .empty { color: #666; font-style: italic; padding: 6px 0; }
    </style>
</head>
<body>

    <h1><?= esc($title) ?></h1>
    <div class="subtitle"><?= esc($itemLabel) ?> &middot; Inventaris</div>

    <?php if (! empty($image)): ?>
        <div class="photo">
            <img src="<?= esc($image, 'attr') ?>" alt="Foto barang">
        </div>
    <?php endif; ?>

    <table class="details">
        <?php foreach ($details as $label => $value): ?>
            <tr>
                <th><?= esc($label) ?></th>
                <td><?= nl2br(esc((string) $value)) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <div class="clear"></div>

    <div class="meta">Dicetak: <?= esc($generatedAt) ?></div>

    <?php foreach ($sections as $section): ?>
        <div class="section-title"><?= esc($section['title']) ?></div>

        <?php if (empty($section['rows'])): ?>
            <div class="empty">Belum ada data.</div>
        <?php else: ?>
            <table class="data">
                <thead>
                    <tr>
                        <?php foreach ($section['columns'] as $column): ?>
                            <th><?= esc($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($section['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $cell): ?>
                                <td><?= nl2br(esc((string) $cell)) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endforeach; ?>
</body>
</html>
