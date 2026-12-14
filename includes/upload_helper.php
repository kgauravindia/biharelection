<?php
/**
 * BiharElection - Centralized Upload Validation Helper
 * Enforces strict extension, MIME type, file signature, and size limits across all upload endpoints.
 */

if (!function_exists('formatUploadBytesLimit')) {
    function formatUploadBytesLimit(int $bytes): string {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}

if (!function_exists('validateUploadedFile')) {
    /**
     * Validate an uploaded $_FILES entry against allowed extensions, MIME types, content signatures, and max size.
     *
     * @param array $file         Single $_FILES item
     * @param array $allowedExts  Lowercase allowed extensions, e.g. ['jpg', 'jpeg', 'png', 'webp']
     * @param int   $maxSizeBytes Maximum allowed file size in bytes
     * @param array $options      Optional flags: ['skip_is_uploaded_file' => bool]
     * @return array{valid: bool, ext: string, mime: string, size: int, error: string}
     */
    function validateUploadedFile(array $file, array $allowedExts, int $maxSizeBytes, array $options = []): array {
        $result = [
            'valid' => false,
            'ext'   => '',
            'mime'  => '',
            'size'  => 0,
            'error' => ''
        ];

        $allowedExts = array_values(array_unique(array_map(fn($e) => strtolower(trim((string)$e)), $allowedExts)));
        $fileName = (string)($file['name'] ?? '');

        // 1. Check PHP upload error code
        $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode !== UPLOAD_ERR_OK) {
            $result['error'] = match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File "' . $fileName . '" exceeds the maximum allowed upload size (' . formatUploadBytesLimit($maxSizeBytes) . ').',
                UPLOAD_ERR_PARTIAL => 'File "' . $fileName . '" was only partially uploaded. Please try again.',
                UPLOAD_ERR_NO_FILE => 'No file was selected for upload.',
                default            => 'File upload failed (error code: ' . (int)$errCode . ').'
            };
            return $result;
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        if ($tmpName === '' || !file_exists($tmpName)) {
            $result['error'] = 'Uploaded temporary file could not be found.';
            return $result;
        }

        if (empty($options['skip_is_uploaded_file']) && !is_uploaded_file($tmpName)) {
            $result['error'] = 'Invalid upload source detected.';
            return $result;
        }

        // 2. Check actual file size (> 0 and <= $maxSizeBytes)
        $actualSize = @filesize($tmpName);
        if ($actualSize === false) {
            $actualSize = (int)($file['size'] ?? 0);
        }
        $result['size'] = (int)$actualSize;

        if ($actualSize <= 0) {
            $result['error'] = 'File "' . $fileName . '" is empty (0 bytes).';
            return $result;
        }

        if ($actualSize > $maxSizeBytes) {
            $result['error'] = 'File "' . $fileName . '" (' . formatUploadBytesLimit($actualSize) . ') exceeds the maximum allowed size of ' . formatUploadBytesLimit($maxSizeBytes) . '.';
            return $result;
        }

        // 3. Check extension
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $result['ext'] = $ext;

        if ($ext === '' || !in_array($ext, $allowedExts, true)) {
            $extList = strtoupper(implode(', ', $allowedExts));
            $result['error'] = 'File type ".' . ($ext ?: 'unknown') . '" is not allowed. Only ' . $extList . ' files are permitted.';
            return $result;
        }

        // 4. Extension -> MIME & Signature Policy Map
        $mimePolicy = [
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
            'webp' => ['image/webp'],
            'gif'  => ['image/gif'],
            'svg'  => ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain'],
            'csv'  => ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'text/x-comma-separated-values', 'text/comma-separated-values'],
            'txt'  => ['text/plain', 'text/csv'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        ];

        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = (string)@finfo_file($finfo, $tmpName);
                @finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $detectedMime = (string)@mime_content_type($tmpName);
        }
        $detectedMime = strtolower(trim($detectedMime));
        $result['mime'] = $detectedMime;

        if ($detectedMime !== '' && isset($mimePolicy[$ext])) {
            if (!in_array($detectedMime, $mimePolicy[$ext], true)) {
                $result['error'] = 'File "' . $fileName . '" content (' . $detectedMime . ') does not match the .' . strtoupper($ext) . ' format.';
                return $result;
            }
        }

        // 5. Content / signature verification
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $imgInfo = @getimagesize($tmpName);
            $expectedImageTypes = [
                'jpg'  => [IMAGETYPE_JPEG],
                'jpeg' => [IMAGETYPE_JPEG],
                'png'  => [IMAGETYPE_PNG],
                'webp' => defined('IMAGETYPE_WEBP') ? [IMAGETYPE_WEBP] : [],
                'gif'  => [IMAGETYPE_GIF],
            ];
            if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
                $result['error'] = 'File "' . $fileName . '" is not a valid image.';
                return $result;
            }
            if (!empty($expectedImageTypes[$ext]) && !in_array($imgInfo[2], $expectedImageTypes[$ext], true)) {
                $result['error'] = 'File "' . $fileName . '" image signature does not match .' . strtoupper($ext) . '.';
                return $result;
            }
        } elseif ($ext === 'svg') {
            $svgContent = @file_get_contents($tmpName);
            if ($svgContent === false || stripos($svgContent, '<svg') === false) {
                $result['error'] = 'File "' . $fileName . '" is not a valid SVG image.';
                return $result;
            }
            if (preg_match('/<script\b|javascript\s*:|on[a-z]+\s*=/i', $svgContent)) {
                $result['error'] = 'SVG file "' . $fileName . '" contains potentially unsafe scripting and was rejected.';
                return $result;
            }
        } elseif ($ext === 'xlsx') {
            $fh = @fopen($tmpName, 'rb');
            $header = $fh ? @fread($fh, 4) : '';
            if ($fh) @fclose($fh);
            if ($header !== "PK\x03\x04") {
                $result['error'] = 'File "' . $fileName . '" is not a valid .XLSX spreadsheet.';
                return $result;
            }
        } elseif (in_array($ext, ['csv', 'txt'], true)) {
            $fh = @fopen($tmpName, 'rb');
            $sample = $fh ? @fread($fh, 4096) : '';
            if ($fh) @fclose($fh);
            if ($sample !== false && strpos($sample, "\0") !== false) {
                $result['error'] = 'File "' . $fileName . '" appears to be a binary file, not a valid ' . strtoupper($ext) . ' text file.';
                return $result;
            }
        }

        $result['valid'] = true;
        return $result;
    }
}
