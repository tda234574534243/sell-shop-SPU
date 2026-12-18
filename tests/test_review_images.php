<?php
require_once __DIR__ . '/../helper/review_images.php';

function assertReviewImages($label, $condition)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$imageFile = tempnam(sys_get_temp_dir(), 'review-image-test-');
if ($imageFile === false) {
    throw new RuntimeException('Unable to create a temporary image fixture.');
}

try {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true);
    if ($png === false || file_put_contents($imageFile, $png) === false) {
        throw new RuntimeException('Unable to write the temporary image fixture.');
    }

    assertReviewImages(
        'A valid PNG should pass MIME and image-header validation.',
        review_validate_image_file($imageFile, strlen($png)) === 'png'
    );

    $oversizedRejected = false;
    try {
        review_validate_image_file($imageFile, REVIEW_IMAGE_MAX_SIZE + 1);
    } catch (InvalidArgumentException $e) {
        $oversizedRejected = true;
    }
    assertReviewImages('Images larger than the configured maximum should be rejected.', $oversizedRejected);

    file_put_contents($imageFile, 'not an image');
    $invalidImageRejected = false;
    try {
        review_validate_image_file($imageFile, filesize($imageFile));
    } catch (InvalidArgumentException $e) {
        $invalidImageRejected = true;
    }
    assertReviewImages('Non-image uploads should be rejected.', $invalidImageRejected);

    assertReviewImages(
        'An empty multiple-file input should produce no uploads.',
        review_normalize_image_uploads([
            'name' => [''],
            'tmp_name' => [''],
            'error' => [UPLOAD_ERR_NO_FILE],
            'size' => [0]
        ]) === []
    );

    $tooManyRejected = false;
    try {
        review_normalize_image_uploads([
            'name' => ['', '', '', ''],
            'tmp_name' => ['', '', '', ''],
            'error' => [UPLOAD_ERR_NO_FILE, UPLOAD_ERR_NO_FILE, UPLOAD_ERR_NO_FILE, UPLOAD_ERR_NO_FILE],
            'size' => [0, 0, 0, 0]
        ]);
    } catch (InvalidArgumentException $e) {
        $tooManyRejected = true;
    }
    assertReviewImages('More than three selected images should be rejected.', $tooManyRejected);

    $validPath = REVIEW_IMAGE_PUBLIC_PREFIX . str_repeat('a', 32) . '.png';
    assertReviewImages(
        'Only generated review-image paths should be rendered.',
        review_decode_image_paths(json_encode([$validPath, 'javascript:alert(1)'])) === [$validPath]
    );

    echo "Review image tests passed.\n";
} finally {
    if (file_exists($imageFile)) {
        unlink($imageFile);
    }
}
