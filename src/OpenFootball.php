<?php
declare(strict_types=1);

/**
 * openfootball/football.json — ücretsiz, anahtarsız (CC0) fikstür ve sonuç verisi.
 * Oran içermez. Kullanım:
 *  - Oynanmış maçlar → matches (skor/İY; oran arşivde yoksa boş kalır, mevcut satırın oranlarına dokunulmaz)
 *  - Oynanacak maçlar → fixtures (negatif kimlikle). API anahtarı olmasa da maç listesi dolar; oranı elle girilir.
 * Kaynak her gün 05:00 UTC civarı güncellenir; bazı ligler gecikmeli olabilir.
 */
final class OpenFootball
{
    public const BASE = 'https://raw.githubusercontent.com/openfootball/football.json/master/';
    /** bizim lig kodu => [openfootball dosyası, yerel saat dilimi] */
    public const MAP = [
        'T1' => ['tr.1', 'Europe/Istanbul'], 'E0' => ['en.1', 'Europe/London'], 'E1' => ['en.2', 'Europe/London'],
        'SP1' => ['es.1', 'Europe/Madrid'], 'SP2' => ['es.2', 'Europe/Madrid'], 'I1' => ['it.1', 'Europe/Rome'], 'I2' => ['it.2', 'Europe/Rome'],
        'D1' => ['de.1', 'Europe/Berlin'], 'D2' => ['de.2', 'Europe/Berlin'], 'F1' => ['fr.1', 'Europe/Paris'], 'F2' => ['fr.2', 'Europe/Paris'],
        'N1' => ['nl.1', 'Europe/Amsterdam'], 'P1' => ['pt.1', 'Europe/Lisbon'], 'B1' => ['be.1', 'Europe/Brussels'],
        'SC0' => ['sco.1', 'Europe/London'], 'G1' => ['gr.1', 'Europe/Athens'],
    ];
    public const AHEAD_DAYS = 7;

    public static function supported(string $lg): bool { return isset(self::MAP[$lg]); }

    /** 2627 → 2026-27 */
    public static function folder(string $season): string { return '20' . substr($season, 0, 2) . '-' . substr($season, 2, 2); }

    public static function url(string $lg, string $season): string { return self::BASE . self::folder($season) . '/' . self::MAP[$lg][0] . '.json'; }

    /** "Liverpool FC" → "Liverpool" (görünen ad) */
    public static function clean(string $n): string
    {
        $n = trim(preg_replace('/^(AFC|FC|CF|SC|SK|AC|AS|SS|SSC|US|UD|CD|RC|RCD|SV|VfL|VfB|TSG|FK)\s+/u', '', trim($n)));
        $n = trim(preg_replace('/\s+(AFC|FC|CF|SC|SK|JK|BK|SAD|FK)$/u', '', $n));
        return $n;
    }

