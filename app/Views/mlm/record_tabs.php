<nav class="nav record-view-tabs mb-3" aria-label="Record views">
    <?php foreach (['' => 'Current', 'archived' => 'Bin', 'all' => 'All records'] as $key => $label): ?>
        <a class="btn <?= $selectedView === $key ? 'btn-primary' : 'btn-outline-secondary' ?>"
            <?= $selectedView === $key ? 'aria-current="page"' : '' ?>
            href="<?= esc($listUrl . ($key === '' ? '' : (str_contains($listUrl, '?') ? '&' : '?') . $viewParam . '=' . $key), 'attr') ?>"><?= $label ?></a>
    <?php endforeach ?>
</nav>
