<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$active_scholarships = array_values(array_filter($scholarships ?? [], static function ($scholarship) {
    return ($scholarship['status'] ?? '') !== 'archived';
}));
$archived_scholarships = array_values(array_filter($scholarships ?? [], static function ($scholarship) {
    return ($scholarship['status'] ?? '') === 'archived';
}));

$render_provider_table = static function ($rows, $csrf_field) {
    ?>
    <div class="uusf-table-wrap overflow-x-auto">
        <table class="uusf-table text-left">
            <thead><tr><th class="px-4 py-3">Scholarship</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3">Apps</th><th class="px-4 py-3">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $scholarship): ?>
                    <tr class="border-b border-zinc-100">
                        <td class="px-4 py-4"><p class="font-black text-zinc-950"><?= scholar_h($scholarship['title']) ?></p><p class="text-xs text-zinc-500"><?= scholar_h($scholarship['categories']) ?></p></td>
                        <td class="px-4 py-4 text-sm text-zinc-600"><?= scholar_h($scholarship['provider_name']) ?></td>
                        <td class="px-4 py-4"><?= scholar_status_badge($scholarship['status']) ?></td>
                        <td class="px-4 py-4 text-sm"><?= scholar_h(scholar_date($scholarship['deadline'])) ?></td>
                        <td class="px-4 py-4 text-sm"><?= (int) $scholarship['application_count'] ?></td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap gap-2">
                                <a class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" href="<?= scholar_url('provider/scholarship/edit/' . $scholarship['scholarship_id']) ?>">Edit</a>
                                <?php foreach (['close' => 'Close', 'archive' => 'Archive', 'resubmit' => 'Resubmit'] as $action => $label): ?><form method="post"><?= $csrf_field ?><input type="hidden" name="scholarship_id" value="<?= (int) $scholarship['scholarship_id'] ?>"><input type="hidden" name="action" value="<?= $action ?>"><button class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs" type="submit"><?= $label ?></button></form><?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
};
?>

    <?php scholar_header('My Scholarships', 'Create and manage scholarships submitted by your organization.', '<a class="uusf-btn uusf-btn-primary" href="' . scholar_url('provider/scholarship/new') . '">Add scholarship</a>'); ?>

    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-black text-zinc-950">Active Scholarships</h2>
                <p class="mt-1 text-sm text-zinc-600">Open, pending, rejected, and closed scholarships stay here while you are still managing them.</p>
            </div>
            <?php if (!empty($archived_scholarships)): ?><a class="uusf-btn uusf-btn-outline" href="#archived-scholarships">Archived section</a><?php endif; ?>
        </div>
        <?php if (empty($active_scholarships)): ?><?php scholar_empty('No active scholarships found.'); ?><?php else: ?><?php $render_provider_table($active_scholarships, $csrf_field); ?><?php endif; ?>
    </section>

    <?php if (!empty($archived_scholarships)): ?>
        <section class="mt-8" id="archived-scholarships">
            <div class="mb-4">
                <h2 class="text-xl font-black text-zinc-950">Archived Scholarships</h2>
                <p class="mt-1 text-sm text-zinc-600">Archived scholarships are hidden from applicants but kept here for reference and future status changes.</p>
            </div>
            <?php $render_provider_table($archived_scholarships, $csrf_field); ?>
        </section>
    <?php endif; ?>
