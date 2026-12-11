<?php
declare(strict_types=1);

/** Bahis şirketinin bir maç için açtığı tüm pazarlar (maç öncesi ve canlı), Türkçe adlarla */
final class AllOdds
{
    /** Ham bahis listesini sade biçime çevir: [[ad, [[değer, oran, çizgi?], ...]], ...] */
    public static function pack(array $bets, bool $live = false): array
    {
        $out = [];
        foreach ($bets as $b) {
            $vals = [];
            foreach ($b['values'] ?? [] as $v) {
                if ($live && !empty($v['suspended'])) continue;
                $o = (float)($v['odd'] ?? 0); if ($o <= 1) continue;
                $vals[] = [(string)($v['value'] ?? ''), $o, isset($v['handicap']) && $v['handicap'] !== null && $v['handicap'] !== '' ? (string)$v['handicap'] : null];
            }
            if ($vals) $out[] = [(string)($b['name'] ?? ''), $vals];
        }
        return $out;
    }

    public static function save(int $id, array $bets, bool $live = false): void
    {
        $p = self::pack($bets, $live);
        if (!$p) return;
        DB::update('fixtures', [$live ? 'alodds' : 'aodds' => json_encode($p, JSON_UNESCAPED_UNICODE)] + ($live ? [] : ['odds_at' => date('Y-m-d H:i:s')]), 'api_id=?', [$id]);
    }

    /** Sayfa açılınca: oran 10 dakikadan eskiyse bu maçın oranlarını hemen yenile (1 istek) */
    public static function refresh(array $f): array
    {
        if ((int)$f['api_id'] <= 0 || !Api::ready() || is_done($f) || is_live($f)) return $f;
        if (!empty($f['odds_at']) && strtotime((string)$f['odds_at']) > time() - 600) return $f;
        try {
            $j = Api::get('/odds', ['fixture' => (int)$f['api_id'], 'bookmaker' => (int)setting('bookmaker', 8)]);
            if ($r = $j['response'][0] ?? null) Sync::applyOddsPublic($r);
            else DB::update('fixtures', ['odds_at' => date('Y-m-d H:i:s')], 'api_id=?', [(int)$f['api_id']]); // oran yoksa sık sık denemesin
        } catch (Throwable $e) { /* eski oranla devam */ }
        return DB::one('SELECT * FROM fixtures WHERE api_id=?', [(int)$f['api_id']]) ?: $f;
    }

