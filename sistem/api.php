<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$baseDir = dirname(__DIR__);
$storageDir = $baseDir . DIRECTORY_SEPARATOR . 'storage';
$thumbDir = $storageDir . DIRECTORY_SEPARATOR . 'thumbnails';
$dbFile = $storageDir . DIRECTORY_SEPARATOR . 'db.json';

const VIDEO_EXTS = ['mp4', 'webm', 'mov', 'mkv', 'm4v', 'ogv', 'avi'];
const PHOTO_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'];

function respond(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function ensureDirectories(string $storageDir, string $thumbDir): void {
    if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        respond(['ok' => false, 'error' => 'Gagal membuat folder storage/.'], 500);
    }
    if (!is_dir($thumbDir) && !mkdir($thumbDir, 0775, true) && !is_dir($thumbDir)) {
        respond(['ok' => false, 'error' => 'Gagal membuat folder storage/thumbnails/.'], 500);
    }
}

function loadDb(string $dbFile): array {
    if (!is_file($dbFile)) {
        return [];
    }
    $raw = file_get_contents($dbFile);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? array_values($data) : [];
}

function saveDb(string $dbFile, array $items): void {
    $json = json_encode(array_values($items), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        respond(['ok' => false, 'error' => 'Gagal meng-encode data JSON.'], 500);
    }

    $tmpFile = $dbFile . '.tmp';
    if (file_put_contents($tmpFile, $json, LOCK_EX) === false || !rename($tmpFile, $dbFile)) {
        @unlink($tmpFile);
        respond(['ok' => false, 'error' => 'Gagal menulis ke storage/db.json.'], 500);
    }
}

function normalizeTag(string $raw): string {
    $tag = str_replace(',', '', strtolower(trim($raw)));
    $tag = preg_replace('/[\s_]+/', '-', $tag) ?? '';
    $tag = preg_replace('/[^a-z0-9-]/', '', $tag) ?? '';
    $tag = preg_replace('/-{2,}/', '-', $tag) ?? '';
    return trim($tag, '-');
}

function normalizeTags(array $tags): array {
    $out = [];
    foreach ($tags as $t) {
        if (!is_string($t)) {
            continue;
        }
        $clean = normalizeTag($t);
        if ($clean !== '' && !in_array($clean, $out, true)) {
            $out[] = $clean;
        }
    }
    return $out;
}

function ensureItemDefaults(array $item): array {
    $item['id'] = (string)($item['id'] ?? '');
    $item['type'] = ($item['type'] ?? 'photo') === 'video' ? 'video' : 'photo';
    $item['filename'] = (string)($item['filename'] ?? '');
    $item['path'] = (string)($item['path'] ?? '');
    $item['title'] = (string)($item['title'] ?? $item['filename']);
    $item['tags'] = is_array($item['tags'] ?? null) ? normalizeTags($item['tags']) : [];
    $item['hidden'] = (bool)($item['hidden'] ?? false);
    $item['thumbnail'] = isset($item['thumbnail']) && is_string($item['thumbnail']) ? $item['thumbnail'] : '';
    $item['size'] = isset($item['size']) ? (int)$item['size'] : 0;
    $item['addedAt'] = (string)($item['addedAt'] ?? date('c'));
    $item['updatedAt'] = (string)($item['updatedAt'] ?? $item['addedAt']);
    return $item;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        respond(['ok' => false, 'error' => 'Payload JSON tidak valid.'], 400);
    }
    return $decoded;
}

function scanMedia(string $baseDir, string $storageDir, array $existingItems): array {
    $byPath = [];
    foreach ($existingItems as $row) {
        if (is_array($row) && !empty($row['path'])) {
            $byPath[$row['path']] = ensureItemDefaults($row);
        }
    }

    $scanDirs = [
        $storageDir,
        $storageDir . DIRECTORY_SEPARATOR . 'Videos',
        $storageDir . DIRECTORY_SEPARATOR . 'Photos',
    ];

    $found = [];
    $seenPaths = [];

    foreach ($scanDirs as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            continue;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($fullPath)) {
                continue;
            }

            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            $type = null;
            if (in_array($ext, VIDEO_EXTS, true)) {
                $type = 'video';
            } elseif (in_array($ext, PHOTO_EXTS, true)) {
                $type = 'photo';
            } else {
                continue;
            }

            $relPath = str_replace('\\', '/', ltrim(str_replace($baseDir, '', $fullPath), '\\/'));
            if (isset($seenPaths[$relPath])) {
                continue;
            }
            $seenPaths[$relPath] = true;

            $size = (int)(filesize($fullPath) ?: 0);
            $mtime = (int)(filemtime($fullPath) ?: time());

            if (isset($byPath[$relPath])) {
                // Pertahankan title, tags, hidden, dan thumbnail yang sudah ada
                $item = $byPath[$relPath];
                $item['type'] = $type;
                $item['filename'] = $entry;
                $item['size'] = $size;

                // Bersihkan path thumbnail jika file sudah terhapus
                if ($item['thumbnail'] !== '' && !is_file($baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $item['thumbnail']))) {
                    $item['thumbnail'] = '';
                }
            } else {
                $id = substr(sha1($relPath), 0, 12);
                $defaultTitle = pathinfo($entry, PATHINFO_FILENAME);
                $item = [
                    'id' => $id,
                    'type' => $type,
                    'filename' => $entry,
                    'path' => $relPath,
                    'title' => $defaultTitle !== '' ? $defaultTitle : $entry,
                    'tags' => [],
                    'hidden' => false,
                    'thumbnail' => '',
                    'size' => $size,
                    'addedAt' => date('c', $mtime),
                    'updatedAt' => date('c', $mtime),
                ];
            }

            $found[] = $item;
        }
    }

    return $found;
}

