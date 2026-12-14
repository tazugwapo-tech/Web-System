<?php
require __DIR__ . '/app/boot.php';

$user = require_role('patient');

$results = many('SELECT id, test_name, file_name, released_at FROM lab_results WHERE patient_id = ? ORDER BY released_at DESC', [$user['id']]);

page_top('Lab results', 'lab-results.php');
?>
<div class="head"><div><h1>Lab results</h1><p class="dim">Results appear here once the laboratory releases them.</p></div></div>
<section class="card">
    <table class="grid">
        <thead><tr><th>Released</th><th>Test</th><th></th></tr></thead>
        <tbody>
        <?php if (!$results): ?><tr><td colspan="3" class="dim">No results yet.</td></tr><?php endif; ?>
        <?php foreach ($results as $lab): ?>
            <tr>
                <td class="nowrap"><?= e(when($lab['released_at'], 'M j, Y')) ?></td>
                <td><?= e($lab['test_name']) ?></td>
                <?php // ⚠ BUG-02: a direct link into a public folder. The names count up (LAB-2026-0001.pdf, -0002…) and the web server sends them to anyone. ?>
                <td><a class="btn btn-soft btn-sm" href="uploads/lab-results/<?= e($lab['file_name']) ?>" target="_blank" rel="noopener">Open PDF</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php page_end();
