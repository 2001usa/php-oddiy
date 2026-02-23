# Telegram Delivery Bot Setup Guide

This guide provides instructions to set up and deploy the stateless PHP Telegram delivery bot.

## 1. Project Structure

The project follows a clean, modular structure:

```
telegram-bot/
├── config/
│   └── config.php
├── controllers/
│   └── WebhookController.php
├── services/
│   ├── ApiClient.php
│   ├── Logger.php
│   └── TelegramService.php
├── vendor/ # Composer dependencies
├── .env.example
├── composer.json
├── composer.lock
├── nginx_config.conf
└── webhook.php
```

## 2. Installation

1.  **Clone the repository or create the files manually:**

    ```bash
    mkdir telegram-bot
    cd telegram-bot
    mkdir -p config controllers services logs
    # Copy the provided files into their respective directories
    ```

2.  **Install Composer dependencies:**

    ```bash
    cd telegram-bot
    composer install
    ```

3.  **Configure Environment Variables:**

    Create a `.env` file in the `telegram-bot/` directory based on `.env.example`:

    ```bash
    cp .env.example .env
    ```

    Edit the `.env` file and replace the placeholder values:

    ```ini
    BOT_TOKEN="YOUR_TELEGRAM_BOT_TOKEN"
    API_URL="YOUR_CORE_API_URL"
    ```

    *   `YOUR_TELEGRAM_BOT_TOKEN`: Obtain this from BotFather on Telegram.
    *   `YOUR_CORE_API_URL`: The base URL of your Core API service (e.g., `https://api.example.com`).

## 3. Nginx Configuration

This bot is designed to work with Nginx and PHP-FPM. Below is an example Nginx server block configuration (`nginx_config.conf` provided in the project root) that you can adapt for your server.

1.  **Copy the Nginx configuration:**

    Copy the `nginx_config.conf` file to your Nginx sites-available directory (e.g., `/etc/nginx/sites-available/telegram-bot.conf`):

    ```bash
    sudo cp /path/to/telegram-bot/nginx_config.conf /etc/nginx/sites-available/telegram-bot.conf
    ```

2.  **Edit the Nginx configuration:**

    Open the copied file and make the following adjustments:

    *   `server_name`: Replace `your_bot_domain.com` with your actual domain or IP address.
    *   `root`: Ensure this points to the `telegram-bot/` directory (e.g., `/var/www/telegram-bot`).
    *   `fastcgi_pass`: Adjust the PHP-FPM socket path if your PHP version is different (e.g., `php7.4-fpm.sock`, `php8.2-fpm.sock`). You can usually find this in `/var/run/php/`.

3.  **Create a symbolic link to enable the site:**

    ```bash
    sudo ln -s /etc/nginx/sites-available/telegram-bot.conf /etc/nginx/sites-enabled/
    ```

4.  **Test Nginx configuration and reload:**

    ```bash
    sudo nginx -t
    sudo systemctl reload nginx
    ```

## 4. Set up Telegram Webhook

After deploying your bot and configuring Nginx, you need to tell Telegram where to send updates. Replace `YOUR_TELEGRAM_BOT_TOKEN` and `YOUR_WEBHOOK_URL` with your actual values.

```bash
https://api.telegram.org/botYOUR_TELEGRAM_BOT_TOKEN/setWebhook?url=YOUR_WEBHOOK_URL
```

Example:

```
https://api.telegram.org/bot123456:ABC-DEF1234ghIJKlmnoPQRSTuVwxyZ/setWebhook?url=https://your_bot_domain.com/webhook.php
```

You should receive a response similar to `{"ok":true,"result":true,"description":"Webhook was set"}`.

## 5. Running Multiple Bots

To run multiple bot instances on the same server, you can:

*   **Use different subdomains or paths:** Each bot instance can have its own Nginx server block configured to listen on a unique `server_name` (e.g., `bot1.your_domain.com`, `bot2.your_domain.com`) or a unique path (e.g., `your_domain.com/bot1/webhook.php`, `your_domain.com/bot2/webhook.php`).
*   **Separate directories and `.env` files:** Each bot instance should reside in its own directory with its own `.env` file containing its specific `BOT_TOKEN` and `API_URL`.

## 6. Logging

Logs are written to `telegram-bot/logs/bot.log`. Ensure the `logs` directory has appropriate write permissions for the web server user (e.g., `www-data`).

```bash
sudo chown -R www-data:www-data /path/to/telegram-bot/logs
```

## 7. Security Considerations

*   **Environment Variables:** Never hardcode sensitive information like `BOT_TOKEN` or `API_URL` directly in your code. Use `.env` files and ensure they are not publicly accessible (Nginx configuration includes rules to deny access to `.env` files).
*   **Permissions:** Restrict file and directory permissions to the minimum necessary.
*   **HTTPS:** Always use HTTPS for your webhook URL to secure communication between Telegram and your bot.
*   **API Key Protection:** Ensure your Core API is secured and only accessible by authorized services. Consider IP whitelisting or API keys for your Core API.

## 8. Code Examples

### `config/config.php`
```php
<?php

// Load environment variables from .env file
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Telegram Bot API Token
define('BOT_TOKEN', getenv('BOT_TOKEN'));

// Core API Service URL
define('API_URL', getenv('API_URL'));

// Log file path
define('LOG_FILE', __DIR__ . '/../logs/bot.log');

// Ensure logs directory exists
if (!is_dir(dirname(LOG_FILE))) {
    mkdir(dirname(LOG_FILE), 0777, true);
}

// Set error reporting for development/debugging
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

```

### `webhook.php`
```php
<?php

require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/config/config.php";
require_once __DIR__ . "/services/Logger.php";
require_once __DIR__ . "/controllers/WebhookController.php";

// Set up error handling
set_exception_handler(function ($exception) {
    Logger::error("Uncaught exception: " . $exception->getMessage() . " on line " . $exception->getLine() . " in " . $exception->getFile());
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Internal Server Error"]);
    exit();
});

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    Logger::error("PHP Error: [{$errno}] {$errstr} on line {$errline} in {$errfile}");
    // Do not die, allow custom error handler to continue
    return true;
});

Logger::info("Webhook received request.");

// Read the incoming Telegram update
$update = json_decode(file_get_contents("php://input"), true);

if (json_last_error() !== JSON_ERROR_NONE) {
    Logger::error("Invalid JSON payload received: " . json_last_error_msg());
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON payload"]);
    exit();
}

if (empty($update)) {
    Logger::info("Empty update received, likely a health check.");
    http_response_code(200);
    echo json_encode(["status" => "ok", "message" => "Empty update received, likely a health check."]);
    exit();
}

try {
    $controller = new WebhookController();
    $controller->handleUpdate($update);
    http_response_code(200);
    echo json_encode(["status" => "ok"]);
} catch (Exception $e) {
    Logger::error("Error handling update: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error processing update"]);
}

Logger::info("Webhook finished processing request.");

```

### `nginx_config.conf`
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your_bot_domain.com;
    root /var/www/telegram-bot;

    index webhook.php;

    location / {
        try_files $uri $uri/ /webhook.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock; # Adjust PHP version if needed
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Deny access to .env files
    location ~ /\.env {
        deny all;
    }

    # Deny access to composer files
    location ~ /(composer\.json|composer\.lock|vendor)/ {
        deny all;
    }

    error_log /var/log/nginx/telegram-bot_error.log;
    access_log /var/log/nginx/telegram-bot_access.log;
}
```
