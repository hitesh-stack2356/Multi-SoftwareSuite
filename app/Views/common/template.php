<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Student Marksheet System') ?></title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <style>
    body {
      background-color: #f8fafc;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    .navbar {
      background-color: #007bff !important;
    }

    .navbar-brand, .nav-link, .navbar-text {
      color: white !important;
    }

    .navbar-brand:hover {
      color: #f1f1f1 !important;
    }

    .logout-btn {
      border: 1px solid white;
      color: white !important;
      padding: 5px 12px;
      border-radius: 6px;
      text-decoration: none;
      transition: 0.3s;
    }

    .logout-btn:hover {
      background-color: white;
      color: #007bff !important;
    }

    footer {
      margin-top: 50px;
      background: #f1f1f1;
      text-align: center;
      padding: 15px 0;
      color: #555;
    }
  </style>
</head>
<body>

  <!--  Navbar -->
  <nav class="navbar navbar-expand-lg">
    <div class="container">
      <a class="navbar-brand fw-bold" href="<?= base_url('marksheet') ?>">Marksheet Dashboard</a>
      
      <div class="ms-auto d-flex align-items-center">
        <?php if (session()->get('username')): ?>
          <span class="navbar-text me-3">
             Welcome, <strong><?= esc(session()->get('username')) ?></strong>
          </span>
          <a href="<?= base_url('auth/logout') ?>" class="logout-btn">Logout</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <!--  Main Content Area -->
  <main class="container my-4">
   <?= view($main_content) ?>
  </main>

  <!--  Footer -->
  <footer>
    <p>© <?= date('Y') ?> Student Marksheet System | Built with  in CodeIgniter 4 </p>
  </footer>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
