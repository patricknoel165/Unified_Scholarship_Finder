<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="mx-auto max-w-xl uusf-card p-6 sm:p-10">
        <h1 class="text-3xl font-black text-zinc-950">Reset Password</h1>
        <?php if (!empty($error)): ?>
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800"><?= scholar_h($error) ?></div>
        <?php endif; ?>
        <form method="post" class="mt-6">
            <?= $csrf_field ?>
            <label class="uusf-label">
                New password
                <input class="mt-2 uusf-input" type="password" name="password" required autocomplete="new-password">
            </label>
            <label class="mt-4 uusf-label">
                Confirm Password
                <input class="mt-2 uusf-input" type="password" name="confirm_password" required autocomplete="new-password">
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Reset Password</button>
        </form>
    </section>
