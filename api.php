<?php
/**
 * Music upload & metadata API (ffprobe + ffmpeg only, no getID3)
 * Actions: upload, get_metadata, save_metadata
 * Requires: ffmpeg (includes ffprobe) in system PATH
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

function sendJson($data) {
    echo json_encode($data);
}

// Config is optional: copy config.php.example to config.php and set FFPROBE_PATH / FFMPEG_PATH
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$ffprobeExe = defined('FFPROBE_PATH') ? FFPROBE_PATH : 'ffprobe';
$ffmpegExe  = defined('FFMPEG_PATH')  ? FFMPEG_PATH  : 'ffmpeg';
// When config is missing, check common paths and project ffmpeg_build (setup-ffmpeg.php install location)
if (!defined('FFPROBE_PATH')) {
    $buildDir = __DIR__ . DIRECTORY_SEPARATOR . 'ffmpeg_build';
    $isWin = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    $common = $isWin
        ? ['C:\\ffmpeg\\bin\\ffprobe.exe', 'C:\\Program Files\\ffmpeg\\bin\\ffprobe.exe', __DIR__ . '\\ffmpeg\\bin\\ffprobe.exe']
        : ['/usr/bin/ffprobe', '/usr/local/bin/ffprobe'];
    foreach ($common as $p) {
        if (!file_exists($p)) continue;
        $fm = str_replace('ffprobe', 'ffmpeg', $p);
        if (file_exists($fm)) {
            $ffprobeExe = $p;
            $ffmpegExe = $fm;
            break;
        }
    }
    // If still default, look in project ffmpeg_build (auto-install folder)
    if (($ffprobeExe === 'ffprobe' || !file_exists($ffprobeExe)) && is_dir($buildDir)) {
        $probeName = $isWin ? 'ffprobe.exe' : 'ffprobe';
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($buildDir, RecursiveDirectoryIterator::SKIP_DOTS | RecursiveDirectoryIterator::FOLLOW_SYMLINKS));
        foreach ($it as $fi) {
            if (!$fi->isFile() || $fi->getFilename() !== $probeName) continue;
            $binDir = $fi->getPath();
            $ffprobeExe = $binDir . DIRECTORY_SEPARATOR . $probeName;
            $ffmpegExe = $binDir . DIRECTORY_SEPARATOR . ($isWin ? 'ffmpeg.exe' : 'ffmpeg');
            if (file_exists($ffmpegExe)) break;
        }
    }
}

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// --- UPLOAD ---
if ($action === 'upload') {
    if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
        sendJson(['ok' => false, 'error' => 'No file uploaded']);
        exit;
    }
    $allowed = ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/flac', 'audio/ogg', 'application/ogg', 'audio/wav', 'audio/x-wav', 'audio/wave'];
    $mime = '';
    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo) {
        $mime = (string)@finfo_file($finfo, $_FILES['file']['tmp_name']);
        finfo_close($finfo);
    }
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    $allowedExt = ['mp3', 'm4a', 'flac', 'ogg', 'opus', 'wav'];
    if (!in_array($ext, $allowedExt) && ($mime === '' || !in_array($mime, $allowed))) {
        sendJson(['ok' => false, 'error' => 'Invalid file type. Use MP3, M4A, FLAC, OGG, WAV.']);
        exit;
    }
    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['file']['name']));
    $target = $uploadDir . $safeName;
    if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        sendJson(['ok' => true, 'filename' => $safeName]);
    } else {
        sendJson(['ok' => false, 'error' => 'Failed to save file']);
    }
    exit;
}

if ($action !== 'get_metadata' && $action !== 'save_metadata') {
    sendJson(['ok' => false, 'error' => 'Unknown action']);
    exit;
}

// Check ffprobe exists
$ffprobeEsc = escapeshellarg($ffprobeExe);
$ffprobeTest = @shell_exec($ffprobeEsc . ' -version 2>&1');
if ($ffprobeTest === null || $ffprobeTest === '' || strpos($ffprobeTest, 'not recognized') !== false || strpos($ffprobeTest, 'not found') !== false) {
    $setupUrl = (isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '/') . '/setup-ffmpeg.php';
    sendJson(['ok' => false, 'error' => 'ffprobe not found. Install ffmpeg from ffmpeg.org, then run setup-ffmpeg.php in this folder (or open ' . $setupUrl . ') to set paths, or add ffmpeg\'s bin folder to your system PATH.']);
    exit;
}

// --- GET METADATA (ffprobe) ---
if ($action === 'get_metadata') {
    $file = $_GET['file'] ?? '';
    if ($file === '' || preg_match('/[\/\\\\]/', $file)) {
        sendJson(['ok' => false, 'error' => 'Invalid file']);
        exit;
    }
    $path = $uploadDir . $file;
    if (!file_exists($path)) {
        sendJson(['ok' => false, 'error' => 'File not found']);
        exit;
    }
    $pathEsc = escapeshellarg($path);
    $fullCmd = $ffprobeEsc . ' -v error -show_entries format_tags=title,artist,album,date,year,genre,comment,track,composer,album_artist,description -show_entries format=duration,bit_rate -of json ' . $pathEsc . ' 2>&1';
    $output = @shell_exec($fullCmd);
    if ($output === null || $output === '') {
        sendJson(['ok' => false, 'error' => 'ffprobe produced no output. Is the file a valid audio file?']);
        exit;
    }
    $data = @json_decode($output, true);
    if (!is_array($data) || !isset($data['format'])) {
        sendJson(['ok' => false, 'error' => 'ffprobe output was not valid JSON: ' . substr(trim($output), 0, 150)]);
        exit;
    }
    $tags = $data['format']['tags'] ?? [];
    $get = function ($keys) use ($tags) {
        foreach ((array)$keys as $k) {
            if (!empty($tags[$k]) && is_string($tags[$k])) return $tags[$k];
        }
        return '';
    };
    $duration = isset($data['format']['duration']) ? (float)$data['format']['duration'] : 0;
    $durationStr = $duration > 0 ? gmdate('i:s', (int)$duration) . '.' . substr('00' . (int)(($duration - (int)$duration) * 100), -2) : '';
    $bitRate = isset($data['format']['bit_rate']) ? (int)$data['format']['bit_rate'] : 0;
    $bitrateKbps = $bitRate > 0 ? (int)round($bitRate / 1000) : 0;

    // Extract embedded cover art (first video/attached-picture stream) as base64 data URL
    $pictureData = null;
    $tmpDir = __DIR__ . '/.tmp';
    if (!is_dir($tmpDir)) @mkdir($tmpDir, 0755, true);
    $coverTmp = $tmpDir . '/cover_' . uniqid('', true) . '.jpg';
    $ffmpegEsc = escapeshellarg($ffmpegExe);
    $coverTmpEsc = escapeshellarg($coverTmp);
    $devNull = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? '2>nul' : '2>/dev/null';
    @shell_exec($ffmpegEsc . ' -y -i ' . $pathEsc . ' -an -vcodec copy -f image2 -frames:v 1 ' . $coverTmpEsc . ' ' . $devNull);
    if (file_exists($coverTmp) && filesize($coverTmp) > 0) {
        $pictureData = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($coverTmp));
        @unlink($coverTmp);
    }

    sendJson([
        'ok' => true,
        'title' => $get(['title', 'TITLE']),
        'artist' => $get(['artist', 'ARTIST']),
        'album' => $get(['album', 'ALBUM']),
        'year' => $get(['date', 'year', 'DATE', 'YEAR']),
        'genre' => $get(['genre', 'GENRE']),
        'comment' => $get(['comment', 'description', 'COMMENT', 'DESCRIPTION']),
        'track_number' => $get(['track', 'TRCK', 'track_number']),
        'composer' => $get(['composer', 'TCOM', 'COMPOSER']),
        'album_artist' => $get(['album_artist', 'album artist', 'ALBUM_ARTIST']),
        'picture' => $pictureData,
        'duration' => $durationStr,
        'bitrate_kbps' => $bitrateKbps,
    ]);
    exit;
}

// --- SAVE METADATA (ffmpeg) ---
if ($action === 'save_metadata') {
    $file = $_POST['file'] ?? '';
    if ($file === '' || preg_match('/[\/\\\\]/', $file)) {
        sendJson(['ok' => false, 'error' => 'Invalid file']);
        exit;
    }
    $path = $uploadDir . $file;
    if (!file_exists($path)) {
        sendJson(['ok' => false, 'error' => 'File not found']);
        exit;
    }
    $pathEsc = escapeshellarg($path);
    $tmp = $uploadDir . '.tmp_' . md5($path . microtime()) . '_' . $file;
    $tmpEsc = escapeshellarg($tmp);
    $meta = [
        'title' => trim((string)($_POST['title'] ?? '')),
        'artist' => trim((string)($_POST['artist'] ?? '')),
        'album' => trim((string)($_POST['album'] ?? '')),
        'date' => trim((string)($_POST['year'] ?? '')),
        'genre' => trim((string)($_POST['genre'] ?? '')),
        'comment' => trim((string)($_POST['comment'] ?? '')),
        'composer' => trim((string)($_POST['composer'] ?? '')),
        'album_artist' => trim((string)($_POST['album_artist'] ?? '')),
    ];
    $track = trim((string)($_POST['track_number'] ?? ''));
    if ($track !== '') $meta['track'] = $track;
    $args = '';
    foreach ($meta as $k => $v) {
        if ($v !== '') $args .= ' -metadata ' . $k . '=' . escapeshellarg($v);
    }
    $ffmpegEsc = escapeshellarg($ffmpegExe);
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $id3 = ($ext === 'mp3') ? ' -write_id3v2 1 -id3v2_version 3' : '';

    // Optional: new cover art from upload (only for formats that support embedded images)
    $formatsWithCover = ['mp3', 'm4a', 'flac', 'ogg', 'opus', 'aac'];
    $coverPath = null;
    if (!empty($_FILES['picture']['tmp_name']) && is_uploaded_file($_FILES['picture']['tmp_name']) && in_array($ext, $formatsWithCover)) {
        $tmpDir = __DIR__ . '/.tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0755, true);
        $coverExt = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        if (!in_array($coverExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $coverExt = 'jpg';
        $coverPath = $tmpDir . '/art_' . uniqid('', true) . '.' . $coverExt;
        if (!move_uploaded_file($_FILES['picture']['tmp_name'], $coverPath)) {
            $coverPath = null;
        }
    }
    $pictureSkipped = (!empty($_FILES['picture']['tmp_name']) && $coverPath === null && !in_array($ext, $formatsWithCover));

    // Optional: re-encode at 320 kbps for DJ equipment (MP3/M4A/OGG only)
    $convert320 = !empty($_POST['convert_to_320']);
    $formats320 = ['mp3', 'm4a', 'ogg'];
    $do320 = $convert320 && in_array($ext, $formats320);
    if ($do320) {
        $acodec = ($ext === 'mp3') ? 'libmp3lame' : (($ext === 'm4a') ? 'aac' : 'libvorbis');
        $audioEnc = ' -c:a ' . $acodec . ' -b:a 320k';
        $videoEnc = ($coverPath !== null) ? ' -c:v copy' : '';
    } else {
        $audioEnc = ' -c copy';
        $videoEnc = '';
    }

    if ($coverPath !== null) {
        $coverEsc = escapeshellarg($coverPath);
        $cmd = $ffmpegEsc . ' -y -i ' . $pathEsc . ' -i ' . $coverEsc . ' -map 0:a -map 1:v' . $audioEnc . $videoEnc . ' -map_metadata 0' . $id3 . ' -metadata:s:v title="Album cover" -metadata:s:v comment="Cover (front)"' . $args . ' ' . $tmpEsc . ' 2>&1';
    } elseif ($do320) {
        $cmd = $ffmpegEsc . ' -y -i ' . $pathEsc . ' -map 0:a' . $audioEnc . ' -map_metadata 0' . $id3 . $args . ' ' . $tmpEsc . ' 2>&1';
    } else {
        $cmd = $ffmpegEsc . ' -y -i ' . $pathEsc . ' -map_metadata 0' . $id3 . $args . ' -c copy ' . $tmpEsc . ' 2>&1';
    }
    $out = @shell_exec($cmd);
    if ($coverPath !== null && file_exists($coverPath)) @unlink($coverPath);
    if (!file_exists($tmp) || filesize($tmp) < 100) {
        @unlink($tmp);
        sendJson(['ok' => false, 'error' => 'ffmpeg failed. ' . (is_string($out) ? trim(substr($out, -500)) : 'No output.')]);
        exit;
    }
    // Require that requested metadata is present in the temp file; otherwise don't replace (avoid false "saved")
    $ffprobeEsc = escapeshellarg($ffprobeExe);
    $tmpEscProbe = escapeshellarg($tmp);
    $probeOut = @shell_exec($ffprobeEsc . ' -v error -show_entries format_tags=title,artist,album -of json ' . $tmpEscProbe . ' 2>&1');
    $probeData = $probeOut ? @json_decode($probeOut, true) : null;
    $tagsWritten = isset($probeData['format']['tags']) ? $probeData['format']['tags'] : [];
    $expectTitle = $meta['title'] ?? '';
    $expectArtist = $meta['artist'] ?? '';
    $expectAlbum = $meta['album'] ?? '';
    if ($expectTitle !== '' || $expectArtist !== '' || $expectAlbum !== '') {
        $writtenTitle = trim($tagsWritten['title'] ?? $tagsWritten['TITLE'] ?? '');
        $writtenArtist = trim($tagsWritten['artist'] ?? $tagsWritten['ARTIST'] ?? '');
        $writtenAlbum = trim($tagsWritten['album'] ?? $tagsWritten['ALBUM'] ?? '');
        $titleOk = ($expectTitle === '') || ($writtenTitle === $expectTitle);
        $artistOk = ($expectArtist === '') || ($writtenArtist === $expectArtist);
        $albumOk = ($expectAlbum === '') || ($writtenAlbum === $expectAlbum);
        if (!($titleOk && $artistOk && $albumOk)) {
            @unlink($tmp);
            $msg = 'Metadata was not written. ';
            if (empty($tagsWritten)) {
                $msg .= 'ffmpeg may not support tags for this format.';
            } else {
                $msg .= 'Expected title/artist/album did not match.';
            }
            sendJson(['ok' => false, 'error' => $msg]);
            exit;
        }
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        sendJson(['ok' => false, 'error' => 'Could not replace file. Check permissions.']);
        exit;
    }
    $resp = ['ok' => true];
    if ($pictureSkipped) {
        $resp['picture_skipped'] = 'Cover art is not supported for ' . strtoupper($ext) . '; only text metadata was saved.';
    }
    sendJson($resp);
    exit;
}
