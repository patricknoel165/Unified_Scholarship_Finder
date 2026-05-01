<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Student Dashboard', 'Your profile completion, recommended scholarships, saved opportunities, and alerts.'); ?>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php scholar_stat_card('Profile completion', ($profile_completion ?? 0) . '%', 'finish profile for better matches'); ?>
        <?php scholar_stat_card('Saved scholarships', (int) ($stats['saved_count'] ?? 0)); ?>
        <?php scholar_stat_card('Applications', (int) ($stats['application_count'] ?? 0)); ?>
        <?php scholar_stat_card('Deadlines soon', (int) ($stats['deadlines_soon'] ?? 0), 'next 14 days'); ?>
    </div>
    <div class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section>
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-xl font-black text-zinc-950">Recommended scholarships</h2>
                <a class="text-sm font-bold text-teal-700" href="<?= scholar_url('student/matched') ?>">View all matches</a>
            </div>
            <div class="grid gap-4">
                <?php if (empty($recommended)): ?><?php scholar_empty('No recommended scholarships yet.'); ?><?php endif; ?>
                <?php foreach (($recommended ?? []) as $scholarship): ?>
                    <?php scholar_scholarship_card($scholarship, 'student/scholarship/', $csrf_field, true, 'student/dashboard'); ?>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="space-y-6">
            <div class="uusf-card p-5">
                <h2 class="text-lg font-black text-zinc-950">Notifications</h2>
                <div class="mt-4 space-y-3">
                    <?php if (empty($notifications)): ?><p class="text-sm text-zinc-500">No notifications yet.</p><?php endif; ?>
                    <?php foreach (($notifications ?? []) as $notification): ?>
                        <a class="block rounded-md border border-zinc-200 p-3 text-sm hover:bg-stone-50" href="<?= scholar_url($notification['link'] ?: 'student/notifications') ?>">
                            <span class="font-bold text-zinc-900"><?= scholar_h($notification['title']) ?></span>
                            <span class="block text-zinc-500"><?= scholar_h($notification['message']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="uusf-card p-5">
                <h2 class="text-lg font-black text-zinc-950">Announcements</h2>
                <div class="mt-4 space-y-3">
                    <?php foreach (($announcements ?? []) as $announcement): ?>
                        <div class="text-sm"><p class="font-bold text-zinc-900"><?= scholar_h($announcement['title']) ?></p><p class="text-zinc-500"><?= scholar_h($announcement['content']) ?></p></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>