    private const NAMES = [
        'match winner' => 'Maç sonucu', 'fulltime result' => 'Maç sonucu', 'home/away' => 'Beraberlikte iade', 'second half winner' => '2. yarı sonucu', 'first half winner' => 'İlk yarı sonucu',
        'double chance' => 'Çifte şans', 'double chance - first half' => 'İlk yarı çifte şans', 'double chance - second half' => '2. yarı çifte şans',
        'goals over/under' => 'Toplam gol alt/üst', 'match goals' => 'Toplam gol alt/üst', 'goals over/under first half' => 'İlk yarı alt/üst', 'goals over/under - second half' => '2. yarı alt/üst',
        'both teams score' => 'Karşılıklı gol', 'both teams to score' => 'Karşılıklı gol', 'both teams score - first half' => 'İlk yarı karşılıklı gol', 'both teams to score - second half' => '2. yarı karşılıklı gol',
        'ht/ft double' => 'İlk yarı / maç sonucu', 'exact score' => 'Skor', 'correct score - first half' => 'İlk yarı skoru', 'highest scoring half' => 'En çok gol olacak yarı',
        'total - home' => 'Ev sahibi gol alt/üst', 'total - away' => 'Deplasman gol alt/üst', 'home team score a goal' => 'Ev sahibi gol atar', 'away team score a goal' => 'Deplasman gol atar',
        'clean sheet - home' => 'Ev sahibi gol yemez', 'clean sheet - away' => 'Deplasman gol yemez', 'win to nil - home' => 'Ev sahibi gol yemeden kazanır', 'win to nil - away' => 'Deplasman gol yemeden kazanır',
        'asian handicap' => 'Asya handikap', 'asian handicap first half' => 'İlk yarı Asya handikap', 'handicap result' => 'Handikaplı maç sonucu', 'handicap result - first half' => 'İlk yarı handikap',
        'corners over under' => 'Korner alt/üst', 'corners 1x2' => 'En çok korner', 'total corners (1st half)' => 'İlk yarı korner', 'cards over/under' => 'Kart alt/üst',
        'odd/even' => 'Tek/çift gol', 'odd/even - first half' => 'İlk yarı tek/çift', 'results/both teams score' => 'Maç sonucu + karşılıklı gol', 'result/total goals' => 'Maç sonucu + alt/üst',
        'team to score first' => 'İlk golü atan', 'team to score last' => 'Son golü atan', 'exact goals number' => 'Toplam gol sayısı', 'home team exact goals number' => 'Ev sahibi gol sayısı',
        'away team exact goals number' => 'Deplasman gol sayısı', 'to win either half' => 'Herhangi bir yarıyı kazanır', 'to win both halves' => 'İki yarıyı da kazanır',
        'home win both halves' => 'Ev iki yarıyı da kazanır', 'away win both halves' => 'Dep iki yarıyı da kazanır', 'home team score a goal (2nd half)' => 'Ev 2. yarı gol atar',
        'over/under line' => 'Alt/üst çizgisi', 'asian corners' => 'Asya korner', 'total - home first half' => 'Ev ilk yarı gol alt/üst', 'total - away first half' => 'Dep ilk yarı gol alt/üst',
        'goal line' => 'Gol çizgisi', 'draw no bet' => 'Beraberlikte iade', 'next goal' => 'Sıradaki gol', 'to qualify' => 'Tur atlar', 'first goal' => 'İlk gol',
        'win both halves' => 'İki yarıyı da kazanır',
        'win to nil' => 'Gol yemeden kazanır',
        'home odd/even' => 'Ev sahibi tek/çift',
        'away odd/even' => 'Deplasman tek/çift',
        'second half exact goals number' => '2. yarı gol sayısı',
        'first 10 min winner' => 'İlk 10 dakika sonucu',
        'exact goals number - first half' => 'İlk yarı gol sayısı',
        'odd/even - second half' => '2. yarı tek/çift',
        'winning margin' => 'Galibiyet farkı',
        'to score in both halves by teams' => 'İki yarıda da gol atar',
        'total goals/both teams to score' => 'Alt/üst + karşılıklı gol',
        'goal line (1st half)' => 'İlk yarı gol çizgisi',
        'first goal method' => 'İlk golün şekli',
        'corners asian handicap' => 'Korner Asya handikap',
        'home corners over/under' => 'Ev sahibi korner alt/üst',
        'away corners over/under' => 'Deplasman korner alt/üst',
        'own goal' => 'Kendi kalesine gol',
        'anytime goal scorer' => 'Golü atar (oyuncu)',
        'first goal scorer' => 'İlk golü atan oyuncu',
        'last goal scorer' => 'Son golü atan oyuncu',
        'total corners (3 way)' => 'Toplam korner (3 seçenek)',
        'rtg_h1' => 'İlk yarı kalan sonuç',
        'cards european handicap' => 'Kart handikap',
        'cards asian handicap' => 'Kart Asya handikap',
        'home team total cards' => 'Ev sahibi kart sayısı',
        'away team total cards' => 'Deplasman kart sayısı',
        'shots.1x2' => 'En çok şut',
        'total shotongoal' => 'Toplam isabetli şut',
        'player singles' => 'Oyuncu tekli',
        'player triples' => 'Oyuncu hat-trick',
        'number of goals in match' => 'Maçtaki gol sayısı',
        'to score a penalty' => 'Penaltıdan gol atar',
        'to miss a penalty' => 'Penaltı kaçırır',
        'shotontarget 1x2' => 'En çok isabetli şut',
        'home highest scoring half' => 'Ev sahibinin en gollü yarısı',
        'away highest scoring half' => 'Deplasmanın en gollü yarısı',
        'total shots' => 'Toplam şut',
        'corners. european handicap' => 'Korner handikap',
        'player fouls committed' => 'Oyuncu faul sayısı',
        'away anytime goal scorer' => 'Deplasman: golü atar',
        'away first goal scorer' => 'Deplasman: ilk golü atar',
        'away last goal scorer' => 'Deplasman: son golü atar',
        'home player shots' => 'Ev oyuncusu şut',
        'away player shots' => 'Dep oyuncusu şut',
        'home goal method header' => 'Ev sahibi kafa golü',
        'away goal method header' => 'Deplasman kafa golü',
        'goal method outside the box' => 'Ceza sahası dışından gol',
        'home anytime goal scorer' => 'Ev sahibi: golü atar',
        'home first goal scorer' => 'Ev sahibi: ilk golü atar',
        'home last goal scorer' => 'Ev sahibi: son golü atar',
        'player to score or assist' => 'Gol ya da asist yapar',
        'goalkeeper saves' => 'Kaleci kurtarışı',
        'away player shots on target total' => 'Dep oyuncusu isabetli şut',
        'away player shots total' => 'Dep oyuncusu toplam şut',
        'home player shots on target total' => 'Ev oyuncusu isabetli şut',
        'home player shots total' => 'Ev oyuncusu toplam şut',
        'to win from behind' => 'Geriden gelip kazanır',
        'corners. total (range)' => 'Korner aralığı',
        'corners race to' => 'Kornerde önce ulaşan',
        'multicorners' => 'Korner çarpanı',
        'corners. total between 0 and 10m' => 'İlk 10 dakika korner',
        'first card received (3 way)' => 'İlk kartı gören',
        'cards over/under between 0 and 10 m' => 'İlk 10 dakika kart',
        'player to assist' => 'Asist yapar',
        'player cards (booked)' => 'Oyuncu kart görür',
        'home team clean sheet' => 'Ev sahibi gol yemez',
        'away team clean sheet' => 'Deplasman gol yemez',
        'first half exact goals number' => 'İlk yarı gol sayısı',
        'to score in both halves' => 'İki yarıda da gol',
        'home win to nil' => 'Ev gol yemeden kazanır',
        'away win to nil' => 'Dep gol yemeden kazanır',
    ];

