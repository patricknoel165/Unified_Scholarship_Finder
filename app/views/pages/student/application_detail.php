<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Application Details', $application['application_code']); ?>
    <div class="grid gap-6 lg:grid-cols-[1fr_0.9fr]">
        <section class="uusf-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-xl font-black text-zinc-950"><?= scholar_h($application['title']) ?></h2><p class="text-sm text-zinc-500"><?= scholar_h($application['provider_name']) ?></p></div>
                <?= scholar_status_badge($application['status']) ?>
            </div>
            <p class="mt-4 text-sm text-zinc-600"><strong>Submitted:</strong> <?= scholar_h(scholar_date($application['submitted_at'])) ?></p>
            <p class="mt-2 text-sm text-zinc-600"><strong>Reviewer remarks:</strong> <?= scholar_h($application['remarks'] ?: 'No remarks yet.') ?></p>
            <?php if (in_array($application['status'], ['submitted', 'under_review'], true)): ?>
                <form method="post" class="mt-5"><?= $csrf_field ?><button class="rounded-md border border-rose-200 px-4 py-2 text-sm font-bold text-rose-700" type="submit">Withdraw application</button></form>
            <?php endif; ?>
            <h3 class="mt-6 text-lg font-black text-zinc-950">Submitted documents</h3>
            <div class="mt-3 grid gap-3">
                <?php foreach ($documents as $document): ?>
                    <div class="rounded-md border border-zinc-200 p-3 text-sm">
                        <div class="flex flex-wrap justify-between gap-2"><strong><?= scholar_h($document['document_name']) ?></strong><?= scholar_status_badge($document['status']) ?></div>
                        <a class="mt-2 inline-flex font-bold text-teal-700" target="_blank" href="<?= scholar_asset($document['file_path']) ?>"><?= scholar_h($document['original_name']) ?></a>
                        <?php if (!empty($document['remarks'])): ?><p class="mt-2 text-zinc-600"><?= scholar_h($document['remarks']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <aside class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Status timeline</h2>
            <div class="mt-4 space-y-4">
                <?php foreach ($history as $event): ?><div class="border-l-2 border-teal-600 pl-4"><p class="font-bold text-zinc-950"><?= scholar_h(ucwords(str_replace('_', ' ', $event['new_status']))) ?></p><p class="text-sm text-zinc-500"><?= scholar_h(scholar_date($event['created_at'])) ?> &middot; <?= scholar_h($event['email'] ?: 'System') ?></p><p class="text-sm text-zinc-600"><?= scholar_h($event['remarks']) ?></p></div><?php endforeach; ?>
            </div>
        </aside>
    </div>
