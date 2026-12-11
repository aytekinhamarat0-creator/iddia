<?php
declare(strict_types=1);

/**
 * Canlı sinyaller: oynanan her maç için dakika, skor ve kırmızı kartlara göre kalan sürenin
 * gol beklentisi (maç öncesi orandan çıkarılan Poisson) hesaplanır; ikinci yarıda arşivden
 * "aynı ilk yarı skoru + benzer oran" maçlarının sonuçlarıyla harmanlanır.
 * Canlı oranlar (/odds/live) 2 dakikada bir çekilir.
 */
final class LiveSignals
{
    public const STORE_P = 0.70;
    public const SHOW_P = 0.75;
    public const MIN_ODD = 1.40; // canlı sinyal yalnız güncel oranı en az 1,40 olan seçeneklerde
    private const ODDS_EVERY = 60;
    public const ODDS_FRESH = 180; // canlı oran en fazla 3 dk eski olabilir
    private const STATS_EVERY = 240;
    private const LIVE = ['1H', 'HT', '2H', 'ET', 'BT', 'P', 'LIVE', 'INT'];

    private static function file(): string { return STORAGE . '/cache/live_sig.json'; }

    public static function get(): array
    {
        $d = is_file(self::file()) ? json_decode((string)file_get_contents(self::file()), true) : null;
        return is_array($d) ? $d : ['at' => null, 'list' => [], 'n' => 0];
    }

    /** Canlı oranları çek (her 2 dk) ve sinyalleri yeniden hesapla */
    public static function tick(): ?string
    {
        $fetched = 0;
        if (Sync::allLeagues() && strtotime((string)setting('sync_lodds', '2000-01-01')) < time() - self::ODDS_EVERY) {
            setting_set('sync_lodds', date('Y-m-d H:i:s'));
            $j = Api::get('/odds/live', []);
            foreach ($j['response'] ?? [] as $r) {
                $id = (int)($r['fixture']['id'] ?? 0);
                if (!$id) continue;
                $fx = DB::one('SELECT gh, ga, status FROM fixtures WHERE api_id=?', [$id]);
                if (!$fx) continue; // sistemde olmayan (izinsiz lig) maç
                $st = $r['status'] ?? [];
                // Bahis şirketi pazarı durdurduysa (gol, penaltı, VAR) oranlar donuktur: kullanma
                if (!empty($st['stopped']) || !empty($st['blocked']) || !empty($st['finished'])) { DB::update('fixtures', ['lodds' => null, 'lodds_at' => null], 'api_id=?', [$id]); continue; }
                // Oran akışındaki skor + dakika en taze bilgidir: maç kaydını da güncelle
                $og = $r['teams']['home']['goals'] ?? null; $oa = $r['teams']['away']['goals'] ?? null;
                $upd = [];
                if ($og !== null && $oa !== null) $upd += ['gh' => (int)$og, 'ga' => (int)$oa];
                if (!empty($r['fixture']['status']['elapsed'])) $upd['minute'] = (int)$r['fixture']['status']['elapsed'];
                AllOdds::save($id, $r['odds'] ?? [], true);
                $lo = self::parseOdds($r['odds'] ?? []);
                // Oranın güncellendiği an (API zamanı) — eskiyse kullanılmaz
                $at = !empty($r['update']) ? date('Y-m-d H:i:s', strtotime($r['update'])) : date('Y-m-d H:i:s');
                $upd += $lo ? ['lodds' => json_encode($lo, JSON_UNESCAPED_UNICODE), 'lodds_at' => $at] : ['lodds' => null, 'lodds_at' => null];
                if ($upd) DB::update('fixtures', $upd + ['updated_at' => date('Y-m-d H:i:s')], 'api_id=?', [$id]);
                if ($lo) $fetched++;
            }
        }
        if (Sync::allLeagues() && strtotime((string)setting('sync_lstats', '2000-01-01')) < time() - self::STATS_EVERY) {
            setting_set('sync_lstats', date('Y-m-d H:i:s'));
            // Oranı olan canlı maçların istatistiği: 20'şerli paket, en fazla 2 istek
            $ids = array_column(DB::all("SELECT api_id FROM fixtures WHERE status IN ('1H','2H') AND o1 IS NOT NULL ORDER BY (league_code LIKE 'A%'), kickoff LIMIT 40"), 'api_id');
            foreach (array_chunk($ids, 20) as $ch) {
                $j = Api::get('/fixtures', ['ids' => implode('-', $ch)]);
                foreach ($j['response'] ?? [] as $r) if ($st = self::parseStats($r)) DB::update('fixtures', ['lstats' => json_encode($st), 'lstats_at' => date('Y-m-d H:i:s')], 'api_id=?', [(int)$r['fixture']['id']]);
            }
        }
        $d = self::build();
        return 'Canlı sinyal: ' . count($d['list']) . ' (' . $d['n'] . ' maç' . ($fetched ? ", $fetched canlı oran" : '') . ')';
    }