    public static function name(string $n): string { return self::NAMES[strtolower(trim($n))] ?? $n; }

    /** Değer etiketlerini Türkçeleştir (Home → Ev, Over 1.5 → Üst 1,5 ...) */
    public static function value(string $v, ?string $hcp, array $f): string
    {
        $t = strtr($v, ['Home' => 'Ev', 'Away' => 'Dep', 'Draw' => 'X', 'Over' => 'Üst', 'Under' => 'Alt', 'Yes' => 'Var', 'No' => 'Yok', 'Odd' => 'Tek', 'Even' => 'Çift',
            '1st Half' => '1. yarı', '2nd Half' => '2. yarı', 'Equal' => 'Eşit', 'No goal' => 'Gol yok', 'Exact' => '']);
        $t = preg_replace('/(\d)\.(\d)/', '$1,$2', $t);
        if ($hcp !== null && !str_contains($t, str_replace('.', ',', ltrim($hcp, '+')))) $t .= ' ' . str_replace('.', ',', $hcp);
        return trim($t);
    }

    /** Görünüm için grupla: maç öncesi + (canlıysa) canlı */
    public static function view(array $f): array
    {
        $out = [];
        foreach (['aodds' => 'pre', 'alodds' => 'live'] as $col => $k) {
            $raw = !empty($f[$col]) ? (json_decode((string)$f[$col], true) ?: []) : [];
            foreach ($raw as [$n, $vals]) $out[$k][] = ['n' => self::name($n), 'raw' => $n, 'v' => array_map(fn($x) => [self::value($x[0], $x[2] ?? null, $f), $x[1]], $vals)];
        }
        return $out;
    }
}
