<?php
declare(strict_types=1);

/**
 * Sinyaller: bültendeki her maç için oran tablosunun (varsayılan filtrelerle) %90 ve üstü
 * gerçekleşme yüzdesi verdiği seçenekler. Ağır hesap olduğu için gün gün önbelleğe yazılır,
 * arka planda (senkron sonrası) yenilenir.
 */
final class Signals
{
    /** Önbelleğe yazılan alt sınır; ekranda kullanıcı filtresi daha yükseğini seçer */
    public const STORE_P = 0.70;
    public const MIN_P = 0.90;   // varsayılan görünüm
    public const MIN_N = 20;
    /** Sinyaller sayfasının varsayılanı: kaç saat içinde başlayacak maçlar */
    public const SOON_H = 3;

    /**
     * Oran, olasılıkla çelişiyorsa (eski / yanlış eşleşmiş oran) kullanılmaz.
     * Örn. %95 dediğimiz bir seçeneğe 1,60 (piyasa ~%60) görünüyorsa oran bayattır: gösterme.
     */
    public static function saneOdd($odd, float $p): ?float
    {
        if (!$odd || $odd <= 1) return null;
        return abs(1 / $odd - $p) > 0.25 ? null : (float)$odd;
    }

    /**
     * Gösterim anında güncel oranı ekle: odd = şimdiki oran, odd0 = sinyal hesaplandığındaki oran, oat = oran saati.
     * Canlıda canlı oran (2 dk'da bir), maç öncesinde son bülten oranı kullanılır. Değer de güncel orana göre yeniden hesaplanır.
     */
    public static function withCurrentOdds(array $list, bool $live = false): array
    {
        $ids = array_values(array_unique(array_column($list, 'fid')));
        if (!$ids) return $list;
        $fx = [];
        foreach (array_chunk($ids, 500) as $ch) foreach (DB::all('SELECT api_id, o1, ox, o2, oov, oun, oby, obn, xodds, odds_at, lodds, lodds_at, gh, ga, status, minute FROM fixtures WHERE api_id IN (' . DB::in($ch) . ')', $ch) as $r) $fx[(int)$r['api_id']] = $r;
        foreach ($list as &$x) {
            $f = $fx[(int)$x['fid']] ?? null; if (!$f) continue;
            if ($live) {
                $od = $f['lodds'] && strtotime((string)$f['lodds_at']) > time() - LiveSignals::ODDS_FRESH ? (json_decode($f['lodds'], true) ?: []) : []; $at = $f['lodds_at'];
                // Sinyal hesaplandıktan sonra skor değiştiyse ya da maç bittiyse bu sinyal artık geçersiz
                if ((int)$f['gh'] !== (int)($x['gh'] ?? -1) || (int)$f['ga'] !== (int)($x['ga'] ?? -1) || !is_live($f)) { $x['stale'] = true; }
            }
            else {
                $od = $f['xodds'] ? (json_decode($f['xodds'], true) ?: []) : [];
                foreach (Favorites::ODD as $lb => $col) if (empty($od[$lb]) && !empty($f[$col])) $od[$lb] = (float)$f[$col];
                $at = $f['odds_at'];
            }
            $cur = self::saneOdd(isset($od[$x['m']]) ? (float)$od[$x['m']] : null, (float)$x['p']);
            $x['odd0'] = $x['odd'] ?? null;
            if ($cur) { $x['odd'] = $cur; $x['ev'] = round($x['p'] * $cur - 1, 4); }
            elseif ($live) { $x['odd'] = null; $x['ev'] = null; } // canlıda taze ve tutarlı oran yoksa oran gösterme
            else { $x['odd'] = self::saneOdd($x['odd'] ?? null, (float)$x['p']); if (!$x['odd']) $x['ev'] = null; }
            $x['oat'] = $at;
        }
        unset($x);
        if ($live) $list = array_values(array_filter($list, fn($r) => empty($r['stale']) && ($r['odd'] ?? 0) >= LiveSignals::MIN_ODD));
        return $list;
    }
    private const NEAR_TTL = 900;    // bugün ve yarın: 15 dk
    private const FAR_TTL = 6 * 3600; // sonraki günler: 6 saat
    private const BUDGET = 20;       // bir turda en fazla saniye

