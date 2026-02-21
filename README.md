# Music Metadata Editor

Simple web app to **upload music** and **edit full metadata**: title, artist (singer), album, year, genre, comment/description, track number, composer, album artist, and cover art.

## Setup

1. **PHP** 7.4+ with extensions: `fileinfo`, `json`.
2. **ffmpeg** (includes ffprobe) – run the setup once (local or production):
   ```bash
   php setup-ffmpeg.php
   ```
   Or open **http://localhost/metadata/setup-ffmpeg.php** in your browser. The script will detect ffprobe in PATH or common locations and create `config.php`, or let you enter the path to the folder containing `ffprobe` and `ffmpeg`.  
   If you prefer manual config: copy `config.php.example` to `config.php` and set `FFPROBE_PATH` and `FFMPEG_PATH`.
3. Run a local PHP server or use XAMPP (from this folder):

   ```bash
   php -S localhost:8080
   ```

4. Open **http://localhost:8080** in your browser (use `index.php` or the folder so the app loads).

## Usage

- **Upload**: Drag & drop or click to choose an audio file (MP3, M4A, FLAC, OGG).
- **Edit**: After upload, change any field (title, artist, album, year, genre, comment, track, composer, album artist).
- **Cover art**: Use “Cover art (picture)” Display/save of embedded cover is limited in the current ffmpeg-only setup.
- **Save**: Click “Save metadata” to write tags into the file.

Uploaded files are stored in the `uploads/` folder.