    /** Canlı bahis pazarları → seçenek etiketi => oran (askıdakiler hariç) */
    public static function parseOdds(array $bets): array
    {
        $out = []; $ln = fn($h) => str_replace('.', ',', rtrim(rtrim(number_format((float)$h, 1, '.', ''), '0'), '.'));
        foreach ($bets as $b) {
            $n = strtolower(trim((string)($b['name'] ?? '')));
            foreach ($b['values'] ?? [] as $v) {
                if (!empty($v['suspended'])) continue;
                $val = (string)($v['value'] ?? ''); $odd = (float)($v['odd'] ?? 0); $h = $v['handicap'] ?? null;
                if ($odd <= 1) continue;
                $k = null;
                if ($n === 'fulltime result') $k = ['Home' => 'MS 1', 'Draw' => 'MS X', 'Away' => 'MS 2'][$val] ?? null;
                elseif ($n === 'double chance') $k = ['Home/Draw' => '1-X', 'Draw/Away' => 'X-2', 'Home/Away' => '1-2', '1X' => '1-X', 'X2' => 'X-2', '12' => '1-2', 'Home or Draw' => '1-X', 'Away or Draw' => 'X-2', 'Draw or Away' => 'X-2', 'Home or Away' => '1-2'][$val] ?? null;
                elseif ($n === 'both teams to score') $k = ['Yes' => 'KG Var', 'No' => 'KG Yok'][$val] ?? null;
                elseif ($n === 'match goals' && $h !== null && fmod((float)$h, 1.0) == 0.5) $k = $ln($h) . ' ' . ($val === 'Over' ? 'Üst' : 'Alt');
                if ($k !== null) $out[$k] = $odd;
            }
        }
        return $out;
    }

    /** /fixtures?ids yanıtından ev/dep şut, isabet, korner, topla oynama */
    public static function parseStats(array $r): array
    {
        $map = ['Total Shots' => 's', 'Shots on Goal' => 'sot', 'Corner Kicks' => 'c', 'Ball Possession' => 'pos', 'Shots insidebox' => 'box'];
        $hid = $r['teams']['home']['id'] ?? null; $out = [];
        foreach ($r['statistics'] ?? [] as $t) {
            $side = ($t['team']['id'] ?? null) === $hid ? 'h' : 'a';
            foreach ($t['statistics'] ?? [] as $st) if (isset($map[$st['type'] ?? ''])) $out[$side][$map[$st['type']]] = (int)rtrim((string)($st['value'] ?? 0), '%');
        }
        return isset($out['h'], $out['a']) ? $out : [];
    }

    /**
     * Baskı endeksi: oynanan süreye göre isabetli şut ve şut hızı lig ortalamasıyla kıyaslanır.
     * 1 = ortalama; 1,3 = belirgin baskı; 0,75 = pasif. Kalan gol beklentisini ölçekler.
     */
    public static function pressure(array $st, int $minute): array
    {
        $m = max(15, min(90, $minute)); $k = 90 / $m;
        $f = function (array $t) use ($k) {
            $sot = ($t['sot'] ?? 0) * $k; $sh = ($t['s'] ?? 0) * $k; $c = ($t['c'] ?? 0) * $k;
            $x = 0.5 * $sot / 4.3 + 0.3 * $sh / 12.5 + 0.2 * $c / 5.0;   // maç başı tipik değerlere oran
            return max(0.7, min(1.45, 0.55 + 0.45 * $x));                   // aşırı tepkiyi sınırla
        };
        return [$f($st['h'] ?? []), $f($st['a'] ?? [])];
    }

    /** Maç öncesi orandan (1-X-2 ve 2,5) ev/dep gol beklentisi */
    public static function lambdas(array $f): ?array
    {
        if (!empty($f['lam_h']) && !empty($f['lam_a'])) return [(float)$f['lam_h'], (float)$f['lam_a']];
        if (empty($f['o1']) || empty($f['o2']) || empty($f['ox'])) return null;
        $s = 1 / $f['o1'] + 1 / $f['ox'] + 1 / $f['o2'];
        $p1 = 1 / $f['o1'] / $s; $p2 = 1 / $f['o2'] / $s;
        $po = null;
        if (!empty($f['oov']) && !empty($f['oun'])) { $t = 1 / $f['oov'] + 1 / $f['oun']; $po = 1 / $f['oov'] / $t; }
        $best = [1.4, 1.1]; $err = INF;
        for ($h = 0.2; $h <= 3.6; $h += 0.1) for ($a = 0.2; $a <= 3.6; $a += 0.1) {
            [$w, , $l, $ov] = self::fullMarkets($h, $a);
            $e = ($w - $p1) ** 2 + ($l - $p2) ** 2 + ($po === null ? 0 : ($ov - $po) ** 2);
            if ($e < $err) { $err = $e; $best = [$h, $a]; }
        }
        if ((int)$f['api_id'] > 0) DB::update('fixtures', ['lam_h' => round($best[0], 2), 'lam_a' => round($best[1], 2)], 'api_id=?', [(int)$f['api_id']]);
        return $best;
    }

