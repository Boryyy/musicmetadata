<?php
// Single entry: serve the app
$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music Metadata Editor</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            max-width: 560px;
            margin: 0 auto;
            padding: 24px;
            background: #1a1a1e;
            color: #e4e4e7;
            min-height: 100vh;
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0 0 24px;
            color: #fafafa;
        }
        .card {
            background: #25252a;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .upload-zone {
            border: 2px dashed #3f3f46;
            border-radius: 10px;
            padding: 32px;
            text-align: center;
            cursor: pointer;
            transition: border-color .2s, background .2s;
        }
        .upload-zone:hover, .upload-zone.dragover {
            border-color: #71717a;
            background: #2a2a2f;
        }
        .upload-zone input { display: none; }
        .upload-zone p {
            margin: 0;
            color: #a1a1aa;
            font-size: 0.9rem;
        }
        .upload-zone strong { color: #fafafa; }
        label {
            display: block;
            font-size: 0.8rem;
            color: #a1a1aa;
            margin-bottom: 4px;
        }
        input[type="text"], input[type="number"], textarea {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 14px;
            border: 1px solid #3f3f46;
            border-radius: 8px;
            background: #18181b;
            color: #fafafa;
            font-size: 0.95rem;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #52525b;
        }
        textarea { min-height: 72px; resize: vertical; }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .row .full { grid-column: 1 / -1; }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            cursor: pointer;
            font-weight: 500;
        }
        .btn-primary {
            background: #3b82f6;
            color: #fff;
        }
        .btn-primary:hover { background: #2563eb; }
        .btn-secondary {
            background: #3f3f46;
            color: #e4e4e7;
        }
        .btn-secondary:hover { background: #52525b; }
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .cover-box {
            width: 120px;
            height: 120px;
            background: #18181b;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 14px;
            border: 1px solid #3f3f46;
        }
        .cover-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .msg {
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 14px;
            font-size: 0.9rem;
        }
        .msg.success { background: #14532d; color: #bbf7d0; }
        .msg.error { background: #450a0a; color: #fecaca; }
        .upload-status {
            margin-top: 12px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.9rem;
            text-align: center;
        }
        .upload-status.loading { background: #1e3a5f; color: #93c5fd; }
        .upload-status.error { background: #450a0a; color: #fecaca; }
        .upload-zone.loading { pointer-events: none; opacity: 0.7; }
        .hidden { display: none !important; }
        .filename {
            font-size: 0.85rem;
            color: #71717a;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <h1>Music Metadata Editor</h1>

    <div class="card" id="uploadCard">
        <div class="upload-zone" id="uploadZone">
            <input type="file" id="fileInput" accept=".mp3,.m4a,.flac,.ogg,.opus,.wav,audio/*">
            <p><strong>Drop a music file here</strong> or click to choose</p>
            <p>MP3, M4A, FLAC, OGG, WAV</p>
        </div>
        <div id="uploadStatus" class="upload-status hidden" role="status"></div>
    </div>

    <div class="card hidden" id="editorCard">
        <p class="filename" id="currentFile"></p>
        <div id="message"></div>
        <form id="metaForm">
            <div class="row">
                <div>
                    <label>Title</label>
                    <input type="text" name="title" id="title" placeholder="Song title">
                </div>
                <div>
                    <label>Artist / Singer</label>
                    <input type="text" name="artist" id="artist" placeholder="Artist name">
                </div>
            </div>
            <div class="row">
                <div>
                    <label>Album</label>
                    <input type="text" name="album" id="album" placeholder="Album name">
                </div>
                <div>
                    <label>Album Artist</label>
                    <input type="text" name="album_artist" id="album_artist" placeholder="Album artist">
                </div>
            </div>
            <div class="row">
                <div>
                    <label>Year</label>
                    <input type="text" name="year" id="year" placeholder="2024" maxlength="4">
                </div>
                <div>
                    <label>Genre</label>
                    <input type="text" name="genre" id="genre" placeholder="Pop, Rock, etc.">
                </div>
            </div>
            <div class="row">
                <div>
                    <label>Track number</label>
                    <input type="text" name="track_number" id="track_number" placeholder="1">
                </div>
                <div>
                    <label>Composer</label>
                    <input type="text" name="composer" id="composer" placeholder="Composer">
                </div>
            </div>
            <div class="row full">
                <div>
                    <label>Comment / Description (profile)</label>
                    <textarea name="comment" id="comment" placeholder="Notes, description, credits..."></textarea>
                </div>
            </div>
            <div class="row full">
                <label>Cover art (picture)</label>
                <div class="cover-box" id="coverBox">
                    <img id="coverImg" src="" alt="" style="display:none">
                </div>
                <input type="file" id="pictureInput" accept="image/*" style="margin-bottom:14px">
            </div>
            <div class="row full" style="margin-bottom:14px">
                <p id="bitrateLine" class="bitrate-line" style="margin:0 0 8px; color:#a1a1aa; font-size:0.9rem;"></p>
                <label class="checkbox-label" style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="convert_to_320" id="convert_to_320" value="1">
                    <span>Convert to 320 kbps when saving (for DJ equipment – MP3, M4A, OGG)</span>
                </label>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-primary">Save metadata</button>
                <button type="button" class="btn btn-secondary" id="backBtn">Choose another file</button>
            </div>
        </form>
    </div>

    <script>
        const API = 'api.php';
        const uploadZone = document.getElementById('uploadZone');
        const fileInput = document.getElementById('fileInput');
        const uploadCard = document.getElementById('uploadCard');
        const editorCard = document.getElementById('editorCard');
        const currentFileEl = document.getElementById('currentFile');
        const metaForm = document.getElementById('metaForm');
        const messageEl = document.getElementById('message');
        const coverImg = document.getElementById('coverImg');
        const pictureInput = document.getElementById('pictureInput');
        const backBtn = document.getElementById('backBtn');
        const uploadStatusEl = document.getElementById('uploadStatus');

        let currentFilename = null;

        function parseJsonResponse(r) {
            return r.text().then(function (text) {
                if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    var preview = text.slice(0, 120).replace(/[\r\n]+/g, ' ');
                    return { ok: false, error: 'Server error. Response was not valid JSON. ' + (preview ? 'Preview: ' + preview : '') };
                }
            });
        }

        function showMsg(text, type) {
            messageEl.textContent = text;
            messageEl.className = 'msg ' + (type === 'error' ? 'error' : 'success');
            messageEl.classList.remove('hidden');
        }
        function hideMsg() {
            messageEl.classList.add('hidden');
        }

        uploadZone.addEventListener('click', () => fileInput.click());
        uploadZone.addEventListener('dragover', (e) => { e.preventDefault(); uploadZone.classList.add('dragover'); });
        uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('dragover'));
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            const f = e.dataTransfer.files[0];
            if (f && f.type.startsWith('audio/')) uploadFile(f);
        });
        fileInput.addEventListener('change', () => {
            const f = fileInput.files[0];
            if (f) uploadFile(f);
        });

        function setUploadStatus(text, state) {
            uploadStatusEl.textContent = text;
            uploadStatusEl.className = 'upload-status' + (state ? ' ' + state : '');
            uploadStatusEl.classList.remove('hidden');
        }
        function clearUploadStatus() {
            uploadStatusEl.classList.add('hidden');
            uploadStatusEl.className = 'upload-status hidden';
            uploadZone.classList.remove('loading');
        }

        function uploadFile(file) {
            hideMsg();
            uploadZone.classList.add('loading');
            setUploadStatus('Uploading…', 'loading');
            const fd = new FormData();
            fd.append('file', file);
            fd.append('action', 'upload');
            fetch(API + '?action=upload', { method: 'POST', body: fd })
                .then(r => {
                    if (!r.ok) throw new Error('Upload failed: ' + r.status);
                    return parseJsonResponse(r);
                })
                .then(data => {
                    clearUploadStatus();
                    if (data.ok) {
                        currentFilename = data.filename;
                        openEditor(data.filename);
                    } else {
                        setUploadStatus(data.error || 'Upload failed', 'error');
                        uploadZone.classList.remove('loading');
                    }
                })
                .catch((err) => {
                    setUploadStatus(err.message || 'Network error', 'error');
                    uploadZone.classList.remove('loading');
                });
        }

        function openEditor(filename) {
            currentFilename = filename;
            uploadCard.classList.add('hidden');
            editorCard.classList.remove('hidden');
            currentFileEl.textContent = 'File: ' + filename;
            metaForm.reset();
            pictureInput.value = '';
            coverImg.style.display = 'none';
            coverImg.src = '';
            loadMetadata(filename);
        }

        function loadMetadata(filename) {
            fetch(API + '?action=get_metadata&file=' + encodeURIComponent(filename))
                .then(r => parseJsonResponse(r))
                .then(data => {
                    if (!data.ok) {
                        showMsg(data.error || 'Could not read metadata', 'error');
                        return;
                    }
                    document.getElementById('title').value = data.title || '';
                    document.getElementById('artist').value = data.artist || '';
                    document.getElementById('album').value = data.album || '';
                    document.getElementById('album_artist').value = data.album_artist || '';
                    document.getElementById('year').value = data.year || '';
                    document.getElementById('genre').value = data.genre || '';
                    document.getElementById('comment').value = data.comment || '';
                    document.getElementById('track_number').value = data.track_number || '';
                    document.getElementById('composer').value = data.composer || '';
                    if (data.picture) {
                        coverImg.src = data.picture;
                        coverImg.style.display = 'block';
                    }
                    var bitrateEl = document.getElementById('bitrateLine');
                    bitrateEl.textContent = data.bitrate_kbps ? 'Current bitrate: ' + data.bitrate_kbps + ' kbps' : '';
                })
                .catch(() => showMsg('Failed to load metadata', 'error'));
        }

        metaForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!currentFilename) return;
            hideMsg();
            const fd = new FormData(metaForm);
            fd.append('action', 'save_metadata');
            fd.append('file', currentFilename);
            if (pictureInput.files[0]) fd.append('picture', pictureInput.files[0]);
            fetch(API, { method: 'POST', body: fd })
                .then(r => parseJsonResponse(r))
                .then(data => {
                    if (data.ok) {
                        showMsg('Metadata saved.' + (data.picture_skipped ? ' ' + data.picture_skipped : ''), 'success');
                        loadMetadata(currentFilename);
                    } else {
                        showMsg(data.error || 'Save failed', 'error');
                    }
                })
                .catch(() => showMsg('Network error', 'error'));
        });

        pictureInput.addEventListener('change', () => {
            const f = pictureInput.files[0];
            if (f) {
                const url = URL.createObjectURL(f);
                coverImg.src = url;
                coverImg.style.display = 'block';
            }
        });

        backBtn.addEventListener('click', () => {
            editorCard.classList.add('hidden');
            uploadCard.classList.remove('hidden');
            fileInput.value = '';
            currentFilename = null;
            hideMsg();
            clearUploadStatus();
        });
    </script>
</body>
</html>
