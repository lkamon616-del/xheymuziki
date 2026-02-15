<?php
/**
 * Stream.php - Audio streaming handler for XHEYmusic
 * Takes a song ID parameter and streams the corresponding MP3 file
 */

// Get song ID from URL
$songId = isset($_GET['id']) ? $_GET['id'] : null;

if (empty($songId)) {
    http_response_code(400);
    echo "Error: No song ID provided";
    exit;
}

// Load database.json to find the song
$dbPath = __DIR__ . '/database.json';
if (!file_exists($dbPath)) {
    http_response_code(500);
    echo "Error: Database not found";
    exit;
}

$songs = json_decode(file_get_contents($dbPath), true);
if (!is_array($songs)) {
    http_response_code(500);
    echo "Error: Invalid database";
    exit;
}

// Find the song by ID
$song = null;
foreach ($songs as $s) {
    if (isset($s['id']) && $s['id'] === $songId) {
        $song = $s;
        break;
    }
}

if (!$song) {
    http_response_code(404);
    echo "Error: Song not found";
    exit;
}

// Get the source file path
$src = isset($song['src']) ? $song['src'] : '';
if (empty($src)) {
    http_response_code(404);
    echo "Error: No source file specified";
    exit;
}

// Resolve the full file path
$filePath = __DIR__ . '/' . $src;

// Check if file exists
if (!file_exists($filePath)) {
    http_response_code(404);
    echo "Error: File not found: " . htmlspecialchars($src);
    exit;
}

// Get file info
$fileSize = filesize($filePath);
$fileName = basename($filePath);

// Set appropriate content type
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$contentType = 'audio/mpeg'; // Default for MP3

// Handle different audio formats
switch ($extension) {
    case 'mp3':
        $contentType = 'audio/mpeg';
        break;
    case 'wav':
        $contentType = 'audio/wav';
        break;
    case 'ogg':
        $contentType = 'audio/ogg';
        break;
    case 'm4a':
        $contentType = 'audio/mp4';
        break;
    case 'flac':
        $contentType = 'audio/flac';
        break;
    default:
        $contentType = 'application/octet-stream';
}

// Clear any previous output
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers for streaming
header('Content-Type: ' . $contentType);
header('Content-Length: ' . $fileSize);
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Accept-Ranges: bytes');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');

// Handle range requests for seeking
$range = isset($_SERVER['HTTP_RANGE']) ? $_SERVER['HTTP_RANGE'] : null;

if ($range) {
    // Parse the range header
    $range = str_replace('bytes=', '', $range);
    $parts = explode('-', $range);
    $start = isset($parts[0]) && $parts[0] !== '' ? intval($parts[0]) : 0;
    $end = isset($parts[1]) && $parts[1] !== '' ? intval($parts[1]) : $fileSize - 1;
    
    // Validate range
    if ($start >= $fileSize || $end >= $fileSize || $start > $end) {
        http_response_code(416);
        header('Content-Range: bytes */' . $fileSize);
        exit;
    }
    
    // Send partial content headers
    $length = $end - $start + 1;
    header('HTTP/1.1 206 Partial Content');
    header('Content-Length: ' . $length);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
    
    // Open file and seek to start position
    $fp = fopen($filePath, 'rb');
    fseek($fp, $start);
    
    // Stream the range
    $chunkSize = 8192;
    $bytesSent = 0;
    while (!feof($fp) && $bytesSent < $length) {
        $readSize = min($chunkSize, $length - $bytesSent);
        echo fread($fp, $readSize);
        $bytesSent += $readSize;
        flush();
    }
    fclose($fp);
} else {
    // Stream the entire file
    // Read file and output (for smaller files)
    readfile($filePath);
}

exit;
