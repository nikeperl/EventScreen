<?php
// Telegram Bot PHP Implementation

// Load configuration
require_once 'config.php';

// Configuration
$token = getConfig('TELEGRAM_TOKEN');

// Get admin IDs from configuration (comma-separated list)
$adminIdsStr = getConfig('ADMIN_IDS');
$adminIds = [];
if (!empty($adminIdsStr)) {
    $adminIds = array_map('intval', array_map('trim', explode(',', $adminIdsStr)));
}

// For backward compatibility
$legacyAdminId = getConfig('ADMIN_ID');
if (!empty($legacyAdminId) && is_numeric(trim($legacyAdminId))) {
    $adminIds[] = intval(trim($legacyAdminId));
}

// Image directories
$imageDir = getConfig('IMAGE_DIR', 'static/images');
$thumbDir = getConfig('THUMB_DIR', 'static/thumbnails');

// Ensure directories exist
if (!is_dir($imageDir)) mkdir($imageDir, 0755, true);
if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);

// Set up logging
function logMessage($message) {
    error_log(date('[Y-m-d H:i:s]') . ' ' . $message);
}

// Create thumbnail function
function createThumbnail($imagePath, $thumbPath, $width = 500, $height = 500) {
    try {
        list($origWidth, $origHeight) = getimagesize($imagePath);
        
        // Calculate new dimensions while maintaining aspect ratio
        $ratio = min($width / $origWidth, $height / $origHeight);
        $newWidth = $origWidth * $ratio;
        $newHeight = $origHeight * $ratio;
        
        // Create new image
        $sourceImage = imagecreatefromjpeg($imagePath);
        $thumbImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Resize
        imagecopyresampled($thumbImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
        
        // Save thumbnail
        imagejpeg($thumbImage, $thumbPath, 100);
        
        // Free memory
        imagedestroy($sourceImage);
        imagedestroy($thumbImage);
        
        return true;
    } catch (Exception $e) {
        logMessage("Error creating thumbnail: " . $e->getMessage());
        return false;
    }
}

// Function to handle incoming messages
function processMessage($update) {
    global $token, $adminIds, $imageDir, $thumbDir;
    
    // Handle callback queries (for approval buttons)
    if (isset($update['callback_query'])) {
        handleCallbackQuery($update['callback_query']);
        return;
    }
    
    // Check if this is a message with photo
    if (isset($update['message']) && isset($update['message']['photo'])) {
        $chatId = $update['message']['chat']['id'];
        $userId = $update['message']['from']['id'];
        $userName = isset($update['message']['from']['username']) ? '@' . $update['message']['from']['username'] : 
                   (isset($update['message']['from']['first_name']) ? $update['message']['from']['first_name'] : 'User');
        
        // Get the largest photo (last in array)
        $photos = $update['message']['photo'];
        $photo = end($photos);
        $fileId = $photo['file_id'];
        
        // Get file path from Telegram
        $fileInfo = getFile($token, $fileId);
        if (!$fileInfo) {
            sendMessage($chatId, 'Failed to get file information. Please try again.');
            return;
        }
        
        // Generate unique filename
        $fileUuid = uniqid();
        $fileExtension = '.jpg';
        $filename = $fileUuid . $fileExtension;
        
        // Check if user is admin - direct upload
        if (in_array($userId, $adminIds)) {
            // Save paths
            $imagePath = $imageDir . '/' . $filename;
            $thumbPath = $thumbDir . '/' . $filename;
            
            // Download the file
            $fileUrl = "https://api.telegram.org/file/bot$token/" . $fileInfo['file_path'];
            if (!file_put_contents($imagePath, file_get_contents($fileUrl))) {
                sendMessage($chatId, 'Failed to download image. Please try again.');
                return;
            }
            
            // Create thumbnail
            if (createThumbnail($imagePath, $thumbPath)) {
                sendMessage($chatId, "Image added to gallery with ID: $fileUuid");
            } else {
                sendMessage($chatId, 'Failed to process image. Please try again.');
                // Clean up if thumbnail creation failed
                if (file_exists($imagePath)) unlink($imagePath);
            }
        } else {
            // Regular user - submission for approval
            // Create temporary directory for pending photos if it doesn't exist
            $pendingDir = 'pending';
            if (!is_dir($pendingDir)) mkdir($pendingDir, 0755, true);
            
            // Save paths for pending photo
            $pendingPath = $pendingDir . '/' . $filename;
            
            // Download the file to pending directory
            $fileUrl = "https://api.telegram.org/file/bot$token/" . $fileInfo['file_path'];
            if (!file_put_contents($pendingPath, file_get_contents($fileUrl))) {
                sendMessage($chatId, 'Не смогли загрузить фотографию. Пожалуйста, попробуйте еще раз.');
                return;
            }
            
            // Thank the user for submission
            sendMessage($chatId, "Спасибо за фотографию, она будет добавлена после модерации. Пока вы можете посмотреть работы других пользователей по ссылке: https://rapidai.ru/demoboard/");
            
            // Send approval request to all admins
            foreach ($adminIds as $adminId) {
                // Send photo with approval buttons
                sendPhotoWithApprovalButtons($adminId, $pendingPath, $fileUuid, $userId, $userName);
            }
        }
    }
    // Handle commands
    elseif (isset($update['message']) && isset($update['message']['text'])) {
        $chatId = $update['message']['chat']['id'];
        $userId = $update['message']['from']['id'];
        $text = $update['message']['text'];
        
        // Check if user is admin for all commands
        $isAdmin = in_array($userId, $adminIds);
        
        if ($text === '/start') {
            if ($isAdmin) {
                sendMessage($chatId, 'Привет администратор! Вы можете отправить фотографии, которые будут добавлены в галерею, или использовать /stats для просмотра статистики галереи.');
            } else {
                sendMessage($chatId, "Добро пожаловать! Вы можете отправить фотографии, которые будут добавлены в галерею, или получить свой ID для использования в .env файле.");
            }
        }
        elseif ($text === '/help') {
            if ($isAdmin) {
                sendMessage($chatId, 'As an admin, you can:\n- Send images to add them directly to the gallery\n- Approve or decline photos submitted by users\n- Use /stats to see gallery statistics');
            } else {
                sendMessage($chatId, "Вы можете:\n- Отправить фотографии, которые будут добавлены в галерею\n- Получить свой ID для использования в.env файле\n- Используйте /getid, чтобы получить свой ID для использования администратором\n- Используйте /stats, чтобы увидеть статистику галереи");
            }
        }
        elseif ($text === '/stats') {
            if ($isAdmin) {
                $imageCount = count(array_filter(scandir($imageDir), function($item) use ($imageDir) {
                    return !is_dir($imageDir . '/' . $item);
                })) - 2; // Subtract . and ..
                sendMessage($chatId, "Статистика галереи:\n- Всего фотографий: $imageCount");
            } else {
                $imageCount = count(array_filter(scandir($imageDir), function($item) use ($imageDir) {
                    return !is_dir($imageDir . '/' . $item);
                })) - 2; // Subtract . and ..
                sendMessage($chatId, "Статистика галереи:\n- Всего фотографий: $imageCount");
            }
        }
        elseif ($text === '/getid') {
            // This command is available to everyone
            sendMessage($chatId, "Ваш ID: $userId");
        }
    } // End of processMessage function
}
// Function to send message to Telegram
function sendMessage($chatId, $text) {
    global $token;
    $url = "https://api.telegram.org/bot$token/sendMessage";
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    return $result;
}

// Function to get file information from Telegram
function getFile($token, $fileId) {
    $url = "https://api.telegram.org/bot$token/getFile";
    $data = ['file_id' => $fileId];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === false) return false;
    
    $response = json_decode($result, true);
    if ($response && $response['ok'] && isset($response['result'])) {
        return $response['result'];
    }
    
    return false;
}