ensureDirectories($storageDir, $thumbDir);

$action = $_GET['action'] ?? 'list';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($action) {
    case 'list':
        $items = array_map('ensureItemDefaults', loadDb($dbFile));
        respond(['ok' => true, 'items' => $items]);

    case 'sync':
        if ($method !== 'POST') {
            respond(['ok' => false, 'error' => 'Gunakan method POST untuk sync.'], 405);
        }
        $existing = loadDb($dbFile);
        $items = scanMedia($baseDir, $storageDir, $existing);
        saveDb($dbFile, $items);
        respond(['ok' => true, 'items' => $items, 'count' => count($items)]);

    case 'update':
        if ($method !== 'POST') {
            respond(['ok' => false, 'error' => 'Gunakan method POST untuk update.'], 405);
        }
        $body = getJsonBody();
        $id = trim((string)($body['id'] ?? ''));
        if ($id === '') {
            respond(['ok' => false, 'error' => 'Parameter id wajib diisi.'], 400);
        }

        $items = loadDb($dbFile);
        $updatedItem = null;

        foreach ($items as $idx => $row) {
            if (($row['id'] ?? '') !== $id) {
                continue;
            }
            $item = ensureItemDefaults($row);

            if (array_key_exists('title', $body)) {
                $newTitle = trim((string)$body['title']);
                if ($newTitle !== '') {
                    $item['title'] = $newTitle;
                }
            }

            if (array_key_exists('tags', $body) && is_array($body['tags'])) {
                $item['tags'] = normalizeTags($body['tags']);
            }

            if (array_key_exists('hidden', $body)) {
                $item['hidden'] = filter_var($body['hidden'], FILTER_VALIDATE_BOOLEAN);
            }

            $item['updatedAt'] = date('c');
            $items[$idx] = $item;
            $updatedItem = $item;
            break;
        }

        if ($updatedItem === null) {
            respond(['ok' => false, 'error' => 'Media tidak ditemukan di db.json.'], 404);
        }

        saveDb($dbFile, $items);
        respond(['ok' => true, 'item' => $updatedItem]);

    case 'thumbnail':
        if ($method !== 'POST') {
            respond(['ok' => false, 'error' => 'Gunakan method POST untuk thumbnail.'], 405);
        }
        $body = getJsonBody();
        $id = trim((string)($body['id'] ?? ''));
        $imageData = (string)($body['image'] ?? '');

        if ($id === '' || $imageData === '') {
            respond(['ok' => false, 'error' => 'Parameter id dan image wajib diisi.'], 400);
        }

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/', $imageData, $m)) {
            respond(['ok' => false, 'error' => 'Format data URL gambar tidak didukung.'], 400);
        }

        $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        $encoded = substr($imageData, strpos($imageData, ',') + 1);
        $binary = base64_decode($encoded, true);
        if ($binary === false || $binary === '') {
            respond(['ok' => false, 'error' => 'Gagal mendekode data base64 thumbnail.'], 400);
        }

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: sha1($id);
        $thumbFileName = $safeId . '.' . $ext;
        $thumbFullPath = $thumbDir . DIRECTORY_SEPARATOR . $thumbFileName;
        $thumbRelPath = 'storage/thumbnails/' . $thumbFileName;

        if (file_put_contents($thumbFullPath, $binary, LOCK_EX) === false) {
            respond(['ok' => false, 'error' => 'Gagal menyimpan file thumbnail.'], 500);
        }

        $items = loadDb($dbFile);
        $found = false;
        foreach ($items as $idx => $row) {
            if (($row['id'] ?? '') === $id) {
                $item = ensureItemDefaults($row);
                $item['thumbnail'] = $thumbRelPath;
                $item['updatedAt'] = date('c');
                $items[$idx] = $item;
                $found = true;
                break;
            }
        }

        if (!$found) {
            respond(['ok' => false, 'error' => 'Media tidak ditemukan di db.json.'], 404);
        }

        saveDb($dbFile, $items);
        respond(['ok' => true, 'thumbnail' => $thumbRelPath]);

    default:
        respond(['ok' => false, 'error' => 'Action tidak dikenali.'], 400);
}