    /** @return array{0:int,1:int,2:int,3:int} [yeni sonuç, tamamlanan sonuç, fikstür, eşleşmeyen takım] */
    public static function import(string $json, string $lg, string $season): array
    {
        $d = json_decode($json, true);
        if (!is_array($d) || !isset($d['matches']) || !is_array($d['matches'])) throw new RuntimeException('Geçersiz JSON');
        $tz = new DateTimeZone(self::MAP[$lg][1] ?? 'UTC');
        $here = new DateTimeZone(date_default_timezone_get());
        $today = date('Y-m-d'); $until = date('Y-m-d', strtotime('+' . self::AHEAD_DAYS . ' days'));
        $new = $fill = $fx = 0; $miss = [];
        $team = function (string $raw) use ($lg, &$miss): int {
            $id = TeamMatcher::resolve($raw, $lg) ?? TeamMatcher::resolve(self::clean($raw), $lg);
            if ($id) return $id;
            $miss[$raw] = 1;
            $id = Importer::team(self::clean($raw), $lg);
            if (!DB::val('SELECT team_id FROM team_aliases WHERE alias_norm=?', [team_norm($raw)])) DB::insert('team_aliases', ['alias_norm' => team_norm($raw), 'team_id' => $id]);
            return $id;
        };
        DB::pdo()->beginTransaction();
        try {
            foreach ($d['matches'] as $m) {
                if (empty($m['date']) || empty($m['team1']) || empty($m['team2']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$m['date'])) continue;
                [$ft, $ht] = self::score($m['score'] ?? null);
                $date = (string)$m['date'];
                if ($ft) {
                    $h = $team((string)$m['team1']); $a = $team((string)$m['team2']);
                    // Arşivde aynı maç (±1 gün) varsa yalnız eksik skorları tamamla, oranlara dokunma
                    $row = DB::one('SELECT id, fthg, hthg FROM matches WHERE home_id=? AND away_id=? AND match_date BETWEEN ? AND ?',
                        [$h, $a, date('Y-m-d', strtotime("$date -1 day")), date('Y-m-d', strtotime("$date +1 day"))]);
                    if ($row) {
                        $u = [];
                        if ($row['fthg'] === null) $u += ['fthg' => $ft[0], 'ftag' => $ft[1]];
                        if ($row['hthg'] === null && $ht) $u += ['hthg' => $ht[0], 'htag' => $ht[1]];
                        if ($u) { DB::update('matches', $u, 'id=?', [$row['id']]); $fill++; }
                    } else {
                        DB::insert('matches', ['league_code' => $lg, 'season' => $season, 'match_date' => $date, 'home_id' => $h, 'away_id' => $a,
                            'fthg' => $ft[0], 'ftag' => $ft[1], 'hthg' => $ht[0] ?? null, 'htag' => $ht[1] ?? null]);
                        $new++;
                    }
                } elseif ($date >= $today && $date <= $until) {
                    $t = preg_match('/^\d{1,2}:\d{2}/', (string)($m['time'] ?? ''), $tm) ? $tm[0] : '00:00';
                    $k = (new DateTime("$date $t", $tz))->setTimezone($here)->format('Y-m-d H:i:s');
                    $h = $team((string)$m['team1']); $a = $team((string)$m['team2']);
                    // API'den gelen gerçek fikstür varsa ekleme
                    if (DB::val('SELECT api_id FROM fixtures WHERE api_id>0 AND home_id=? AND away_id=? AND kickoff BETWEEN ? AND ?',
                        [$h, $a, date('Y-m-d', strtotime("$date -1 day")), date('Y-m-d 23:59:59', strtotime("$date +1 day"))])) continue;
                    $id = -1 - (crc32("$lg|$h|$a|$season") & 0x7fffffff);
                    $row = ['league_code' => $lg, 'kickoff' => $k, 'home_name' => self::clean((string)$m['team1']), 'away_name' => self::clean((string)$m['team2']), 'home_id' => $h, 'away_id' => $a];
                    if (DB::val('SELECT api_id FROM fixtures WHERE api_id=?', [$id])) DB::update('fixtures', $row, 'api_id=?', [$id]);
                    else DB::insert('fixtures', ['api_id' => $id, 'status' => 'NS'] + $row);
                    $fx++;
                }
            }
            // Ertelenen / geçmiş tarihte kalmış, skoru gelmemiş ücretsiz fikstürleri temizle
            DB::q("DELETE FROM fixtures WHERE api_id<0 AND league_code=? AND kickoff<? AND gh IS NULL", [$lg, date('Y-m-d H:i:s', strtotime('-1 day'))]);
            DB::pdo()->commit();
        } catch (Throwable $e) { DB::pdo()->rollBack(); throw $e; }
        if ($new || $fill) GoalModel::clear($lg);
        self::dedupe();
        return [$new, $fill, $fx, count($miss)];
    }

    /** API fikstürü geldiyse aynı maçın ücretsiz kopyasını sil */
    public static function dedupe(): void
    {
        DB::q('DELETE FROM fixtures WHERE api_id<0 AND EXISTS (SELECT 1 FROM fixtures f WHERE f.api_id>0 AND f.home_id=fixtures.home_id AND f.away_id=fixtures.away_id
               AND f.kickoff BETWEEN ' . (DB::sqlite() ? "datetime(fixtures.kickoff,'-1 day') AND datetime(fixtures.kickoff,'+1 day')" : 'DATE_SUB(fixtures.kickoff, INTERVAL 1 DAY) AND DATE_ADD(fixtures.kickoff, INTERVAL 1 DAY)') . ')');
    }

    /** score: {"ft":[1,0],"ht":[0,0]} veya [1,0] */
    private static function score($s): array
    {
        $ok = fn($x) => is_array($x) && count($x) === 2 && is_numeric($x[0] ?? null) && is_numeric($x[1] ?? null) ? [(int)$x[0], (int)$x[1]] : null;
        if (!is_array($s)) return [null, null];
        if (isset($s['ft'])) return [$ok($s['ft']), $ok($s['ht'] ?? null)];
        return [$ok($s), null];
    }

    /** Sırayla bir lig çeker (sayfa açılışını yavaşlatmamak için) — her lig ~12 saatte bir */
    public static function tick(): ?string
    {
        if (setting('of_on', '1') !== '1') return null;
        foreach (leagues() as $c => $_) {
            if (!self::supported($c)) continue;
            $k = "of_at_$c";
            if (strtotime((string)setting($k, '2000-01-01')) > time() - 12 * 3600) continue;
            setting_set($k, date('Y-m-d H:i:s'));
            try { [$n, $f, $x] = self::import(Importer::fetch(self::url($c, season_code())), $c, season_code()); return "openfootball $c: $n yeni sonuç, $f tamamlandı, $x fikstür"; }
            catch (Throwable $e) { setting_set("of_err_$c", date('d.m H:i') . ' · ' . $e->getMessage()); return "openfootball $c: " . $e->getMessage(); }
        }
        return null;
    }
}
