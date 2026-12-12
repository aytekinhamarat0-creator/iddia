<?php
declare(strict_types=1);

/** Telegram botu: bağlama (/start kodu), kişisel filtreli sinyal bildirimi */
final class Telegram
{
    public const DEF = ['pre_on' => 1, 'pre_p' => 0.90, 'pre_o' => 1.30, 'pre_val' => 0, 'pre_h' => 3, 'live_on' => 1, 'live_p' => 0.75, 'live_o' => 1.40];

    public static function ready(): bool { return (string)setting('tg_token', '') !== '' && (string)setting('tg_bot', '') !== ''; }

    public static function api(string $method, array $params = []): array
    {
        $tok = (string)setting('tg_token', '');
        if ($tok === '') throw new RuntimeException('Bot anahtarı yok');
        $ch = curl_init("https://api.telegram.org/bot$tok/$method");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($params, JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
        $b = curl_exec($ch); $e = curl_error($ch); curl_close($ch);
        if ($b === false) throw new RuntimeException('Telegram bağlantı hatası: ' . $e);
        $j = json_decode((string)$b, true) ?: [];
        if (empty($j['ok'])) throw new RuntimeException('Telegram: ' . ($j['description'] ?? 'bilinmeyen hata'));
        return $j;
    }

    /** Yönetici: anahtarı kaydet, botu doğrula, webhook kur */
    public static function setup(string $token, string $base): string
    {
        $token = preg_replace('/\s+/', '', $token); // kopyalarken araya giren boşluk/satır sonlarını temizle
        if (!preg_match('/^\d{6,12}:[A-Za-z0-9_-]{30,}$/', $token)) throw new RuntimeException('Anahtar biçimi hatalı. BotFather\'ın verdiği anahtar "123456789:AA..." şeklinde, boşluksuz olmalı.');
        setting_set('tg_token', $token);
        $me = self::api('getMe');
        setting_set('tg_bot', (string)$me['result']['username']);
        $sec = (string)setting('tg_secret', '');
        if ($sec === '') { $sec = bin2hex(random_bytes(16)); setting_set('tg_secret', $sec); }
        $base = preg_replace('~^http://~', 'https://', $base); // Telegram yalnız https adrese bağlanır
        self::api('setWebhook', ['url' => rtrim($base, '/') . '/tg.php', 'secret_token' => $sec, 'allowed_updates' => ['message', 'channel_post']]);
        self::api('setMyCommands', ['commands' => [['command' => 'sinyal', 'description' => 'Yaklaşan güçlü sinyaller'], ['command' => 'canli', 'description' => 'Canlı sinyaller'],
            ['command' => 'kupon', 'description' => 'Yaklaşan kupon'], ['command' => 'durum', 'description' => 'Bağlantı ve filtrelerim'], ['command' => 'yardim', 'description' => 'Komutlar'], ['command' => 'dur', 'description' => 'Bildirimleri kapat']]]);
        return (string)$me['result']['username'];
    }

    public static function prefs(array $u): array { return array_merge(self::DEF, json_decode((string)($u['tg_prefs'] ?? ''), true) ?: []); }

    public static function code(int $uid): string
    {
        $c = (string)DB::val('SELECT tg_code FROM users WHERE id=?', [$uid]);
        if ($c === '') { $c = bin2hex(random_bytes(6)); DB::update('users', ['tg_code' => $c], 'id=?', [$uid]); }
        return $c;
    }

    /** Mesaj gönder, mesaj numarasını döndür. $reply verilirse o mesaja yanıt olarak gider */
    public static function send(string $chat, string $html, ?int $reply = null): ?int
    {
        $p = ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if ($reply) $p['reply_parameters'] = ['message_id' => $reply, 'allow_sending_without_reply' => true];
        $j = self::api('sendMessage', $p);
        return isset($j['result']['message_id']) ? (int)$j['result']['message_id'] : null;
    }

    /* ---------- Şablonlar ---------- */
    public const TPL = [
        'welcome'   => "👋 Merhaba <b>{kullanici}</b>!\nOranLab hesabın bağlandı. Filtrene uyan sinyaller buraya gelecek.\n\nKomutlar: /sinyal · /canli · /kupon · /durum · /yardim",
        'pre_head'  => "📊 <b>Maç öncesi sinyal</b>",
        'live_head' => "🔴 <b>Canlı sinyal</b>",
        'pre_line'  => "⚽ <b>{saat}</b> {ev} – {dep}\n   ➜ <b>{secenek}</b> · %{olasilik} (en az %{en_az}){oran}{deger}",
        'live_line' => "🔴 <b>{dakika}</b> {ev} <b>{skor}</b> {dep}\n   ➜ <b>{secenek}</b> · %{olasilik} (model %{model}){oran}",
        'win'       => "✅ <b>KAZANDI</b>\n{ev} <b>{skor}</b> {dep}\n   ➜ {secenek}{oran}",
        'lose'      => "❌ <b>KAYBETTİ</b>\n{ev} <b>{skor}</b> {dep}\n   ➜ {secenek}{oran}",
        'footer'    => "<a href=\"{link}\">OranLab'da aç</a>",
        'help'      => "📘 <b>Komutlar</b>\n/sinyal – önümüzdeki 3 saatin en güçlü sinyalleri\n/canli – şu anki canlı sinyaller\n/kupon – yaklaşan kupon\n/durum – bağlantı ve filtrelerin\n/dur – bildirimleri kapat",
    ];
    public const VARS = ['{saat}' => 'başlama saati', '{ev}' => 'ev sahibi', '{dep}' => 'deplasman', '{lig}' => 'lig', '{secenek}' => 'tahmin', '{olasilik}' => 'olasılık', '{model}' => 'model olasılığı (canlı)',
        '{en_az}' => 'en az %', '{oran}' => '" · oran 1,45" (yoksa boş)', '{deger}' => '" · 💎 değer" (yoksa boş)', '{dakika}' => 'canlı dakika', '{skor}' => 'canlı skor', '{link}' => 'site adresi', '{kullanici}' => 'üye adı'];

    public static function tpl(string $k): string { $v = (string)setting('tg_t_' . $k, ''); return $v !== '' ? $v : self::TPL[$k]; }

    /** Şablonu doldur: değerler HTML'e karşı korunur, şablondaki <b><i><a> etiketleri kalır */
    public static function fill(string $t, array $x): string
    {
        $e = fn($v) => htmlspecialchars((string)$v, ENT_NOQUOTES);
        $rep = ['{saat}' => isset($x['kickoff']) ? substr($x['kickoff'], 11, 5) : '', '{ev}' => $e($x['home'] ?? ''), '{dep}' => $e($x['away'] ?? ''), '{lig}' => $e($x['league'] ?? ''),
            '{secenek}' => $e($x['m'] ?? ''), '{olasilik}' => isset($x['p']) ? (string)round($x['p'] * 100) : '', '{model}' => isset($x['pm']) ? (string)round($x['pm'] * 100) : '', '{en_az}' => (string)round(($x['lb'] ?? $x['p'] ?? 0) * 100),
            '{oran}' => !empty($x['odd']) ? ' · oran ' . number_format((float)$x['odd'], 2, ',', '') : '', '{deger}' => ($x['ev'] ?? 0) > 0.02 ? ' · 💎 değer' : '',
            '{dakika}' => $e($x['min'] ?? ''), '{skor}' => isset($x['gh']) ? $x['gh'] . '-' . $x['ga'] : '', '{link}' => $e((string)setting('site_url', '')), '{kullanici}' => $e($x['user'] ?? '')];
        return strtr($t, $rep);
    }

    /** Sinyal listesinden mesaj metni */
    public static function render(string $kind, array $items): string
    {
        $lines = array_map(fn($x) => self::fill(self::tpl($kind . '_line'), $x), $items);
        $foot = setting('site_url', '') ? self::fill(self::tpl('footer'), []) : '';
        return trim(self::tpl($kind . '_head') . "\n\n" . implode("\n\n", $lines) . ($foot !== '' ? "\n\n" . $foot : ''));
    }

    /** Filtreye göre aday sinyaller */
    public static function candidates(string $kind, array $p, int $max = 50): array
    {
        if ($kind === 'live') $list = LiveSignals::get()['list'] ?? [];
        else { $list = []; foreach ([0, 1] as $i) $list = array_merge($list, Signals::day(date('Y-m-d', strtotime("+$i day")))['list'] ?? []); $list = Signals::withCurrentOdds($list); }
        if ($kind === 'live') $list = Signals::withCurrentOdds($list, true);
        $out = [];
        foreach ($list as $x) {
            if ($x['p'] < (float)$p[$kind . '_p'] || ((float)$p[$kind . '_o'] > 1 && ($x['odd'] ?? 0) < (float)$p[$kind . '_o'])) continue;
            // Canlı: modelin kendi olasılığı da eşiği geçmeli; yalnız arşivin yükselttiği sinyal gönderilmez
            if ($kind === 'live' && (!isset($x['pm']) || (float)$x['pm'] < (float)$p['live_p'])) continue;
            if ($kind === 'pre') {
                if ($x['kickoff'] > date('Y-m-d H:i:s', strtotime('+' . (int)$p['pre_h'] . ' hours')) || $x['kickoff'] <= date('Y-m-d H:i:s')) continue;
                if (!empty($p['pre_val']) && ($x['ev'] ?? -1) <= 0.02) continue;
            }
            $out[] = $x;
            if (count($out) >= $max) break;
        }
        return $out;
    }

    /** Kanal / grup ayarları */
    public static function channel(): array
    {
        return ['id' => trim((string)setting('tg_ch_id', '')), 'on' => setting('tg_ch_on', '0') === '1', 'prefs' => array_merge(self::DEF, json_decode((string)setting('tg_ch_prefs', ''), true) ?: [])];
    }

    /* ---------- Webhook komutları ---------- */
    public static function hook(array $u): void
    {
        $msg = $u['message'] ?? $u['channel_post'] ?? null; if (!$msg) return;
        $chat = (string)($msg['chat']['id'] ?? ''); $text = trim((string)($msg['text'] ?? ''));
        if ($chat === '' || $text === '' || $text[0] !== '/') return;
        $cmd = strtolower(preg_replace('/@\w+$/', '', explode(' ', $text)[0]));
        $user = DB::one('SELECT * FROM users WHERE tg_chat=?', [$chat]);
        if ($cmd === '/start' && preg_match('~^/start\s+([a-f0-9]{12})$~', $text, $m)) {
            $nu = DB::one('SELECT * FROM users WHERE tg_code=? AND active=1', [$m[1]]);
            if (!$nu) { self::send($chat, 'Bağlantı kodu geçersiz. Sitede Telegram sayfasından tekrar dene.'); return; }
            DB::q('UPDATE users SET tg_chat=NULL WHERE tg_chat=?', [$chat]);
            DB::update('users', ['tg_chat' => $chat], 'id=?', [$nu['id']]);
            self::send($chat, self::fill(self::tpl('welcome'), ['user' => $nu['username']]));
            return;
        }
        if ($cmd === '/yardim' || $cmd === '/help') { self::send($chat, self::tpl('help')); return; }
        if (!$user) { self::send($chat, 'Önce sitedeki Telegram sayfasından "Botu bağla" düğmesine dokun.'); return; }
        $p = self::prefs($user);
        switch ($cmd) {
            case '/dur': DB::update('users', ['tg_chat' => null], 'id=?', [$user['id']]); self::send($chat, 'Bildirimler kapatıldı. Tekrar açmak için siteden yeniden bağla.'); return;
            case '/sinyal':
                $l = self::candidates('pre', ['pre_p' => min($p['pre_p'], .85), 'pre_o' => 1, 'pre_val' => 0, 'pre_h' => 3] + $p, 8);
                self::send($chat, $l ? self::render('pre', $l) : 'Önümüzdeki 3 saatte %85+ sinyal yok.'); return;
            case '/canli':
                $l = self::candidates('live', ['live_p' => min($p['live_p'], .85), 'live_o' => 1.4] + $p, 8);
                self::send($chat, $l ? self::render('live', $l) : 'Şu an güçlü canlı sinyal yok.'); return;
            case '/kupon':
                $c = []; foreach (self::candidates('pre', ['pre_p' => .85, 'pre_o' => 1.2, 'pre_val' => 0, 'pre_h' => 6] + $p, 200) as $x) { if (isset($c[$x['fid']]) || !Market::scoreOnly($x['m'])) continue; $c[$x['fid']] = $x; if (count($c) === 3) break; }
                if (count($c) < 2) { self::send($chat, 'Şu an kupon için yeterli sinyal yok.'); return; }
                $P = array_product(array_column($c, 'p')); $O = array_product(array_column($c, 'odd'));
                self::send($chat, "🎯 <b>Yaklaşan kupon</b>\n\n" . implode("\n\n", array_map(fn($x) => self::fill(self::tpl('pre_line'), $x), $c)) . "\n\nBirlikte tutma %" . round($P * 100) . ' · toplam oran ' . number_format($O, 2, ',', ''));
                return;
            default:
                self::send($chat, "Bağlı hesap: <b>" . htmlspecialchars($user['username']) . "</b>\nMaç öncesi: " . ($p['pre_on'] ? '%' . round($p['pre_p'] * 100) . '+ · oran ' . $p['pre_o'] . '+ · ' . $p['pre_h'] . ' saat' . ($p['pre_val'] ? ' · sadece değerli' : '') : 'kapalı')
                    . "\nCanlı: " . ($p['live_on'] ? '%' . round($p['live_p'] * 100) . '+ · oran ' . $p['live_o'] . '+' : 'kapalı') . "\n\n" . self::tpl('help'));
        }
    }

    /** Bot profili (ad, açıklamalar) ve komut menüsü */
    public static function profile(string $name, string $short, string $desc): void
    {
        if ($name !== '') self::api('setMyName', ['name' => mb_substr($name, 0, 64)]);
        self::api('setMyShortDescription', ['short_description' => mb_substr($short, 0, 120)]);
        self::api('setMyDescription', ['description' => mb_substr($desc, 0, 512)]);
        self::api('setMyCommands', ['commands' => [['command' => 'sinyal', 'description' => 'Yaklaşan güçlü sinyaller'], ['command' => 'canli', 'description' => 'Canlı sinyaller'],
            ['command' => 'kupon', 'description' => 'Yaklaşan kupon'], ['command' => 'durum', 'description' => 'Bağlantı ve filtrelerim'], ['command' => 'yardim', 'description' => 'Komutlar'], ['command' => 'dur', 'description' => 'Bildirimleri kapat']]]);
        setting_set('tg_p_name', $name); setting_set('tg_p_short', $short); setting_set('tg_p_desc', $desc);
    }

    /** Duyuru: tüm bağlı üyelere ve/veya kanala */
    public static function broadcast(string $html, bool $members, bool $channel): int
    {
        $n = 0;
        if ($members) foreach (DB::all('SELECT tg_chat FROM users WHERE tg_chat IS NOT NULL AND active=1') as $u) { try { self::send((string)$u['tg_chat'], $html); $n++; } catch (Throwable $e) {} usleep(60000); }
        $ch = self::channel();
        if ($channel && $ch['id'] !== '') { self::send($ch['id'], $html); $n++; }
        return $n;
    }

    /** Yeni sinyalleri bağlı üyelere ve kanala gönder. $kind: pre | live */
    public static function notify(string $kind): int
    {
        if (!self::ready()) return 0;
        $targets = [];
        foreach (DB::all('SELECT * FROM users WHERE tg_chat IS NOT NULL AND active=1 AND (expires_at IS NULL OR expires_at > ?)', [date('Y-m-d H:i:s')]) as $u) $targets[] = ['uid' => (int)$u['id'], 'chat' => (string)$u['tg_chat'], 'p' => self::prefs($u)];
        $ch = self::channel();
        if ($ch['on'] && $ch['id'] !== '') $targets[] = ['uid' => 0, 'chat' => $ch['id'], 'p' => $ch['prefs']];
        if (!$targets) return 0;
        $max = max(1, min(20, (int)setting('tg_max', '8')));
        $sent = 0;
        foreach ($targets as $t) {
            if (empty($t['p'][$kind . '_on'])) continue;
            $pick = [];
            foreach (self::candidates($kind, $t['p'], 300) as $x) {
                $k = $kind . '|' . $x['fid'] . '|' . $x['m'];
                if (DB::val('SELECT 1 FROM tg_sent WHERE user_id=? AND k=?', [$t['uid'], $k])) continue;
                $pick[$k] = $x;
                if (count($pick) >= $max) break;
            }
            if (!$pick) continue;
            try {
                $mid = self::send($t['chat'], self::render($kind, array_values($pick)));
                foreach ($pick as $k => $x) DB::insert('tg_sent', ['user_id' => $t['uid'], 'k' => $k, 'sent_at' => date('Y-m-d H:i:s'), 'chat' => $t['chat'], 'msg_id' => $mid, 'odd' => $x['odd'] ?? null]);
                $sent += count($pick);
            } catch (Throwable $e) {
                if ($t['uid'] && (stripos($e->getMessage(), 'blocked') !== false || stripos($e->getMessage(), 'chat not found') !== false)) DB::update('users', ['tg_chat' => null], 'id=?', [$t['uid']]);
                if (!$t['uid']) setting_set('tg_ch_err', date('d.m H:i') . ' · ' . $e->getMessage());
            }
        }
        DB::q('DELETE FROM tg_sent WHERE sent_at < ?', [date('Y-m-d H:i:s', strtotime('-3 days'))]);
        return $sent;
    }

    /**
     * Bildirilen sinyal sonuçlanınca aynı mesaja yanıt olarak ✅ KAZANDI / ❌ KAYBETTİ gönder.
     * Sonuç sinyal karnesinden (signal_log) alınır; karnede yoksa skordan hesaplanır.
     */
    public static function results(): int
    {
        if (!self::ready() || setting('tg_results', '1') !== '1') return 0;
        $rows = DB::all('SELECT * FROM tg_sent WHERE res IS NULL AND msg_id IS NOT NULL ORDER BY id LIMIT 200');
        $n = 0; $fx = [];
        foreach ($rows as $r) {
            $parts = explode('|', (string)$r['k'], 3);
            if (count($parts) < 3) { DB::update('tg_sent', ['res' => 3], 'id=?', [$r['id']]); continue; }
            [$kind, $fid, $m] = $parts; $fid = (int)$fid;
            $f = $fx[$fid] ??= DB::one('SELECT api_id, home_name, away_name, gh, ga, hth, hta, status FROM fixtures WHERE api_id=?', [$fid]);
            if (!$f) { DB::update('tg_sent', ['res' => 3], 'id=?', [$r['id']]); continue; }
            if (!in_array($f['status'], ['FT', 'AET', 'PEN', 'PST', 'CANC', 'ABD', 'AWD', 'WO'], true)) continue; // maç bitmedi
            $res = DB::val('SELECT result FROM signal_log WHERE fixture_id=? AND market=? AND result IS NOT NULL ORDER BY (kind = ?) DESC LIMIT 1', [$fid, $m, $kind]);
            if ($res === null && Market::scoreOnly($m) && $f['gh'] !== null) {
                $v = Market::hit($m, ['fthg' => $f['gh'], 'ftag' => $f['ga'], 'hthg' => $f['hth'], 'htag' => $f['hta']]);
                if ($v !== null) $res = $v ? 1 : 0;
            }
            if ($res === null) {
                if (strtotime((string)$r['sent_at']) < time() - 86400) DB::update('tg_sent', ['res' => 3], 'id=?', [$r['id']]); // sonuç gelmedi: bırak
                continue;
            }
            $res = (int)$res;
            if ($res === 2 || !in_array($f['status'], ['FT', 'AET', 'PEN'], true)) { DB::update('tg_sent', ['res' => 2], 'id=?', [$r['id']]); continue; } // ertelendi / geçersiz
            $x = ['home' => $f['home_name'], 'away' => $f['away_name'], 'gh' => $f['gh'], 'ga' => $f['ga'], 'm' => $m, 'odd' => $r['odd']];
            try {
                self::send((string)$r['chat'], self::fill(self::tpl($res === 1 ? 'win' : 'lose'), $x), (int)$r['msg_id']);
                $n++;
            } catch (Throwable $e) { /* sohbet kapalı olabilir */ }
            DB::update('tg_sent', ['res' => $res], 'id=?', [$r['id']]);
            usleep(40000);
        }
        return $n;
    }
}
