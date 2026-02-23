<?php

require_once __DIR__ . '/../services/SupabaseClient.php';
require_once __DIR__ . '/../services/TelegramService.php';
require_once __DIR__ . '/../services/Logger.php';

class WebhookController
{
    private SupabaseClient $supabase;
    private TelegramService $telegram;

    public function __construct()
    {
        $this->supabase = new SupabaseClient();
        $this->telegram = new TelegramService();
    }

    public function handleUpdate(array $update): void
    {
        Logger::info('Received Telegram update: ' . json_encode($update));

        if (isset($update['message'])) {
            $message = $update['message'];
            $chatId  = $message['chat']['id'] ?? null;
            $text    = trim($message['text'] ?? '');

            if (!$chatId) {
                Logger::error('Chat ID not found in message.');
                return;
            }

            $this->processMessage($chatId, $text);
        } else {
            Logger::info('No message in update, skipping.');
        }
    }

    private function processMessage(int $chatId, string $text): void
    {
        // /start command
        if ($text === '/start') {
            $this->telegram->sendMessage(
                $chatId,
                "🎬 <b>Kino Botga Xush Kelibsiz!</b>\n\n" .
                "Kino nomini yuboring, men uchun topib beraman. 🔍\n\n" .
                "<i>Misol: <code>Soya</code></i>"
            );
            return;
        }

        if (empty($text)) {
            $this->telegram->sendMessage($chatId, "❗ Iltimos, kino nomini yuboring.");
            return;
        }

        // Search movie in Supabase
        $movie = $this->supabase->searchMovie($text);

        if ($movie && !empty($movie['parts'])) {
            $title = htmlspecialchars($movie['title']);
            $partsCount = count($movie['parts']);
            
            $this->telegram->sendMessage(
                $chatId,
                "✅ <b>{$title}</b> topildi! {$partsCount} ta qism yuborilmoqda..."
            );

            foreach ($movie['parts'] as $part) {
                if (!empty($part['channel_id']) && !empty($part['message_id'])) {
                    $this->telegram->copyMessage($chatId, $part['channel_id'], $part['message_id']);
                    // Small delay to avoid flood limits if many parts
                    usleep(100000); // 0.1s
                }
            }
        } else {
            $this->telegram->sendMessage(
                $chatId,
                "❌ <b>\"" . htmlspecialchars($text) . "\"</b> kino topilmadi.\n\n" .
                "Boshqa nom bilan urinib ko'ring. 🔍"
            );
        }
    }
}