    private static function file(string $day): string { return STORAGE . '/cache/sig3_' . $day . '.json'; }

    /** Bir günün sinyalleri (önbellekten) */
    public static function day(string $day): ?array
    {
        $f = self::file($day);
        if (!is_file($f)) return null;
        $d = json_decode((string)file_get_contents($f), true);
        if (!is_array($d)) return null;
        // Başlamış / bitmiş maçları listeden düş
        $now = date('Y-m-d H:i:s');
        $d['list'] = array_values(array_filter($d['list'] ?? [], fn($s) => $s['kickoff'] > $now));
        return $d;
    }

    /** Ağırlıklar: benzer maçlar / piyasa / takım modeli (olmayan bileşen düşer, kalanlar yeniden ölçeklenir) */
    public const W = ['sim' => 0.45, 'mkt' => 0.35, 'mod' => 0.20];

    /** Takım modeli (yalnız arşivli liglerde): seçenek etiketi => olasılık */
    private static function model(array $f): array
    {
        if (!analyzable($f)) return [];
        try { $a = Engine::cached($f); } catch (Throwable $e) { return []; }
        $m = $a['model'] ?? []; $hv = $a['halves'] ?? []; $cc = $a['cc'] ?? null; $o = [];
        if (isset($m['1'])) {
            $o += ['MS 1' => $m['1'], 'MS X' => $m['X'], 'MS 2' => $m['2'], '1-X' => $m['1'] + $m['X'], 'X-2' => $m['X'] + $m['2'], '1-2' => $m['1'] + $m['2'],
                   'KG Var' => $m['btts'], 'KG Yok' => 1 - $m['btts']];
            foreach (['1,5' => 'o15', '2,5' => 'o25', '3,5' => 'o35'] as $l => $k) { $o["$l Üst"] = $m[$k]; $o["$l Alt"] = 1 - $m[$k]; }
        }
        if (isset($hv['ht'])) { $o['İY 1'] = $hv['ht']['1']; $o['İY X'] = $hv['ht']['X']; $o['İY 2'] = $hv['ht']['2']; }
        if (isset($hv['ht_o15'])) $o['İY 1,5 Üst'] = $hv['ht_o15'];
        if ($cc) {
            foreach (['8,5' => 'c85', '9,5' => 'c95', '10,5' => 'c105'] as $l => $k) $o["Korner $l Ü"] = $cc[$k];
            $o['Korner 9,5 A'] = 1 - $cc['c95'];
            $o['Kart 3,5 Ü'] = $cc['k35']; $o['Kart 4,5 Ü'] = $cc['k45']; $o['Kart 3,5 A'] = 1 - $cc['k35'];
        }
        return $o;
    }

