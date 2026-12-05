<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Generate School Certificate</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('public/assets/syndash/css2/app.css'), 'attr') ?>">
    <?= view('mlm/shared/styles') ?>
</head>
<body>
<div class="wrapper syndash-workspace school-full-width">
    <?= view('mlm/shared/navigation/syndash_navigation', compact('account', 'company') + ['screen' => 'school-certificates', 'hideSidebar' => true]) ?>
    <div class="page-wrapper"><main class="page-content school-page-content">
        <?= view('mlm/shared/navigation/module_tabs', compact('account') + ['screen' => 'school-certificates', 'moduleLabel' => 'School']) ?>
        <div class="page-heading">
            <h1>School certificates &amp; awards</h1>
            <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/modules/school'), 'attr') ?>">Back to School</a>
        </div>
        <?= view('mlm/shared/notices') ?>
        <section class="card p-4 mb-4" id="school-results" aria-labelledby="bulk-marksheets-heading">
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
                <div>
                    <h2 id="bulk-marksheets-heading" class="h5 mb-1">Generate marksheets from Excel</h2>
                    <p class="muted mb-0">Upload one row per subject. Repeated rows for the same student, exam and session become one saved result and marksheet.</p>
                </div>
                <a class="btn btn-outline-primary" href="<?= esc(site_url('mlm/school/certificates/template'), 'attr') ?>">Download Excel template</a>
            </div>
            <form method="post" enctype="multipart/form-data" action="<?= esc(site_url('mlm/school/certificates/bulk'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="record-fields">
                    <label>Excel workbook (.xlsx) or Excel CSV (.csv)
                        <input type="file" name="marksheet_file" accept=".xlsx,.csv" required>
                        <small>Include roll number, student name, admission number, class, section, exam, academic session, subject, marks and maximum marks. Student details and subjects must match School Admissions and School → Exams.</small>
                    </label>
                    <div class="d-flex align-items-end"><button class="btn btn-primary" type="submit">Upload &amp; Generate All Marksheets</button></div>
                </div>
                <p class="muted small mt-3 mb-0">The system creates one saved document per student and exam, with a unique number, total, grade and PASS / FAIL result. Each subject needs at least 35% for the student to pass.</p>
            </form>
        </section>
        <form class="card p-4" id="school-document-form" method="post" action="<?= esc(site_url('mlm/school/certificates/generate'), 'attr') ?>">
            <?= csrf_field() ?>
            <div class="record-fields">
                <label>Document type
                    <select name="document_type" required>
                        <?php foreach ($types as $key => $label): ?>
                            <option value="<?= esc($key, 'attr') ?>" <?= old('document_type') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                    <small>Game certificates are available only for students marked Participated in School → Games &amp; sports. Class 10 and 12 board certificates must be issued by the relevant board.</small>
                </label>
                <label>Document title <input name="document_title" maxlength="160" value="<?= esc(old('document_title', '', false), 'attr') ?>" placeholder="Uses the selected document type if blank"></label>
                <label>Document number <input name="document_number" maxlength="60" pattern="[A-Za-z0-9][A-Za-z0-9/._-]{1,59}" value="<?= esc(old('document_number', '', false), 'attr') ?>" placeholder="Leave blank to assign automatically"><small>Manual numbers must be unique. Automatic numbers are saved and printed on the document.</small></label>
                <label data-school-class>Class
                    <select name="school_class">
                        <option value="">Choose a class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= esc($class, 'attr') ?>" <?= old('school_class', $selectedStudent['class'] ?? '') === $class ? 'selected' : '' ?>><?= esc($class) ?></option>
                        <?php endforeach ?>
                    </select>
                    <small>Class and section come from the student’s school admission.</small>
                </label>
                <label data-school-section>Section <select name="school_section"></select></label>
                <label><span data-recipient-label>Student</span>
                    <select name="recipient" required data-selected="<?= esc(old('recipient', $selectedStudent['id'] ?? '', false), 'attr') ?>"></select>
                    <small data-recipient-help></small>
                </label>
                <label data-marksheet-meta hidden>Roll number <input name="roll_number" inputmode="numeric" maxlength="6" pattern="[0-9]{1,6}" value="<?= esc(old('roll_number', '', false), 'attr') ?>" disabled></label>
                <label data-marksheet-meta hidden>Academic session <input name="academic_session" maxlength="32" placeholder="2026-27" value="<?= esc(old('academic_session', '', false), 'attr') ?>" disabled></label>
                <label><span data-detail-label>Recognition</span>
                    <textarea class="form-control" name="document_detail" maxlength="500" rows="3"><?= esc(old('document_detail', '', false)) ?></textarea>
                </label>
                <label data-marks hidden>Subject marks
                    <div class="table-responsive"><table class="directory marksheet-subject-grid"><thead><tr><th>Subject</th><th>Marks obtained</th><th>Maximum marks</th></tr></thead><tbody data-subject-rows></tbody></table></div>
                    <input type="hidden" name="marks" value="<?= esc(old('marks', '', false), 'attr') ?>">
                    <small>Subjects load from this class’s timetable and exam setup. Enter marks for each listed subject.</small>
                    <p class="muted mb-0" data-subject-empty hidden>Add this class’s subjects in School → Timetable or School → Exams first.</p>
                </label>
            </div>
            <div><button class="btn btn-primary" type="submit">Generate &amp; Save Document</button></div>
        </form>
        <section class="card p-4 mt-4" aria-labelledby="issued-documents-heading">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <div><h2 id="issued-documents-heading" class="h5 mb-1">School results &amp; issued documents</h2><p class="muted mb-0">Results and their numbered marksheets are saved together here. Reprint any school document.</p></div>
            </div>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th>Document number</th><th>Type</th><th>Recipient</th><th>Class / section</th><th>Roll no.</th><th>Grade / result</th><th>Issued</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($issuedDocuments as $issued): ?>
                        <tr>
                            <?php $issuedDetails = json_decode((string) $issued['details'], true) ?: []; $issuedFacts = $issuedDetails['facts'] ?? []; ?>
                            <td><?= esc($issued['document_number'] ?: '—') ?></td>
                            <td><?= esc($types[$issued['document_type']] ?? $issued['title']) ?></td>
                            <td><?= esc($issued['recipient_name']) ?></td>
                            <td><?= esc(trim(($issued['class_name'] ?? '') . ' · ' . ($issued['section_name'] ?? ''), ' ·') ?: '—') ?></td>
                            <td><?= esc($issuedFacts['Roll number'] ?? '—') ?></td>
                            <td><?= esc(trim(($issuedFacts['Grade'] ?? '') . ' · ' . ($issuedFacts['Result'] ?? ''), ' ·') ?: '—') ?></td>
                            <td><?= esc(\App\Models\Mlm\MlmOperations::orderDate(substr($issued['issued_at'], 0, 10))) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= esc(site_url('mlm/school/certificates/print/' . (int) $issued['id']), 'attr') ?>">View / Print</a></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($issuedDocuments === []): ?><tr><td colspan="8">No school documents issued yet.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </section>
        <script>
        (() => {
            const form = document.getElementById('school-document-form');
            const students = <?= json_encode(array_values($students), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            const sportsParticipants = <?= json_encode(array_values($sportsParticipants), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            const teachers = <?= json_encode($teachers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            const subjectsByClass = <?= json_encode($subjectsByClass, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            const {document_type: type, school_class: schoolClass, school_section: section, recipient, document_detail: detail, marks, roll_number: rollNumber, academic_session: academicSession} = form.elements;
            const recipientLabel = form.querySelector('[data-recipient-label]');
            const recipientHelp = form.querySelector('[data-recipient-help]');
            const detailLabel = form.querySelector('[data-detail-label]');
            const subjectRows = form.querySelector('[data-subject-rows]');
            const subjectEmpty = form.querySelector('[data-subject-empty]');
            const marksTable = form.querySelector('.marksheet-subject-grid');
            const savedMarks = new Map((marks.value || '').split(/\r?\n/).filter(Boolean).map(line => {
                const [name, obtained, maximum] = line.split('|').map(value => value.trim());
                return [name, {obtained, maximum}];
            }));
            const serializeMarks = () => {
                marks.value = [...subjectRows.querySelectorAll('tr')].map(row => {
                    const subject = row.dataset.subject;
                    const values = row.querySelectorAll('input');
                    return subject + ' | ' + values[0].value + ' | ' + values[1].value;
                }).filter(line => line.split('|').slice(1).every(value => value.trim() !== '')).join('\n');
            };
            const renderSubjects = () => {
                subjectRows.replaceChildren();
                const subjects = subjectsByClass[schoolClass.value] || [];
                subjects.forEach(subject => {
                    const tr = document.createElement('tr');
                    tr.dataset.subject = subject.name;
                    const saved = savedMarks.get(subject.name) || {};
                    const name = document.createElement('th');
                    name.scope = 'row';
                    name.textContent = subject.name;
                    tr.append(name);
                    [['obtained', 'Marks obtained', '0'], ['maximum', 'Maximum marks', String(subject.maximum || 100)]].forEach(([key, label, fallback]) => {
                        const cell = document.createElement('td');
                        const input = document.createElement('input');
                        input.type = 'number';
                        input.min = '0';
                        input.max = key === 'maximum' ? '10000' : String(subject.maximum || 10000);
                        input.step = '0.01';
                        input.required = true;
                        input.disabled = type.value !== 'marksheet';
                        input.value = saved[key] || fallback;
                        input.setAttribute('aria-label', label + ': ' + subject.name);
                        input.addEventListener('input', serializeMarks);
                        cell.append(input);
                        tr.append(cell);
                    });
                    subjectRows.append(tr);
                });
                marksTable.hidden = subjects.length === 0;
                subjectEmpty.hidden = subjects.length !== 0;
                serializeMarks();
            };
            const update = (savedRecipient = recipient.value, savedSection = section.value) => {
                const teacher = ['teacher', 'teacher_experience'].includes(type.value);
                const marksheet = type.value === 'marksheet';
                const sports = type.value === 'sports';
                const classmates = students.filter(student => student.class === schoolClass.value);
                const peopleForClass = sports
                    ? sportsParticipants.filter(person => person.class === schoolClass.value)
                    : classmates.filter(person => type.value !== 'school' || ![10, 12].includes(Number(person.grade_level)));
                section.replaceChildren(new Option('All sections', ''), ...[...new Set(peopleForClass.map(person => person.section).filter(Boolean))]
                    .map(value => new Option(value, value)));
                if ([...section.options].some(option => option.value === savedSection)) section.value = savedSection;
                const people = teacher ? teachers : peopleForClass.filter(person => !section.value || person.section === section.value);
                recipient.replaceChildren(new Option(teacher ? 'Choose a teacher' : 'Choose a student', ''), ...people.map(person => new Option(
                    teacher ? person.title : sports
                        ? [person.name, person.code, person.class, person.section, person.sport, person.event].filter(Boolean).join(' · ')
                        : [person.name, person.code, person.section].filter(Boolean).join(' · '), person.id
                )));
                if ([...recipient.options].some(option => option.value === savedRecipient)) recipient.value = savedRecipient;
                form.querySelector('[data-school-class]').hidden = teacher;
                form.querySelector('[data-school-section]').hidden = teacher;
                schoolClass.required = !teacher;
                recipientLabel.textContent = teacher ? 'Teacher' : 'Student';
                recipientHelp.textContent = people.length ? '' : (teacher ? 'Add teachers in School → Teachers.' : sports
                    ? 'Add a student as Participated in School → Games & sports first.'
                    : type.value === 'school' && [10, 12].includes(Number(schoolClass.selectedOptions[0]?.textContent.match(/\d+/)?.[0]))
                        ? 'Class 10 and 12 board certificates are issued by the relevant board.'
                        : 'Select a class with students enrolled in School → Admissions.');
                form.querySelector('[data-marks]').hidden = !marksheet;
                form.querySelectorAll('[data-marksheet-meta]').forEach(label => {
                    label.hidden = !marksheet;
                    const input = label.querySelector('input');
                    input.disabled = !marksheet;
                    input.required = marksheet;
                });
                rollNumber.disabled = !marksheet;
                academicSession.disabled = !marksheet;
                marks.disabled = !marksheet;
                marksTable.querySelectorAll('input').forEach(input => input.disabled = !marksheet);
                subjectEmpty.hidden = !marksheet || (subjectsByClass[schoolClass.value] || []).length > 0;
                detail.required = marksheet || teacher;
                detailLabel.textContent = marksheet ? 'Exam name' : (type.value === 'teacher_experience' ? 'Employment period / experience' : (teacher ? 'Award / recognition' : (sports ? 'Additional recognition (optional)' : 'Recognition')));
                renderSubjects();
            };
            [type, schoolClass, section].forEach(control => control.addEventListener('change', () => update()));
            update(recipient.dataset.selected, <?= json_encode(old('school_section', $selectedStudent['section'] ?? '', false), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        })();
        </script>
    </main></div>
</div>
</body>
</html>
