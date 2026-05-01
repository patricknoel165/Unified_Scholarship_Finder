<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Account Settings', 'Update email, contact number, and password.'); ?>
    <form method="post" class="max-w-2xl uusf-card p-6">
        <?= $csrf_field ?>
        <label class="uusf-label">Email<input class="mt-2 uusf-input" type="email" name="email" value="<?= scholar_h($user['email']) ?>" required></label>
        <label class="mt-4 uusf-label">Phone number<input class="mt-2 uusf-input" name="phone_number" value="<?= scholar_h($user['phone_number']) ?>"></label>
        <label class="mt-4 uusf-label">New password<input class="mt-2 uusf-input" type="password" name="password"></label>
        <label class="mt-4 uusf-label">Confirm new password<input class="mt-2 uusf-input" type="password" name="password_confirmation"></label>
        <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save settings</button>
    </form>

