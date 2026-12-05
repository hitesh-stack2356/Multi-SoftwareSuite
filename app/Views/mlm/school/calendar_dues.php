<?php
// Hinglish: ye partial sabhi enrolled students ka fee overview aur EMI due dates dikhata hai.
// Controller yahan ready-made summary bhejta hai; view ka kaam sirf readable table banana hai.
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$dueFilter = service('request')->getGet('due_status');
$choices = ['overdue' => 'Overdue', 'today' => 'Due today', 'upcoming' => 'Upcoming'];
$formatDate = static fn (?string $date): string => \App\Models\Mlm\MlmOperations::orderDate($date ?? '') ?: '—';
?>
<?php if ($calendarTab === 'overview'): ?>
<section class="card p-3 mb-4">
    <h2 class="h5">Student fee overview</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Student</th><th>Course</th><th>Joining date</th><th>Total fee (₹)</th><th>Paid (₹)</th><th>Balance (₹)</th><th>Earliest unpaid due</th></tr></thead>
            <tbody>
                <?php foreach ($calendarDues['students'] as $student): ?>
                    <tr>
                        <?php if (isset($student['admission'])): ?>
                            <td><a href="<?= esc(site_url('mlm/modules/lms/student-courses') . '?view=' . (int) $student['admission'] . '&fee_screen=schedule', 'attr') ?>"><?= esc($student['student'] ?: 'Student admission') ?></a></td>
                            <td><?= esc($student['course'] ?: '—') ?></td>
                            <td><?= esc($formatDate($student['joining'])) ?></td>
                            <td><?= number_format($student['total'] / 100, 2) ?></td>
                            <td><?= number_format($student['paid'] / 100, 2) ?></td>
                            <td><?= number_format(max(0, $student['total'] - $student['paid']) / 100, 2) ?></td>
                            <td><?= $student['total'] > 0 && $student['paid'] >= $student['total'] ? 'Fully paid' : ($student['has_schedule'] ? esc($formatDate($student['next_due'])) : 'Schedule needed') ?></td>
                        <?php else: ?>
                            <td><a href="<?= esc(site_url('mlm/modules/lms/students') . '?view=' . (int) $student['student_id'], 'attr') ?>"><?= esc($student['student']) ?></a></td>
                            <td colspan="6">No course admission yet</td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if ($calendarDues['students'] === []): ?><tr><td colspan="7">No students added yet.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
<?php else: ?>
<section class="card p-3 mb-4">
    <h2 class="h5">Student installment due dates</h2>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-end mb-2">
        <input type="hidden" name="calendar_tab" value="dues">
        <label class="mb-0">Due status<select name="due_status">
            <option value="">All unpaid installments</option>
            <?php foreach ($choices as $key => $name): ?><option value="<?= $key ?>" <?= $dueFilter === $key ? 'selected' : '' ?>><?= $name ?></option><?php endforeach ?>
        </select></label>
        <button class="btn btn-primary">Filter due dates</button>
    </form>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Student</th><th>Course</th><th>EMI</th><th>Due date</th><th>Balance (₹)</th><th>Status</th></tr></thead>
            <tbody>
                <?php $shown = false; foreach ($calendarDues['dues'] as $due): ?>
                    <?php
                    $state = $due['date'] < $today ? 'overdue' : ($due['date'] === $today ? 'today' : 'upcoming');
                    if (is_string($dueFilter) && isset($choices[$dueFilter]) && $dueFilter !== $state) {
                        continue;
                    }
                    $shown = true;
                    ?>
                    <tr>
                        <td><a href="<?= esc(site_url('mlm/modules/lms/student-courses') . '?view=' . (int) $due['admission'] . '&fee_screen=schedule&installment=' . (int) $due['number'], 'attr') ?>"><?= esc($due['student'] ?: 'Student admission') ?></a></td>
                        <td><?= esc($due['course']) ?></td><td><?= (int) $due['number'] ?></td>
                        <td><?= esc(\App\Models\Mlm\MlmOperations::orderDate($due['date'])) ?></td>
                        <td><?= number_format($due['balance'] / 100, 2) ?></td>
                        <td><span class="badge <?= $state === 'overdue' ? 'text-bg-danger' : ($state === 'today' ? 'text-bg-warning' : 'text-bg-secondary') ?>"><?= $choices[$state] ?></span></td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $shown): ?><tr><td colspan="6">No matching installment dues.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif ?>
