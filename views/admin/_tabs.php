<div class="ph"><h1>Yönetim</h1></div>
<nav class="chips">
  <?php foreach (['admin' => 'Genel & API', 'admin_data' => 'Arşiv verisi', 'admin_teams' => 'Takım eşleştirme', 'admin_members' => 'Üyeler', 'admin_settings' => 'Ayarlar'] as $k => $t): ?>
    <a class="chip <?= ($_GET['p'] ?? '') === $k ? 'on' : '' ?>" href="<?= url($k) ?>"><?= $t ?></a>
  <?php endforeach; ?>
</nav>
