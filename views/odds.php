<?php if ($mode === 'an'): require __DIR__ . '/_analysis.php'; else: ?>
<div class="ph"><h1>Oran arama</h1><p>Bir maç seç ya da oranları kendin yaz; aynı oranlarla oynanmış maçlar nasıl bitmiş gör.</p></div>
<form class="oq" method="get">
  <input type="hidden" name="p" value="odds">
  <?php foreach (['o1' => '1', 'ox' => 'X', 'o2' => '2', 'oov' => '2,5 Ü', 'oun' => '2,5 A'] as $k => $lb): ?>
    <label><span><?= $lb ?></span><input name="<?= $k ?>" inputmode="decimal" placeholder="–" <?= in_array($k, ['o1', 'o2'], true) ? 'required' : '' ?>></label>
  <?php endforeach; ?>
  <button class="btn primary">Ara</button>
</form>
<?php require __DIR__ . '/_matchlist.php'; ?>
<?php endif; ?>
