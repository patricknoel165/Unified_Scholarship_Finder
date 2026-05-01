<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <section class="uusf-card mx-auto grid max-w-5xl overflow-hidden lg:grid-cols-[0.9fr_1.1fr]">
        <div class="hidden lg:block">
            <img class="h-full min-h-[560px] w-full object-cover" src="https://images.pexels.com/photos/8093033/pexels-photo-8093033.jpeg" alt="Library study table">
        </div>
        <form method="post" class="p-6 sm:p-10">
            <?= $csrf_field ?>
            <span class="uusf-badge bg-teal-50 text-teal-800 ring-teal-200">Shared role login</span>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-zinc-950">Open your portal</h1>
            <label class="uusf-label mt-8">Email
                <input class="uusf-input mt-2" type="email" name="email" required>
            </label>
            <label class="uusf-label mt-4">Password
                <input class="uusf-input mt-2" type="password" name="password" required>
            </label>
            <label class="mt-4 flex items-center gap-2 text-sm text-zinc-600">
                <input type="checkbox" name="remember_me"> Remember me
            </label>
            <button class="uusf-btn uusf-btn-primary mt-6 w-full py-3" type="submit">Log in</button>
            <div class="mt-5 flex flex-wrap justify-center gap-4 text-sm">
                <a class="font-bold text-teal-700 hover:text-teal-800" href="<?= scholar_url('register') ?>">Student registration</a>
                <a class="font-bold text-teal-700 hover:text-teal-800" href="<?= scholar_url('provider/register') ?>">Provider registration</a>
                <a class="font-bold text-zinc-600 hover:text-zinc-900" href="<?= scholar_url('forgot-password') ?>">Forgot password</a>
            </div>
        </form>
    </section>

