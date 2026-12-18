<?php

const REVIEW_IMAGE_MAX_COUNT = 3;
const REVIEW_IMAGE_MAX_SIZE = 2097152;
const REVIEW_IMAGE_PUBLIC_PREFIX = '/sell-shop-SPU/media/image/reviews/';

function review_image_is_valid_public_path($path)
{
    return is_string($path)
        && preg_match('~^/sell-shop-SPU/media/image/reviews/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path) === 1;
}

function review_decode_image_paths($value)
{
    if (!is_string($value) || $value === '') {
        return [];
    }

    $paths = json_decode($value, true);
    if (!is_array($paths)) {
        return [];
    }

    return array_values(array_filter($paths, 'review_image_is_valid_public_path'));
}

function review_normalize_image_uploads($files)
{
    if ($files === null) {
        return [];
    }

    if (!is_array($files)) {
        throw new InvalidArgumentException('Dữ liệu ảnh tải lên không hợp lệ.');
    }

    foreach (['name', 'tmp_name', 'error', 'size'] as $field) {
        if (!isset($files[$field]) || !is_array($files[$field])) {
            throw new InvalidArgumentException('Dữ liệu ảnh tải lên không hợp lệ.');
        }
    }

    $count = count($files['name']);
    if (
        count($files['tmp_name']) !== $count
        || count($files['error']) !== $count
        || count($files['size']) !== $count
    ) {
        throw new InvalidArgumentException('Dữ liệu ảnh tải lên không hợp lệ.');
    }
    if ($count > REVIEW_IMAGE_MAX_COUNT) {
        throw new InvalidArgumentException('Bạn chỉ có thể tải lên tối đa 3 ảnh.');
    }

    $uploads = [];
    for ($index = 0; $index < $count; $index++) {
        $error = $files['error'][$index];
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('Mỗi ảnh không được vượt quá 2 MB.');
            }
            throw new InvalidArgumentException('Tải ảnh lên không thành công. Vui lòng thử lại.');
        }
        if (
            !isset($files['tmp_name'][$index])
            || !is_string($files['tmp_name'][$index])
            || !isset($files['size'][$index])
            || !is_int($files['size'][$index])
            || $files['size'][$index] < 1
        ) {
            throw new InvalidArgumentException('Dữ liệu ảnh tải lên không hợp lệ.');
        }

        $uploads[] = [
            'tmp_name' => $files['tmp_name'][$index],
            'size' => $files['size'][$index]
        ];
    }

    return $uploads;
}

function review_validate_image_file($temporaryPath, $reportedSize)
{
    if (!is_string($temporaryPath) || !is_file($temporaryPath)) {
        throw new InvalidArgumentException('Không tìm thấy tệp ảnh tải lên.');
    }

    $actualSize = filesize($temporaryPath);
    if (
        !is_int($reportedSize)
        || $reportedSize < 1
        || $reportedSize > REVIEW_IMAGE_MAX_SIZE
        || $actualSize === false
        || $actualSize !== $reportedSize
        || $actualSize > REVIEW_IMAGE_MAX_SIZE
    ) {
        throw new InvalidArgumentException('Mỗi ảnh không được vượt quá 2 MB.');
    }

    $imageInfo = @getimagesize($temporaryPath);
    if (!$imageInfo) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    $mimeType = $imageInfo['mime'] ?? '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('Không thể kiểm tra định dạng ảnh trên máy chủ.');
        }
        $detectedMimeType = finfo_file($finfo, $temporaryPath);
        finfo_close($finfo);
        if ($detectedMimeType !== $mimeType) {
            throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
        }
        $mimeType = $detectedMimeType;
    }

    $extensionByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($extensionByMime[$mimeType])) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
    }

    $width = (int)($imageInfo[0] ?? 0);
    $height = (int)($imageInfo[1] ?? 0);
    if ($width < 1 || $height < 1 || $width * $height > 25000000) {
        throw new InvalidArgumentException('Kích thước ảnh quá lớn.');
    }

    return $extensionByMime[$mimeType];
}

function review_remove_uploaded_images(array $imagePaths)
{
    $directory = __DIR__ . '/../media/image/reviews/';
    foreach ($imagePaths as $imagePath) {
        if (!review_image_is_valid_public_path($imagePath)) {
            continue;
        }

        $filename = basename($imagePath);
        $filePath = $directory . $filename;
        if (is_file($filePath) && !@unlink($filePath)) {
            error_log('Unable to remove uploaded review image: ' . $filename);
        }
    }
}

function review_store_uploaded_images($files)
{
    $uploads = review_normalize_image_uploads($files);
    if (!$uploads) {
        return [];
    }

    $directory = __DIR__ . '/../media/image/reviews/';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh đánh giá.');
    }
    if (!is_writable($directory)) {
        throw new RuntimeException('Thư mục lưu ảnh đánh giá không có quyền ghi.');
    }

    $storedImages = [];
    try {
        foreach ($uploads as $upload) {
            $temporaryPath = $upload['tmp_name'];
            if (!is_uploaded_file($temporaryPath)) {
                throw new InvalidArgumentException('Tệp ảnh tải lên không hợp lệ.');
            }

            $extension = review_validate_image_file($temporaryPath, $upload['size']);
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $targetPath = $directory . $filename;
            if (!move_uploaded_file($temporaryPath, $targetPath)) {
                throw new RuntimeException('Không thể lưu ảnh đánh giá.');
            }

            $storedImages[] = REVIEW_IMAGE_PUBLIC_PREFIX . $filename;
        }
    } catch (Throwable $e) {
        review_remove_uploaded_images($storedImages);
        throw $e;
    }

    return $storedImages;
}
