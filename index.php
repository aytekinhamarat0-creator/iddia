<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$p = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'home')) ?: 'home';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) csrf_check();

if (!in_array($p, ['login', 'register', 'logout'], true)) {
    Auth::requireUser();
    Auth::touch();
    // Cron kurulmamış olsa da veri güncel kalsın (en fazla dakikada bir kontrol)
    if (in_array($p, ['home', 'best', 'live_sig', 'favorites', 'signal_stats', 'odds', 'live_feed'], true) && strtotime((string)setting('tick_at', '2000-01-01')) < time() - 60) {
        setting_set('tick_at', date('Y-m-d H:i:s'));
        // Güncellemeyi sayfa kullanıcıya gönderildikten SONRA yap; kimse beklemesin
        register_shutdown_function(function () {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            ignore_user_abort(true); @set_time_limit(300);
            try { Sync::tick(); } catch (Throwable $e) { /* sessiz */ }
        });
    }
}



try {
function sheet_data(): array
{
    // Gün seçimi: canlı, bugün ve önümüzdeki günler (en fazla 1 hafta)
    $g = (string)($_GET['g'] ?? '');
    $days = [];
    for ($i = 0; $i < Sync::DAYS; $i++) $days[] = date('Y-m-d', strtotime("+$i day"));
    $liveSql = "status IN ('1H','HT','2H','ET','BT','P','LIVE','INT')";
    $liveN = (int)DB::val("SELECT COUNT(*) FROM fixtures WHERE $liveSql");
    if (isset($_GET['id']) && $g === '' && ($kf = DB::one('SELECT kickoff, status FROM fixtures WHERE api_id=?', [(int)$_GET['id']]))) $g = is_live($kf) ? 'live' : substr($kf['kickoff'], 0, 10);
    if ($g !== 'live' && !in_array($g, $days, true)) $g = $days[0];
    $list = $g === 'live'
        ? DB::all("SELECT * FROM fixtures WHERE $liveSql ORDER BY (o1 IS NULL), kickoff")
        : DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND status NOT IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO') ORDER BY (o1 IS NULL), kickoff",
            [$g === $days[0] ? date('Y-m-d H:i:s', strtotime('-3 hours')) : "$g 00:00:00", "$g 23:59:59"]);
    $counts = [];
    foreach (DB::all("SELECT substr(kickoff,1,10) d, COUNT(*) n FROM fixtures WHERE kickoff BETWEEN ? AND ? AND o1 IS NOT NULL AND status NOT IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO') GROUP BY substr(kickoff,1,10)", [$days[0] . ' 00:00:00', end($days) . ' 23:59:59']) as $r) $counts[$r['d']] = (int)$r['n'];
    $manual = isset($_GET['o1']) && !isset($_GET['id']);
    if ($manual) {
        $num = fn($k) => (float)str_replace(',', '.', (string)($_GET[$k] ?? ''));
        $f = ['api_id' => 0, 'league_code' => '', 'kickoff' => '', 'home_name' => 'Elle girilen', 'away_name' => 'oranlar', 'status' => 'NS',
              'o1' => $num('o1') ?: null, 'ox' => $num('ox') ?: null, 'o2' => $num('o2') ?: null, 'oov' => $num('oov') ?: null, 'oun' => $num('oun') ?: null, 'oby' => null, 'obn' => null];
    } else {
        $id = (int)($_GET['id'] ?? 0);
        $f = $id ? DB::one('SELECT * FROM fixtures WHERE api_id=?', [$id]) : ($list[0] ?? null);
        // Oranı henüz gelmemiş maç: oranlar elle girilir
        if ($f && empty($f['o1']) && isset($_GET['o1'])) {
            $num = fn($k) => (float)str_replace(',', '.', (string)($_GET[$k] ?? ''));
            foreach (['o1', 'ox', 'o2', 'oov', 'oun'] as $k) $f[$k] = $num($k) ?: null;
            $f['typed'] = true;
        }
    }
    if ($f && !$manual && empty($f['typed'])) $f = AllOdds::refresh($f); // oran 10 dk'dan eskiyse bu maçınkini hemen yenile
    if ($f && !$manual && !in_array((int)$f['api_id'], array_map('intval', array_column($list, 'api_id')), true)) array_unshift($list, $f); // seçili maç listede yoksa ekle
    $o = Sheet::options($_GET, $f);
    $rows = $f && !empty($f['o1']) ? Sheet::rows($f, $o) : [];
    $sum = Sheet::summary($rows);
    $mv = OddsMove::of($list);
    $favs = $f && !$manual && (int)$f['api_id'] > 0 ? Favorites::of((int)Auth::user()['id'], (int)$f['api_id']) : null;
    $sig = Signals::day($g === 'live' ? $days[0] : $g);
    $favAll = [];
    foreach (DB::all('SELECT fixture_id, market FROM favorites WHERE user_id=? AND result IS NULL', [(int)Auth::user()['id']]) as $r) $favAll[$r['fixture_id'] . '|' . $r['market']] = true;
    return compact('list', 'f', 'o', 'rows', 'sum', 'manual', 'mv', 'g', 'days', 'liveN', 'counts', 'favs', 'sig', 'favAll');
}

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

