<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header($heading, $subheading); ?>
    <div class="mb-4 flex flex-wrap gap-2"><?php foreach (['' => 'All', 'submitted' => 'Submitted', 'under_review' => 'Under review', 'shortlisted' => 'Shortlisted', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label): ?><a class="uusf-btn <?= ($status ?? '') === $value ? 'uusf-btn-primary' : 'uusf-btn-outline' ?>" href="<?= scholar_url($base_path) . ($value !== '' ? '?status=' . $value : '') ?>"><?= scholar_h($label) ?></a><?php endforeach; ?></div>
    <?php include APP_DIR . 'views/partials/application_rows.php'; ?>

