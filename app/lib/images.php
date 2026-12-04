<?php
declare(strict_types=1);

const IMAGE_MAX_BYTES = 10 * 1024 * 1024;
const IMAGE_MAX_EDGE = 1400;

/**
 * Speichert ein hochgeladenes Bild aus $_FILES[$field].
 * Rückgabe: [Dateiname|null, Fehlermeldung|null]. Kein Upload → [null, null].
 */
function store_uploaded_image(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $msg = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Das Bild ist zu groß.' : 'Das Bild konnte nicht hochgeladen werden.';
        return [null, $msg];
    }
    if ($f['size'] > IMAGE_MAX_BYTES) {
        return [null, 'Das Bild ist zu groß (max. 10 MB).'];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return [null, 'Ungültiger Upload.'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $info = @getimagesize($f['tmp_name']);
    if (!isset($allowed[$mime]) || $info === false) {
        return [null, 'Bitte ein Bild im Format JPG, PNG, GIF oder WebP hochladen.'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return [null, 'Upload-Ordner fehlt.'];
    }

    $name = date('Ym') . '-' . random_token(12);

    // Mit GD: verkleinern, Ausrichtung korrigieren und Metadaten (z. B. GPS) entfernen
    if (extension_loaded('gd')) {
        $saved = gd_reencode($f['tmp_name'], $mime, UPLOAD_DIR . '/' . $name);
        if ($saved !== null) {
            return [$name . '.' . $saved, null];
        }
    }

    $target = $name . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $target)) {
        return [null, 'Das Bild konnte nicht gespeichert werden.'];
    }
    @chmod(UPLOAD_DIR . '/' . $target, 0644);
    return [$target, null];
}

/** Gibt die gespeicherte Dateiendung zurück oder null */
function gd_reencode(string $src, string $mime, string $targetNoExt): ?string
{
    try {
        switch ($mime) {
            case 'image/jpeg': $img = @imagecreatefromjpeg($src); break;
            case 'image/png':  $img = @imagecreatefrompng($src); break;
            case 'image/gif':  $img = @imagecreatefromgif($src); break;
            case 'image/webp': $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
            default: $img = false;
        }
        if (!$img) {
            return null;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($src);
            $o = (int) ($exif['Orientation'] ?? 1);
            if ($o === 3) { $img = imagerotate($img, 180, 0); }
            elseif ($o === 6) { $img = imagerotate($img, -90, 0); }
            elseif ($o === 8) { $img = imagerotate($img, 90, 0); }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, IMAGE_MAX_EDGE / max($w, $h));
        if ($scale < 1) {
            $nw = (int) round($w * $scale);
            $nh = (int) round($h * $scale);
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        }
        $hasAlpha = in_array($mime, ['image/png', 'image/gif', 'image/webp'], true);
        if ($hasAlpha) {
            imagesavealpha($img, true);
            $ok = imagepng($img, $targetNoExt . '.png', 6);
            $ext = 'png';
        } else {
            $ok = imagejpeg($img, $targetNoExt . '.jpg', 85);
            $ext = 'jpg';
        }
        imagedestroy($img);
        return $ok ? $ext : null;
    } catch (Throwable $e) {
        return null;
    }
}

function delete_uploaded_image(?string $file): void
{
    if (!$file) {
        return;
    }
    $file = basename($file);
    if (preg_match('/^[0-9]{6}-[a-f0-9]{24}\.(jpg|png|gif|webp)$/', $file)) {
        @unlink(UPLOAD_DIR . '/' . $file);
    }
}

/** URL für die Anzeige eines Wunschbildes oder '' */
function wish_image_src(array $wish): string
{
    if (!empty($wish['image_path'])) {
        return base_path() . '/uploads/' . rawurlencode(basename($wish['image_path']));
    }
    if (!empty($wish['image_url']) && valid_http_url($wish['image_url'])) {
        return $wish['image_url'];
    }
    return '';
}
