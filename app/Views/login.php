<!DOCTYPE html>
<html>
<head>
    <title>CI4 Login System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">


	<div class="row justify-content-center">
	    <div class="col-md-4">
	        <div class="card p-4 shadow-sm">
	            <a class="btn btn-success w-100 mb-4" href="<?= esc(site_url('mlm'), 'attr') ?>">Open MLM Portal</a>
	            <h4 class="text-center mb-4">Marksheet Login</h4>

	            <?php if($session->getFlashdata('msg')): ?>
	                <div class="alert alert-danger"><?= $session->getFlashdata('msg') ?></div>
	            <?php endif; ?>

	            <form method="post" action="<?= $base_url . ('auth/login') ?>">
	                <div class="mb-3">
	                    <label>Username</label>
	                    <input type="text" name="username" class="form-control" required>
	                </div>
	                <div class="mb-3">
	                    <label>Password</label>
	                    <input type="password" name="password" class="form-control" required>
	                </div>
	                <button type="submit" class="btn btn-primary w-100">Login</button>
	            </form>
	        </div>
	    </div>
	</div>


</div>
</body>
</html>
