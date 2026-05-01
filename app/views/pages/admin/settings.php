<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

$config_rows = [
    ['System name', 'Unified Scholarship Finder'],
    ['Application URL', $app_url ?: 'Not configured'],
    ['Support email', $contact_email ?: 'Not configured'],
    ['Mail sender', $mail_sender ?: 'Not configured'],
];
?>

    <?php scholar_header('Admin Settings', 'Current system configuration used for public contact and email delivery.'); ?>
    <section class="max-w-2xl uusf-card p-6">
        <h2 class="text-lg font-black text-zinc-950">Configuration summary</h2>
        <p class="mt-2 text-sm text-zinc-600">These values are managed in the system configuration and are shown here for admin reference.</p>
        <div class="mt-5 divide-y divide-zinc-100">
            <?php foreach ($config_rows as $row): ?>
                <div class="grid gap-1 py-3 text-sm sm:grid-cols-[180px_1fr]">
                    <span class="font-bold text-zinc-500"><?= scholar_h($row[0]) ?></span>
                    <span class="font-semibold text-zinc-900"><?= scholar_h($row[1]) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
