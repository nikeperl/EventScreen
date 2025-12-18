<?php
// Configuration file for DemoBoard application

// Telegram Bot Configuration
// Replace these values with your actual configuration

// Your Telegram Bot Token (get from BotFather)
$config = [
    // Telegram Bot Token
    'TELEGRAM_TOKEN' => '7925104332:AAExRGt3ALuLhII-2HW6aUJyn3Id9JP1pQA',
    
    // Your Telegram User ID(s) (admins who can send images)
    // For multiple admins, use comma-separated list of IDs
    'ADMIN_IDS' => '121481911',
    
    // Gallery configuration
    'IMAGE_DIR' => 'static/images',
    'THUMB_DIR' => 'static/thumbnails',
    'IMAGES_PER_PAGE' => 20,
    'DEBUG' => true
];

// Function to get configuration values
function getConfig($key, $default = null) {
    global $config;
    return isset($config[$key]) ? $config[$key] : $default;
}

// For backward compatibility with getenv() calls
function getConfigEnv($key, $default = null) {
    return getConfig($key, $default);
}