<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Provider Profile', 'Organization details shown on scholarship pages.'); ?>
    <form method="post" class="grid gap-4 uusf-card p-6 sm:grid-cols-2">
        <?= $csrf_field ?>
        <label class="uusf-label">Organization name<input class="mt-2 uusf-input" name="provider_name" value="<?= scholar_h($provider['provider_name']) ?>" required></label>
        <label class="uusf-label">Provider type<select class="mt-2 uusf-input" name="provider_type"><?php foreach (['government', 'private', 'school', 'ngo', 'foundation', 'other'] as $type): ?><option value="<?= $type ?>"<?= scholar_selected($provider['provider_type'], $type) ?>><?= scholar_h(ucfirst($type)) ?></option><?php endforeach; ?></select></label>
        <label class="uusf-label">Contact person<input class="mt-2 uusf-input" name="contact_person" value="<?= scholar_h($provider['contact_person']) ?>"></label>
        <label class="uusf-label">Email<input class="mt-2 uusf-input" type="email" name="email" value="<?= scholar_h($provider['email']) ?>"></label>
        <label class="uusf-label">Phone<input class="mt-2 uusf-input" name="phone_number" value="<?= scholar_h($provider['phone_number']) ?>"></label>
        <label class="uusf-label">Website<input class="mt-2 uusf-input" name="website_url" value="<?= scholar_h($provider['website_url']) ?>"></label>
        <label class="uusf-label sm:col-span-2">Address<input class="mt-2 uusf-input" name="address" value="<?= scholar_h($provider['address']) ?>"></label>
        <label class="uusf-label sm:col-span-2">Description<textarea class="mt-2 uusf-input" name="description" rows="4"><?= scholar_h($provider['description']) ?></textarea></label>
        <div class="sm:col-span-2"><button class="uusf-btn uusf-btn-primary px-5 py-3" type="submit">Save profile</button></div>
    </form>
