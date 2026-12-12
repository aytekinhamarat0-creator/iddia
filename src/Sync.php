<?php
declare(strict_types=1);

/** API'den fikstür, oran ve canlı skor çeker; plana göre kendini sınırlar */
final class Sync
{
    /** plan => [fikstür+oran aralığı (sn), canlı aralığı (sn)] */
    private const PACE = ['free' => [8 * 3600, 900], 'pro' => [2 * 3600, 60], 'ultra' => [3600, 30], 'mega' => [1800, 30]];
    /** Kaç gün ileriye bakılır; yakın günler her turda, uzak günler 6 saatte bir */
    public const DAYS = 2; // yalnız sinyallerin ihtiyacı: bugün + yarın
    private const NEAR = 2;
    private const FAR_EVERY = 6 * 3600;
    private const STALE_EVERY = 300;
    /** Yakın günlerin oran yenileme aralığı (sn) */
    private const ODDS_EVERY = ['pro' => 1800, 'ultra' => 900, 'mega' => 600];

    /**
     * Sistemdeki ligler: 5 büyük lig + Türkiye ve alt ligleri, Avrupa kupaları (API lig numaraları).
     * İngiltere 1-4, İspanya 1-2, İtalya 1-2, Almanya 1-3, Fransa 1-2, Türkiye 1-2, Portekiz, Belçika, Danimarka, İskoçya, Şampiyonlar Ligi, Avrupa Ligi, Konferans Ligi.
     */
    public const ALLOWED = [39, 40, 41, 42, 140, 141, 135, 136, 78, 79, 80, 61, 62, 203, 204, 94, 144, 119, 179, 2, 3, 848];
    /** Arşivi olan bizim kodlar (football-data) */
    public const OUR = ['E0', 'E1', 'E2', 'E3', 'SP1', 'SP2', 'I1', 'I2', 'D1', 'D2', 'F1', 'F2', 'T1', 'P1', 'B1', 'SC0'];

    /** Ücretsiz planda yalnız seçili ligler, ücretlide bütün maçlar */
    public static function allLeagues(): bool { return Api::plan() !== 'free'; }

    /** Gerekiyorsa güncelle (cron veya sayfa açılışı tetikler) */
    public static function tick(bool $force = false): array
    {
        $log = [];
        if (!Api::ready()) return array_merge($log, ['API anahtarı yok']);
        [$fx, $lv] = self::PACE[Api::plan()];
        try {
            if (self::due('sync_fixtures', $fx) || $force) {
                if ($force) setting_set('sync_fixtures', date('Y-m-d H:i:s'));
                setting_set('last_error', '');
                $days = self::allLeagues() ? self::DAYS : self::NEAR;
                $far = $days > self::NEAR && (self::due('sync_far', self::FAR_EVERY) || $force);
                for ($d = 0; $d < $days; $d++) {
                    $day = date('Y-m-d', strtotime("+$d day"));
                    $n = self::fixtures($day);
                    $log[] = "$day: $n maç" . ($d < self::NEAR || $far ? ', ' . self::odds($day) . ' oran' : '');
                }
                setting_set('sync_odds', date('Y-m-d H:i:s'));
            } elseif (self::allLeagues() && self::due('sync_odds', self::ODDS_EVERY[Api::plan()] ?? 1800)) {
                // Yakın günlerin oranları sık yenilenir: yükselen/düşen oranlar buradan doğar
                for ($d = 0; $d < self::NEAR; $d++) { $day = date('Y-m-d', strtotime("+$d day")); $log[] = "$day: " . self::odds($day) . ' oran'; }
            }
            // Arşivi olmayan liglerin eski maçlarını temizle (tablo şişmesin)
            if (self::due('sync_clean', 6 * 3600)) {
                $old = date('Y-m-d H:i:s', strtotime('-3 days'));
                DB::q("DELETE FROM odds_history WHERE fixture_id IN (SELECT api_id FROM fixtures WHERE league_code LIKE 'A%' AND kickoff < ?)", [$old]);
                DB::q("DELETE FROM fixtures WHERE league_code LIKE 'A%' AND kickoff < ? AND api_id NOT IN (SELECT fixture_id FROM favorites) AND api_id NOT IN (SELECT fixture_id FROM signal_log WHERE result IS NULL)", [$old]);
            }
            if (self::liveWindow() && self::due('sync_live', $lv)) {
                $log[] = 'Canlı: ' . self::live() . ' maç';
                try { $log[] = LiveSignals::tick(); if ($t = Telegram::notify('live')) $log[] = "Telegram canlı: $t"; } catch (Throwable $e) { $log[] = 'Canlı sinyal: ' . $e->getMessage(); }
            }
        } catch (Throwable $e) {
            setting_set('last_error', date('d.m H:i') . ' · ' . $e->getMessage());
            $log[] = 'Hata: ' . $e->getMessage();
        }
        $log[] = 'Sonuçlanan favori: ' . Favorites::settle();
        $log[] = 'Sonuçlanan sinyal: ' . SignalLog::settle();
        try { $log[] = 'Telegram sonuç: ' . Telegram::results(); } catch (Throwable $e) { $log[] = 'Telegram sonuç hatası: ' . $e->getMessage(); }
        try { if ($ex = Extras::tick()) $log[] = $ex; } catch (Throwable $e) { $log[] = 'Eksikler: ' . $e->getMessage(); }
        try { if ($sg = Signals::tick()) $log[] = $sg; } catch (Throwable $e) { $log[] = 'Sinyal: ' . $e->getMessage(); }
        try { if ($t = Telegram::notify('pre')) $log[] = "Telegram: $t"; } catch (Throwable $e) { $log[] = 'Telegram: ' . $e->getMessage(); }
        return $log;
    }

