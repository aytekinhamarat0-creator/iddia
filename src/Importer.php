<?php
declare(strict_types=1);

/** football-data.co.uk ücretsiz arşivi: sonuçlar, oranlar, şut, korner, kart */
final class Importer
{
    /** kod => [ad, ülke, API-Football lig no, aktif, sıra] */
    public const LEAGUES = [
        'T1' => ['Süper Lig', 'Türkiye', 203, 1, 1], 'E0' => ['Premier League', 'İngiltere', 39, 1, 2],
        'SP1' => ['La Liga', 'İspanya', 140, 1, 3], 'I1' => ['Serie A', 'İtalya', 135, 1, 4],
        'D1' => ['Bundesliga', 'Almanya', 78, 1, 5], 'F1' => ['Ligue 1', 'Fransa', 61, 1, 6],
        'E1' => ['Championship', 'İngiltere', 40, 0, 7], 'N1' => ['Eredivisie', 'Hollanda', 88, 0, 8],
        'P1' => ['Liga Portugal', 'Portekiz', 94, 1, 9], 'B1' => ['Pro League', 'Belçika', 144, 1, 10],
        'SC0' => ['Premiership', 'İskoçya', 179, 1, 11], 'D2' => ['2. Bundesliga', 'Almanya', 79, 0, 12],
        'I2' => ['Serie B', 'İtalya', 136, 0, 13], 'SP2' => ['La Liga 2', 'İspanya', 141, 0, 14],
        'F2' => ['Ligue 2', 'Fransa', 62, 0, 15], 'G1' => ['Super League', 'Yunanistan', 197, 0, 16],
        'E2' => ['League One', 'İngiltere', 41, 1, 17], 'E3' => ['League Two', 'İngiltere', 42, 1, 18],
    ];

    public static function seed(): void
    {
        foreach (self::LEAGUES as $c => [$n, $co, $api, $act, $s]) {
            if (!DB::one('SELECT code FROM leagues WHERE code=?', [$c])) DB::insert('leagues', ['code' => $c, 'name' => $n, 'country' => $co, 'api_id' => $api, 'active' => $act, 'sort' => $s]);
        }
    }

    public static function url(string $lg, string $season): string { return "https://www.football-data.co.uk/mmz4281/$season/$lg.csv"; }

    public static function fetch(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => 'Mozilla/5.0 OranLab']);
        $b = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        if ($b === false || $code >= 400) throw new RuntimeException("İndirilemedi ($code) $err");
        return (string)$b;
    }

    /** @return array{0:int,1:int} [yeni, güncellenen] */
    public static function import(string $csv, string $lg, string $season): array
    {
        if (!mb_check_encoding($csv, 'UTF-8')) $csv = mb_convert_encoding($csv, 'UTF-8', 'ISO-8859-1');
        $lines = preg_split('/\r\n|\n|\r/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $csv)));
        if (count($lines) < 2) return [0, 0];
        $ix = array_flip(array_map('trim', str_getcsv(array_shift($lines), ',', '"', '')));
        $get = function (array $r, array $keys) use ($ix) {
            foreach ($keys as $k) if (isset($ix[$k], $r[$ix[$k]]) && trim($r[$ix[$k]]) !== '') return trim($r[$ix[$k]]);
            return null;
        };
        $o = fn($v) => ($v === null || !is_numeric($v) || (float)$v <= 1) ? null : round((float)$v, 2);
        $n = fn($v) => ($v === null || !is_numeric($v)) ? null : (int)$v;
        $new = $upd = 0;
        DB::pdo()->beginTransaction();
        try {
            foreach ($lines as $line) {
                $r = str_getcsv($line, ',', '"', '');
                $h = $get($r, ['HomeTeam', 'Home']); $a = $get($r, ['AwayTeam', 'Away']); $d = self::date((string)$get($r, ['Date']));
                if (!$h || !$a || !$d) continue;
                $row = [
                    'league_code' => $lg, 'season' => $season, 'match_date' => $d, 'home_id' => self::team($h, $lg), 'away_id' => self::team($a, $lg),
                    'fthg' => $n($get($r, ['FTHG', 'HG'])), 'ftag' => $n($get($r, ['FTAG', 'AG'])), 'hthg' => $n($get($r, ['HTHG'])), 'htag' => $n($get($r, ['HTAG'])),
                    'o1' => $o($get($r, ['AvgH', 'BbAvH', 'B365H', 'PSH'])), 'ox' => $o($get($r, ['AvgD', 'BbAvD', 'B365D', 'PSD'])), 'o2' => $o($get($r, ['AvgA', 'BbAvA', 'B365A', 'PSA'])),
                    'oov' => $o($get($r, ['Avg>2.5', 'BbAv>2.5', 'B365>2.5'])), 'oun' => $o($get($r, ['Avg<2.5', 'BbAv<2.5', 'B365<2.5'])),
                    'hs' => $n($get($r, ['HS'])), 'aws' => $n($get($r, ['AS'])), 'hst' => $n($get($r, ['HST'])), 'ast' => $n($get($r, ['AST'])),
                    'hc' => $n($get($r, ['HC'])), 'ac' => $n($get($r, ['AC'])), 'hy' => $n($get($r, ['HY'])), 'ay' => $n($get($r, ['AY'])), 'hr' => $n($get($r, ['HR'])), 'ar' => $n($get($r, ['AR'])),
                ];
                $id = DB::val('SELECT id FROM matches WHERE league_code=? AND match_date=? AND home_id=? AND away_id=?', [$lg, $d, $row['home_id'], $row['away_id']]);
                if ($id) { DB::update('matches', $row, 'id=?', [$id]); $upd++; } else { DB::insert('matches', $row); $new++; }
            }
            DB::pdo()->commit();
        } catch (Throwable $e) { DB::pdo()->rollBack(); throw $e; }
        // Takımın ligi = en son oynadığı lig (küme düşme/çıkma)
        DB::q('UPDATE teams SET league_code = COALESCE((SELECT m.league_code FROM matches m WHERE m.home_id = teams.id ORDER BY m.match_date DESC LIMIT 1), league_code)');
        GoalModel::clear($lg);
        setting_set('last_import', date('Y-m-d H:i'));
        return [$new, $upd];
    }

    public static function date(string $d): ?string
    {
        foreach (['d/m/Y', 'd/m/y', 'Y-m-d'] as $f) {
            $x = DateTime::createFromFormat('!' . $f, $d);
            if ($x && $x->format($f) === $d) return $x->format('Y-m-d');
        }
        return null;
    }

    public static function team(string $name, string $lg): int
    {
        static $c = [];
        $name = trim($name);
        if (isset($c[$name])) return $c[$name];
        $id = DB::val('SELECT id FROM teams WHERE name=?', [$name]) ?: DB::insert('teams', ['name' => $name, 'norm' => team_norm($name), 'league_code' => $lg]);
        return $c[$name] = (int)$id;
    }
}
