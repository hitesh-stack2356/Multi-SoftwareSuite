<div class="row workspace-metrics">
    <?php $colors = ['bg-voilet', 'bg-primary-blue', 'bg-rose', 'bg-sunset']; ?>
    <?php foreach (array_keys($metrics) as $index => $name): ?>
        <div class="col-12 col-sm-6 col-xl">
            <div class="card radius-15 <?= $colors[$index % count($colors)] ?>">
                <div class="card-body">
                    <h2 class="mb-1 text-white"><?= esc((string) $metrics[$name]) ?></h2>
                    <p class="mb-0 text-white"><?= esc($name) ?></p>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
