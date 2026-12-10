<?php
declare(strict_types=1);

/** Üyelerin işaretlediği seçenekler. Maç bitince tuttu/tutmadı kendiliğinden yazılır. */
final class Favorites
{
    /** Seçenek → maçtaki oran sütunu (oranı bilinenler) */
    public const ODD = ['MS 1' => 'o1', 'MS X' => 'ox', 'MS 2' => 'o2', '2,5 Üst' => 'oov', '2,5 Alt' => 'oun', 'KG Var' => 'oby', 'KG Yok' => 'obn'];

    public static function valid(string $m): bool { foreach (Sheet::defs() as $cols) if (isset($cols[$m])) return true; return false; }

    /** Ekle / çıkar. true = artık favoride */
    public static function toggle(int $uid, int $fid, string $m, ?float $p, ?int $n): bool
    {
        $ex = DB::val('SELECT id FROM favorites WHERE user_id=? AND fixture_id=? AND market=?', [$uid, $fid, $m]);
        if ($ex) { DB::q('DELETE FROM favorites WHERE id=? AND result IS NULL', [$ex]); return (bool)DB::val('SELECT id FROM favorites WHERE id=?', [$ex]); }
        $f = DB::one('SELECT * FROM fixtures WHERE api_id=?', [$fid]);
        if (!$f) throw new RuntimeException('Maç bulunamadı');
        $col = self::ODD[$m] ?? null;
        $xo = !empty($f['xodds']) ? (json_decode($f['xodds'], true) ?: []) : [];
        $odd = $xo[$m] ?? ($col && !empty($f[$col]) ? $f[$col] : null);
        DB::insert('favorites', ['user_id' => $uid, 'fixture_id' => $fid, 'market' => $m, 'prob' => $p, 'n' => $n,
            'odd' => $odd, 'created_at' => date('Y-m-d H:i:s')]);
        return true;
    }

    /** Bu maçta kullanıcının favorileri: [seçenek => true] */
    public static function of(int $uid, int $fid): array
    {
        return array_fill_keys(array_column(DB::all('SELECT market FROM favorites WHERE user_id=? AND fixture_id=?', [$uid, $fid]), 'market'), true);
    }

    /** Biten maçların favorilerini sonuçlandır */
    public static function settle(): int
    {
        $rows = DB::all("SELECT fv.id, fv.market, f.gh, f.ga, f.hth, f.hta, f.status FROM favorites fv JOIN fixtures f ON f.api_id = fv.fixture_id
                         WHERE fv.result IS NULL AND f.gh IS NOT NULL AND f.status IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO')");
        $fns = [];
        foreach (Sheet::defs() as $cols) $fns += $cols;
        $n = 0;
        foreach ($rows as $r) {
            if (in_array($r['status'], ['PST', 'CANC', 'ABD'], true)) { $res = 2; } // ertelendi / iptal: geçersiz
            else {
                $fn = $fns[$r['market']] ?? null;
                if (!$fn) continue;
                $v = $fn((int)$r['gh'], (int)$r['ga'], $r['hth'] === null ? null : (int)$r['hth'], $r['hta'] === null ? null : (int)$r['hta']);
                if ($v === null) continue; // ilk yarı skoru henüz yok
                $res = $v ? 1 : 0;
            }
            DB::update('favorites', ['result' => $res, 'settled_at' => date('Y-m-d H:i:s')], 'id=?', [$r['id']]);
            $n++;
        }
        return $n;
    }

    /** Canlı maçta şu anki skora göre "şu an tutuyor mu" */
    public static function now(array $fv): ?bool
    {
        if ($fv['gh'] === null) return null;
        foreach (Sheet::defs() as $cols) if (isset($cols[$fv['market']])) {
            $v = $cols[$fv['market']]((int)$fv['gh'], (int)$fv['ga'], $fv['hth'] === null ? null : (int)$fv['hth'], $fv['hta'] === null ? null : (int)$fv['hta']);
            return $v === null ? null : (bool)$v;
        }
        return null;
    }

    public static function list(int $uid): array
    {
        return DB::all('SELECT fv.*, f.home_name, f.away_name, f.kickoff, f.status, f.minute, f.gh, f.ga, f.hth, f.hta, f.league_code, f.league_name, f.country
                        FROM favorites fv LEFT JOIN fixtures f ON f.api_id = fv.fixture_id WHERE fv.user_id=? ORDER BY (fv.result IS NULL) DESC, f.kickoff DESC, fv.id DESC LIMIT 400', [$uid]);
    }
}
