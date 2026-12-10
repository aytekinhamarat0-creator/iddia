<?php
declare(strict_types=1);

/** Uzman raporu: tüm verilerden düz Türkçe yorum, alternatifler, uyarılar ve riskler */
final class Expert
{
    public static function report(array $f, array $a, array $sh, array $sa, array $h2h): array
    {
        $H = $f['home_name']; $A = $f['away_name'];
        $c = $a['c']; $L = $a['lam']; $s = $a['sim']; $mk = $a['mk'];
        $p = fn(float $x) => '%' . (int)round($x * 100);
        $n = fn(float $x) => number_format($x, 2, ',', '');
        $o = [];

        $d = $c['1'] - $c['2'];
        $fav = $d > 0.2 ? "$H açık favori" : ($d > 0.08 ? "$H hafif favori" : ($d < -0.2 ? "$A deplasmanda olmasına rağmen açık favori" : ($d < -0.08 ? "$A hafif favori" : 'iki takım birbirine çok yakın, dengeli bir maç')));
        $o['Genel bakış'] = "Model bu maçta toplam {$n($L['h'] + $L['a'])} gol bekliyor ($H {$n($L['h'])}, $A {$n($L['a'])}). İhtimaller: $H {$p($c['1'])}, beraberlik {$p($c['X'])}, $A {$p($c['2'])}. Kısacası $fav.";

        $fs = function (string $T, array $x) use ($n) {
            if (!$x['n']) return "$T için arşivde maç yok.";
            return "$T son {$x['n']} maçta {$x['w']}G {$x['d']}B {$x['l']}M aldı (maç başı {$n($x['pts'] / $x['n'])} puan), maç başına {$n($x['gf'] / $x['n'])} gol atıp {$n($x['ga'] / $x['n'])} yedi.";
        };
        $t = $fs($H, $sh) . ' ' . $fs($A, $sa);
        if ($sh['n'] && $sa['n']) { $df = $sh['pts'] / $sh['n'] - $sa['pts'] / $sa['n']; $t .= abs($df) < 0.3 ? ' Formları birbirine yakın.' : ' Form olarak ' . ($df > 0 ? $H : $A) . ' daha iyi durumda.'; }
        $o['Form'] = $t;

        if ($sh['home']['n'] && $sa['away']['n']) {
            $o['İç saha / deplasman'] = "$H iç sahadaki son {$sh['home']['n']} maçında {$sh['home']['w']} galibiyet aldı ve maç başı {$n($sh['home']['gf'] / $sh['home']['n'])} gol attı. $A deplasmandaki son {$sa['away']['n']} maçında {$sa['away']['w']} galibiyet aldı ve maç başı {$n($sa['away']['ga'] / $sa['away']['n'])} gol yedi.";
        }

        if ($sh['n'] && $sa['n']) {
            $ov = ($sh['o25'] / $sh['n'] + $sa['o25'] / $sa['n']) / 2; $bt = ($sh['btts'] / $sh['n'] + $sa['btts'] / $sa['n']) / 2;
            $o['Gol eğilimi'] = "İki takımın son maçlarında 2,5 Üst oranı {$p($ov)}, karşılıklı gol oranı {$p($bt)}. " . ($ov >= 0.6 ? 'Gollü maç eğilimi güçlü.' : ($ov <= 0.4 ? 'Düşük skorlu maç eğilimi var.' : 'Gol beklentisi orta seviyede.'));
        }

        if ($h2h) {
            $hw = $dr = $aw = $g = 0;
            foreach ($h2h as $m) {
                $x = (int)$m['home_id'] === (int)$f['home_id'];
                $hg = (int)($x ? $m['fthg'] : $m['ftag']); $ag = (int)($x ? $m['ftag'] : $m['fthg']);
                $hg > $ag ? $hw++ : ($hg === $ag ? $dr++ : $aw++);
                $g += $hg + $ag;
            }
            $o['Aralarındaki maçlar'] = 'Son ' . count($h2h) . " karşılaşmada $H $hw, $A $aw kez kazandı, $dr maç berabere bitti. Ortalama {$n($g / count($h2h))} gol atıldı.";
        }

        if (($s['n'] ?? 0) >= 20) {
            $o['Benzer oranlar'] = "Aynı oranlarla oynanmış {$s['n']} geçmiş maçta ev sahibi {$p($s['1'])}, beraberlik {$p($s['X'])}, deplasman {$p($s['2'])} kazandı. Bu maçlarda 2,5 Üst oranı {$p($s['o25'])}, karşılıklı gol oranı {$p($s['btts'])}.";
        }

        if ($mk) {
            $df = $a['model']['1'] - $mk['1'];
            $o['Piyasa'] = abs($df) >= 0.05
                ? "Bahis şirketleri $H'a {$p($mk['1'])} ihtimal veriyor, model {$p($a['model']['1'])} hesaplıyor. " . ($df > 0 ? 'Model ev sahibini piyasadan daha güçlü görüyor.' : 'Piyasa ev sahibine modelden daha çok güveniyor.')
                : 'Model ile bahis şirketleri büyük ölçüde aynı fikirde; belirgin bir fark yok.';
        }

        if ($a['cc']) {
            $o['Korner ve kart'] = "Beklenen korner sayısı {$n($a['cc']['corners'])} ($H {$n($a['cc']['ch'])}, $A {$n($a['cc']['ca'])}); 9,5 Üst ihtimali {$p($a['cc']['c95'])}. Beklenen kart sayısı {$n($a['cc']['cards'])}; 4,5 Üst ihtimali {$p($a['cc']['k45'])}.";
        }

        // Alternatifler (ana tahmin dışında, %55 üstü)
        $alt = [];
        $pool = array_intersect_key($c, array_flip(['1', 'X', '2', '1X', 'X2', 'o25', 'u25', 'u35', 'btts', 'nobtts', 'c85', 'c95', 'k35', 'k45']));
        arsort($pool);
        foreach ($pool as $k => $v) {
            if ((string)$k === $a['best']['k'] || $v < 0.55) continue;
            $alt[] = ['k' => (string)$k, 'p' => $v];
            if (count($alt) === 4) break;
        }

        $avoid = null;
        foreach ($a['ev'] as $k => $e) if ($e['ev'] < -0.12 && (!$avoid || $e['ev'] < $avoid['ev'])) $avoid = $e + ['k' => (string)$k];

        $risks = [];
        if (!$f['home_id'] || !$f['away_id']) $risks[] = 'Takımlardan biri arşivle eşleşmedi; o takım için ortalama değerler kullanıldı.';
        if ($L['th']['n'] < 15 || $L['ta']['n'] < 15) $risks[] = 'Takımlardan birinin bu ligde az maçı var (yeni çıkmış olabilir); tahmin daha belirsiz.';
        if (($s['n'] ?? 0) < 30) $risks[] = 'Benzer oranlı geçmiş maç sayısı az; bu karşılaştırma zayıf.';
        if ($mk && abs($a['model']['1'] - $mk['1']) >= 0.1) $risks[] = 'Model ile piyasa arasında belirgin fark var; piyasanın bilmediğimiz bir bilgisi (sakatlık, kadro) olabilir.';
        if ($c['X'] >= 0.3) $risks[] = 'Beraberlik ihtimali yüksek (' . $p($c['X']) . '); tek taraflı maç sonucu tahminleri riskli.';
        if (!$risks) $risks[] = 'Belirgin bir risk işareti yok; yine de hiçbir tahmin kesin değildir.';

        return ['text' => $o, 'alt' => $alt, 'avoid' => $avoid, 'risks' => $risks];
    }
}
