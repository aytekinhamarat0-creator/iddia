<?php
declare(strict_types=1);

/** Davetli üyelik: giriş, kayıt, roller, süre */
final class Auth
{
    private static $user = false;

    public static function user(): ?array
    {
        if (self::$user === false) {
            $u = !empty($_SESSION['uid']) ? DB::one('SELECT * FROM users WHERE id=?', [(int)$_SESSION['uid']]) : null;
            if ($u && !self::allowed($u)) { unset($_SESSION['uid']); $u = null; }
            self::$user = $u;
        }
        return self::$user;
    }

    public static function admin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function allowed(array $u): bool
    {
        if (!(int)$u['active']) return false;
        return $u['role'] === 'admin' || !$u['expires_at'] || $u['expires_at'] >= date('Y-m-d H:i:s');
    }

    public static function login(string $name, string $pw): ?string
    {
        $tries = $_SESSION['tries'] ?? [0, time()];
        if ($tries[0] >= 6 && $tries[1] > time() - 600) return 'Çok fazla hatalı deneme. 10 dakika sonra tekrar dene.';
        $u = DB::one('SELECT * FROM users WHERE username=?', [trim($name)]);
        if (!$u || !password_verify($pw, $u['pass_hash'])) {
            $_SESSION['tries'] = [$tries[0] + 1, time()];
            return 'Kullanıcı adı veya şifre hatalı.';
        }
        if (!(int)$u['active']) return 'Hesabın durdurulmuş. Yöneticiyle görüş.';
        if (!self::allowed($u)) return 'Üyelik süren dolmuş. Yöneticiden uzatma iste.';
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        unset($_SESSION['tries']);
        return null;
    }

    public static function register(string $code, string $name, string $pw): ?string
    {
        $code = strtoupper(trim($code));
        $inv = DB::one('SELECT * FROM invites WHERE code=?', [$code]);
        if (!$inv || (int)$inv['used'] >= (int)$inv['max_uses'] || $inv['expires_at'] < date('Y-m-d H:i:s')) return 'Davet kodu geçersiz veya süresi dolmuş.';
        if (!preg_match('/^[\p{L}0-9._-]{3,30}$/u', $name)) return 'Kullanıcı adı 3-30 karakter olmalı (harf, rakam, nokta, tire).';
        if (strlen($pw) < 8) return 'Şifre en az 8 karakter olmalı.';
        if (DB::one('SELECT id FROM users WHERE username=?', [$name])) return 'Bu kullanıcı adı alınmış.';
        $id = DB::insert('users', ['username' => $name, 'pass_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'member', 'active' => 1,
            'expires_at' => (int)$inv['days'] > 0 ? date('Y-m-d H:i:s', strtotime('+' . (int)$inv['days'] . ' days')) : null, 'created_at' => date('Y-m-d H:i:s')]);
        DB::q('UPDATE invites SET used=used+1 WHERE id=?', [$inv['id']]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        return null;
    }

    public static function requireUser(): void { if (!self::user()) redirect(url('login')); }
    public static function requireAdmin(): void
    {
        self::requireUser();
        if (!self::admin()) { http_response_code(403); view('message', ['title' => 'Yetki yok', 'msg' => 'Bu sayfa yalnızca yönetici içindir.']); exit; }
    }

    public static function touch(): void
    {
        $u = self::user();
        if ($u && strtotime((string)$u['last_seen']) < time() - 300) DB::q('UPDATE users SET last_seen=? WHERE id=?', [date('Y-m-d H:i:s'), $u['id']]);
    }
}