    /**
     * Bir maçın güçlü seçenekleri.
     * Benzer maçlar: oranı yakın olana ve yeni sezona daha çok ağırlık (etkin örnek sayısı buna göre).
     * Son olasılık: benzer maçlar + piyasa (marjsız) + takım modeli. Sıralama: Wilson alt sınırı.
     */
    public static function forFixture(array $f): array
    {
        $rows = Sheet::rows($f, Sheet::options([], $f), 800);
        if (count($rows) < self::MIN_N) return [];
        $now = time(); $w = [];
        foreach ($rows as $i => $m) {
            $dist = abs($m['o1'] - $f['o1']) / $f['o1'] + abs($m['o2'] - $f['o2']) / $f['o2'];
            if (!empty($f['oov']) && !empty($m['oov'])) $dist += 0.5 * abs($m['oov'] - $f['oov']) / $f['oov'];
            $age = max(0, ($now - strtotime($m['match_date'])) / 31557600);
            $w[$i] = 1 / (1 + ($dist / 0.06) ** 2) * 0.88 ** $age;
        }
        $odds = $f['xodds'] ? (json_decode($f['xodds'], true) ?: []) : [];
        foreach (Favorites::ODD as $lb => $col) if (empty($odds[$lb]) && !empty($f[$col])) $odds[$lb] = (float)$f[$col];
        $mod = self::model($f);
        $out = [];
        foreach (Sheet::groups() as $g => $cols) foreach ($cols as $lb => $fn) {
            $S = $W = $W2 = 0.0; $hit = $n = 0;
            foreach ($rows as $i => $m) { $v = $fn($m); if ($v === null) continue; $n++; $W += $w[$i]; $W2 += $w[$i] ** 2; if ($v) { $hit++; $S += $w[$i]; } }
            if ($n < self::MIN_N || $W <= 0) continue;
            $ps = $S / $W; $neff = $W * $W / $W2;
            $comp = ['sim' => $ps];
            if (($pm = Market::implied($lb, $odds)) !== null) $comp['mkt'] = $pm;
            if (isset($mod[$lb])) $comp['mod'] = (float)$mod[$lb];
            $tw = 0.0; $p = 0.0;
            foreach ($comp as $k => $v) { $p += self::W[$k] * $v; $tw += self::W[$k]; }
            $p /= $tw;
            if ($p < self::STORE_P) continue;
            $spread = count($comp) > 1 ? max($comp) - min($comp) : null;
            // Piyasa/model desteği belirsizliği azaltır: etkin örneğe ek güven
            $lbP = Market::lower($p, $neff * (1 + 0.5 * (count($comp) - 1)));
            $odd = self::saneOdd($odds[$lb] ?? null, $p);
            $out[] = ['g' => $g, 'm' => $lb, 'p' => round($p, 4), 'lb' => round($lbP, 4), 'hit' => $hit, 'n' => $n, 'ne' => (int)round($neff),
                'ev' => $odd ? round($p * $odd - 1, 4) : null, 'odd' => $odd ? (float)$odd : null,
                'agree' => $spread === null ? null : ($spread <= 0.07 ? 1 : ($spread >= 0.20 ? -1 : 0)), 'c' => array_map(fn($v) => round($v, 3), $comp)];
        }
        return $out;
    }

    public static function build(string $day): array
    {
        $fx = DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND o1 IS NOT NULL AND ox IS NOT NULL AND o2 IS NOT NULL AND status IN ('NS','TBD') ORDER BY kickoff",
            [max($day . ' 00:00:00', date('Y-m-d H:i:s')), $day . ' 23:59:59']);
        $list = [];
        foreach ($fx as $f) foreach (self::forFixture($f) as $s)
            $list[] = $s + ['fid' => (int)$f['api_id'], 'kickoff' => $f['kickoff'], 'home' => $f['home_name'], 'away' => $f['away_name'],
                'league' => league_name($f['league_code'], $f), 'lg' => $f['league_code'], 'inj' => Extras::injuryNote($f)];
        usort($list, fn($a, $b) => [$b['lb'], $b['p']] <=> [$a['lb'], $a['p']]);
        $d = ['at' => date('Y-m-d H:i:s'), 'fixtures' => count($fx), 'list' => $list];
        @mkdir(STORAGE . '/cache', 0755, true);
        file_put_contents(self::file($day), json_encode($d, JSON_UNESCAPED_UNICODE));
        SignalLog::pre($day, $list);
        return $d;
    }

    /** Eskiyen günleri yenile (yakın günler önce); süre sınırlı */
    public static function tick(): ?string
    {
        $t0 = microtime(true); $done = [];
        for ($i = 0; $i < Sync::DAYS; $i++) {
            if (microtime(true) - $t0 > self::BUDGET) break;
            $day = date('Y-m-d', strtotime("+$i day"));
            $f = self::file($day);
            $ttl = $i < 2 ? self::NEAR_TTL : self::FAR_TTL;
            if (is_file($f) && filemtime($f) > time() - $ttl) continue;
            $d = self::build($day);
            $done[] = substr($day, 5) . ':' . count($d['list']);
        }
        // eski günlerin dosyalarını sil
        foreach (glob(STORAGE . '/cache/sig*_*.json') ?: [] as $f) if (substr(basename($f), -15, 10) < date('Y-m-d') || str_starts_with(basename($f), 'sig_')) @unlink($f);
        return $done ? 'Sinyal: ' . implode(' ', $done) : null;
    }
}
