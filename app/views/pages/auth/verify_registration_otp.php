<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="mx-auto max-w-xl uusf-card p-6 sm:p-10">
        <p class="text-sm font-black uppercase text-teal-700">Email verification</p>
        <h1 class="mt-2 text-3xl font-black text-zinc-950">Verify your email</h1>
        <?php if (!empty($pending_email)): ?>
            <p class="mt-3 text-sm leading-6 text-zinc-600">Enter the OTP sent to <?= scholar_h($pending_email) ?>.</p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800"><?= scholar_h($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($status)): ?>
            <div class="mt-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-800"><?= scholar_h($status) ?></div>
        <?php endif; ?>

        <form method="post" class="mt-6">
            <?= $csrf_field ?>
            <input type="hidden" name="action" value="verify">
            <label class="uusf-label">Enter OTP
                <input class="mt-2 uusf-input" type="number" name="otp" inputmode="numeric" autocomplete="one-time-code" required>
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Verify OTP</button>
        </form>

        <form method="post" class="mt-4">
            <?= $csrf_field ?>
            <input type="hidden" name="action" value="resend">
            <button class="text-sm font-bold text-teal-700 hover:text-teal-800" type="submit">Request New OTP</button>
        </form>
    </section>
