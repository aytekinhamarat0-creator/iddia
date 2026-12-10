<?php
declare(strict_types=1);

/** Takım formu, aralarındaki maçlar ve özet istatistikler */
final class Stats
{
    public static function form(?int $team, int $n = 10, ?string $before = null): array
    {
        if (!$team) return [];
        $p = [$team, $team]; $w = '(home_id=? OR away_id=?) AND fthg IS NOT NULL';
        if ($before) { $w .= ' AND match_date < ?'; $p[] = $before; }
        return DB::all("SELECT * FROM matches WHERE $w ORDER BY match_date DESC LIMIT " . (int)$n, $p);
    }

    public static function h2h(?int $a, ?int $b, int $n = 8): array
    {
        if (!$a || !$b) return [];
        return DB::all('SELECT * FROM matches WHERE ((home_id=? AND away_id=?) OR (home_id=? AND away_id=?)) AND fthg IS NOT NULL ORDER BY match_date DESC LIMIT ' . (int)$n, [$a, $b, $b, $a]);
    }

    /** Son maçların özeti (takım bakış açısından) */
    public static function summary(array $rows, ?int $team): array
    {
        $s = ['n' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'pts' => 0, 'gf' => 0, 'ga' => 0, 'o25' => 0, 'btts' => 0, 'cs' => 0, 'fts' => 0,
              'home' => ['n' => 0, 'w' => 0, 'gf' => 0, 'ga' => 0], 'away' => ['n' => 0, 'w' => 0, 'gf' => 0, 'ga' => 0], 'seq' => ''];
        foreach ($rows as $r) {
            $home = (int)$r['home_id'] === $team;
            $gf = (int)($home ? $r['fthg'] : $r['ftag']); $ga = (int)($home ? $r['ftag'] : $r['fthg']);
            $s['n']++; $s['gf'] += $gf; $s['ga'] += $ga;
            if ($gf > $ga) { $s['w']++; $s['pts'] += 3; $s['seq'] .= 'G'; } elseif ($gf === $ga) { $s['d']++; $s['pts']++; $s['seq'] .= 'B'; } else { $s['l']++; $s['seq'] .= 'M'; }
            if ($gf + $ga > 2) $s['o25']++;
            if ($gf && $ga) $s['btts']++;
            if (!$ga) $s['cs']++;
            if (!$gf) $s['fts']++;
            $v = $home ? 'home' : 'away';
            $s[$v]['n']++; $s[$v]['gf'] += $gf; $s[$v]['ga'] += $ga; if ($gf > $ga) $s[$v]['w']++;
        }
        return $s;
    }

    public static function per(array $s, string $k): ?float { return $s['n'] ? $s[$k] / $s['n'] : null; }
}
