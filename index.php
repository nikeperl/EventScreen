<?php
// Simple Gallery Implementation

// Load configuration
require_once 'config.php';

// Configuration
$imageDir = getConfig('IMAGE_DIR', 'static/images');
$thumbDir = getConfig('THUMB_DIR', 'static/thumbnails');

// Ensure directories exist
if (!is_dir($imageDir)) mkdir($imageDir, 0755, true);
if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);

// Get all image files
$imageFiles = [];
foreach (scandir($imageDir) as $file) {
    if (!is_dir($imageDir . '/' . $file) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file)) {
        $imageUrl = "/demoboard/static/images/$file";
        $thumbUrl = "/demoboard/static/thumbnails/$file";
        $imageFiles[] = [
            'src' => $imageUrl,
            'srct' => $thumbUrl,
            'title' => pathinfo($file, PATHINFO_FILENAME)
        ];
    }
}

// Sort by creation time (newest first)
usort($imageFiles, function($a, $b) use ($imageDir) {
    return filemtime($imageDir . '/' . basename($b['src'])) - filemtime($imageDir . '/' . basename($a['src']));
});

// Serve static files
if (preg_match('/^\/static\/(.+)$/', $_SERVER['REQUEST_URI'], $matches)) {
    $filePath = $matches[1];
    $fullPath = __DIR__ . '/' . $filePath;
    
    if (file_exists($fullPath) && !is_dir($fullPath)) {
        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        
        switch ($ext) {
            case 'css':
                header('Content-Type: text/css');
                break;
            case 'js':
                header('Content-Type: application/javascript');
                break;
            case 'jpg':
            case 'jpeg':
                header('Content-Type: image/jpeg');
                break;
            case 'png':
                header('Content-Type: image/png');
                break;
            case 'gif':
                header('Content-Type: image/gif');
                break;
        }
        
        readfile($fullPath);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аллея Дружбы Интеллектов. Смарт Пикник 2025</title>
    
    <!-- jQuery -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    
    <!-- nanogallery2 -->
    <link href="https://cdn.jsdelivr.net/npm/nanogallery2@3/dist/css/nanogallery2.min.css" rel="stylesheet" type="text/css">
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/nanogallery2@3/dist/jquery.nanogallery2.min.js"></script>
    
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            background: #f0f0f0;
        }
        
        #nanogallery2 {
            padding: 0px;
        }
    </style>
</head>
<body>
    <div id="nanogallery2"></div>
    
    <script>
        // Auto refresh variables
        let autoRefreshInterval;
        const REFRESH_INTERVAL = 3 * 60 * 1000; // 3 minutes in milliseconds

        // Auto scroll variables
        let autoScrollInterval;
        let scrollingDown = true;
        let isUserScrolling = false;
        let lastScrollTime = Date.now();

        function autoScroll() {
            if (isUserScrolling) return;
            
            const scrollHeight = document.documentElement.scrollHeight;
            const clientHeight = document.documentElement.clientHeight;
            const currentScroll = window.scrollY;
            
            if (scrollingDown) {
                if (currentScroll >= scrollHeight - clientHeight) {
                    scrollingDown = false;
                } else {
                    window.scrollTo({
                        top: currentScroll + 1,
                        behavior: 'auto'
                    });
                }
            } else {
                if (currentScroll <= 0) {
                    scrollingDown = true;
                } else {
                    window.scrollTo({
                        top: currentScroll - 1,
                        behavior: 'auto'
                    });
                }
            }
            requestAnimationFrame(autoScroll);
        }

        // Start auto-scrolling and auto-refresh
        window.addEventListener('load', () => {
            requestAnimationFrame(autoScroll);
            
            // Set up auto-refresh
            autoRefreshInterval = setInterval(() => {
                location.reload();
            }, REFRESH_INTERVAL);
        });

        // Pause on user interaction
        window.addEventListener('wheel', () => {
            isUserScrolling = true;
            lastScrollTime = Date.now();
            setTimeout(() => {
                if (Date.now() - lastScrollTime >= 2000) {
                    isUserScrolling = false;
                }
            }, 2000);
        }, { passive: true });

        window.addEventListener('touchstart', () => {
            isUserScrolling = true;
        });

        window.addEventListener('touchend', () => {
            lastScrollTime = Date.now();
            setTimeout(() => {
                if (Date.now() - lastScrollTime >= 2000) {
                    isUserScrolling = false;
                }
            }, 2000);
        });

        $(document).ready(function() {
            $('#nanogallery2').nanogallery2({
                items: <?php echo json_encode($imageFiles); ?>,
                thumbnailHeight: 300,
                thumbnailWidth: 'auto',
                thumbnailAlignment: 'center',
                thumbnailGutterWidth: 0,
                thumbnailGutterHeight: 0,
                thumbnailBorderHorizontal: 0,
                thumbnailBorderVertical: 0,
                thumbnailLabel: {
                    display: false,
                    position: 'overImageOnBottom'
                },
                thumbnailHoverEffect2: 'imageScale150',
                galleryDisplayMode: 'fullContent',
                galleryMosaic: [
                    { w: 2, h: 2, c: 1, r: 1 },
                    { w: 1, h: 1, c: 3, r: 1 },
                    { w: 1, h: 1, c: 3, r: 2 },
                    { w: 1, h: 2, c: 4, r: 1 },
                    { w: 2, h: 1, c: 5, r: 1 },
                    { w: 2, h: 2, c: 5, r: 2 },
                    { w: 1, h: 1, c: 4, r: 3 },
                    { w: 2, h: 1, c: 2, r: 3 },
                    { w: 1, h: 2, c: 1, r: 3 }
                ],
                galleryTheme: {
                    thumbnail: {
                        background: '#fff',
                        borderRadius: '0px'
                    }
                },
                viewerToolbar: {
                    display: true,
                    standard: 'minimizeButton, shareButton, fullscreenButton'
                },
                viewerTools: {
                    topLeft: 'pageCounter',
                    topRight: 'closeButton'
                }
            });
        });
    </script>
</body>
</html>