<?php $labels = [
    'school_route' => ['Route name', 'All routes'], 'school_class' => ['Class', 'All classes'],
    'school_section' => ['Section', 'All sections'], 'school_teacher' => ['Teacher', 'All teachers'],
    'school_student' => ['Student', 'All students'], 'school_subject' => ['Subject', 'All subjects'],
    'school_season' => ['Season', 'All seasons'], 'school_period_type' => ['Period type', 'All period types'],
    'school_transport' => ['Transport', 'All students'], 'school_fee_status' => ['Fee status', 'All fee statuses'],
]; ?>
<?php foreach ($options as $key => $choices): ?>
    <div class="col-md"><label><?= esc($labels[$key][0]) ?>
        <select name="<?= esc($key, 'attr') ?>">
            <option value=""><?= esc($labels[$key][1]) ?></option>
            <?php foreach ($choices as $value => $name): ?>
                <option value="<?= esc((string) $value, 'attr') ?>" <?= (string) $value === ($filters[$key] ?? '') ? 'selected' : '' ?>><?= esc($name) ?></option>
            <?php endforeach ?>
        </select>
    </label></div>
<?php endforeach ?>
