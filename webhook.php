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