case 'today': case 'match': case 'sheet': case 'board': case 'matches': case 'performance':
    redirect(url('home')); // kaldırılan sayfalar

case 'home':
    // Sinyaller: canlı + önümüzdeki 3 saatte başlayacak maçlar (varsayılan) ya da seçilen gün
    $days = [];
    for ($i = 0; $i < Sync::DAYS; $i++) $days[] = date('Y-m-d', strtotime("+$i day"));
    $gd = ($_GET['d'] ?? 'soon') === 'soon' ? 'soon' : (in_array($_GET['d'], $days, true) ? $_GET['d'] : 'soon');
    if ($gd === 'soon') {
        $to = date('Y-m-d H:i:s', strtotime('+' . Signals::SOON_H . ' hours')); $now = date('Y-m-d H:i:s');
        $l = [];
        foreach ([$days[0], $days[1]] as $x) foreach (Signals::day($x)['list'] ?? [] as $r) if ($r['kickoff'] > $now && $r['kickoff'] <= $to) $l[] = $r;
        usort($l, fn($a, $b) => [$b['lb'], $b['p']] <=> [$a['lb'], $a['p']]);
        $s0 = Signals::day($days[0]);
        $sig = ['at' => $s0['at'] ?? null, 'list' => $l, 'fixtures' => 0];
    } else $sig = Signals::day($gd);
    $sigN = ['soon' => null];
    foreach ($days as $x) { $sd = Signals::day($x); $sigN[$x] = $sd ? count(array_filter($sd['list'], fn($r) => $r['p'] >= Signals::MIN_P)) : null; }
    if ($sig) $sig['list'] = Signals::withCurrentOdds($sig['list']);
    $sigN['soon'] = $gd === 'soon' ? count(array_filter($sig['list'], fn($r) => $r['p'] >= Signals::MIN_P)) : null;
    $favAll = [];
    foreach (DB::all('SELECT fixture_id, market FROM favorites WHERE user_id=? AND result IS NULL', [(int)Auth::user()['id']]) as $r) $favAll[$r['fixture_id'] . '|' . $r['market']] = true;
    $live = LiveSignals::get();
    $live['list'] = Signals::withCurrentOdds($live['list'] ?? [], true);
    view('home', compact('days', 'gd', 'sig', 'sigN', 'favAll', 'live'));
    break;

case 'best':
    // Günün en güvenilirleri: tüm sinyal kaynaklarını harmanla, maç başına en sağlam 3 seçenek
    $days = [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))];
    $bd = in_array($_GET['d'] ?? '', $days, true) ? $_GET['d'] : $days[0];
    $mo = in_array($_GET['o'] ?? '', ['1.30', '1.40', '1.50', '1.70'], true) ? (float)$_GET['o'] : 1.40;
    $sd = Signals::day($bd);
    $best = $sd === null ? null : Best::build(Signals::withCurrentOdds($sd['list'] ?? []), $mo);
    $bestAt = $sd['at'] ?? null;
    view('best', compact('days', 'bd', 'mo', 'best', 'bestAt'));
    break;

case 'fav':
    if (!$post) redirect(url('favorites'));
    $m = (string)($_POST['m'] ?? '');
    if (!Favorites::valid($m)) json_out(['ok' => false, 'msg' => 'Geçersiz seçenek']);
    $on = Favorites::toggle((int)Auth::user()['id'], (int)($_POST['f'] ?? 0), $m,
        isset($_POST['pr']) && $_POST['pr'] !== '' ? (float)$_POST['pr'] : null, isset($_POST['n']) && $_POST['n'] !== '' ? (int)$_POST['n'] : null);
    if (!empty($_POST['back'])) { flash($on ? 'Favoriye eklendi' : 'Favoriden çıkarıldı'); redirect(url('favorites')); }
    json_out(['ok' => true, 'on' => $on, 'count' => (int)DB::val('SELECT COUNT(*) FROM favorites WHERE user_id=? AND result IS NULL', [(int)Auth::user()['id']])]);

