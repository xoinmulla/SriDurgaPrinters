
<?php
$pageTitle = 'Add Customer';
$currentPage = 'customers';
$formAction = '/customers/store';
$submitLabel = 'Save Customer';

require __DIR__ . '/../layouts/header.php';
?>

<div class="page-heading">

    <div>
        <h1>
            <a href="<?= BASE_URL ?>/customers"
               class="back-link">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            Add Customer
        </h1>

        <p>Create a new customer with contact and business details</p>
    </div>

</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
