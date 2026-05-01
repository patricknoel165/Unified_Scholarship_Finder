<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$chart_json_flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
$chart_palette = ['#0f766e', '#0891b2', '#d97706', '#e11d48', '#52525b', '#16a34a', '#2563eb', '#9333ea'];
$format_report_label = static function ($value, $key) {
    $label = trim((string) $value);
    if ($label === '') {
        return 'Unspecified';
    }

    return $key === 'status' ? ucwords(str_replace('_', ' ', $label)) : $label;
};
$report_cards = [
    [
        'id' => 'applications-status-chart',
        'title' => 'Applications by status',
        'description' => 'Current application decisions and review progress.',
        'type' => 'doughnut',
        'rows' => $application_statuses ?? [],
        'label_key' => 'status',
        'empty' => 'No application records yet.',
    ],
    [
        'id' => 'scholarships-status-chart',
        'title' => 'Scholarships by status',
        'description' => 'Scholarships grouped by review and publication state.',
        'type' => 'bar',
        'rows' => $scholarship_statuses ?? [],
        'label_key' => 'status',
        'empty' => 'No scholarship records yet.',
    ],
    [
        'id' => 'scholarships-category-chart',
        'title' => 'Scholarships by category',
        'description' => 'Category coverage across submitted scholarship programs.',
        'type' => 'horizontalBar',
        'rows' => $categories ?? [],
        'label_key' => 'category_name',
        'empty' => 'No scholarship categories found.',
    ],
    [
        'id' => 'most-saved-chart',
        'title' => 'Most saved scholarships',
        'description' => 'Scholarships students are saving for later review.',
        'type' => 'horizontalBar',
        'rows' => $most_saved ?? [],
        'label_key' => 'title',
        'empty' => 'No saved scholarship activity yet.',
    ],
    [
        'id' => 'most-viewed-chart',
        'title' => 'Most viewed scholarships',
        'description' => 'Scholarship pages receiving the most student attention.',
        'type' => 'horizontalBar',
        'rows' => $most_viewed ?? [],
        'label_key' => 'title',
        'empty' => 'No scholarship views recorded yet.',
    ],
];
?>

<div class="grid gap-6 xl:grid-cols-2">
    <?php foreach ($report_cards as $report): ?>
        <?php
            $rows = array_values($report['rows']);
            $labels = [];
            $values = [];
            foreach ($rows as $row) {
                $labels[] = $format_report_label($row[$report['label_key']] ?? '', $report['label_key']);
                $values[] = (int) ($row['total'] ?? 0);
            }
            $total = array_sum($values);
            $chart_payload = [
                'canvasId' => $report['id'],
                'type' => $report['type'],
                'labels' => $labels,
                'values' => $values,
                'colors' => $chart_palette,
                'datasetLabel' => 'Total',
            ];
        ?>
        <section class="uusf-card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-zinc-950"><?= scholar_h($report['title']) ?></h2>
                    <p class="mt-1 text-sm text-zinc-500"><?= scholar_h($report['description']) ?></p>
                </div>
                <span class="rounded-md border border-zinc-200 bg-stone-50 px-3 py-2 text-xs font-black uppercase text-zinc-500">Total <?= scholar_h(number_format($total)) ?></span>
            </div>

            <?php if ($total === 0): ?>
                <div class="mt-5 rounded-md border border-dashed border-zinc-300 bg-stone-50 px-4 py-8 text-center text-sm font-semibold text-zinc-500">
                    <?= scholar_h($report['empty']) ?>
                </div>
            <?php else: ?>
                <div class="mt-5 h-72">
                    <canvas id="<?= scholar_h($report['id']) ?>" role="img" aria-label="<?= scholar_h($report['title']) ?>"></canvas>
                </div>
                <script type="application/json" data-report-chart-data><?= json_encode($chart_payload, $chart_json_flags) ?></script>
            <?php endif; ?>

            <div class="mt-5 space-y-2">
                <?php if (empty($rows)): ?>
                    <div class="rounded-md bg-stone-50 px-3 py-2 text-sm text-zinc-500"><?= scholar_h($report['empty']) ?></div>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $label = $format_report_label($row[$report['label_key']] ?? '', $report['label_key']); ?>
                        <div class="flex items-center justify-between gap-4 rounded-md bg-stone-50 px-3 py-2 text-sm">
                            <span class="min-w-0 truncate text-zinc-700"><?= scholar_h($label) ?></span>
                            <strong class="shrink-0 text-zinc-950"><?= scholar_h(number_format((int) ($row['total'] ?? 0))) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
