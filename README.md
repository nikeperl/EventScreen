# Telegram Bot Image Gallery (PHP Version)

This project consists of a Telegram bot that receives images from admin accounts and creates a website with an infinite scrolling gallery using the nanogallery2 JavaScript library with Mosaic-1 style. The gallery automatically updates in real-time when new images are uploaded via the Telegram bot.

## Features

- Telegram bot that accepts images from authorized admins
- Image storage and thumbnail generation
- Web gallery with Mosaic-1 style layout
- Infinite scrolling for seamless browsing
- Responsive design that works on all devices

## Setup

### Prerequisites

- PHP 7.2+ with GD library enabled
- Web hosting with PHP support
- Telegram Bot Token (from BotFather)
- Admin Telegram ID

### Installation

1. Upload all files to your web hosting
2. Configure your application by editing the `config.php` file with your Telegram bot token and admin IDs:

```php
$config = [
    // Telegram Bot Token
    'TELEGRAM_TOKEN' => 'your_telegram_bot_token',
    
    // Your Telegram User ID(s) (admins who can send images)
    // For multiple admins, use comma-separated list of IDs
    'ADMIN_IDS' => 'your_telegram_id,another_admin_id,third_admin_id',
    
    // Gallery configuration
    'IMAGE_DIR' => 'static/images',
    'THUMB_DIR' => 'static/thumbnails',
    'IMAGES_PER_PAGE' => 20
];
```

You can specify multiple admin IDs as a comma-separated list. All users with IDs in this list will be able to upload images to the gallery.

3. Set up the Telegram webhook by visiting:

```
https://your-domain.com/setup_webhook.php
```

This will configure your Telegram bot to send updates to your server.

### Directory Structure

The project will automatically create these directories if they don't exist:

- `static/images` - For storing original uploaded images
- `static/thumbnails` - For storing generated thumbnails
- `static/css` - For CSS files

## Usage

1. Start a chat with your bot on Telegram
2. Send images to the bot (only authorized admin accounts can do this)
3. The images will be automatically added to the gallery
4. View the gallery on the website with infinite scrolling

## Bot Commands

- `/start` - Start the bot
- `/help` - Show help information
- `/stats` - Show gallery statistics (number of images)

## Technologies

- PHP with GD library for image processing
- Telegram Bot API
- nanogallery2 JavaScript library
- HTML/CSS/JavaScript
- jQuery for AJAX requests

## Troubleshooting

- Make sure your web hosting supports PHP with GD library enabled
- Check that the `static/images` and `static/thumbnails` directories are writable by the web server
- If images aren't showing up, check your PHP error logs for any issues
