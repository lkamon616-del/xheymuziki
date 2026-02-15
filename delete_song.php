<?php
require 'connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$sessionEmail = $_SESSION['user'];
$sessionUsername = function_exists('get_current_username') ? get_current_username() : null;

// Support JSON input (fetch with application/json) as well as form-encoded
$raw = file_get_contents('php://input');
$json = json_decode($raw, true);

$action = $_GET['action'] ?? $_POST['action'] ?? ($json['action'] ?? null);
$songId = $_GET['song_id'] ?? $_POST['song_id'] ?? ($json['song_id'] ?? null);

if ($action !== 'delete' || !$songId) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$dbPath = __DIR__ . '/database.json';
$dbSongs = json_decode(@file_get_contents($dbPath), true) ?: [];

// Find song entry
$songIndex = null;
$song = null;
foreach ($dbSongs as $i => $s) {
    if (($s['id'] ?? null) === $songId) {
        $songIndex = $i;
        $song = $s;
        break;
    }
}

if ($songIndex === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Song not found']);
    exit;
}

// Determine ownership: allow if session email matches uploader_email OR
// if session username matches stored uploader (username)
$uploaderEmail = $song['uploader_email'] ?? null;
$uploaderStored = $song['uploader'] ?? null; // may be username or legacy email

$isOwner = false;
if ($uploaderEmail && $uploaderEmail === $sessionEmail) {
    $isOwner = true;
} elseif ($uploaderStored && $sessionUsername && $uploaderStored === $sessionUsername) {
    $isOwner = true;
} elseif ($uploaderStored && $uploaderStored === $sessionEmail) {
    // legacy case where uploader contains email
    $isOwner = true;
}

if (!$isOwner) {
    http_response_code(403);
    echo json_encode(['error' => 'You do not own this song']);
    exit;
}

// Delete the media file (if path provided)
$filePath = $song['src'] ?? null;
if ($filePath) {
    $abs = strpos($filePath, __DIR__) === 0 ? $filePath : __DIR__ . '/' . ltrim($filePath, '/\\');
    if (file_exists($abs)) {
        @unlink($abs);
    }
}

// Remove from database.json
array_splice($dbSongs, $songIndex, 1);
@file_put_contents($dbPath, json_encode($dbSongs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

// Also remove from the main songs file used by the app (e.g., data/songs.json)
// `connect.php` exposes $songs_file
global $songs_file;
if (!empty($songs_file) && file_exists($songs_file)) {
    $songsData = json_decode(@file_get_contents($songs_file), true);
    if (is_array($songsData)) {
        // data/songs.json uses src as the key in older format
        if (isset($song['src']) && isset($songsData[$song['src']])) {
            unset($songsData[$song['src']]);
            @file_put_contents($songs_file, json_encode($songsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            // If songs file stores an array, try to remove entries matching src
            $modified = false;
            if (array_values($songsData) === $songsData) {
                // sequential array
                foreach ($songsData as $k => $entry) {
                    if (is_array($entry) && isset($entry['src']) && $entry['src'] === ($song['src'] ?? null)) {
                        unset($songsData[$k]);
                        $modified = true;
                    }
                }
                if ($modified) {
                    $songsData = array_values($songsData);
                    @file_put_contents($songs_file, json_encode($songsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                }
            }
        }
    }
}

echo json_encode(['success' => true, 'message' => 'Song deleted successfully']);
exit;

// --- Additional cleanup: remove references from users' playlists and likes ---
// Remove from local users.json if present
$usersFile = $GLOBALS['USERS_FILE'] ?? (__DIR__ . '/users.json');
if (file_exists($usersFile)) {
    $usersRaw = @file_get_contents($usersFile);
    $usersData = json_decode($usersRaw, true);
    $usersModified = false;
    if (is_array($usersData)) {
        foreach ($usersData as $email => &$u) {
            // Playlist cleanup
            if (!empty($u['playlist']) && is_array($u['playlist'])) {
                $original = $u['playlist'];
                $u['playlist'] = array_values(array_filter($u['playlist'], function($item) use ($song) {
                    // item may be an array with 'src' or a string
                    if (is_array($item) && isset($item['src'])) {
                        return ($item['src'] ?? null) !== ($song['src'] ?? null);
                    }
                    if (is_string($item)) {
                        return $item !== ($song['src'] ?? null);
                    }
                    return true;
                }));
                if ($u['playlist'] !== $original) $usersModified = true;
            }

            // Likes cleanup
            if (!empty($u['likes']) && is_array($u['likes'])) {
                $originalLikes = $u['likes'];
                $altKey = trim(($song['title'] ?? '') . '|' . ($song['artist'] ?? ''));
                $u['likes'] = array_values(array_filter($u['likes'], function($like) use ($song, $altKey) {
                    if (is_string($like)) {
                        return $like !== ($song['src'] ?? null) && $like !== $altKey;
                    }
                    if (is_array($like) && isset($like['src'])) {
                        return ($like['src'] ?? null) !== ($song['src'] ?? null);
                    }
                    return true;
                }));
                if ($u['likes'] !== $originalLikes) $usersModified = true;
            }
        }
        unset($u);
        if ($usersModified) {
            @file_put_contents($usersFile, json_encode($usersData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }
}

// Also update DB users if available
$pdo = function_exists('pdo_connect') ? pdo_connect() : null;
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT email, playlist, likes FROM xheymusic_users");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $updateStmt = $pdo->prepare("UPDATE xheymusic_users SET playlist = ?, likes = ? WHERE email = ?");
        foreach ($rows as $r) {
            $pl = json_decode($r['playlist'] ?? '[]', true) ?: [];
            $lk = json_decode($r['likes'] ?? '[]', true) ?: [];
            $modified = false;

            $newPl = array_values(array_filter($pl, function($item) use ($song, &$modified) {
                if (is_array($item) && isset($item['src'])) {
                    if (($item['src'] ?? null) === ($song['src'] ?? null)) { $modified = true; return false; }
                    return true;
                }
                if (is_string($item)) {
                    if ($item === ($song['src'] ?? null)) { $modified = true; return false; }
                    return true;
                }
                return true;
            }));

            $altKey = trim(($song['title'] ?? '') . '|' . ($song['artist'] ?? ''));
            $newLk = array_values(array_filter($lk, function($item) use ($song, $altKey, &$modified) {
                if (is_string($item)) {
                    if ($item === ($song['src'] ?? null) || $item === $altKey) { $modified = true; return false; }
                    return true;
                }
                if (is_array($item) && isset($item['src'])) {
                    if (($item['src'] ?? null) === ($song['src'] ?? null)) { $modified = true; return false; }
                    return true;
                }
                return true;
            }));

            if ($modified) {
                $updateStmt->execute([json_encode($newPl), json_encode($newLk), $r['email']]);
            }
        }
    } catch (Exception $e) {
        // ignore DB cleanup errors
    }
}
