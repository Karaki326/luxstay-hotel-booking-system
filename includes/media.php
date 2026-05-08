<?php

function process_resized_upload(
    array $file,
    string $destinationDir,
    string $prefix,
    int $targetWidth,
    int $targetHeight,
    int $maxSizeBytes,
    string &$error
): ?string {
    $error = '';

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Upload failed.';
        return null;
    }

    if (($file['size'] ?? 0) > $maxSizeBytes) {
        $error = 'Image exceeds the allowed size.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    $filename = uniqid($prefix . '_', true) . '.' . $allowed[$mime];
    $destination = rtrim($destinationDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    $source = match ($mime) {
        'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
        'image/png' => imagecreatefrompng($file['tmp_name']),
        'image/webp' => imagecreatefromwebp($file['tmp_name']),
        default => false,
    };

    if ($source === false) {
        $error = 'Failed to process image.';
        return null;
    }

    $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
    if ($mime !== 'image/jpeg') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagealphablending($canvas, true);
    }

    imagecopyresampled(
        $canvas,
        $source,
        0,
        0,
        0,
        0,
        $targetWidth,
        $targetHeight,
        imagesx($source),
        imagesy($source)
    );

    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($canvas, $destination, 82),
        'image/png' => imagepng($canvas, $destination, 8),
        'image/webp' => imagewebp($canvas, $destination, 82),
        default => false,
    };

    imagedestroy($source);
    imagedestroy($canvas);

    if (!$saved) {
        $error = 'Failed to save processed image.';
        return null;
    }

    return $filename;
}

function process_multi_uploads(
    array $files,
    string $destinationDir,
    string $prefix,
    int $targetWidth,
    int $targetHeight,
    int $maxSizeBytes,
    array &$errors
): array {
    $saved = [];
    $names = $files['name'] ?? [];
    $tmpNames = $files['tmp_name'] ?? [];
    $sizes = $files['size'] ?? [];
    $types = $files['type'] ?? [];
    $errorCodes = $files['error'] ?? [];

    foreach ($names as $index => $name) {
        if ($name === '') {
            continue;
        }

        $single = [
            'name' => $name,
            'tmp_name' => $tmpNames[$index] ?? '',
            'size' => $sizes[$index] ?? 0,
            'type' => $types[$index] ?? '',
            'error' => $errorCodes[$index] ?? UPLOAD_ERR_NO_FILE,
        ];

        $error = '';
        $filename = process_resized_upload(
            $single,
            $destinationDir,
            $prefix,
            $targetWidth,
            $targetHeight,
            $maxSizeBytes,
            $error
        );

        if ($filename === null) {
            $errors[] = $error;
            continue;
        }

        $saved[] = $filename;
    }

    return $saved;
}
