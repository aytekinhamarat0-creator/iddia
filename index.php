<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$p = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'sheet')) ?: 'sheet';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) csrf_check();

if (!in_array($p, ['login', 'register', 'logout'], true)) {
    Auth::requireUser();
    Auth::touch();
    // Cron kurulmamış olsa da veri güncel kalsın (en fazla dakikada bir kontrol)
    if (in_array($p, ['sheet', 'today', 'matches', 'match', 'odds_feed'], true) && strtotime((string)setting('tick_at', '2000-01-01')) < time() - 60) {
        setting_set('tick_at', date('Y-m-d H:i:s'));
        Sync::tick();
    }
}

/** Bir günün maçları + analizleri */
function day_data(string $day): array
{
    $codes = array_keys(leagues());
    if (!$codes) return [];
    $fx = DB::all('SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND league_code IN (' . DB::in($codes) . ') ORDER BY kickoff, league_code',
        array_merge([$day . ' 00:00:00', $day . ' 23:59:59'], $codes));
    $out = [];
    foreach ($fx as $f) {
        if (is_void($f)) continue;
        $a = Engine::cached($f);
        if ($f['api_id'] > 0 && !is_done($f) && !is_live($f)) Tracker::record($f, 'main', $a['best']['k'], $a['best']['p'], $a['best']['odd']);
        $out[] = ['f' => $f, 'a' => $a];
    }
    return $out;
}

