<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="mx-auto max-w-xl uusf-card p-6 sm:p-10">
        <h1 class="text-3xl font-black text-zinc-950">Forgot Password</h1>
        <form method="post" class="mt-6">
            <?= $csrf_field ?>
            <label class="uusf-label">Email Address
                <input class="mt-2 uusf-input" type="email" name="email" required>
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Send OTP</button>
            <div class="mt-4">
                <a class="text-sm font-bold text-teal-700" href="<?= scholar_url('login') ?>">Back to Login</a>
            </div>
        </form>
    </section>