// Function to send photo with approval buttons
function sendPhotoWithApprovalButtons($chatId, $photoPath, $fileUuid, $userId, $userName) {
    global $token;
    
    // Create inline keyboard with approve/decline buttons
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => '✅ Approve', 'callback_data' => "approve:$fileUuid"],
                ['text' => '❌ Decline', 'callback_data' => "decline:$fileUuid"]
            ]
        ]
    ];
    
    // Prepare the request
    $url = "https://api.telegram.org/bot$token/sendPhoto";
    
    // Create multipart form data
    $boundary = uniqid();
    $delimiter = '--' . $boundary;
    $eol = "\r\n";
    
    $data = '';
    
    // Add chat_id
    $data .= $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="chat_id"' . $eol . $eol;
    $data .= $chatId . $eol;
    
    // Add caption
    $data .= $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="caption"' . $eol . $eol;
    $data .= "Photo submission from $userName (ID: $userId)\nPhoto ID: $fileUuid" . $eol;
    
    // Add reply_markup (inline keyboard)
    $data .= $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="reply_markup"' . $eol . $eol;
    $data .= json_encode($keyboard) . $eol;
    
    // Add photo file
    $data .= $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="photo"; filename="' . basename($photoPath) . '"' . $eol;
    $data .= 'Content-Type: image/jpeg' . $eol . $eol;
    $data .= file_get_contents($photoPath) . $eol;
    
    // Close multipart form data
    $data .= $delimiter . '--' . $eol;
    
    // Set up the request
    $options = [
        'http' => [
            'header' => "Content-Type: multipart/form-data; boundary=$boundary\r\n",
            'method' => 'POST',
            'content' => $data
        ]
    ];
    
    // Send the request
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    return $result;
}

