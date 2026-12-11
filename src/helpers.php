<?php
declare(strict_types=1);

function h($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }

function url(string $page = 'home', array $q = []): string
{
    $q = array_filter(['p' => $page] + $q, fn($v) => $v !== null && $v !== '' && $v !== []);
    return 'index.php?' . http_build_query($q);
}

function redirect(string $to): never { header('Location: ' . $to); exit; }

function setting(string $k, $default = null)
{
    if (!isset($GLOBALS['_settings'])) {
        $GLOBALS['_settings'] = [];
        try { foreach (DB::all('SELECT k, v FROM settings') as $r) $GLOBALS['_settings'][$r['k']] = $r['v']; }
        catch (Throwable $e) { /* tablo henüz yok */ }
    }
    $v = $GLOBALS['_settings'][$k] ?? null;
    return ($v === null || $v === '') ? $default : $v;
}

function setting_set(string $k, $v): void
{
    unset($GLOBALS['_settings']);
    if (DB::one('SELECT k FROM settings WHERE k=?', [$k])) DB::q('UPDATE settings SET v=? WHERE k=?', [(string)$v, $k]);
    else DB::q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, (string)$v]);
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . h(csrf()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals(csrf(), (string)($_POST['_t'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''))) {
        http_response_code(419);
        exit('Oturum süresi doldu, sayfayı yenileyip tekrar deneyin.');
    }
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    extract($data);
    $view = $name;
    ob_start();
    require ROOT . '/views/' . $name . '.php';
    $content = ob_get_clean();
    require ROOT . '/views/' . $layout . '.php';
}

function json_out($data): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function pct(?float $p, int $d = 0): string { return $p === null ? '–' : '%' . number_format($p * 100, $d, ',', ''); }
function odd($v): string { return ($v === null || $v === '' || (float)$v <= 1) ? '–' : number_format((float)$v, 2, '.', ''); }
function num($v, int $d = 2): string { return $v === null ? '–' : number_format((float)$v, $d, ',', '.'); }

function tr_date(string $ymd, bool $long = false): string
{
    $ts = strtotime($ymd);
    if (!$ts) return $ymd;
    $dl = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $ds = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
    $m = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    return date('j', $ts) . ' ' . $m[(int)date('n', $ts)] . ($long ? ' ' . date('Y', $ts) . ', ' . $dl[(int)date('w', $ts)] : ' ' . $ds[(int)date('w', $ts)]);
}
function rel_day(string $ymd): string
{
    $d = (int)round((strtotime($ymd) - strtotime(date('Y-m-d'))) / 86400);
    return [-1 => 'Dün', 0 => 'Bugün', 1 => 'Yarın'][$d] ?? tr_date($ymd);
}

/** football-data sezon kodu, ör. 2627 */
function season_code(?DateTimeInterface $d = null): string
{
    $d = $d ?: new DateTimeImmutable();
    $y = (int)$d->format('Y');
    $start = (int)$d->format('n') >= 7 ? $y : $y - 1;
    return sprintf('%02d%02d', $start % 100, ($start + 1) % 100);
}
function season_label(string $c): string { return '20' . substr($c, 0, 2) . '/' . substr($c, 2, 2); }
function season_list(int $back = 5): array
{
    $start = 2000 + (int)substr(season_code(), 0, 2);
    $o = [];
    for ($y = $start; $y >= $start - $back; $y--) $o[] = sprintf('%02d%02d', $y % 100, ($y + 1) % 100);
    return $o;
}
function api_season(): int { return 2000 + (int)substr(season_code(), 0, 2); }

