<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="mx-auto max-w-xl uusf-card p-6 sm:p-10">
        <h1 class="text-3xl font-black text-zinc-950">Verify OTP</h1>
        <?php if (!empty($error)): ?>
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800"><?= scholar_h($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($status)): ?>
            <div class="mt-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-800"><?= scholar_h($status) ?></div>
        <?php endif; ?>
        <form method="post" class="mt-6">
            <?= $csrf_field ?>
            <label class="uusf-label">Enter OTP
                <input class="mt-2 uusf-input" type="number" name="otp" required>
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Verify OTP</button>
            <div class="mt-4">
                <a class="text-sm font-bold text-teal-700" href="<?= scholar_url('forgot-password') ?>">Request New OTP</a>
            </div>
        </form>
    </section>
