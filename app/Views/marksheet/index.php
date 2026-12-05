<style>
  body {
    background-color: #f8fafc;
  }

  .table-container {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    max-width: 1200px;
    margin: 50px auto;
  }

  .table-container h2 {
    text-align: center;
    color: #007bff;
    margin-bottom: 20px;
    font-weight: bold;
  }

  table th {
    background-color: #007bff;
    color: white;
  }
</style>

<div class="table-container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2>Student Details</h2></div>
    <div class="w-50">
      <?php if (!empty(session()->getFlashdata('msg'))): ?>
        <div class="alert <?= session()->getFlashdata('msg_class'); ?> alert-dismissible fade show" role="alert">
          <?= session()->getFlashdata('msg'); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>
    </div>
    <div><a href="<?= base_url('marksheet/form') ?>" class="btn btn-success">ADD</a></div>
  </div>

  <table class="table table-bordered table-hover align-middle text-center">
    <thead><tr><th>Sr. No</th><th>Name</th><th>Roll No</th><th>Class</th><th>Section</th><th>Action</th></tr></thead>
    <tbody>
      <?php if (!empty($result)): ?>
        <?php foreach ($result as $row): ?>
          <tr>
            <td><?= esc($row->student_id) ?></td><td><?= esc($row->student_name) ?></td><td><?= esc($row->roll_no) ?></td><td><?= esc($row->class) ?></td><td><?= esc($row->section) ?></td>
            <td><a href="<?= base_url('marksheet/form/' . $row->student_id) ?>" class="btn btn-warning btn-sm">Edit</a>
              <a href="<?= base_url('marksheet/delete/' . $row->student_id) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this record?')">Delete</a></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="6" class="text-center text-muted">No student records found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