case 'favorites':
    Favorites::settle();
    $tab = ($_GET['t'] ?? '') === 'done' ? 'done' : 'open';
    $all = Favorites::list((int)Auth::user()['id']);
    view('favorites', compact('all', 'tab'));
    break;

case 'signal_stats':
    SignalLog::settle();
    $kind = in_array($_GET['k'] ?? 'all', ['all', 'pre', 'live'], true) ? ($_GET['k'] ?? 'all') : 'all';
    $days = in_array((int)($_GET["days"] ?? 30), [7, 30, 90, 365], true) ? (int)($_GET["days"] ?? 30) : 30;
    $st = SignalLog::stats($kind, $days);
    view('signal_stats', compact('kind', 'days', 'st'));
    break;

case 'live_feed':
    // Oran arama listesindeki canlı skorlar (30 sn)
    $out = [];
    foreach (DB::all("SELECT api_id, gh, ga, hth, hta, status, minute FROM fixtures WHERE status IN ('1H','HT','2H','ET','BT','P','LIVE','INT') OR (kickoff BETWEEN ? AND ?)",
        [date('Y-m-d H:i:s', strtotime('-4 hours')), date('Y-m-d H:i:s', strtotime('+10 minutes'))]) as $r)
        $out[$r['api_id']] = [$r['status'], $r['gh'], $r['ga'], is_live($r) ? live_label($r) : null, $r['hth'], $r['hta']];
    json_out(['t' => date('H:i'), 'l' => $out]);

case 'live_sig':
    // Sinyaller sayfasındaki canlı blok (30 sn'de bir yenilenir)
    $live = LiveSignals::get();
    $live['list'] = Signals::withCurrentOdds($live['list'] ?? [], true);
    header('Content-Type: text/html; charset=utf-8');
    require ROOT . '/views/_live_signals.php';
    exit;

