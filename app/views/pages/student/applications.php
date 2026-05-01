<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('My Applications', 'Track submitted applications and reviewer remarks.'); ?>
    <?php if (empty($applications)): ?><?php scholar_empty('You have not submitted any applications yet.'); ?><?php else: ?>
        <div class="uusf-table-wrap overflow-x-auto">
            <table class="uusf-table text-left">
                <thead><tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Scholarship</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Submitted</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Action</th></tr></thead>
                <tbody><?php foreach ($applications as $application): ?><tr class="border-b border-zinc-100"><td class="px-4 py-4 font-bold"><?= scholar_h($application['application_code']) ?></td><td class="px-4 py-4"><?= scholar_h($application['title']) ?></td><td class="px-4 py-4 text-sm text-zinc-600"><?= scholar_h($application['provider_name']) ?></td><td class="px-4 py-4 text-sm"><?= scholar_h(scholar_date($application['submitted_at'])) ?></td><td class="px-4 py-4"><?= scholar_status_badge($application['status']) ?></td><td class="px-4 py-4"><a class="text-sm font-bold text-teal-700" href="<?= scholar_url('student/application/' . $application['application_id']) ?>">View</a></td></tr><?php endforeach; ?></tbody>
            </table>
        </div>
    <?php endif; ?>

