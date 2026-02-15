<?php
require 'connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['song_file'])) {
    $target_dir = "uploads/";
    $file_name = time() . "_" . basename($_FILES["song_file"]["name"]);
    $target_file = $target_dir . $file_name;

    // Handle cover art upload
    $cover_art = null;
    if (isset($_FILES['cover_art']) && $_FILES['cover_art']['error'] === UPLOAD_ERR_OK) {
        $cover_ext = pathinfo($_FILES["cover_art"]["name"], PATHINFO_EXTENSION);
        $cover_name = time() . "_cover." . $cover_ext;
        $cover_file = $target_dir . $cover_name;
        
        // Allowed image extensions
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array(strtolower($cover_ext), $allowed_exts)) {
            if (move_uploaded_file($_FILES["cover_art"]["tmp_name"], $cover_file)) {
                $cover_art = $cover_file;
            }
        }
    }

    if (move_uploaded_file($_FILES["song_file"]["tmp_name"], $target_file)) {
        $uploader_email = isset($_SESSION['user']) ? $_SESSION['user'] : null;
        $uploader_name = null;
        if ($uploader_email) {
          $uploader_name = function_exists('get_username_by_email') ? get_username_by_email($uploader_email) : $uploader_email;
        }

        $new_song = [
          "id" => uniqid(),
          "title" => $_POST['title'],
          "artist" => $_POST['artist'],
          "genre" => $_POST['genre'],
          "src" => $target_file,
          "cover_art" => $cover_art,
          // store both username and email for robust ownership checks
          "uploader" => $uploader_name,
          "uploader_email" => $uploader_email,
          "created_at" => date('Y-m-d H:i:s')
        ];

        $songs = json_decode(file_get_contents('database.json'), true) ?: [];
        $songs[] = $new_song;
        file_put_contents('database.json', json_encode($songs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        echo "Song uploaded successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="style.css">
    <title>Upload Song - XHEYmusic</title>
    <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
</head>
<style>
    .btn.primary{
        align-self: flex-start;
        padding: 10px 18px;
        border-radius: 999px;
        border: none;
        background: linear-gradient(90deg, #e91dc7, #12cbeb);
        color: white;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 12px 30px rgba(37, 117, 252, 0.12);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    body{
        background-color: #121212;
        align-items: center;
    }
</style>
<body>
 <header class="site-header">
    <div class="container header-inner">
      <div class="brand">
        <span class="logo"><b>XHEY</b><span class="accent">music</span></span>
      </div>
      <button class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">☰</button>
      <nav id="main-nav" class="main-nav" aria-label="Main navigation">
  <ul>
    <li><a href="home.php">Home</a></li>
    <li><a href="songs.php">Songs</a></li>
    <li><a href="playlists.php">Playlists</a></li>
    <li><a href="upload.php">Upload</a></li>

    <?php if(isset($_SESSION['user'])): ?>
        <li><a href="user_account.php" style="background-color: #4a5f63;" class="btn small outline">Account</a></li>
        <li><a href="logout.php" class="btn small">Log Out (<?= htmlspecialchars(get_current_username() ?? $_SESSION['user'], ENT_QUOTES) ?>)</a></li>
    <?php else: ?>
        <li><a href="sign in.php" style="background-color: #e91dc7;"> Sign In </a></li>
    <?php endif; ?>
  <ul>
    </header> <br><br>
    
    <!-- Live Performances link removed -->
    <script>
      // Redirect to live app if user tries to access any live-related feature from this page
      function redirectIfLiveFeature() {
        const url = window.location.href;
        if (url.includes('action=live') || url.includes('live.php')) {
          window.location.href = 'live/index.html';
        }
      }
      redirectIfLiveFeature();
    </script>
        <h2>Upload a New Track</h2>
        <form action="upload.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; max-width: 400px; justify-content:center;">
            <input type="text" name="title" placeholder="Song Title" required>
            <input type="text" name="artist" placeholder="Artist Name" required>
            <select name="genre" style="background: var(--panel); color: white; padding: 10px; border-radius: 8px; margin-bottom: 10px;">
                <option>Pop</option>
                <option>Rock</option>
                <option>Afro music</option>
                <option>Hip-Hop</option>
                 <option>Electronic</option>
                 <option>Other</option>
          <option>Jazz</option>
          <option>Classical</option>
          <option>Country</option>
          <option>R&B</option>
          <option>Metal</option>
          <option>Folk</option>
          <option>Reggae</option>
          <option>Blues</option>
          <option>Latin</option>
          <option>Indian</option>
          <option>EDM</option>
          <option>Soul</option>
            </select>
            <input type="file" name="song_file" accept="audio/*" required>
            <label for="cover_art" style="color: var(--text-muted); font-size: 0.9rem; margin-top: 10px;">Album/Cover Art (optional):</label>
            <input type="file" name="cover_art" accept="image/*" id="cover_art" style="margin-bottom: 10px;">
            <button type="submit" class="btn primary">Upload Song</button>
        </form>
    </div>
    <script>
          // Mobile nav toggle (small, accessible)
    (function(){
      const btn = document.querySelector('.nav-toggle');
      const nav = document.getElementById('main-nav');
      btn.addEventListener('click', () => {
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', String(!expanded));
        nav.classList.toggle('open');
        btn.textContent = expanded ? '☰' : '✕';
      });
    })();
    </script>
</body>
</html>