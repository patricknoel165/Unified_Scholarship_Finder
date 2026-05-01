<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Provider Pending Approval', 'Admin must approve provider accounts before posting scholarships.'); ?>
    <section class="max-w-3xl rounded-lg border border-amber-200 bg-amber-50 p-6 text-amber-900">
        <h2 class="text-xl font-black"><?= scholar_h($provider['provider_name'] ?? 'Provider account') ?></h2>
        <p class="mt-2">Status: <?= scholar_h(ucfirst($provider['status'] ?? 'pending')) ?></p>
        <p class="mt-2"><?= scholar_h($provider['admin_remarks'] ?: 'Your registration summary is saved and waiting for admin review.') ?></p>
        <a class="mt-5 inline-flex rounded-md bg-zinc-950 px-4 py-2 text-sm font-bold text-white" href="<?= scholar_url('logout') ?>">Logout</a>
    </section>

