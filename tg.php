<?php
// Telegram webhook (Telegram sunucusu çağırır). Gizli başlıkla doğrulanır.
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
$sec = (string)setting('tg_secret', '');
if ($sec === '' || !hash_equals($sec, (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) { http_response_code(403); exit; }
$u = json_decode((string)file_get_contents('php://input'), true);
try { if (is_array($u)) Telegram::hook($u); } catch (Throwable $e) { /* Telegram tekrar denemesin */ }
echo 'ok';
