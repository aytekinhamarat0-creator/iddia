<?php
declare(strict_types=1);

/** Telegram botu: bağlama (/start kodu), kişisel filtreli sinyal bildirimi */
final class Telegram
{
    public const DEF = ['pre_on' => 1, 'pre_p' => 0.90, 'pre_o' => 1.30, 'pre_val' => 0, 'pre_h' => 6, 'live_on' => 1, 'live_p' => 0.90, 'live_o' => 1.20];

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
        self::api('setWebhook', ['url' => rtrim($base, '/') . '/tg.php', 'secret_token' => $sec, 'allowed_updates' => ['message']]);
        self::api('setMyCommands', ['commands' => [['command' => 'durum', 'description' => 'Bağlantı ve filtrelerim'], ['command' => 'dur', 'description' => 'Bildirimleri kapat']]]);
        return (string)$me['result']['username'];
    }

    public static function prefs(array $u): array { return array_merge(self::DEF, json_decode((string)($u['tg_prefs'] ?? ''), true) ?: []); }

    public static function code(int $uid): string
    {
        $c = (string)DB::val('SELECT tg_code FROM users WHERE id=?', [$uid]);
        if ($c === '') { $c = bin2hex(random_bytes(6)); DB::update('users', ['tg_code' => $c], 'id=?', [$uid]); }
        return $c;
    }

    public static function send(string $chat, string $html): void
    {
        self::api('sendMessage', ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true]);
    }

    /** Webhook: /start KOD → bağla; /dur → kapat; /durum */
    public static function hook(array $u): void
    {
        $msg = $u['message'] ?? null; if (!$msg) return;
        $chat = (string)($msg['chat']['id'] ?? ''); $text = trim((string)($msg['text'] ?? ''));
        if ($chat === '') return;
        $user = DB::one('SELECT * FROM users WHERE tg_chat=?', [$chat]);
        if (preg_match('~^/start\s+([a-f0-9]{12})$~', $text, $m)) {
            $nu = DB::one('SELECT * FROM users WHERE tg_code=? AND active=1', [$m[1]]);
            if (!$nu) { self::send($chat, 'Bağlantı kodu geçersiz. Sitede Telegram sayfasından tekrar dene.'); return; }
            DB::q('UPDATE users SET tg_chat=NULL WHERE tg_chat=?', [$chat]);
            DB::update('users', ['tg_chat' => $chat], 'id=?', [$nu['id']]);
            self::send($chat, '✅ <b>' . htmlspecialchars($nu['username']) . '</b> hesabı bağlandı. Filtrene uyan sinyaller buraya gelecek. Filtreleri sitedeki Telegram sayfasından değiştirebilirsin.');
            return;
        }
        if (!$user) { self::send($chat, 'Önce sitedeki Telegram sayfasından "Botu bağla" düğmesine dokun.'); return; }
        if ($text === '/dur') { DB::update('users', ['tg_chat' => null], 'id=?', [$user['id']]); self::send($chat, 'Bildirimler kapatıldı. Tekrar açmak için siteden yeniden bağla.'); return; }
        $p = self::prefs($user);
        self::send($chat, "Bağlı hesap: <b>" . htmlspecialchars($user['username']) . "</b>\nMaç öncesi: " . ($p['pre_on'] ? '%' . round($p['pre_p'] * 100) . '+ · oran ' . $p['pre_o'] . '+' . ($p['pre_val'] ? ' · sadece değerli' : '') : 'kapalı')
            . "\nCanlı: " . ($p['live_on'] ? '%' . round($p['live_p'] * 100) . '+ · oran ' . $p['live_o'] . '+' : 'kapalı'));
    }

    /** Yeni sinyalleri bağlı üyelere gönder. $kind: pre | live */
    public static function notify(string $kind): int
    {
        if (!self::ready()) return 0;
        $users = DB::all('SELECT * FROM users WHERE tg_chat IS NOT NULL AND active=1 AND (expires_at IS NULL OR expires_at > ?)', [date('Y-m-d H:i:s')]);
        if (!$users) return 0;
        if ($kind === 'live') $list = LiveSignals::get()['list'] ?? [];
        else { $list = []; foreach ([0, 1] as $i) $list = array_merge($list, Signals::day(date('Y-m-d', strtotime("+$i day")))['list'] ?? []); }
        $sent = 0; $base = (string)setting('site_url', '');
        foreach ($users as $u) {
            $p = self::prefs($u);
            if (!$p[$kind . '_on']) continue;
            $minP = (float)$p[$kind . '_p']; $minO = (float)$p[$kind . '_o'];
            $pick = [];
            foreach ($list as $x) {
                if ($x['p'] < $minP || ($minO > 1 && ($x['odd'] ?? 0) < $minO)) continue;
                if ($kind === 'pre') {
                    if ($x['kickoff'] > date('Y-m-d H:i:s', strtotime('+' . (int)$p['pre_h'] . ' hours')) || $x['kickoff'] <= date('Y-m-d H:i:s')) continue;
                    if ($p['pre_val'] && ($x['ev'] ?? -1) <= 0.02) continue;
                }
                $k = $kind . '|' . $x['fid'] . '|' . $x['m'];
                if (DB::val('SELECT 1 FROM tg_sent WHERE user_id=? AND k=?', [$u['id'], $k])) continue;
                $pick[$k] = $x;
                if (count($pick) >= 8) break;
            }
            if (!$pick) continue;
            $lines = [];
            foreach ($pick as $x) {
                $h = htmlspecialchars($x['home']); $a = htmlspecialchars($x['away']);
                $lines[] = $kind === 'live'
                    ? "🔴 <b>{$x['min']}</b> $h <b>{$x['gh']}-{$x['ga']}</b> $a\n   ➜ <b>" . htmlspecialchars($x['m']) . '</b> · %' . round($x['p'] * 100) . ($x['odd'] ? ' · oran ' . number_format($x['odd'], 2, ',', '') : '')
                    : '⚽ <b>' . substr($x['kickoff'], 11, 5) . "</b> $h – $a\n   ➜ <b>" . htmlspecialchars($x['m']) . '</b> · %' . round($x['p'] * 100) . ' (en az %' . round(($x['lb'] ?? $x['p']) * 100) . ')'
                        . ($x['odd'] ? ' · oran ' . number_format($x['odd'], 2, ',', '') : '') . (($x['ev'] ?? 0) > 0.02 ? ' · 💎 değer' : '');
            }
            $head = $kind === 'live' ? '🔴 <b>Canlı sinyal</b>' : '📊 <b>Maç öncesi sinyal</b>';
            try {
                self::send((string)$u['tg_chat'], $head . "\n\n" . implode("\n\n", $lines) . ($base ? "\n\n<a href=\"$base\">OranLab'da aç</a>" : ''));
                foreach (array_keys($pick) as $k) DB::insert('tg_sent', ['user_id' => $u['id'], 'k' => $k, 'sent_at' => date('Y-m-d H:i:s')]);
                $sent += count($pick);
            } catch (Throwable $e) {
                if (stripos($e->getMessage(), 'blocked') !== false || stripos($e->getMessage(), 'chat not found') !== false) DB::update('users', ['tg_chat' => null], 'id=?', [$u['id']]);
            }
        }
        DB::q('DELETE FROM tg_sent WHERE sent_at < ?', [date('Y-m-d H:i:s', strtotime('-3 days'))]);
        return $sent;
    }
}
