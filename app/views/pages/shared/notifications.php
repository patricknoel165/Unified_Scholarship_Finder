<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Notifications', 'Recent system messages and application updates.'); ?>
    <div class="grid gap-3">
        <?php if (empty($notifications)): ?><?php scholar_empty('No notifications yet.'); ?><?php endif; ?>
        <?php foreach (($notifications ?? []) as $notification): ?>
            <a class="uusf-card p-5 hover:border-teal-300" href="<?= scholar_url($notification['link'] ?: (($portal ?? 'student') . '/notifications')) ?>">
                <div class="flex flex-wrap items-start justify-between gap-3"><h2 class="font-black text-zinc-950"><?= scholar_h($notification['title']) ?></h2><span class="text-xs text-zinc-500"><?= scholar_h(scholar_date($notification['created_at'])) ?></span></div>
                <p class="mt-2 text-sm text-zinc-600"><?= scholar_h($notification['message']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>

