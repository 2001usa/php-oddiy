<?php

// Load environment variables from .env file
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Telegram Bot API Token
define('BOT_TOKEN', $_ENV['BOT_TOKEN'] ?? '');

// Supabase credentials
define('SUPABASE_URL', $_ENV['SUPABASE_URL'] ?? '');
define('SUPABASE_KEY', $_ENV['SUPABASE_KEY'] ?? '');

// Default Telegram Channel ID where movies are stored
define('CHANNEL_ID', (int)($_ENV['CHANNEL_ID'] ?? 0));

// Log file path
define('LOG_FILE', __DIR__ . '/../logs/bot.log');

// Ensure logs directory exists
if (!is_dir(dirname(LOG_FILE))) {
    mkdir(dirname(LOG_FILE), 0777, true);
}

// Set error reporting for development/debugging
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
