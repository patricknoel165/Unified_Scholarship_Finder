<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Provider Dashboard', 'Scholarship posting summary and recent applicants.'); ?>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php scholar_stat_card('Total posted', (int) ($stats['total_scholarships'] ?? 0)); ?>
        <?php scholar_stat_card('Open', (int) ($stats['open_scholarships'] ?? 0)); ?>
        <?php scholar_stat_card('Pending approval', (int) ($stats['pending_scholarships'] ?? 0)); ?>
        <?php scholar_stat_card('Applications', (int) ($stats['applications_received'] ?? 0)); ?>
    </div>
    <section class="mt-8">
        <?php scholar_header('Recent Applicants', 'Latest submissions for your scholarships.', '<a class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white" href="' . scholar_url('provider/scholarship/new') . '">Create scholarship</a>'); ?>
        <?php $applications = $recent ?? []; include APP_DIR . 'views/partials/application_rows.php'; ?>
    </section>