case 'odds':
    // Oran arama: maç listesi (bugün/yarın/canlı) + seçilen maçın ya da elle girilen oranların benzer maç tablosu
    if (isset($_GET['id']) || isset($_GET['o1'])) { view('odds', ['mode' => 'an'] + sheet_data()); break; }
    $d = (string)($_GET['d'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d < date('Y-m-d', strtotime('-1 day')) || $d > date('Y-m-d', strtotime('+' . (Sync::DAYS - 1) . ' days'))) $d = date('Y-m-d');
    $fx = DB::all('SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? ORDER BY kickoff, api_id', ["$d 00:00:00", "$d 23:59:59"]);
    if ($d === date('Y-m-d')) {
        $ids = array_column($fx, 'api_id');
        foreach (DB::all("SELECT * FROM fixtures WHERE kickoff < ? AND status IN ('1H','HT','2H','ET','BT','P','LIVE','INT')", ["$d 00:00:00"]) as $x) if (!in_array($x['api_id'], $ids)) array_unshift($fx, $x);
    }
    view('odds', ['mode' => 'list', 'fx' => $fx, 'd' => $d]);
    break;

case 'telegram':
    $me = Auth::user();
    if ($post) {
        $act = $_POST['act'] ?? '';
        if ($act === 'setup' && Auth::admin()) {
            $base = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            setting_set('site_url', $base);
            try { flash('Bot bağlandı: @' . Telegram::setup((string)($_POST['token'] ?? ''), $base)); } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
        } elseif ($act === 'prefs') {
            $f = fn($k, $min, $max, $d) => max($min, min($max, (float)str_replace(',', '.', (string)($_POST[$k] ?? $d))));
            $pr = ['pre_on' => isset($_POST['pre_on']) ? 1 : 0, 'pre_p' => $f('pre_p', .7, .99, .9), 'pre_o' => $f('pre_o', 1, 5, 1.3), 'pre_val' => isset($_POST['pre_val']) ? 1 : 0, 'pre_h' => (int)$f('pre_h', 1, 48, 3),
                   'live_on' => isset($_POST['live_on']) ? 1 : 0, 'live_p' => $f('live_p', .75, .99, .75), 'live_o' => $f('live_o', 1.4, 5, 1.4)];
            DB::update('users', ['tg_prefs' => json_encode($pr)], 'id=?', [$me['id']]);
            flash('Bildirim ayarların kaydedildi');
        } elseif ($act === 'unlink') { DB::update('users', ['tg_chat' => null], 'id=?', [$me['id']]); flash('Telegram bağlantısı kaldırıldı'); }
        elseif (Auth::admin() && $act === 'tpl') {
            foreach (array_keys(Telegram::TPL) as $k) { $v = str_replace("\r\n", "\n", trim((string)($_POST['t_' . $k] ?? ''))); setting_set('tg_t_' . $k, $v === Telegram::TPL[$k] ? '' : $v); }
            setting_set('tg_max', (string)max(1, min(20, (int)($_POST['tg_max'] ?? 8))));
            flash('Mesaj şablonları kaydedildi');
        } elseif (Auth::admin() && $act === 'tpl_reset') { foreach (array_keys(Telegram::TPL) as $k) setting_set('tg_t_' . $k, ''); flash('Şablonlar varsayılana döndü'); }
        elseif (Auth::admin() && $act === 'preview') {
            $chat = (string)DB::val('SELECT tg_chat FROM users WHERE id=?', [$me['id']]);
            $pre = array_slice(Signals::withCurrentOdds(Signals::day(date('Y-m-d'))['list'] ?? []), 0, 2) ?: [['kickoff' => date('Y-m-d') . ' 20:00:00', 'home' => 'Galatasaray', 'away' => 'Fenerbahçe', 'm' => '2,5 Üst', 'p' => .91, 'lb' => .84, 'odd' => 1.55, 'ev' => .41, 'league' => 'Süper Lig']];
            $live = [['min' => "67'", 'home' => 'Beşiktaş', 'away' => 'Trabzonspor', 'gh' => 1, 'ga' => 0, 'm' => '1-X', 'p' => .93, 'odd' => 1.12]];
            try { Telegram::send($chat, Telegram::render('pre', $pre)); $mid = Telegram::send($chat, Telegram::render('live', $live)); Telegram::send($chat, Telegram::fill(Telegram::tpl('win'), ['home' => 'Beşiktaş', 'away' => 'Trabzonspor', 'gh' => 2, 'ga' => 0, 'm' => '1-X', 'odd' => 1.45]), $mid); flash('Önizleme Telegram\'ına gönderildi'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
        } elseif (Auth::admin() && $act === 'profile') {
            try { Telegram::profile(trim((string)($_POST['name'] ?? '')), trim((string)($_POST['short'] ?? '')), trim((string)($_POST['desc'] ?? ''))); flash('Bot profili güncellendi'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
        } elseif (Auth::admin() && $act === 'channel') {
            $f = fn($k, $min, $max, $d) => max($min, min($max, (float)str_replace(',', '.', (string)($_POST[$k] ?? $d))));
            setting_set('tg_ch_id', trim((string)($_POST['ch_id'] ?? '')));
            setting_set('tg_ch_on', isset($_POST['ch_on']) ? '1' : '0');
            setting_set('tg_ch_prefs', json_encode(['pre_on' => isset($_POST['pre_on']) ? 1 : 0, 'pre_p' => $f('pre_p', .7, .99, .9), 'pre_o' => $f('pre_o', 1, 5, 1.3), 'pre_val' => isset($_POST['pre_val']) ? 1 : 0,
                'pre_h' => (int)$f('pre_h', 1, 48, 3), 'live_on' => isset($_POST['live_on']) ? 1 : 0, 'live_p' => $f('live_p', .75, .99, .75), 'live_o' => $f('live_o', 1.4, 5, 1.4)]));
            setting_set('tg_ch_err', '');
            if (isset($_POST['test']) && setting('tg_ch_id', '') !== '') { try { Telegram::send((string)setting('tg_ch_id'), '🔔 OranLab kanal bağlantısı çalışıyor.'); flash('Kanala deneme mesajı gönderildi'); } catch (Throwable $e) { flash('Kanal: ' . $e->getMessage() . ' — botu kanala yönetici olarak eklediğinden emin ol.', 'err'); } }
            else flash('Kanal ayarları kaydedildi');
        } elseif (Auth::admin() && $act === 'broadcast') {
            $txt = trim((string)($_POST['text'] ?? ''));
            if ($txt !== '') { try { flash(Telegram::broadcast(str_replace("\r\n", "\n", $txt), isset($_POST['to_members']), isset($_POST['to_channel'])) . ' alıcıya gönderildi'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        }
        elseif ($act === 'test') { try { Telegram::send((string)DB::val('SELECT tg_chat FROM users WHERE id=?', [$me['id']]), '🔔 Deneme mesajı: OranLab bildirimleri çalışıyor.'); flash('Deneme mesajı gönderildi'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        redirect(url('telegram'));
    }
    $u = DB::one('SELECT * FROM users WHERE id=?', [$me['id']]);
    $code = Telegram::ready() ? Telegram::code((int)$me['id']) : null;
    view('telegram', ['u' => $u, 'pr' => Telegram::prefs($u), 'code' => $code, 'bot' => (string)setting('tg_bot', '')]);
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
