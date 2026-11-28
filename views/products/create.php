
<?php

$formAction = '/products/store';
$submitLabel = 'Save Product';

require __DIR__ . '/../layouts/header.php';

?>

<div class="page-heading">
    <div>
        <h1>Add Product</h1>
        <p>Add a new printing product and set its price</p>
    </div>
</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
