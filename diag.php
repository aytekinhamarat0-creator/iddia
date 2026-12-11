<?php
/** Teşhis: yalnız yayın anahtarıyla (POST) çalışır, gizli bilgi döndürmez. GitHub → Actions → "Teşhis" ile çağrılır. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
$kf = __DIR__ . '/storage/deploy.key';
$k = is_file($kf) ? trim((string)file_get_contents($kf)) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || strlen($k) < 32 || !hash_equals($k, (string)($_POST['key'] ?? ''))) { http_response_code(403); exit('{"ok":false}'); }
require __DIR__ . '/src/bootstrap.php';
$o = ['php' => PHP_VERSION, 'zip' => class_exists('ZipArchive'), 'curl' => function_exists('curl_init'), 'now' => date('Y-m-d H:i:s'), 'season' => season_code() . ' / api ' . api_season()];
$key = (string)setting('api_key', '');
$o['api'] = ['key_len' => strlen($key), 'key_end' => $key ? substr($key, -4) : '', 'mode' => setting('api_mode', 'direct'), 'plan' => Api::plan(), 'used_today' => Api::used(), 'bookmaker' => setting('bookmaker', '8'),
             'last_error' => setting('last_error', ''), 'sync_fixtures' => setting('sync_fixtures', ''), 'tick_at' => setting('tick_at', '')];
$o['leagues'] = array_map(fn($l) => ($l['api_id'] ?? '-') . ($l['active'] ? '' : ' (kapalı)'), leagues(false));
$o['db'] = ['matches' => (int)DB::val('SELECT COUNT(*) FROM matches'), 'matches_odds' => (int)DB::val('SELECT COUNT(*) FROM matches WHERE o1 IS NOT NULL'),
    'fx_api' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE api_id>0 AND kickoff>=?', [date('Y-m-d')]),
    'fx_api_odds' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE api_id>0 AND o1 IS NOT NULL AND kickoff>=?', [date('Y-m-d')]),
    'oh_rows' => (int)DB::val('SELECT COUNT(*) FROM odds_history'),
    'oh_multi' => (int)DB::val('SELECT COUNT(*) FROM (SELECT fixture_id FROM odds_history GROUP BY fixture_id HAVING COUNT(*) > 1) t'),
    'oh_last' => DB::val('SELECT MAX(taken_at) FROM odds_history'), 'oh_first' => DB::val('SELECT MIN(taken_at) FROM odds_history'),
    'sync_at' => setting('sync_fixtures', ''), 'far_at' => setting('sync_far', ''),
    'fx_free' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE api_id<0 AND kickoff>=?', [date('Y-m-d')])];
if (($_POST['test'] ?? '') === 'import') { @set_time_limit(600);
    foreach (['P1', 'B1', 'SC0'] as $lg) foreach (season_list(5) as $se) { try { [$n, $u] = Importer::import(Importer::fetch(Importer::url($lg, $se)), $lg, $se); $o['import'][] = "$lg $se: $n yeni, $u güncel"; } catch (Throwable $e) { $o['import'][] = "$lg $se: " . $e->getMessage(); } }
}
if (($_POST['test'] ?? '') === 'karne') {
    $o['sl_ozet'] = DB::all('SELECT kind, result, COUNT(*) n, MIN(kickoff) ilk, MAX(kickoff) son FROM signal_log GROUP BY kind, result');
    $o['sl_bitmis_acik'] = DB::all("SELECT s.kind, s.market, s.kickoff, f.status, f.gh, f.ga FROM signal_log s LEFT JOIN fixtures f ON f.api_id=s.fixture_id WHERE s.result IS NULL AND s.kickoff < ? ORDER BY s.kickoff LIMIT 15", [date('Y-m-d H:i:s', strtotime('-3 hours'))]);
    $o['settle_simdi'] = SignalLog::settle();
    $o['sl_ozet_sonra'] = DB::all('SELECT kind, result, COUNT(*) n FROM signal_log GROUP BY kind, result');
}
if (($_POST['test'] ?? '') === 'tg') {
    $tok = (string)setting('tg_token', '');
    $o['tg'] = ['token_var' => $tok !== '', 'token_bicim' => (bool)preg_match('/^\d{6,12}:[A-Za-z0-9_-]{30,}$/', $tok), 'token_uzunluk' => strlen($tok), 'bot' => setting('tg_bot', ''), 'site_url' => setting('site_url', ''), 'secret_var' => setting('tg_secret', '') !== ''];
    foreach (['getMe' => [], 'getWebhookInfo' => []] as $m => $pp) { try { $r = Telegram::api($m, $pp)['result']; $o['tg'][$m] = $m === 'getMe' ? ['username' => $r['username'] ?? null] : array_intersect_key($r, array_flip(['url', 'pending_update_count', 'last_error_date', 'last_error_message'])); } catch (Throwable $e) { $o['tg'][$m . '_hata'] = $e->getMessage(); } }
    $ch = curl_init('https://api.telegram.org'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_NOBODY => true]); curl_exec($ch); $o['tg']['erisim'] = curl_errno($ch) ? curl_error($ch) : 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
}
if (($_POST['test'] ?? '') === 'livesig') { @set_time_limit(300); setting_set('sync_lodds', '2000-01-01'); $o['ls_tick'] = LiveSignals::tick(); $L = LiveSignals::get();
    $o['ls_sample'] = array_map(fn($x) => "{$x['home']} {$x['gh']}-{$x['ga']} {$x['away']} {$x['min']} | {$x['m']} %" . round($x['p'] * 100) . " {$x['src']} " . ($x['odd'] ?? '-'), array_slice($L['list'], 0, 25)); $o['cron_at'] = setting('cron_at', '-');
    $o['ls_detail'] = array_map(fn($x) => "{$x['home']} {$x['min']} {$x['m']} p" . round($x['p'] * 100) . " model" . round($x['pm'] * 100) . ' arsiv' . ($x['pa'] === null ? '-' : round($x['pa'] * 100)) . ' piyasa' . ($x['pk'] === null ? '-' : round($x['pk'] * 100)) . " oran{$x['odd']}", array_slice($L['list'], 0, 15));
    $o['ls_fx'] = array_map(fn($f) => "{$f['api_id']} {$f['league_code']} {$f['home']} {$f['gh']}-{$f['ga']} {$f['away']} {$f['status']} {$f['minute']}' upd:" . substr((string)$f['updated_at'], 11) . ' lodds:' . substr((string)$f['lodds_at'], 11) . ' lam:' . ($f['lam_h'] ?? '-') . ' o1:' . ($f['o1'] ?? '-'), DB::all("SELECT * FROM fixtures WHERE status IN ('1H','HT','2H','ET','BT','P','LIVE','INT') LIMIT 30"));
    $o['recent'] = array_map(fn($f) => "{$f['league_code']} {$f['home']}-{$f['away']} {$f['kickoff']} {$f['status']} {$f['gh']}-{$f['ga']} upd:" . substr((string)$f['updated_at'], 11), DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? ORDER BY kickoff", [date('Y-m-d H:i:s', time() - 4 * 3600), date('Y-m-d H:i:s', time() + 3 * 3600)]));
    $j = Api::get('/fixtures', ['live' => 'all']); $o['api_live'] = array_map(fn($r) => $r['league']['id'] . ' ' . $r['league']['name'] . ' ' . $r['teams']['home']['name'], array_values(array_filter($j['response'] ?? [], fn($r) => in_array((int)$r['league']['id'], Sync::ALLOWED, true))));
    $o['api_live_n'] = count($j['response'] ?? []);
    $o['now'] = date('H:i:s'); $o['set'] = ['sync_live' => setting('sync_live'), 'sync_lodds' => setting('sync_lodds'), 'tick_at' => setting('tick_at')]; }
if (str_starts_with((string)($_POST['test'] ?? ''), 'lo:')) {
    $fid = (int)substr($_POST['test'], 3); $j = Api::get('/odds/live', ['fixture' => $fid]); $r0 = $j['response'][0] ?? null;
    $o['lo_fix'] = $r0['fixture'] ?? null; $o['lo_status'] = $r0['status'] ?? null; $o['lo_update'] = $r0['update'] ?? null; $o['lo_teams'] = $r0['teams'] ?? null;
    $o['lo_bets'] = array_map(fn($b) => ($b['id'] ?? '') . ' | ' . ($b['name'] ?? '') . ' | ' . json_encode($b['values'] ?? []), array_values(array_filter($r0['odds'] ?? [], fn($b) => preg_match('/result|double|winner/i', (string)($b['name'] ?? '')))));
    $o['db'] = DB::all('SELECT gh, ga, status, minute, lodds, lodds_at, updated_at FROM fixtures WHERE api_id=?', [$fid]);
    $o['now'] = date('H:i:s');
}
if (($_POST['test'] ?? '') === 'liveodds') {
    $j = Api::get('/odds/live', []);
    $o['lo_results'] = $j['results'] ?? null; $o['lo_errors'] = $j['errors'] ?? null;
    $r0 = $j['response'][0] ?? null;
    if ($r0) {
        $o['lo_keys'] = array_keys($r0); $o['lo_fixture'] = $r0['fixture'] ?? null; $o['lo_status'] = $r0['status'] ?? null;
        $o['lo_bets'] = array_map(fn($b) => ($b['id'] ?? '') . ' | ' . ($b['name'] ?? '') . ' | ' . json_encode(array_slice($b['values'] ?? [], 0, 4)), array_slice($r0['odds'] ?? $r0['bookmakers'][0]['bets'] ?? [], 0, 40));
    }
}
if (($_POST['test'] ?? '') === 'sync') { @set_time_limit(600); $t0 = microtime(true); $o['sync'] = Sync::tick(true); $o['sync_sec'] = round(microtime(true) - $t0, 1); $o['used_after'] = Api::used();
    $o['db_after'] = ['fx_7gun' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE kickoff>=?', [date('Y-m-d')]), 'fx_oranli' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE o1 IS NOT NULL AND kickoff>=?', [date('Y-m-d')]),
        'canli' => (int)DB::val("SELECT COUNT(*) FROM fixtures WHERE status IN ('1H','HT','2H','ET','BT','P','LIVE','INT')"), 'xodds' => (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE xodds IS NOT NULL AND kickoff>=?', [date('Y-m-d')]), 'xornek' => DB::val('SELECT xodds FROM fixtures WHERE xodds IS NOT NULL AND kickoff>=? LIMIT 1', [date('Y-m-d')]), 'lig' => (int)DB::val('SELECT COUNT(DISTINCT league_code) FROM fixtures WHERE kickoff>=?', [date('Y-m-d')]),
        'ligler' => array_column(DB::all('SELECT league_code, COUNT(*) n FROM fixtures WHERE kickoff>=? GROUP BY league_code', [date('Y-m-d')]), 'n', 'league_code')];
    $o['aodds_mac'] = (int)DB::val('SELECT COUNT(*) FROM fixtures WHERE aodds IS NOT NULL AND kickoff>=?', [date('Y-m-d')]);
    $sa = DB::val('SELECT aodds FROM fixtures WHERE aodds IS NOT NULL AND kickoff>=? ORDER BY LENGTH(aodds) DESC LIMIT 1', [date('Y-m-d')]);
    if ($sa) { $mk = json_decode($sa, true); $o['aodds_pazar_sayisi'] = count($mk); $o['aodds_boyut'] = strlen($sa); $o['cevrilmemis'] = array_values(array_filter(array_map(fn($m) => AllOdds::name($m[0]) === $m[0] ? $m[0] : null, $mk))); }
    $o['signal_log'] = DB::all('SELECT kind, COUNT(*) n, SUM(result IS NULL) acik FROM signal_log GROUP BY kind');
    $o['eksik_dosya'] = array_map('basename', glob(STORAGE . '/cache/inj_*.json') ?: []);
    $sg1 = Signals::day(date('Y-m-d', strtotime('+1 day')));
    $o['ornek'] = array_map(fn($x) => "{$x['home']}-{$x['away']} | {$x['m']} p" . round($x['p'] * 100) . ' lb' . round($x['lb'] * 100) . ' ne' . $x['ne'] . ' ev' . ($x['ev'] === null ? '-' : round($x['ev'] * 100)) . ' ' . json_encode($x['c']) . ($x['inj'] ? ' ' . $x['inj'] : ''), array_slice($sg1['list'] ?? [], 0, 12));
    foreach ([0, 1, 2] as $i) { $dd = date('Y-m-d', strtotime("+$i day")); $sg = Signals::day($dd); $o['sinyal'][$dd] = $sg ? count($sg['list']) . ' sinyal / ' . $sg['fixtures'] . ' maç @' . substr($sg['at'], 11, 5) : 'yok'; } }
if (($_POST['test'] ?? '') === '1' && $key !== '' && $key !== 'demo') {
    $call = function (string $path, array $p) use ($key) {
        $rapid = setting('api_mode', 'direct') === 'rapidapi';
        $url = ($rapid ? 'https://api-football-v1.p.rapidapi.com/v3' : 'https://v3.football.api-sports.io') . $path . ($p ? '?' . http_build_query($p) : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => $rapid ? ['x-rapidapi-key: ' . $key, 'x-rapidapi-host: api-football-v1.p.rapidapi.com'] : ['x-apisports-key: ' . $key]]);
        $b = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
        $j = json_decode((string)$b, true);
        return ['http' => $c, 'curl' => $e, 'errors' => $j['errors'] ?? null, 'results' => $j['results'] ?? null, 'paging' => $j['paging'] ?? null, 'sample' => is_array($j['response'] ?? null) ? array_slice($j['response'], 0, 1) : ($j['response'] ?? substr((string)$b, 0, 200))];
    };
    $o['t_status'] = $call('/status', []);
    $st = $o['t_status']['sample'] ?? [];
    $o['t_status']['sample'] = ['plan' => $st['subscription']['plan'] ?? null, 'active' => $st['subscription']['active'] ?? null, 'requests' => $st['requests'] ?? null]; // hesap bilgileri (ad, e-posta) bilerek yazılmaz
    $d = date('Y-m-d', strtotime('+1 day'));
    $fx = $call('/fixtures', ['date' => $d, 'league' => 39, 'season' => api_season(), 'timezone' => 'Europe/Istanbul']);
    $fx['sample'] = array_map(fn($r) => ($r['fixture']['id'] ?? '') . ' ' . ($r['teams']['home']['name'] ?? '') . '-' . ($r['teams']['away']['name'] ?? ''), (array)($fx['sample'] ?? []));
    $o['t_fixtures_E0_' . $d] = $fx;
    $od = $call('/odds', ['league' => 39, 'season' => api_season(), 'date' => $d, 'bookmaker' => (int)setting('bookmaker', 8)]);
    $od['sample'] = array_map(fn($r) => ($r['fixture']['id'] ?? '') . ' bets:' . count($r['bookmakers'][0]['bets'] ?? []), (array)($od['sample'] ?? []));
    $o['t_odds_E0_' . $d] = $od;
    $short = function (array $r) { $r['sample'] = is_array($r['sample'] ?? null) ? count($r['sample']) . ' örnek' : $r['sample']; return $r; };
    foreach ([1, 6] as $k) { $dd = date('Y-m-d', strtotime("+$k day")); $o['t_fixtures_all_' . $dd] = $short($call('/fixtures', ['date' => $dd, 'timezone' => 'Europe/Istanbul'])); }
    $o['t_live'] = $short($call('/fixtures', ['live' => 'all']));
}
echo json_encode(['ok' => true] + $o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
