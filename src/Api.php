<?php
declare(strict_types=1);

/**
 * API-Football istemcisi. Günlük istek bütçesini aşmaz:
 * ücretsiz plan = günde 100, Pro = 7.500. Bütçenin %5'i güvenlik payı olarak ayrılır.
 */
final class Api
{
    public const PLANS = ['free' => ['Ücretsiz', 100], 'pro' => ['Pro', 7500], 'ultra' => ['Ultra', 75000], 'mega' => ['Mega', 150000]];

    public static function ready(): bool { return (string)setting('api_key', '') !== ''; }
    public static function plan(): string { return array_key_exists((string)setting('api_plan', 'free'), self::PLANS) ? (string)setting('api_plan', 'free') : 'free'; }
    public static function limit(): int { return self::PLANS[self::plan()][1]; }
    public static function used(): int { return (int)setting('api_used_' . gmdate('Ymd'), 0); }
    public static function left(): int { return max(0, (int)floor(self::limit() * 0.95) - self::used()); }

    public static function get(string $path, array $params = []): array
    {
        $key = (string)setting('api_key', '');
        if ($key === '') throw new RuntimeException('API anahtarı girilmemiş.');
        if ($key === 'demo') return self::mock($path, $params);
        if (self::left() <= 0) throw new RuntimeException('Bugünkü API istek hakkı doldu (' . self::limit() . '). Yarın sıfırlanır.');

        $rapid = setting('api_mode', 'direct') === 'rapidapi';
        $url = ($rapid ? 'https://api-football-v1.p.rapidapi.com/v3' : 'https://v3.football.api-sports.io') . $path . ($params ? '?' . http_build_query($params) : '');
        $hdr = $rapid ? ['x-rapidapi-key: ' . $key, 'x-rapidapi-host: api-football-v1.p.rapidapi.com'] : ['x-apisports-key: ' . $key];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $hdr]);
        $body = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        setting_set('api_used_' . gmdate('Ymd'), self::used() + 1);
        if ($body === false || $code >= 400) throw new RuntimeException("API hatası ($code) $err");
        $j = json_decode((string)$body, true);
        if (!is_array($j)) throw new RuntimeException('API yanıtı okunamadı');
        if (!empty($j['errors'])) throw new RuntimeException('API: ' . (is_array($j['errors']) ? implode(' ', array_map('strval', $j['errors'])) : (string)$j['errors']));
        return $j;
    }

    /** Test modu: anahtar "demo" ise storage/mock/*.json okunur */
    private static function mock(string $path, array $p): array
    {
        $n = trim(str_replace('/', '_', $path), '_') . (isset($p['live']) ? '_live' : '') . (isset($p['ids']) ? '_ids' : '');
        $f = STORAGE . '/mock/' . $n . '.json';
        return is_file($f) ? json_decode((string)file_get_contents($f), true) : ['response' => [], 'paging' => ['total' => 1]];
    }
}