    private static function due(string $key, int $every): bool
    {
        if (strtotime((string)setting($key, '2000-01-01')) > time() - $every) return false;
        setting_set($key, date('Y-m-d H:i:s'));
        return true;
    }

    /** Başlamış ya da 10 dk içinde başlayacak, bitmemiş maç var mı? */
    public static function liveWindow(): bool
    {
        return (bool)DB::val("SELECT COUNT(*) FROM fixtures WHERE api_id>0 AND kickoff BETWEEN ? AND ? AND status NOT IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO')",
            [date('Y-m-d H:i:s', strtotime('-150 minutes')), date('Y-m-d H:i:s', strtotime('+10 minutes'))]);
    }

    private static function map(): array
    {
        $m = [];
        foreach (leagues() as $c => $l) if ($l['api_id']) $m[(int)$l['api_id']] = $c;
        return $m;
    }

    public static function fixtures(string $date): int
    {
        $j = Api::get('/fixtures', ['date' => $date, 'timezone' => 'Europe/Istanbul']);
        $n = 0;
        foreach ($j['response'] ?? [] as $f) if ($lg = self::code($f)) { self::save($f, $lg); $n++; }
        return $n;
    }

    /** Bizim lig kodu; arşivi olmayan ligler "A" + API lig numarası. Ücretsiz planda yalnız seçili ligler. */
    private static function code(array $f): ?string
    {
        static $map = null; $map ??= self::map();
        $id = (int)($f['league']['id'] ?? 0);
        if (!in_array($id, self::ALLOWED, true)) return null; // bilinmeyen / iddaada olmayan ligler alınmaz
        if (isset($map[$id])) return $map[$id];
        return $id && self::allLeagues() ? 'A' . $id : null;
    }

