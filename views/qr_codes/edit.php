<div class="page-intro">
    <p class="eyebrow">Edit QR code</p>
    <h3>Edit <?= e($qrCode['name']) ?></h3>
    <p>Update the destination, appearance, and protection settings without changing the existing QR identity.</p>
</div>

<?php require base_path('views/qr_codes/form.php'); ?>
