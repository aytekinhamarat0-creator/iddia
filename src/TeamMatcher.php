<?php
declare(strict_types=1);

/** API takım adlarını arşivdeki adlarla eşleştirir */
final class TeamMatcher
{
    private const KNOWN = [
        'manchester united' => 'Man United', 'manchester city' => 'Man City', 'nottingham forest' => "Nott'm Forest", 'wolverhampton wanderers' => 'Wolves',
        'tottenham hotspur' => 'Tottenham', 'brighton hove albion' => 'Brighton', 'newcastle united' => 'Newcastle', 'west ham united' => 'West Ham', 'sheffield utd' => 'Sheffield United',
        'atletico madrid' => 'Ath Madrid', 'athletic club' => 'Ath Bilbao', 'athletic bilbao' => 'Ath Bilbao', 'real sociedad' => 'Sociedad', 'real betis' => 'Betis',
        'celta vigo' => 'Celta', 'espanyol' => 'Espanol', 'rayo vallecano' => 'Vallecano', 'deportivo alaves' => 'Alaves', 'real oviedo' => 'Oviedo', 'hellas verona' => 'Verona',
        'bayern munchen' => 'Bayern Munich', 'bayern munich' => 'Bayern Munich', 'borussia dortmund' => 'Dortmund', 'bayer leverkusen' => 'Leverkusen',
        'borussia monchengladbach' => "M'gladbach", 'eintracht frankfurt' => 'Ein Frankfurt', '1 koln' => 'FC Koln', 'koln' => 'FC Koln', 'hamburger' => 'Hamburg',
        'paris saint germain' => 'Paris SG', 'saint etienne' => 'St Etienne', 'stade brestois 29' => 'Brest', 'stade rennais' => 'Rennes', 'olympique lyonnais' => 'Lyon', 'olympique marseille' => 'Marseille',
        'basaksehir' => 'Buyuksehyr', 'istanbul basaksehir' => 'Buyuksehyr', 'goztepe' => 'Goztep', 'fatih karagumruk' => 'Karagumruk', 'caykur rizespor' => 'Rizespor',
        'adana demirspor' => 'Ad. Demirspor', 'gaziantep' => 'Gaziantep',
    ];

    public static function resolve(string $api, string $lg): ?int
    {
        $n = team_norm($api);
        if ($n === '') return null;
        if ($id = DB::val('SELECT team_id FROM team_aliases WHERE alias_norm=?', [$n])) return (int)$id;
        $id = isset(self::KNOWN[$n]) ? DB::val('SELECT id FROM teams WHERE name=?', [self::KNOWN[$n]]) : null;
        $id = $id ?: DB::val('SELECT id FROM teams WHERE norm=? ORDER BY (league_code=?) DESC LIMIT 1', [$n, $lg]);
        if (!$id) {
            $best = 0;
            foreach (DB::all('SELECT id, norm FROM teams WHERE league_code=?', [$lg]) as $t) {
                $s = self::score($n, $t['norm']);
                if ($s > $best) { $best = $s; $id = $t['id']; }
            }
            if ($best < 78) $id = null;
        }
        if ($id) DB::insert('team_aliases', ['alias_norm' => $n, 'team_id' => (int)$id]);
        return $id ? (int)$id : null;
    }

    public static function score(string $a, string $b): float
    {
        if ($a === $b) return 100;
        if (strlen($a) >= 4 && strlen($b) >= 4 && (str_contains($a, $b) || str_contains($b, $a))) return 90;
        $wa = explode(' ', $a); $wb = explode(' ', $b);
        usort($wa, fn($x, $y) => strlen($y) - strlen($x)); usort($wb, fn($x, $y) => strlen($y) - strlen($x));
        if (strlen($wa[0]) >= 5 && $wa[0] === $wb[0]) return 85;
        similar_text($a, $b, $p);
        return $p;
    }

    public static function set(string $api, int $teamId): void
    {
        $n = team_norm($api);
        DB::q('DELETE FROM team_aliases WHERE alias_norm=?', [$n]);
        DB::insert('team_aliases', ['alias_norm' => $n, 'team_id' => $teamId]);
        DB::q('UPDATE fixtures SET home_id=? WHERE home_name=?', [$teamId, $api]);
        DB::q('UPDATE fixtures SET away_id=? WHERE away_name=?', [$teamId, $api]);
    }
}
