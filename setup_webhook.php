<?php
// Webhook Setup Script

// Load configuration
require_once 'config.php';

// Get bot token
$token = getConfig('TELEGRAM_TOKEN');
if (empty($token)) {
    die("Error: TELEGRAM_TOKEN not found in configuration\n");
}

// Get server URL from user input or from server variables
$serverUrl = '';
if (isset($argv[1])) {
    // Command line mode
    $serverUrl = $argv[1];
} elseif (isset($_GET['url'])) {
    // Web mode
    $serverUrl = $_GET['url'];
} else {
    // Try to guess from server variables
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $serverUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
}

// Ensure URL ends with a slash
if (substr($serverUrl, -1) !== '/') {
    $serverUrl .= '/';
}

// Set webhook URL
$webhookUrl = $serverUrl . 'bot.php';
$apiUrl = "https://api.telegram.org/bot$token/setWebhook?url=$webhookUrl";

// Make the request
$response = file_get_contents($apiUrl);
$result = json_decode($response, true);

// Output result
if (php_sapi_name() === 'cli') {
    // Command line output
    if ($result && $result['ok']) {
        echo "Webhook set successfully to: $webhookUrl\n";
    } else {
        echo "Failed to set webhook. Response: " . $response . "\n";
    }
} else {
    // Web output
    header('Content-Type: text/html');
    echo "<!DOCTYPE html>\n<html>\n<head>\n<title>Webhook Setup</title>\n";
    echo "<style>body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }\n";
    echo "h1 { color: #2c3e50; }\n";
    echo ".success { color: green; }\n";
    echo ".error { color: red; }\n";
    echo "</style>\n</head>\n<body>\n";
    echo "<h1>Telegram Bot Webhook Setup: $apiUrl</h1>\n";
    
    if ($result && $result['ok']) {
        echo "<p class='success'>Webhook set successfully!</p>\n";
        echo "<p>Webhook URL: <code>$webhookUrl</code></p>\n";
    } else {
        echo "<p class='error'>Failed to set webhook.</p>\n";
        echo "<p>Response: <pre>" . htmlspecialchars($response) . "</pre></p>\n";
    }
    
    echo "<p><a href='index.php'>Go to Gallery</a></p>\n";
    echo "</body>\n</html>";
}
?>