
<?php

$formAction = '/products/update';
$submitLabel = 'Update Product';

require __DIR__ . '/../layouts/header.php';

?>

<div class="page-heading">
    <div>
        <h1>Edit Product</h1>
        <p>Update product information and pricing</p>
    </div>
</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
