<?php

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/Logger.php";

class TelegramService
{
    private $botToken;
    private $telegramApiUrl;

    public function __construct()
    {
        $this->botToken = BOT_TOKEN;
        if (empty($this->botToken)) {
            Logger::error("BOT_TOKEN is not defined in environment variables.");
            throw new Exception("BOT_TOKEN is not defined.");
        }
        $this->telegramApiUrl = "https://api.telegram.org/bot" . $this->botToken . "/";
    }

    private function callTelegramApi(string $method, array $params = []): ?array
    {
        $url = $this->telegramApiUrl . $method;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 second timeout

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            Logger::error("cURL error for Telegram API call to {$method}: {$error}");
            return null;
        }

        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Logger::error("JSON decode error for Telegram API response from {$method}: " . json_last_error_msg());
            return null;
        }

        if ($httpCode !== 200 || !($data["ok"] ?? false)) {
            Logger::error("Telegram API call to {$method} returned HTTP {$httpCode} or failed: " . ($data["description"] ?? $response));
            return null;
        }

        return $data;
    }

    public function sendMessage(int $chatId, string $text): ?array
    {
        Logger::info("Sending message to chat {$chatId}: {$text}");
        return $this->callTelegramApi("sendMessage", [
            "chat_id" => $chatId,
            "text" => $text,
            "parse_mode" => "HTML",
        ]);
    }

    public function forwardMessage(int $chatId, int $fromChatId, int $messageId): ?array
    {
        Logger::info("Forwarding message {$messageId} from chat {$fromChatId} to chat {$chatId}");
        return $this->callTelegramApi("forwardMessage", [
            "chat_id" => $chatId,
            "from_chat_id" => $fromChatId,
            "message_id" => $messageId,
        ]);
    }

    /**
     * Copy a message without the "Forwarded from" header.
     * Cleaner UX compared to forwardMessage.
     */
    public function copyMessage(int $chatId, int $fromChatId, int $messageId): ?array
    {
        Logger::info("Copying message {$messageId} from chat {$fromChatId} to chat {$chatId}");
        return $this->callTelegramApi("copyMessage", [
            "chat_id"      => $chatId,
            "from_chat_id" => $fromChatId,
            "message_id"   => $messageId,
        ]);
    }
}
