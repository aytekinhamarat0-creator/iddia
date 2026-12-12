<?php
declare(strict_types=1);

final class DB
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        if (($c['driver'] ?? 'mysql') === 'sqlite') {
            $pdo = new PDO('sqlite:' . $c['sqlite_path']);
            $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000;');
        } else {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']), $c['user'], $c['pass']);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function use(PDO $pdo): void { self::$pdo = $pdo; }
    public static function pdo(): PDO { return self::$pdo ??= self::connect($GLOBALS['config']['db']); }
    public static function sqlite(): bool { return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'; }

    public static function q(string $sql, array $p = []): PDOStatement { $s = self::pdo()->prepare($sql); $s->execute($p); return $s; }
    public static function all(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $r = self::q($sql, $p)->fetch(); return $r ?: null; }
    public static function val(string $sql, array $p = []) { $r = self::q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

    public static function insert(string $t, array $row): int
    {
        $c = array_keys($row);
        self::q("INSERT INTO $t (" . implode(',', $c) . ') VALUES (' . implode(',', array_fill(0, count($c), '?')) . ')', array_values($row));
        return (int)self::pdo()->lastInsertId();
    }
    public static function update(string $t, array $row, string $where, array $wp = []): void
    {
        self::q("UPDATE $t SET " . implode(',', array_map(fn($c) => "$c=?", array_keys($row))) . " WHERE $where", array_merge(array_values($row), $wp));
    }
    public static function in(array $vals): string { return implode(',', array_fill(0, max(1, count($vals)), '?')); }

    public static function migrate(): void
    {
        $sq = self::sqlite();
        $pk = $sq ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $E = $sq ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $I = $sq ? 'INTEGER' : 'INT';
        $D = $sq ? 'REAL' : 'DECIMAL(7,3)';
        $t = [
            "settings (k VARCHAR(60) PRIMARY KEY, v TEXT NULL)",
            "users (id $pk, username VARCHAR(60) NOT NULL UNIQUE, pass_hash VARCHAR(255) NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'member', active $I NOT NULL DEFAULT 1, expires_at DATETIME NULL, created_at DATETIME NULL, last_seen DATETIME NULL)",
            "invites (id $pk, code VARCHAR(20) NOT NULL UNIQUE, days $I NOT NULL DEFAULT 30, max_uses $I NOT NULL DEFAULT 1, used $I NOT NULL DEFAULT 0, note VARCHAR(100) NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL)",
            "leagues (code VARCHAR(8) PRIMARY KEY, name VARCHAR(80) NOT NULL, country VARCHAR(60) NOT NULL, api_id $I NULL, active $I NOT NULL DEFAULT 1, sort $I NOT NULL DEFAULT 0)",
            "teams (id $pk, name VARCHAR(80) NOT NULL UNIQUE, norm VARCHAR(80) NOT NULL, league_code VARCHAR(8) NOT NULL)",
            "team_aliases (alias_norm VARCHAR(100) PRIMARY KEY, team_id $I NOT NULL)",
            "matches (id $pk, league_code VARCHAR(8) NOT NULL, season VARCHAR(4) NOT NULL, match_date DATE NOT NULL, home_id $I NOT NULL, away_id $I NOT NULL,
               fthg $I NULL, ftag $I NULL, hthg $I NULL, htag $I NULL,
               o1 $D NULL, ox $D NULL, o2 $D NULL, oov $D NULL, oun $D NULL,
               hs $I NULL, aws $I NULL, hst $I NULL, ast $I NULL, hc $I NULL, ac $I NULL, hy $I NULL, ay $I NULL, hr $I NULL, ar $I NULL,
               UNIQUE (league_code, match_date, home_id, away_id))",
            "fixtures (api_id $I PRIMARY KEY, league_code VARCHAR(8) NOT NULL, kickoff DATETIME NOT NULL, home_name VARCHAR(80) NOT NULL, away_name VARCHAR(80) NOT NULL,
               home_id $I NULL, away_id $I NULL, home_logo VARCHAR(200) NULL, away_logo VARCHAR(200) NULL,
               status VARCHAR(6) NOT NULL DEFAULT 'NS', minute $I NULL, gh $I NULL, ga $I NULL, hth $I NULL, hta $I NULL, red_h $I NOT NULL DEFAULT 0, red_a $I NOT NULL DEFAULT 0,
               o1 $D NULL, ox $D NULL, o2 $D NULL, oov $D NULL, oun $D NULL, oby $D NULL, obn $D NULL, updated_at DATETIME NULL)",
            "odds_history (id $pk, fixture_id $I NOT NULL, taken_at DATETIME NOT NULL, o1 $D NULL, ox $D NULL, o2 $D NULL, oov $D NULL, oun $D NULL)",
            "tg_sent (id $pk, user_id $I NOT NULL, k VARCHAR(60) NOT NULL, sent_at DATETIME NOT NULL, UNIQUE (user_id, k))",
            "signal_log (id $pk, kind VARCHAR(4) NOT NULL, fixture_id $I NOT NULL, market VARCHAR(24) NOT NULL, grp VARCHAR(20) NULL, p $D NULL, lb $D NULL, odd $D NULL, ev $D NULL, n $I NULL, comp TEXT NULL,
               minute VARCHAR(8) NULL, score VARCHAR(8) NULL, league_code VARCHAR(8) NULL, kickoff DATETIME NULL, issued_at DATETIME NOT NULL, result $I NULL, settled_at DATETIME NULL, UNIQUE (kind, fixture_id, market))",
            "favorites (id $pk, user_id $I NOT NULL, fixture_id $I NOT NULL, market VARCHAR(20) NOT NULL, prob $D NULL, n $I NULL, odd $D NULL, created_at DATETIME NOT NULL, result $I NULL, settled_at DATETIME NULL, UNIQUE (user_id, fixture_id, market))",
            "predictions (id $pk, fixture_id $I NOT NULL, kind VARCHAR(8) NOT NULL, market VARCHAR(10) NOT NULL, prob $D NOT NULL, odd $D NULL, kickoff DATETIME NOT NULL, created_at DATETIME NOT NULL, result $I NULL, settled_at DATETIME NULL, UNIQUE (fixture_id, kind))",
        ];
        foreach ($t as $sql) self::pdo()->exec("CREATE TABLE IF NOT EXISTS $sql$E");
        // v2: oran hareketinde 2,5 Alt da izlenir
        try { self::pdo()->exec("ALTER TABLE odds_history ADD COLUMN oun $D NULL"); } catch (PDOException $e) { /* zaten var */ }
        // v15: bildirilen sinyalin mesaj numarası → sonuçlanınca ✅ / ❌ ile yanıtlanır
        foreach (['chat VARCHAR(40) NULL', 'msg_id BIGINT NULL', 'odd DOUBLE NULL', 'res SMALLINT NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE tg_sent ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v14: Telegram canlı bildirim herkes için %75+ ve en az 1.40 oran (kanal dahil)
        if (!self::val("SELECT v FROM settings WHERE k = 'tg_live_v14'")) {
            $fix = function (?string $j): string { $p = json_decode((string)$j, true) ?: []; $p['live_on'] = 1; $p['live_p'] = 0.75; $p['live_o'] = 1.40; return json_encode($p); };
            foreach (self::all("SELECT id, tg_prefs FROM users") as $u) self::q("UPDATE users SET tg_prefs = ? WHERE id = ?", [$fix($u['tg_prefs']), $u['id']]);
            $ch = self::val("SELECT v FROM settings WHERE k = 'tg_ch_prefs'");
            if ($ch === null || $ch === false) self::q("INSERT INTO settings (k, v) VALUES ('tg_ch_prefs', ?)", [$fix(null)]);
            else self::q("UPDATE settings SET v = ? WHERE k = 'tg_ch_prefs'", [$fix($ch)]);
            self::pdo()->exec("INSERT INTO settings (k, v) VALUES ('tg_live_v14', '1')");
        }
        // v13: Portekiz, Belçika, İskoçya geri açıldı (Danimarka arşivsiz: A119)
        if (!self::val("SELECT v FROM settings WHERE k = 'leagues_v13'")) {
            self::pdo()->exec("UPDATE leagues SET active = 1 WHERE code IN ('P1', 'B1', 'SC0')");
            foreach (glob(dirname(__DIR__) . '/storage/cache/sig*.json') ?: [] as $f) @unlink($f);
            self::pdo()->exec("INSERT INTO settings (k, v) VALUES ('leagues_v13', '1')");
        }
        // v12: yalnız büyük ligler ve alt ligleri — diğer liglerin kayıtlarını bir kez temizle
        if (!self::val("SELECT v FROM settings WHERE k = 'cleanup_v12'")) {
            Importer::seed(); // League One / League Two arşiv kodları (E2, E3)
            $okA = array_map(fn($i) => 'A' . $i, [41, 42, 80, 204, 119, 2, 3, 848]);
            $keep = array_merge(['E0', 'E1', 'E2', 'E3', 'SP1', 'SP2', 'I1', 'I2', 'D1', 'D2', 'F1', 'F2', 'T1', 'P1', 'B1', 'SC0'], $okA);
            $in = implode(',', array_map(fn($c) => self::pdo()->quote($c), $keep));
            self::pdo()->exec("UPDATE favorites SET result = 2, settled_at = CURRENT_TIMESTAMP WHERE result IS NULL AND fixture_id IN (SELECT api_id FROM fixtures WHERE league_code NOT IN ($in))");
            self::pdo()->exec("DELETE FROM signal_log WHERE result IS NULL AND fixture_id IN (SELECT api_id FROM fixtures WHERE league_code NOT IN ($in))");
            self::pdo()->exec("DELETE FROM odds_history WHERE fixture_id IN (SELECT api_id FROM fixtures WHERE league_code NOT IN ($in))");
            self::pdo()->exec("DELETE FROM fixtures WHERE league_code NOT IN ($in)");
            self::pdo()->exec("UPDATE leagues SET active = CASE WHEN code IN ($in) THEN 1 ELSE 0 END");
            foreach (glob(dirname(__DIR__) . '/storage/cache/sig*.json') ?: [] as $f) @unlink($f);
            @unlink(dirname(__DIR__) . '/storage/cache/live_sig.json');
            self::pdo()->exec("INSERT INTO settings (k, v) VALUES ('cleanup_v12', '1')");
        }
        // v11: tüm pazarların ham oranları (maç öncesi + canlı)
        $big = self::sqlite() ? 'TEXT' : 'MEDIUMTEXT';
        foreach (["aodds $big NULL", "alodds $big NULL"] as $col) { try { self::pdo()->exec("ALTER TABLE fixtures ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v10: oranın çekildiği an
        try { self::pdo()->exec('ALTER TABLE fixtures ADD COLUMN odds_at DATETIME NULL'); } catch (PDOException $e) { /* zaten var */ }
        // v9: Telegram bağlantısı
        foreach (['tg_chat VARCHAR(32) NULL', 'tg_code VARCHAR(16) NULL', 'tg_prefs TEXT NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE users ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v9: canlı istatistik (baskı endeksi)
        foreach (['lstats TEXT NULL', 'lstats_at DATETIME NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE fixtures ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v8: canlı oranlar ve maç öncesi gol beklentisi
        foreach (['lodds TEXT NULL', 'lodds_at DATETIME NULL', 'lam_h DOUBLE NULL', 'lam_a DOUBLE NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE fixtures ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v7: tüm pazarların oranları (JSON: seçenek etiketi => oran)
        try { self::pdo()->exec('ALTER TABLE fixtures ADD COLUMN xodds TEXT NULL'); } catch (PDOException $e) { /* zaten var */ }
        // v6: topla oynama (API istatistiğinden, yeni biten maçlarda)
        foreach (['hpos INT NULL', 'apos INT NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE matches ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v4: tüm ligler — fikstürde lig adı ve ülke
        foreach (['league_name VARCHAR(100) NULL', 'country VARCHAR(60) NULL'] as $col) { try { self::pdo()->exec("ALTER TABLE fixtures ADD COLUMN $col"); } catch (PDOException $e) { /* zaten var */ } }
        // v3: openfootball kaldırıldı — ondan gelen fikstür, sonuç ve ayarları bir kez temizle
        if (!self::val("SELECT v FROM settings WHERE k = 'cleanup_v3'")) {
            self::pdo()->exec('DELETE FROM fixtures WHERE api_id < 0');
            self::pdo()->exec('DELETE FROM matches WHERE o1 IS NULL AND ox IS NULL AND o2 IS NULL AND oov IS NULL AND hs IS NULL AND hc IS NULL AND hy IS NULL');
            self::pdo()->exec("DELETE FROM settings WHERE k = 'of_on' OR k LIKE 'of_at_%' OR k LIKE 'of_err_%'");
            self::pdo()->exec('DELETE FROM teams WHERE id NOT IN (SELECT home_id FROM matches UNION SELECT away_id FROM matches UNION SELECT home_id FROM fixtures WHERE home_id IS NOT NULL UNION SELECT away_id FROM fixtures WHERE away_id IS NOT NULL)');
            self::pdo()->exec('DELETE FROM team_aliases WHERE team_id NOT IN (SELECT id FROM teams)');
            @unlink(dirname(__DIR__) . '/src/OpenFootball.php');
            self::pdo()->exec("INSERT INTO settings (k, v) VALUES ('cleanup_v3', '1')");
        }
        $idx = ['ix_m_odds ON matches (o1, o2)', 'ix_m_home ON matches (home_id, match_date)', 'ix_m_away ON matches (away_id, match_date)',
                'ix_m_lg ON matches (league_code, match_date)', 'ix_f_kick ON fixtures (kickoff)', 'ix_f_st ON fixtures (status, kickoff)', 'ix_oh ON odds_history (fixture_id, taken_at)', 'ix_p_kick ON predictions (kickoff)', 'ix_fav_u ON favorites (user_id, result)', 'ix_sl_k ON signal_log (kind, result, kickoff)'];
        foreach ($idx as $i) {
            try { self::pdo()->exec(($sq ? 'CREATE INDEX IF NOT EXISTS ' : 'CREATE INDEX ') . $i); } catch (PDOException $e) { /* var */ }
        }
    }
}
