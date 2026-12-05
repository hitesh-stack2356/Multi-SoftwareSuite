<style>
  body {
    background-color: #f8fafc;
  }
  .form-container {
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    max-width: 900px;
    margin: 40px auto;
  }
  .form-header {
    text-align: center;
    margin-bottom: 25px;
  }
  .form-header h2 {
    color: #007bff;
    font-weight: bold;
  }
  .subject-table th, .subject-table td {
    vertical-align: middle;
    text-align: center;
  }
  .btn-custom {
    width: 200px;
  }
</style>

<div class="form-container">
  
  <div class="form-header">
    <h2>Student Marksheet Entry</h2>
    <p><?= isset($row) ? 'Update' : 'Fill' ?> in student details and marks below</p>
  </div>

  <!--  CI4 Form URL -->
  <form action="<?= base_url('marksheet/save') ?>" method="post">
    
    <?php if (isset($row->student_id)): ?>
      <input type="hidden" name="student_id" value="<?= esc($row->student_id) ?>">
    <?php endif; ?>

    <!-- Student Details -->
    <div class="row mb-4">
      <div class="col-md-6 mb-3">
        <label for="studentName" class="form-label">Student Name</label>
        <input type="text" class="form-control" id="studentName" name="student_name" value="<?= isset($row->student_name) ? esc($row->student_name) : '' ?>" placeholder="Enter student name" required>
      </div>
      <div class="col-md-6 mb-6">
        <label for="rollNo" class="form-label">Roll No</label>
        <input type="text" class="form-control" id="rollNo" name="roll_no" value="<?= isset($row->roll_no) ? esc($row->roll_no) : '' ?>" placeholder="Enter roll number" required>
      </div>
    </div>

    <div class="row mb-4">
      <div class="col-md-6 mb-3">
        <label for="section" class="form-label">Section</label>
        <input type="text" class="form-control" id="section" name="section" value="<?= isset($row->section) ? esc($row->section) : '' ?>" placeholder="e.g. A">
      </div>
      <div class="col-md-6 mb-3">
        <label for="class" class="form-label">Class</label>
        <input type="text" class="form-control" id="class" name="class" value="<?= isset($row->class) ? esc($row->class) : '' ?>" placeholder="e.g. 10th Grade" required>
      </div>
    </div>

    <div class="text-center mt-4">
      <button type="submit" class="btn btn-<?= isset($row) ? 'warning' : 'success' ?> btn-custom">
        <?= isset($row) ? 'UPDATE' : 'ADD' ?> DATA
      </button>
    </div>
  </form>
</div>