    public static function save(array $f, string $lg): void
    {
        $id = (int)$f['fixture']['id'];
        $row = [
            'league_code' => $lg, 'kickoff' => date('Y-m-d H:i:s', strtotime($f['fixture']['date'])),
            'home_name' => $f['teams']['home']['name'], 'away_name' => $f['teams']['away']['name'],
            'home_logo' => $f['teams']['home']['logo'] ?? null, 'away_logo' => $f['teams']['away']['logo'] ?? null,
            'status' => $f['fixture']['status']['short'] ?? 'NS', 'minute' => $f['fixture']['status']['elapsed'] ?? null,
            'gh' => $f['goals']['home'] ?? null, 'ga' => $f['goals']['away'] ?? null,
            'hth' => $f['score']['halftime']['home'] ?? null, 'hta' => $f['score']['halftime']['away'] ?? null, 'updated_at' => date('Y-m-d H:i:s'),
            'league_name' => mb_substr((string)($f['league']['name'] ?? ''), 0, 100) ?: null, 'country' => mb_substr((string)($f['league']['country'] ?? ''), 0, 60) ?: null,
        ];
        $known = $lg[0] !== 'A';
        if (!empty($f['events'])) {
            $rh = $ra = 0; $hid = $f['teams']['home']['id'] ?? null;
            foreach ($f['events'] as $e) if (($e['type'] ?? '') === 'Card' && in_array($e['detail'] ?? '', ['Red Card', 'Second Yellow card'], true)) {
                if (($e['team']['id'] ?? null) === $hid) $rh++; else $ra++;
            }
            $row['red_h'] = $rh; $row['red_a'] = $ra;
        }
        $ex = DB::one('SELECT home_id, away_id, gh, ga FROM fixtures WHERE api_id=?', [$id]);
        // Gol oldu: eldeki canlı oranlar eski skora ait, yenisi gelene kadar kullanılmaz
        if ($ex && $row['gh'] !== null && ((int)$ex['gh'] !== (int)$row['gh'] || (int)$ex['ga'] !== (int)$row['ga'])) { $row['lodds'] = null; $row['lodds_at'] = null; }
        if ($known && (!$ex || !$ex['home_id'])) $row['home_id'] = TeamMatcher::resolve($row['home_name'], $lg);
        if ($known && (!$ex || !$ex['away_id'])) $row['away_id'] = TeamMatcher::resolve($row['away_name'], $lg);
        if ($ex) DB::update('fixtures', $row, 'api_id=?', [$id]); else DB::insert('fixtures', $row + ['api_id' => $id]);
        if ($known && in_array($row['status'], ['FT', 'AET', 'PEN'], true)) self::archive($id);
    }

    /** Biten maçı arşive ekle ki model güncel kalsın */
    private static function archive(int $id): void
    {
        $f = DB::one('SELECT * FROM fixtures WHERE api_id=?', [$id]);
        if (!$f || !$f['home_id'] || !$f['away_id'] || $f['gh'] === null) return;
        $d = substr($f['kickoff'], 0, 10);
        $res = ['fthg' => $f['gh'], 'ftag' => $f['ga'], 'hthg' => $f['hth'], 'htag' => $f['hta']];
        $mid = DB::val('SELECT id FROM matches WHERE league_code=? AND match_date=? AND home_id=? AND away_id=?', [$f['league_code'], $d, $f['home_id'], $f['away_id']]);
        if ($mid) { DB::update('matches', $res, 'id=? AND fthg IS NULL', [$mid]); return; }
        $row = $res + ['league_code' => $f['league_code'], 'season' => season_code(new DateTime($d)), 'match_date' => $d,
            'home_id' => $f['home_id'], 'away_id' => $f['away_id'], 'o1' => $f['o1'], 'ox' => $f['ox'], 'o2' => $f['o2'], 'oov' => $f['oov'], 'oun' => $f['oun']];
        // Ücretli planda maç istatistiği (şut, korner, kart, topla oynama) bir kez çekilir
        if (self::allLeagues()) { try { $row += self::stats($id); } catch (Throwable $e) { /* istatistik yoksa skor yine kaydedilir */ } }
        DB::insert('matches', $row);
        GoalModel::clear($f['league_code']);
    }

    /** /fixtures/statistics → arşiv sütunları */
    private static function stats(int $id): array
    {
        $j = Api::get('/fixtures/statistics', ['fixture' => $id]);
        $map = ['Total Shots' => ['hs', 'aws'], 'Shots on Goal' => ['hst', 'ast'], 'Corner Kicks' => ['hc', 'ac'], 'Yellow Cards' => ['hy', 'ay'], 'Red Cards' => ['hr', 'ar'], 'Ball Possession' => ['hpos', 'apos']];
        $out = [];
        foreach (array_slice($j['response'] ?? [], 0, 2) as $side => $t) foreach ($t['statistics'] ?? [] as $st) {
            $c = $map[$st['type'] ?? ''][$side] ?? null;
            if ($c === null) continue;
            $v = $st['value'];
            $out[$c] = $v === null ? ($c === 'hr' || $c === 'ar' || $c === 'hy' || $c === 'ay' ? 0 : null) : (int)rtrim((string)$v, '%');
        }
        return array_filter($out, fn($v) => $v !== null);
    }