    private static function fullMarkets(float $h, float $a): array
    {
        $w = $d = $l = $ov = 0.0;
        for ($i = 0; $i <= 8; $i++) { $pi = GoalModel::pois($h, $i); for ($j = 0; $j <= 8; $j++) { $p = $pi * GoalModel::pois($a, $j);
            if ($i > $j) $w += $p; elseif ($i === $j) $d += $p; else $l += $p; if ($i + $j > 2) $ov += $p; } }
        return [$w, $d, $l, $ov];
    }

    /** Kalan sürenin gol payı (ikinci yarı biraz daha gollü) */
    private static function remaining(array $f): float
    {
        $m = (int)$f['minute'];
        if ($f['status'] === 'HT') return 0.56;
        if ($f['status'] === '1H') return max(0.0, (45 - min($m, 45)) / 45) * 0.44 + 0.56 + 0.02;
        if ($f['status'] === '2H') return max(0.0, (90 - min($m, 90)) / 45) * 0.56 + 0.03;
        return 0.0; // uzatma / penaltı: sinyal yok
    }

    /**
     * Arşiv: maç öncesi oranı benzer geçmiş maçlar.
     * Devre arası / 2. yarı: aynı ilk yarı skoruyla biten maçların maç sonu dağılımı.
     * 1. yarı (20. dk sonrası): ilk yarıyı şu anki skorla kapatan maçlar (skor durumu en yakın örnek).
     */
    private static function archive(array $f): ?array
    {
        if (in_array($f['status'], ['HT', '2H'], true) && $f['hth'] !== null) { $h = (int)$f['hth']; $a = (int)$f['hta']; }
        elseif ($f['status'] === '1H' && (int)$f['minute'] >= 20) { $h = (int)$f['gh']; $a = (int)$f['ga']; }
        else return null;
        static $memo = [];
        $k = $f['api_id'] . "|$h|$a";
        if (!isset($memo[$k])) {
            $rows = array_filter(Sheet::rows($f, Sheet::options(['d' => '0.20'], $f), 3000), fn($m) => (int)$m['hthg'] === $h && (int)$m['htag'] === $a);
            $memo[$k] = count($rows) >= 30 ? array_values($rows) : null;
        }
        return $memo[$k];
    }

