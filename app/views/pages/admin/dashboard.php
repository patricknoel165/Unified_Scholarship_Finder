<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Admin Dashboard', 'Users, providers, scholarship approvals, applications, reports, and activity.'); ?>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php scholar_stat_card('Students', (int) ($stats['students'] ?? 0)); ?>
        <?php scholar_stat_card('Providers', (int) ($stats['providers'] ?? 0), (int) ($stats['pending_providers'] ?? 0) . ' pending'); ?>
        <?php scholar_stat_card('Scholarships', (int) ($stats['scholarships'] ?? 0), (int) ($stats['pending_scholarships'] ?? 0) . ' pending'); ?>
        <?php scholar_stat_card('Applications', (int) ($stats['applications'] ?? 0)); ?>
    </div>

    <section id="reports" class="mt-8 scroll-mt-6">
        <div class="mb-4">
            <h2 class="text-xl font-black text-zinc-950">Reports</h2>
            <p class="mt-1 text-sm text-zinc-600">Scholarship activity, application progress, and student engagement.</p>
        </div>
        <?php include APP_DIR . 'views/partials/report_cards.php'; ?>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section><h2 class="mb-4 text-xl font-black text-zinc-950">Recent applications</h2><?php $applications = $recent_applications ?? []; include APP_DIR . 'views/partials/application_rows.php'; ?></section>
        <section class="uusf-card p-5"><h2 class="text-xl font-black text-zinc-950">Recent activities</h2><div class="mt-4 space-y-3"><?php foreach (($activities ?? []) as $activity): ?><div class="text-sm"><p class="font-bold text-zinc-950"><?= scholar_h($activity['action']) ?></p><p class="text-zinc-500"><?= scholar_h($activity['description']) ?></p><p class="text-xs text-zinc-400"><?= scholar_h($activity['email'] ?: 'System') ?> &middot; <?= scholar_h(scholar_date($activity['created_at'])) ?></p></div><?php endforeach; ?></div></section>
    </div>

    <script src="<?= scholar_asset('assets/js/chart.umd.js') ?>"></script>
    <script src="<?= scholar_asset('assets/js/report-charts.js') ?>"></script>