    public static function odds(string $date): int
    {
        if (self::allLeagues()) {
            // Yalnız o gün maçı olan izinli liglerin oranları (lig başına; sayfa başına 10 maç)
            $map = array_flip(self::map()); $n = 0;
            $codes = array_column(DB::all("SELECT DISTINCT league_code FROM fixtures WHERE kickoff BETWEEN ? AND ? AND status IN ('NS','TBD','1H','HT','2H')", [$date . ' 00:00:00', $date . ' 23:59:59']), 'league_code');
            foreach ($codes as $c) {
                $lid = $c[0] === 'A' ? (int)substr($c, 1) : (int)($map[$c] ?? 0);
                if (!$lid || !in_array($lid, self::ALLOWED, true)) continue;
                $page = 1;
                do {
                    $j = Api::get('/odds', ['league' => $lid, 'season' => api_season(), 'date' => $date, 'bookmaker' => (int)setting('bookmaker', 8), 'timezone' => 'Europe/Istanbul', 'page' => $page]);
                    foreach ($j['response'] ?? [] as $r) if (self::applyOdds($r)) $n++;
                    $total = (int)($j['paging']['total'] ?? 1);
                } while (++$page <= min($total, 6));
            }
            return $n;
        }
        $codes = array_column(DB::all('SELECT DISTINCT league_code FROM fixtures WHERE kickoff BETWEEN ? AND ?', [$date . ' 00:00:00', $date . ' 23:59:59']), 'league_code');
        $lg = leagues(); $n = 0;
        foreach ($codes as $c) {
            if (empty($lg[$c]['api_id'])) continue;
            $page = 1;
            do {
                $j = Api::get('/odds', ['league' => $lg[$c]['api_id'], 'season' => api_season(), 'date' => $date, 'bookmaker' => (int)setting('bookmaker', 8), 'page' => $page]);
                foreach ($j['response'] ?? [] as $r) if (self::applyOdds($r)) $n++;
                $total = (int)($j['paging']['total'] ?? 1);
            } while (++$page <= min($total, 3));
        }
        return $n;
    }

    /** Bahis şirketinin diğer pazarlarını oran tablosundaki seçenek adlarına çevir */
    public static function extraOdds(array $bets): array
    {
        $hf = ['Home' => '1', 'Draw' => 'X', 'Away' => '2'];
        $out = [];
        $line = fn(string $v) => preg_match('/^(Over|Under)\s+([\d.]+)$/i', trim($v), $m) ? [strtolower($m[1]) === 'over' ? 'Ü' : 'A', str_replace('.', ',', $m[2])] : null;
        foreach ($bets as $b) {
            $name = strtolower(trim((string)($b['name'] ?? '')));
            foreach ($b['values'] ?? [] as $v) {
                $val = trim((string)($v['value'] ?? '')); $odd = (float)($v['odd'] ?? 0);
                if ($odd <= 1) continue;
                $k = null;
                switch ($name) {
                    case 'match winner': $k = ['Home' => 'MS 1', 'Draw' => 'MS X', 'Away' => 'MS 2'][$val] ?? null; break;
                    case 'double chance': $k = ['Home/Draw' => '1-X', 'Draw/Away' => 'X-2', 'Home/Away' => '1-2'][$val] ?? null; break;
                    case 'both teams score': $k = ['Yes' => 'KG Var', 'No' => 'KG Yok'][$val] ?? null; break;
                    case 'goals over/under':
                        if (($l = $line($val)) && in_array($l[1], ['1,5', '2,5', '3,5'], true)) $k = $l[1] . ' ' . ($l[0] === 'Ü' ? 'Üst' : 'Alt'); break;
                    case 'first half winner': $k = isset($hf[$val]) ? 'İY ' . $hf[$val] : null; break;
                    case 'goals over/under first half':
                        if (($l = $line($val)) && $l[0] === 'Ü' && in_array($l[1], ['0,5', '1,5'], true)) $k = 'İY ' . $l[1] . ' Üst'; break;
                    case 'ht/ft double':
                        $pp = explode('/', $val); if (count($pp) === 2 && isset($hf[$pp[0]], $hf[$pp[1]])) $k = $hf[$pp[0]] . '/' . $hf[$pp[1]]; break;
                    case 'corners over under': case 'corners over/under':
                        if ($l = $line($val)) $k = 'Korner ' . $l[1] . ' ' . $l[0]; break;
                    case 'cards over/under': case 'cards over under':
                        if ($l = $line($val)) $k = 'Kart ' . $l[1] . ' ' . $l[0]; break;
                }
                if ($k !== null) $out[$k] = $odd;
            }
        }
        return $out;
    }

