<?php
session_start();
require_once '../model/m_comment.php';
require_once __DIR__ . '/../helper/review_images.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$productValue = $_POST['MaSP'] ?? $_GET['MaSP'] ?? '';
$product = is_string($productValue) ? trim($productValue) : '';
$redirectToProduct = $product !== ''
    ? '../product_detail.php?id=' . rawurlencode($product)
    : '../index.php';
$id = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : null);

$model = new M_comment();
$userId = $_SESSION['user_id'] ?? null;
$isAdmin = (isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1);

switch ($action) {
    case 'add':
        if (!$userId) { header('Location: ../signIn.php'); exit; }
        $uploadedImages = [];
        $redirectToProduct .= '#write-review';
        if ($product === '') {
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => 'Không tìm thấy sản phẩm cần đánh giá.',
                'type' => 'error',
                'duration' => 4000
            ];
            header('Location: ../index.php', true, 303);
            exit;
        }

        try {
            if (!$model->productExists($product)) {
                $_SESSION['toast'] = [
                    'title' => 'Lỗi',
                    'message' => 'Không tìm thấy sản phẩm cần đánh giá.',
                    'type' => 'error',
                    'duration' => 4000
                ];
                header('Location: ../index.php', true, 303);
                exit;
            }

            if (!$model->userCanReview($product, $userId)) {
                $_SESSION['toast'] = [
                    'title' => 'Chưa đủ điều kiện',
                    'message' => 'Chỉ khách hàng đã thanh toán hoặc đã nhận sản phẩm mới được đánh giá.',
                    'type' => 'error',
                    'duration' => 5000
                ];
                header('Location: ' . $redirectToProduct, true, 303);
                exit;
            }

            if ($model->userHasComment($product, $userId)) {
                $_SESSION['toast'] = [
                    'title' => 'Lỗi',
                    'message' => 'Bạn đã đánh giá/bình luận sản phẩm này rồi.',
                    'type' => 'error',
                    'duration' => 4000
                ];
                header('Location: ' . $redirectToProduct, true, 303);
                exit;
            }

            $contentValue = $_POST['Content'] ?? '';
            $ratingValue = $_POST['Rating'] ?? '';
            if (!is_string($contentValue) || !is_string($ratingValue)) {
                throw new InvalidArgumentException('Nội dung đánh giá không hợp lệ.');
            }

            $content = trim($contentValue);
            $ratingValue = trim($ratingValue);
            if ($ratingValue !== '' && !preg_match('/^[1-5]$/', $ratingValue)) {
                throw new InvalidArgumentException('Số sao phải nằm trong khoảng 1 đến 5.');
            }
            $rating = $ratingValue === '' ? null : (int)$ratingValue;
            if ($content === '' && $rating === null) {
                throw new InvalidArgumentException('Hãy nhập bình luận hoặc chọn số sao.');
            }

            $uploadedImages = review_store_uploaded_images($_FILES['ReviewImages'] ?? null);
            if (!$model->addComment($product, $userId, $content, $rating, $uploadedImages)) {
                throw new RuntimeException('Không thể lưu đánh giá.');
            }

            $_SESSION['toast'] = [
                'title' => 'Thành công',
                'message' => 'Đánh giá của bạn đã được gửi.',
                'type' => 'success',
                'duration' => 3500
            ];
            $redirectToProduct = '../product_detail.php?id=' . rawurlencode($product) . '#review-list';
        } catch (InvalidArgumentException $e) {
            review_remove_uploaded_images($uploadedImages);
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => $e->getMessage(),
                'type' => 'error',
                'duration' => 4000
            ];
        } catch (RuntimeException $e) {
            review_remove_uploaded_images($uploadedImages);
            error_log('Comment submit failed: ' . $e->getMessage());
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => 'Không thể gửi đánh giá lúc này. Vui lòng thử lại.',
                'type' => 'error',
                'duration' => 4000
            ];
        }

        header('Location: ' . $redirectToProduct, true, 303);
        exit;

    case 'edit':
        if (!$userId) { header('Location: ../signIn.php'); exit; }
        $comment = $model->getCommentById($id);
        if (!$comment) {
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => 'Không tìm thấy đánh giá cần chỉnh sửa.',
                'type' => 'error',
                'duration' => 4000
            ];
            header('Location: ../index.php', true, 303);
            exit;
        }
        $product = $comment['MaSP'];
        $redirectToProduct = '../product_detail.php?id=' . rawurlencode($product) . '#review-' . (int)$id;
        if (!$isAdmin && !$model->userCanReview($product, $userId)) {
            $_SESSION['toast'] = [
                'title' => 'Không đủ điều kiện',
                'message' => 'Chỉ khách hàng đã mua sản phẩm mới được chỉnh sửa đánh giá.',
                'type' => 'error',
                'duration' => 4000
            ];
            header('Location: ' . $redirectToProduct, true, 303);
            exit;
        }
        $contentValue = $_POST['Content'] ?? '';
        $ratingValue = $_POST['Rating'] ?? '';
        if (!is_string($contentValue) || !is_string($ratingValue)) {
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => 'Nội dung đánh giá không hợp lệ.',
                'type' => 'error',
                'duration' => 4000
            ];
            header('Location: ' . $redirectToProduct, true, 303);
            exit;
        }

        $content = trim($contentValue);
        $ratingValue = trim($ratingValue);
        if (($ratingValue !== '' && !preg_match('/^[1-5]$/', $ratingValue)) || ($content === '' && $ratingValue === '')) {
            $_SESSION['toast'] = [
                'title' => 'Lỗi',
                'message' => 'Hãy nhập bình luận hoặc chọn số sao từ 1 đến 5.',
                'type' => 'error',
                'duration' => 4000
            ];
            header('Location: ' . $redirectToProduct, true, 303);
            exit;
        }

        $rating = $ratingValue === '' ? null : (int)$ratingValue;
        $ok = $model->editComment($id, $userId, $content, $rating, $isAdmin);
        $_SESSION['toast'] = $ok
            ? ['title' => 'Đã cập nhật', 'message' => 'Đánh giá của bạn đã được cập nhật.', 'type' => 'success', 'duration' => 3500]
            : ['title' => 'Lỗi', 'message' => 'Không thể cập nhật đánh giá.', 'type' => 'error', 'duration' => 4000];
        header('Location: ' . $redirectToProduct, true, 303);
        exit;

    case 'delete':
        if (!$userId) { header('Location: ../signIn.php'); exit; }
        $redirectToProduct .= '#review-list';
        $comment = $model->getCommentById($id);
        $ok = $model->deleteComment($id, $userId, $isAdmin);
        if ($ok && $comment) {
            review_remove_uploaded_images(review_decode_image_paths($comment['ImagePaths'] ?? null));
        }
        header('Location: ' . $redirectToProduct, true, 303);
        exit;

    case 'hide':
        if (!$userId) { header('Location: ../signIn.php'); exit; }
        $redirectToProduct .= '#review-list';
        // ensure the actor can hide/unhide: owner or admin
        $comment = $model->getCommentById($id);
        if (!$comment) { header('Location: ' . $redirectToProduct, true, 303); exit; }
        $hidden = isset($_POST['hidden']) ? intval($_POST['hidden']) : 1;
        if ($isAdmin || ($comment['MaTK'] == $userId)) {
            $ok = $model->setHidden($id, $userId, $hidden, $isAdmin);
        }
        header('Location: ' . $redirectToProduct, true, 303);
        exit;

    default:
        header('Location: ../index.php'); exit;
}

?>
