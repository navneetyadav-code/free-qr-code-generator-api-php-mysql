<?php
$success = \App\Core\Session::get('success');
$error = \App\Core\Session::get('error');
$errors = validation_errors();
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>
<?php if (is_array($errors) && $errors): ?>
    <div class="alert alert-danger">
        <strong>Please review the highlighted fields.</strong>
        <ul class="alert-list">
            <?php foreach ($errors as $fieldErrors): ?>
                <?php foreach ((array) $fieldErrors as $fieldError): ?>
                    <li><?= e($fieldError) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
