<?php if ($error = session()->getFlashdata('mlm_error')): ?>
    <p class="alert alert-danger" role="alert"><?= esc($error) ?></p>
<?php endif ?>
<?php if ($success = session()->getFlashdata('mlm_success')): ?>
    <p class="alert alert-success" role="status"><?= esc($success) ?></p>
<?php endif ?>