try {
switch ($p) {

case 'login':
    if (Auth::user()) redirect(url());
    $err = $post ? Auth::login((string)($_POST['u'] ?? ''), (string)($_POST['pw'] ?? '')) : null;
    if ($post && !$err) redirect(url());
    view('auth', ['err' => $err, 'tab' => 'login', 'code' => ''], 'layout_auth');
    break;

case 'register':
    if (Auth::user()) redirect(url());
    $code = strtoupper(trim((string)($_POST['code'] ?? $_GET['code'] ?? '')));
    $err = $post ? Auth::register($code, trim((string)($_POST['u'] ?? '')), (string)($_POST['pw'] ?? '')) : null;
    if ($post && !$err) { flash('Hoş geldin! Üyeliğin aktif.'); redirect(url()); }
    view('auth', ['err' => $err, 'tab' => ($post || $code) ? 'register' : 'login', 'code' => $code], 'layout_auth');
    break;

case 'logout':
    session_destroy();
    redirect(url('login'));

case 'today':
    $day = date('Y-m-d');
    $rows = day_data($day);
    $tops = [];
    foreach ($rows as $r) {
        if (is_done($r['f']) || is_live($r['f'])) continue;
        if ($tp = Engine::topPick($r['a'])) $tops[] = $r + ['t' => $tp];
    }
    usort($tops, fn($x, $y) => $y['t']['p'] <=> $x['t']['p']);
    $tops = array_slice($tops, 0, 5);
    foreach ($tops as $r) if ($r['f']['api_id'] > 0) Tracker::record($r['f'], 'top', $r['t']['k'], $r['t']['p'], $r['t']['odd']);
    $perf = Tracker::stats(30, 'top');
    view('today', compact('rows', 'tops', 'perf', 'day'));
    break;

case 'matches':
    $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? $_GET['d'] : date('Y-m-d');
    $rows = day_data($day);
    view('matches', compact('rows', 'day'));
    break;

case 'match':
    $f = DB::one('SELECT * FROM fixtures WHERE api_id=?', [(int)($_GET['id'] ?? 0)]);
    if (!$f) { view('message', ['title' => 'Maç bulunamadı', 'msg' => 'Bu maç kaydı yok.']); break; }
    $a = Engine::analyze($f);
    $before = substr($f['kickoff'], 0, 10);
    $fh = Stats::form($f['home_id'] ? (int)$f['home_id'] : null, 10, $before);
    $fa = Stats::form($f['away_id'] ? (int)$f['away_id'] : null, 10, $before);
    $sh = Stats::summary($fh, $f['home_id'] ? (int)$f['home_id'] : null);
    $sa = Stats::summary($fa, $f['away_id'] ? (int)$f['away_id'] : null);
    $h2h = Stats::h2h($f['home_id'] ? (int)$f['home_id'] : null, $f['away_id'] ? (int)$f['away_id'] : null);
    $hist = DB::all('SELECT * FROM odds_history WHERE fixture_id=? ORDER BY taken_at', [$f['api_id']]);
    $x = Expert::report($f, $a, $sh, $sa, $h2h);
    $live = is_live($f) ? GoalModel::live($a['lam']['h'], $a['lam']['a'], $f) : null;
    view('match', compact('f', 'a', 'fh', 'fa', 'sh', 'sa', 'h2h', 'hist', 'x', 'live'));
    break;

case 'sheet':
    $codes = array_keys(leagues());
    $list = $codes ? DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND status NOT IN ('FT','AET','PEN','PST','CANC') AND league_code IN (" . DB::in($codes) . ') ORDER BY (o1 IS NULL), kickoff',
        array_merge([date('Y-m-d H:i:s', strtotime('-2 hours')), date('Y-m-d 23:59:59', strtotime('+3 days'))], $codes)) : [];
    $manual = isset($_GET['o1']) && !isset($_GET['id']);
    if ($manual) {
        $num = fn($k) => (float)str_replace(',', '.', (string)($_GET[$k] ?? ''));
        $f = ['api_id' => 0, 'league_code' => '', 'kickoff' => '', 'home_name' => 'Elle girilen', 'away_name' => 'oranlar', 'status' => 'NS',
              'o1' => $num('o1') ?: null, 'ox' => $num('ox') ?: null, 'o2' => $num('o2') ?: null, 'oov' => $num('oov') ?: null, 'oun' => $num('oun') ?: null, 'oby' => null, 'obn' => null];
    } else {
        $id = (int)($_GET['id'] ?? 0);
        $f = $id ? DB::one('SELECT * FROM fixtures WHERE api_id=?', [$id]) : ($list[0] ?? null);
        // Oranı olmayan maç (ör. openfootball fikstürü): oranlar elle girilir
        if ($f && empty($f['o1']) && isset($_GET['o1'])) {
            $num = fn($k) => (float)str_replace(',', '.', (string)($_GET[$k] ?? ''));
            foreach (['o1', 'ox', 'o2', 'oov', 'oun'] as $k) $f[$k] = $num($k) ?: null;
            $f['typed'] = true;
        }
    }
    $o = Sheet::options($_GET, $f);
    $rows = $f && !empty($f['o1']) ? Sheet::rows($f, $o) : [];
    $sum = Sheet::summary($rows);
    $mv = OddsMove::of($list);
    view('sheet', compact('list', 'f', 'o', 'rows', 'sum', 'manual', 'mv'));
    break;

case 'odds_feed':
    $fx = OddsMove::bulletin();
    json_out(['t' => date('H:i:s'), 'f' => OddsMove::of($fx)]);

case 'performance':
    $days = (int)($_GET['days'] ?? 30);
    if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;
    $kind = in_array($_GET['k'] ?? '', ['top', 'main'], true) ? $_GET['k'] : 'top';
    $s = Tracker::stats($days, $kind);
    view('performance', compact('s', 'days', 'kind'));
    break;

case 'odds':
    $q = ['o1' => (float)str_replace(',', '.', (string)($_GET['o1'] ?? '')), 'ox' => (float)str_replace(',', '.', (string)($_GET['ox'] ?? '')), 'o2' => (float)str_replace(',', '.', (string)($_GET['o2'] ?? ''))];
    $res = ($q['o1'] > 1 && $q['o2'] > 1) ? Similarity::find($q['o1'], $q['ox'] ?: null, $q['o2'], null, [], 40, null, 25) : null;
    view('odds', compact('q', 'res'));
    break;

case 'telegram':
    view('message', ['title' => 'Telegram sinyal botu', 'msg' => 'Telegram botu yakında hazır olacak. Bağladığında günün tahminleri, değerli oranlar ve sonuçlar anında telefonuna gelecek.']);
    break;

case 'account':
    $me = Auth::user();
    if ($post) {
        if (!password_verify((string)($_POST['old'] ?? ''), $me['pass_hash'])) flash('Mevcut şifre yanlış', 'err');
        elseif (strlen((string)($_POST['new'] ?? '')) < 8) flash('Yeni şifre en az 8 karakter olmalı', 'err');
        else { DB::q('UPDATE users SET pass_hash=? WHERE id=?', [password_hash((string)$_POST['new'], PASSWORD_DEFAULT), $me['id']]); flash('Şifren değişti'); }
        redirect(url('account'));
    }
    view('account', ['me' => $me]);
    break;

/* ---------------- Yönetim ---------------- */
case 'admin':
    Auth::requireAdmin();
    if ($post) {
        $act = $_POST['act'] ?? '';
        if ($act === 'api') {
            foreach (['api_key', 'api_mode', 'api_plan', 'bookmaker'] as $k) if (isset($_POST[$k])) setting_set($k, trim((string)$_POST[$k]));
            setting_set('sync_fixtures', '2000-01-01'); flash('API ayarları kaydedildi');
        } elseif ($act === 'sync') {
            setting_set('sync_fixtures', '2000-01-01'); setting_set('sync_live', '2000-01-01');
            flash(implode(' · ', Sync::tick(true)));
        } elseif ($act === 'model') {
            GoalModel::clear();
            foreach (glob(STORAGE . '/cache/an_*.json') ?: [] as $c) @unlink($c);
            flash('Model ve analiz önbelleği yenilendi');
        }
        redirect(url('admin'));
    }
    $st = ['matches' => (int)DB::val('SELECT COUNT(*) FROM matches'), 'teams' => (int)DB::val('SELECT COUNT(*) FROM teams'),
           'fixtures' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE kickoff>=?', [date('Y-m-d')]),
           'unmatched' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE (home_id IS NULL OR away_id IS NULL) AND kickoff>=?', [date('Y-m-d', strtotime('-2 days'))]),
           'cover' => DB::all('SELECT league_code, season, COUNT(*) n FROM matches GROUP BY league_code, season')];
    view('admin/index', ['st' => $st]);
    break;

case 'admin_data':
    Auth::requireAdmin();
    if ($post && ($_POST['act'] ?? '') === 'of_toggle') { setting_set('of_on', setting('of_on', '1') === '1' ? '0' : '1'); redirect(url('admin_data')); }
    if ($post && isset($_FILES['csv'])) {
        $lg = (string)($_POST['league'] ?? ''); $se = (string)($_POST['season'] ?? '');
        if (!isset(leagues(false)[$lg]) || !in_array($se, season_list(20), true) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) flash('Dosya, lig veya sezon geçersiz', 'err');
        else { [$n, $u] = Importer::import((string)file_get_contents($_FILES['csv']['tmp_name']), $lg, $se); flash("$n yeni, $u güncellenen maç"); }
        redirect(url('admin_data'));
    }
    view('admin/data');
    break;

case 'admin_import':
    Auth::requireAdmin();
    set_time_limit(300);
    $lg = (string)($_POST['league'] ?? ''); $se = (string)($_POST['season'] ?? '');
    if (!$post || !isset(leagues(false)[$lg]) || !in_array($se, season_list(20), true)) json_out(['ok' => false, 'msg' => 'Geçersiz istek']);
    try {
        if (($_POST['src'] ?? 'fd') === 'of') {
            if (!OpenFootball::supported($lg)) json_out(['ok' => false, 'msg' => 'Bu lig openfootball\'da yok']);
            [$n, $u, $x, $m] = OpenFootball::import(Importer::fetch(OpenFootball::url($lg, $se)), $lg, $se);
            json_out(['ok' => true, 'msg' => "$n yeni sonuç, $u tamamlandı, $x fikstür" . ($m ? ", $m yeni takım adı" : '')]);
        }
        [$n, $u] = Importer::import(Importer::fetch(Importer::url($lg, $se)), $lg, $se); json_out(['ok' => true, 'msg' => "$n yeni, $u güncel"]);
    }
    catch (Throwable $e) { json_out(['ok' => false, 'msg' => $e->getMessage()]); }

case 'admin_teams':
    Auth::requireAdmin();
    if ($post) {
        foreach ((array)($_POST['map'] ?? []) as $name => $tid) if ((int)$tid) TeamMatcher::set((string)$name, (int)$tid);
        flash('Eşleştirmeler kaydedildi');
        redirect(url('admin_teams'));
    }
    $since = date('Y-m-d', strtotime('-3 days'));
    $un = DB::all('SELECT league_code, home_name n FROM fixtures WHERE home_id IS NULL AND kickoff>=? UNION SELECT league_code, away_name n FROM fixtures WHERE away_id IS NULL AND kickoff>=?', [$since, $since]);
    view('admin/teams', ['un' => $un]);
    break;

case 'admin_members':
    Auth::requireAdmin();
    if ($post) {
        $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0); $me = (int)Auth::user()['id'];
        if ($act === 'invite') {
            $code = invite_code();
            DB::insert('invites', ['code' => $code, 'days' => max(0, (int)$_POST['days']), 'max_uses' => max(1, min(50, (int)($_POST['uses'] ?? 1))),
                'note' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 100), 'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')), 'created_at' => date('Y-m-d H:i:s')]);
            flash("Davet kodu oluşturuldu: $code");
        } elseif ($act === 'delinvite') DB::q('DELETE FROM invites WHERE id=?', [$id]);
        elseif ($id && $id !== $me) {
            if ($act === 'toggle') DB::q('UPDATE users SET active=1-active WHERE id=?', [$id]);
            if ($act === 'extend') {
                $u = DB::one('SELECT expires_at FROM users WHERE id=?', [$id]);
                $base = ($u['expires_at'] ?? '') > date('Y-m-d H:i:s') ? $u['expires_at'] : date('Y-m-d H:i:s');
                DB::q('UPDATE users SET expires_at=? WHERE id=?', [date('Y-m-d H:i:s', strtotime("$base +30 days")), $id]);
            }
            if ($act === 'delete') DB::q("DELETE FROM users WHERE id=? AND role<>'admin'", [$id]);
            flash('Üye güncellendi');
        }
        redirect(url('admin_members'));
    }
    view('admin/members', ['members' => DB::all('SELECT * FROM users ORDER BY role, username'),
        'invites' => DB::all('SELECT * FROM invites WHERE used<max_uses AND expires_at>? ORDER BY created_at DESC', [date('Y-m-d H:i:s')])]);
    break;

case 'admin_settings':
    Auth::requireAdmin();
    if ($post) {
        foreach (['site_name', 'w_model', 'w_market', 'w_similar', 'min_ev'] as $k) if (isset($_POST[$k])) setting_set($k, trim((string)$_POST[$k]));
        $act = array_keys((array)($_POST['active'] ?? []));
        foreach (leagues(false) as $c => $l) DB::q('UPDATE leagues SET active=? WHERE code=?', [in_array($c, $act, true) ? 1 : 0, $c]);
        GoalModel::clear();
        flash('Ayarlar kaydedildi');
        redirect(url('admin_settings'));
    }
    view('admin/settings');
    break;

default:
    http_response_code(404);
    view('message', ['title' => 'Sayfa bulunamadı', 'msg' => 'Aradığın sayfa yok.']);
}
} catch (Throwable $e) {
    if (!empty($GLOBALS['config']['debug'])) throw $e;
    error_log((string)$e);
    http_response_code(500);
    view('message', ['title' => 'Bir hata oluştu', 'msg' => 'Lütfen biraz sonra tekrar dene.']);
}
