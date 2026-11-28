
<?php
$pageTitle = 'Edit Customer';
$currentPage = 'customers';
$formAction = '/customers/update';
$submitLabel = 'Update Customer';

require __DIR__ . '/../layouts/header.php';
?>
<style>

.back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    margin-right: 8px;
    border-radius: 9px;
    background: white;
    border: 1px solid var(--border);
    color: var(--text);
    font-size: 14px;
    vertical-align: middle;
}

.back-link:hover {
    color: var(--primary);
    background: var(--primary-light);
}

</style>
<div class="page-heading">

    <div>
        <h1>
            <a href="<?= BASE_URL ?>/customers"
               class="back-link">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            Edit Customer
        </h1>

        <p>Update existing customer information</p>
    </div>

</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