// Function to handle callback queries (approve/decline buttons)
function handleCallbackQuery($callbackQuery) {
    global $token, $imageDir, $thumbDir;
    
    $callbackId = $callbackQuery['id'];
    $callbackData = $callbackQuery['data'];
    $chatId = $callbackQuery['message']['chat']['id'];
    $messageId = $callbackQuery['message']['message_id'];
    
    // Parse callback data
    list($action, $fileUuid) = explode(':', $callbackData);
    
    // File paths
    $pendingDir = 'pending';
    $pendingPath = $pendingDir . '/' . $fileUuid . '.jpg';
    $imagePath = $imageDir . '/' . $fileUuid . '.jpg';
    $thumbPath = $thumbDir . '/' . $fileUuid . '.jpg';
    
    // Process based on action
    if ($action === 'approve') {
        // Check if the pending file exists
        if (!file_exists($pendingPath)) {
            answerCallbackQuery($callbackId, "Error: File not found or already processed.");
            editMessageText($chatId, $messageId, "This photo has already been processed.");
            return;
        }
        
        // Move file from pending to images directory
        if (!copy($pendingPath, $imagePath)) {
            answerCallbackQuery($callbackId, "Error: Failed to approve photo.");
            return;
        }
        
        // Create thumbnail
        if (!createThumbnail($imagePath, $thumbPath)) {
            // If thumbnail creation fails, remove the copied image
            if (file_exists($imagePath)) unlink($imagePath);
            answerCallbackQuery($callbackId, "Error: Failed to create thumbnail.");
            return;
        }
        
        // Delete the pending file
        unlink($pendingPath);
        
        // Update the message to show it was approved
        editMessageText($chatId, $messageId, "✅ Photo approved and added to gallery (ID: $fileUuid)");
        answerCallbackQuery($callbackId, "Photo approved successfully!");
    } 
    elseif ($action === 'decline') {
        // Check if the pending file exists
        if (!file_exists($pendingPath)) {
            answerCallbackQuery($callbackId, "Error: File not found or already processed.");
            editMessageText($chatId, $messageId, "This photo has already been processed.");
            return;
        }
        
        // Delete the pending file
        unlink($pendingPath);
        
        // Update the message to show it was declined
        editMessageText($chatId, $messageId, "❌ Photo declined (ID: $fileUuid)");
        answerCallbackQuery($callbackId, "Photo declined.");
    }
}

// Function to answer callback query
function answerCallbackQuery($callbackQueryId, $text = null) {
    global $token;
    
    $url = "https://api.telegram.org/bot$token/answerCallbackQuery";
    $data = ['callback_query_id' => $callbackQueryId];
    
    if ($text !== null) {
        $data['text'] = $text;
    }
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    return file_get_contents($url, false, $context);
}

// Function to edit message text
function editMessageText($chatId, $messageId, $text) {
    global $token;
    
    $url = "https://api.telegram.org/bot$token/editMessageText";
    $data = [
        'chat_id' => $chatId,
        'message_id' => $messageId,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    return file_get_contents($url, false, $context);
}

// Main execution
$update = json_decode(file_get_contents('php://input'), true);

// Process the update
if ($update) {
    processMessage($update);
}

// For webhook setup (run this script once with the setup parameter)
if (isset($_GET['setup'])) {
    $webhookUrl = 'https://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/' . basename(__FILE__);
    $url = "https://api.telegram.org/bot$token/setWebhook?url=$webhookUrl";
    echo file_get_contents($url);
}
?>