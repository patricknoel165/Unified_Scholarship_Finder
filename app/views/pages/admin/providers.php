<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Manage Providers', 'Approve or reject provider registrations.'); ?>
    <?php if (empty($providers)): ?>
        <?php scholar_empty('No provider registrations found.'); ?>
    <?php else: ?>
        <div class="grid gap-4">
            <?php foreach ($providers as $provider): ?>
                <article class="uusf-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-black text-zinc-950"><?= scholar_h($provider['provider_name']) ?></h2>
                            <p class="text-sm text-zinc-500"><?= scholar_h(ucfirst($provider['provider_type']) . ' - ' . ($provider['account_email'] ?: 'No linked account')) ?></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <?= scholar_status_badge($provider['status']) ?>
                            <?php if (!empty($provider['account_status'])): ?>
                                <?= scholar_status_badge($provider['account_status']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="mt-3 max-w-4xl text-sm text-zinc-600"><?= scholar_h($provider['description'] ?: 'No provider description submitted.') ?></p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <a class="rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white hover:bg-zinc-800" href="<?= scholar_url('admin/provider/' . (int) $provider['provider_id']) ?>">View</a>
                        <form method="post" class="flex flex-wrap items-center gap-2">
                            <?= $csrf_field ?>
                            <input type="hidden" name="provider_id" value="<?= (int) $provider['provider_id'] ?>">
                            <input class="min-w-64 rounded-md border border-zinc-300 px-3 py-2 text-sm" name="admin_remarks" placeholder="Remarks" value="<?= scholar_h($provider['admin_remarks']) ?>">
                            <?php foreach (['approve' => 'Approve', 'reject' => 'Reject', 'activate' => 'Activate', 'deactivate' => 'Deactivate'] as $action => $label): ?>
                                <button class="uusf-btn uusf-btn-outline min-h-8 px-3 py-1.5 text-xs hover:bg-zinc-100" name="action" value="<?= $action ?>" type="submit"><?= $label ?></button>
                            <?php endforeach; ?>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