    public static function build(): array
    {
        $fx = DB::all('SELECT * FROM fixtures WHERE status IN (' . DB::in(self::LIVE) . ')', self::LIVE);
        $list = [];
        foreach ($fx as $f) {
            // Skoru 5 dakikadır güncellenmeyen maç: durumdan emin değiliz, sinyal üretme
            if (empty($f['updated_at']) || strtotime((string)$f['updated_at']) < time() - 420) continue;
            $rem = self::remaining($f);
            if ($rem <= 0.03) continue;
            $lam = self::lambdas($f);
            if (!$lam) continue;
            $gh = (int)$f['gh']; $ga = (int)$f['ga'];
            $rh = (int)($f['red_h'] ?? 0); $ra = (int)($f['red_a'] ?? 0);
            $lh = $lam[0] * $rem * (0.72 ** $rh) * (1.12 ** $ra);
            $la = $lam[1] * $rem * (0.72 ** $ra) * (1.12 ** $rh);
            $press = null;
            if ($f['lstats'] && strtotime((string)$f['lstats_at']) > time() - 600 && (int)$f['minute'] >= 15 && ($st = json_decode($f['lstats'], true))) {
                $press = self::pressure($st, (int)$f['minute']); $lh *= $press[0]; $la *= $press[1];
            }
            // kalan gol dağılımı → nihai skor olasılıkları
            $P = [];
            for ($i = 0; $i <= 7; $i++) { $pi = GoalModel::pois($lh, $i); for ($j = 0; $j <= 7; $j++) $P[] = [$gh + $i, $ga + $j, $pi * GoalModel::pois($la, $j)]; }
            $tot = array_sum(array_column($P, 2));
            $pr = fn(callable $c) => array_sum(array_map(fn($x) => $c($x[0], $x[1]) ? $x[2] : 0, $P)) / $tot;
            $mk = [
                'MS 1' => fn($h, $a) => $h > $a, 'MS X' => fn($h, $a) => $h === $a, 'MS 2' => fn($h, $a) => $h < $a,
                '1-X' => fn($h, $a) => $h >= $a, 'X-2' => fn($h, $a) => $h <= $a, '1-2' => fn($h, $a) => $h !== $a,
            ];
            if (!($gh && $ga)) { $mk['KG Var'] = fn($h, $a) => $h > 0 && $a > 0; $mk['KG Yok'] = fn($h, $a) => !($h > 0 && $a > 0); }
            $t0 = $gh + $ga;
            for ($k = 0; $k <= 1; $k++) { $L = $t0 + $k + 0.5; $lb = str_replace('.', ',', (string)$L); $mk["$lb Üst"] = fn($h, $a) => $h + $a > $L; }
            for ($k = 0; $k <= 2; $k++) { $L = $t0 + $k + 0.5; $lb = str_replace('.', ',', (string)$L); $mk["$lb Alt"] = fn($h, $a) => $h + $a < $L; }
            $arch = self::archive($f);
            // Canlı oran yalnız taze ise (son 5 dk) kullanılır; bahis şirketi pazarı kapattıysa eski oran gösterilmez
            $lo = $f['lodds'] && strtotime((string)$f['lodds_at']) > time() - self::ODDS_FRESH ? (json_decode($f['lodds'], true) ?: []) : [];
            foreach ($mk as $lb => $c) {
                // 1) Model: kalan süre + skor + kırmızı kart + baskı → Poisson
                $pm = $pr($c); $p = $pm; $src = ['model']; $n = null; $pa = null; $pk = null;
                // 2) Arşiv: benzer oranlı geçmiş maçlarda aynı skor durumundan sonra ne oldu
                if ($arch) {
                    $hit = count(array_filter($arch, fn($m) => $c((int)$m['fthg'], (int)$m['ftag'])));
                    $pa = $hit / count($arch);
                    $w = $f['status'] === '1H' ? 0.15 + 0.15 * min(1, ((int)$f['minute'] - 20) / 25)  // 1. yarıda arşiv daha az belirleyici
                        : ($f['status'] === 'HT' ? 0.45 : max(0.2, 0.45 - ((int)$f['minute'] - 45) / 100)); // 2. yarıda dakika ilerledikçe model ağırlığı artar
                    $p = (1 - $w) * $p + $w * $pa; $src[] = 'arşiv'; $n = count($arch);
                }
                // 3) Piyasa: güncel canlı oranın marjsız olasılığı (genel görüş)
                if ($lo && ($pk = Market::implied($lb, $lo)) !== null) { $p = 0.75 * $p + 0.25 * $pk; $src[] = 'piyasa'; }
                if ($p < self::STORE_P || $p > 0.995) continue;      // kesinleşmiş gibi olanları gösterme
                $odd = Signals::saneOdd($lo[$lb] ?? null, $p);
                if (!$odd || $odd < self::MIN_ODD) continue;         // güncel oranı 1,40 altı ya da oran yok: sinyal verme
                $src = implode('+', $src);
                $list[] = ['fid' => (int)$f['api_id'], 'home' => $f['home_name'], 'away' => $f['away_name'], 'league' => league_name($f['league_code'], $f),
                    'min' => live_label($f), 'gh' => $gh, 'ga' => $ga, 'm' => $lb, 'p' => round($p, 4), 'odd' => $odd, 'src' => $src, 'n' => $n, 'pm' => round($pm, 3), 'pa' => $pa === null ? null : round($pa, 3), 'pk' => $pk === null ? null : round($pk, 3),
                    'red' => $rh + $ra, 'ev' => $odd ? round($p * $odd - 1, 4) : null, 'press' => $press ? [round($press[0], 2), round($press[1], 2)] : null,
                    'kickoff' => $f['kickoff'], 'lg' => $f['league_code'], 'g' => preg_match('/(Üst|Alt|KG)/u', $lb) ? 'Gol' : 'Maç sonucu'];
            }
        }
        // Aynı maçta en fazla 3 seçenek: liste tek maçla dolmasın
        usort($list, fn($a, $b) => [$b['p'], $b['odd'] ?? 0] <=> [$a['p'], $a['odd'] ?? 0]);
        $cnt = []; $list = array_values(array_filter($list, function ($x) use (&$cnt) { $cnt[$x['fid']] = ($cnt[$x['fid']] ?? 0) + 1; return $cnt[$x['fid']] <= 3; }));
        $d = ['at' => date('Y-m-d H:i:s'), 'n' => count($fx), 'list' => $list];
        @mkdir(STORAGE . '/cache', 0755, true);
        file_put_contents(self::file(), json_encode($d, JSON_UNESCAPED_UNICODE));
        SignalLog::live($list);
        return $d;
    }
}
