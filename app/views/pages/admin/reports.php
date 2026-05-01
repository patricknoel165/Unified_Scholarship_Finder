<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');
?>

    <?php scholar_header('Reports', 'Scholarship activity, application progress, and engagement summaries.'); ?>
    <?php include APP_DIR . 'views/partials/report_cards.php'; ?>
    <script src="<?= scholar_asset('assets/js/chart.umd.js') ?>"></script>
    <script src="<?= scholar_asset('assets/js/report-charts.js') ?>"></script>
