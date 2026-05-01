<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php $support_email = defined('CONTACT_TO_ADDRESS') && CONTACT_TO_ADDRESS !== '' ? CONTACT_TO_ADDRESS : (defined('MAIL_FROM_ADDRESS') && MAIL_FROM_ADDRESS !== '' ? MAIL_FROM_ADDRESS : 'support@unifiedscholarshipfinder.com'); ?>
    <?php scholar_header('Contact', 'Get help with scholarships, account access, documents, and applications.'); ?>
    <div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <section class="uusf-card p-6">
            <h2 class="text-lg font-black text-zinc-950">Support details</h2>
            <p class="mt-3 text-sm text-zinc-600">Email: <?= scholar_h($support_email) ?></p>
            <p class="mt-1 text-sm text-zinc-600">Office: Scholarship and Financial Assistance Desk</p>
            <p class="mt-4 text-sm text-zinc-600">Students can ask about profile matching, document uploads, saved scholarships, and application status. Scholarship organizations can also contact support for listing and account questions.</p>
        </section>
        <form method="post" class="uusf-card p-6">
            <?= $csrf_field ?>
            <label class="uusf-label">Name
                <input class="mt-2 uusf-input" name="name" required>
            </label>
            <label class="mt-4 uusf-label">Email
                <input class="mt-2 uusf-input" type="email" name="email" required>
            </label>
            <label class="mt-4 uusf-label">Message
                <textarea class="mt-2 uusf-input" name="message" rows="5" required></textarea>
            </label>
            <button class="mt-5 uusf-btn uusf-btn-primary px-5 py-3" type="submit">Send message</button>
        </form>
    </div>