    public static function applyOddsPublic(array $r): bool { return self::applyOdds($r); }

    private static function applyOdds(array $r): bool
    {
        $id = (int)($r['fixture']['id'] ?? 0);
        $bets = $r['bookmakers'][0]['bets'] ?? [];
        $o = [];
        $map = ['match winner' => ['Home' => 'o1', 'Draw' => 'ox', 'Away' => 'o2'], 'goals over/under' => ['Over 2.5' => 'oov', 'Under 2.5' => 'oun'], 'both teams score' => ['Yes' => 'oby', 'No' => 'obn']];
        foreach ($bets as $b) {
            $m = $map[strtolower($b['name'] ?? '')] ?? null;
            if ($m) foreach ($b['values'] ?? [] as $v) if (isset($m[(string)$v['value']])) $o[$m[(string)$v['value']]] = (float)$v['odd'];
        }
        $old = DB::one('SELECT o1, ox, o2, oov, oun FROM fixtures WHERE api_id=?', [$id]);
        if (!$o || !$old) return false;
        $xo = self::extraOdds($bets);
        AllOdds::save($id, $bets);
        DB::update('fixtures', $o + ['odds_at' => date('Y-m-d H:i:s')] + ($xo ? ['xodds' => json_encode($xo, JSON_UNESCAPED_UNICODE)] : []), 'api_id=?', [$id]);
        $chg = false;
        foreach (OddsMove::KEYS as $k) if (isset($o[$k]) && abs((float)$old[$k] - $o[$k]) > .001) $chg = true;
        if (isset($o['o1']) && $chg) {
            $h = ['fixture_id' => $id, 'taken_at' => date('Y-m-d H:i:s')];
            foreach (OddsMove::KEYS as $k) $h[$k] = $o[$k] ?? null;
            DB::insert('odds_history', $h);
        }
        return true;
    }

    public static function live(): int
    {
        $j = Api::get('/fixtures', ['live' => 'all', 'timezone' => 'Europe/Istanbul']);
        $seen = [];
        foreach ($j['response'] ?? [] as $f) if ($lg = self::code($f)) { self::save($f, $lg); $seen[] = (int)$f['fixture']['id']; }
        if (!self::due('sync_stale', self::STALE_EVERY)) return count($seen);
        // Listeden düşen (bitmiş olabilecek) maçları kontrol et
        $open = array_map('intval', array_column(DB::all("SELECT api_id FROM fixtures WHERE api_id>0 AND kickoff BETWEEN ? AND ? AND status NOT IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO')
            AND (status NOT IN ('NS','TBD') OR kickoff < ?)",
            [date('Y-m-d H:i:s', strtotime('-6 hours')), date('Y-m-d H:i:s'), date('Y-m-d H:i:s', strtotime('-100 minutes'))]), 'api_id'));
        foreach (array_slice(array_chunk(array_values(array_diff($open, $seen)), 20), 0, 3) as $ids) {
            $k = Api::get('/fixtures', ['ids' => implode('-', $ids), 'timezone' => 'Europe/Istanbul']);
            foreach ($k['response'] ?? [] as $f) if ($lg = self::code($f)) self::save($f, $lg);
        }
        return count($seen);
    }
}
