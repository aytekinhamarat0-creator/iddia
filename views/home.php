<?php require __DIR__ . '/_live_signals.php'; ?>
<nav class="dsel">
  <?php foreach ($days as $x): ?><a href="<?= h(url('home', ['d' => $x])) ?>" class="<?= $gd === $x ? 'on' : '' ?>"><?= h(rel_day($x)) ?><?php if ($sigN[$x] !== null): ?><b><?= $sigN[$x] ?></b><?php endif; ?></a><?php endforeach; ?>
</nav>
<?php require __DIR__ . '/_signals.php'; ?>
