<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/Regions-Branches.css" />

<div class="container-fluid">
    <?php include __DIR__ . '/master-data/information-sources.php'; ?>

    <div class="my-4"></div>

    <?php include __DIR__ . '/master-data/order-statuses.php'; ?>

    <div class="my-4"></div>

    <?php include __DIR__ . '/master-data/organization.php'; ?>

    <div class="my-4"></div>

    <?php include __DIR__ . '/master-data/visit-lookups.php'; ?>
</div>
<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>
<script src="<?= BASE_URL ?>build/js/ClientTable.js"></script>

<script src="<?= BASE_URL ?>build/js/pages/master-data-management.js"></script>
<script src="<?= BASE_URL ?>build/js/pages/visit-lookups.js"></script>