function team_norm(string $name): string
{
    $s = mb_strtolower(trim($name));
    $s = strtr($s, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'i̇' => 'i', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ä' => 'a', 'ß' => 'ss', 'ã' => 'a', 'â' => 'a', 'ê' => 'e', 'ô' => 'o', 'ø' => 'o', 'å' => 'a']);
    if (function_exists('iconv')) { $t = @iconv('UTF-8', 'ASCII//TRANSLIT', $s); if ($t !== false) $s = $t; }
    $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);
    $s = preg_replace('/\b(fc|cf|sc|sk|as|ac|afc|ss|ssc|us|ud|cd|rc|rcd|sv|vfl|vfb|tsg|fk|jk|bk|club|calcio|1899|1846|1848|1909|1904|1907|1910|1913|04|05|07|09)\b/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

function team_name(?int $id): string
{
    static $c = [];
    if (!$id) return '?';
    return $c[$id] ??= (string)DB::val('SELECT name FROM teams WHERE id=?', [$id]);
}

function leagues(bool $activeOnly = true): array
{
    static $c = [];
    $k = (int)$activeOnly;
    if (!isset($c[$k])) {
        $c[$k] = [];
        foreach (DB::all('SELECT * FROM leagues' . ($activeOnly ? ' WHERE active=1' : '') . ' ORDER BY sort') as $r) $c[$k][$r['code']] = $r;
    }
    return $c[$k];
}
/** Lig adı: arşivli liglerde kendi adımız, diğerlerinde API'den gelen "Ülke · Lig" */
function league_name(string $code, ?array $f = null): string
{
    if (isset(leagues(false)[$code])) return leagues(false)[$code]['name'];
    $fmt = fn($r) => trim((!empty($r['country']) && $r['country'] !== 'World' ? $r['country'] . ' · ' : '') . $r['league_name']);
    if ($f && !empty($f['league_name'])) return $fmt($f);
    static $c = [];
    if (!array_key_exists($code, $c)) { $r = DB::one('SELECT league_name, country FROM fixtures WHERE league_code=? AND league_name IS NOT NULL LIMIT 1', [$code]); $c[$code] = $r ? $fmt($r) : $code; }
    return $c[$code];
}

/** Bu ligin arşivi ve modeli var mı (uzman analizi yapılabilir mi)? */
function analyzable(array $f): bool { return isset(leagues()[$f['league_code']]) && !empty($f['home_id']) && !empty($f['away_id']); }

/** Canlı maç dakikası / durum etiketi */
function live_label(array $f): string { return $f['status'] === 'HT' ? 'İY' : ((int)$f['minute'] . "'"); }

function initials(string $name): string
{
    $p = array_values(array_filter(preg_split('/[\s._-]+/u', trim($name))));
    if (!$p) return '?';
    return mb_strtoupper(count($p) > 1 ? mb_substr($p[0], 0, 1) . mb_substr($p[1], 0, 1) : mb_substr($p[0], 0, 2));
}

function invite_code(): string
{
    $a = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $r = '';
    for ($i = 0; $i < 8; $i++) $r .= $a[random_int(0, strlen($a) - 1)];
    return 'OL-' . substr($r, 0, 4) . '-' . substr($r, 4);
}

function is_live(array $f): bool { return in_array($f['status'], ['1H', 'HT', '2H', 'ET', 'BT', 'P', 'LIVE', 'INT'], true); }
function is_done(array $f): bool { return in_array($f['status'], ['FT', 'AET', 'PEN'], true); }
function is_void(array $f): bool { return in_array($f['status'], ['PST', 'CANC', 'ABD', 'AWD', 'WO'], true); }

/** Başarı yüzdesine göre renk sınıfı */
function tone(float $p): string { return $p >= 0.7 ? 'hi' : ($p >= 0.58 ? 'md' : 'lo'); }

function icon(string $n): string
{
    static $i = [
        'today' => '<path d="M4 6h16v14H4zM4 10h16M9 3v4M15 3v4"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.3 7.5 9.5 4.3-1.2 7.5-4.9 7.5-9.5V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'star' => '<path d="M12 3.5l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z"/>',
        'grid' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M3 14h18M9 4v16M15 4v16"/>',
        'chart' => '<path d="M4 20V4M4 20h16"/><path d="m7 15 4-4 3 3 5-6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'cog' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'chev' => '<path d="M9 6l6 6-6 6"/>',
        'back' => '<path d="M15 18l-6-6 6-6"/>',
        'send' => '<path d="M21.5 3.5 2.8 10.7c-.9.4-.9 1.6.1 1.9l4.6 1.5 1.8 5.6c.3.8 1.3 1 1.9.4l2.6-2.5 4.8 3.5c.7.5 1.7.1 1.9-.7l3.2-15.4c.2-1-.8-1.8-1.7-1.5z"/>',
        'db' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'logout' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . ($i[$n] ?? '') . '</svg>';
}

function logo(int $s = 32): string
{
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 32 32" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4f46e5"/><stop offset="1" stop-color="#7c3aed"/></linearGradient></defs><rect width="32" height="32" rx="9" fill="url(#lg)"/><rect x="8" y="17" width="4" height="8" rx="2" fill="#fff" opacity=".55"/><rect x="14" y="12" width="4" height="13" rx="2" fill="#fff" opacity=".8"/><rect x="20" y="7" width="4" height="18" rx="2" fill="#fff"/></svg>';
}

/** İşaretli yüzde: +%4,2 / −%3,1 */
function spct(?float $v, int $d = 0): string { return $v === null ? '–' : ($v >= 0 ? '+' : '−') . pct(abs($v), $d); }
