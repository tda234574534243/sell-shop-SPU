<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['levelID']) || $_SESSION['levelID'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../model/m_pagebuilder.php';
$m = new M_pagebuilder();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pageSlug = $_POST['pageSlug'] ?? $_GET['pageSlug'] ?? '';

header('Content-Type: application/json');

try {
    if ($pageSlug !== '' && !preg_match('/^[a-zA-Z0-9_-]+$/', $pageSlug)) {
        echo json_encode(['success' => false, 'message' => 'Page slug không hợp lệ']);
        exit;
    }

    switch ($action) {
        // ========== PAGE MANAGEMENT ==========
        case 'getPages':
            $pages = $m->getAllPages();
            echo json_encode(['success' => true, 'pages' => $pages]);
            break;
            
        case 'getPage':
            $page = $m->getPage($pageSlug);
            if ($page) {
                echo json_encode(['success' => true, 'page' => $page]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Page not found']);
            }
            break;
            
        case 'createPage':
            $title = trim($_POST['title'] ?? '');
            $slug = trim($_POST['slug'] ?? '');

            if ($title === '' || $slug === '') {
                echo json_encode(['success' => false, 'message' => 'Tên trang và slug là bắt buộc']);
                break;
            }
            if (mb_strlen($title) > 120) {
                echo json_encode(['success' => false, 'message' => 'Tên trang không được vượt quá 120 ký tự']);
                break;
            }
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
                echo json_encode(['success' => false, 'message' => 'Slug chỉ được chứa chữ cái, số, gạch ngang và gạch dưới']);
                break;
            }
            
            $result = $m->createPage($slug, $title);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Tạo trang mới thành công' : 'Không thể tạo trang; slug có thể đã tồn tại'
            ]);
            break;
            
        case 'updatePageTitle':
            $title = trim($_POST['title'] ?? '');
            if ($title === '' || mb_strlen($title) > 120) {
                echo json_encode(['success' => false, 'message' => 'Tên trang phải có từ 1 đến 120 ký tự']);
                break;
            }
            
            $result = $m->updatePageTitle($pageSlug, $title);
            echo json_encode(['success' => $result, 'message' => $result ? 'Đã cập nhật tên trang' : 'Không tìm thấy trang']);
            break;
            
        case 'deletePage':
            if (!$pageSlug) {
                echo json_encode(['success' => false, 'message' => 'pageSlug không hợp lệ']);
                break;
            }
            // validate pageSlug
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $pageSlug)) {
                echo json_encode(['success' => false, 'message' => 'Invalid pageSlug']);
                break;
            }
            
            if ($pageSlug === 'homepage') {
                echo json_encode(['success' => false, 'message' => 'Không thể xóa trang chủ']);
                break;
            }
            
            $result = $m->deletePage($pageSlug);
            echo json_encode(['success' => $result, 'message' => $result ? 'Xóa trang thành công' : 'Lỗi khi xóa trang']);
            break;
            
        // ========== BLOCK MANAGEMENT ==========
        case 'getBlocks':
            $blocks = $m->getBlocks($pageSlug);
            echo json_encode(['success' => true, 'blocks' => $blocks]);
            break;
            
        case 'addBlock':
            $type = $_POST['type'] ?? '';
            $section = $_POST['section'] ?? 'center';
            $data = json_decode($_POST['data'] ?? '{}', true);
            
            if (!$type) {
                echo json_encode(['success' => false, 'message' => 'Block type required']);
                break;
            }
            if (!is_array($data)) {
                echo json_encode(['success' => false, 'message' => 'Dữ liệu block không hợp lệ']);
                break;
            }
            
            $beforePage = $m->getPage($pageSlug);
            $blockId = $m->addBlock($pageSlug, $type, $data, $section);
            $success = $blockId !== false;
            $historySaved = $success && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'addBlock', 'Thêm block ' . $type, $beforePage)
                : false;
            echo json_encode([
                'success' => $success,
                'blockId' => $blockId,
                'historySaved' => $historySaved,
                'message' => $success ? 'Đã thêm block' : 'Không thể thêm block; hãy kiểm tra loại block và khu vực'
            ]);
            break;

        case 'duplicateBlock':
            $blockId = $_POST['blockId'] ?? '';
            if ($blockId === '') {
                echo json_encode(['success' => false, 'message' => 'Block ID required']);
                break;
            }

            $beforePage = $m->getPage($pageSlug);
            $duplicateId = $m->duplicateBlock($pageSlug, $blockId);
            $success = $duplicateId !== false;
            $historySaved = $success && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'duplicateBlock', 'Nhân bản block', $beforePage)
                : false;
            echo json_encode([
                'success' => $success,
                'blockId' => $duplicateId,
                'historySaved' => $historySaved,
                'message' => $success ? 'Đã nhân bản block' : 'Không tìm thấy block để nhân bản'
            ]);
            break;

        case 'addBlockPattern':
            $patternKey = $_POST['pattern'] ?? '';
            $beforePage = $m->getPage($pageSlug);
            $blockCount = $m->addBlockPattern($pageSlug, $patternKey);
            $success = $blockCount !== false;
            $historySaved = $success && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'addBlockPattern', 'Chèn bố cục mẫu', $beforePage)
                : false;
            echo json_encode([
                'success' => $success,
                'blockCount' => $success ? $blockCount : 0,
                'historySaved' => $historySaved,
                'message' => $success ? 'Đã chèn bố cục mẫu' : 'Bố cục mẫu không hợp lệ hoặc không thể chèn'
            ]);
            break;
            
        case 'updateBlock':
            $blockId = $_POST['blockId'] ?? '';
            $data = json_decode($_POST['data'] ?? '{}', true);
            
            if (!$blockId) {
                echo json_encode(['success' => false, 'message' => 'Block ID required']);
                break;
            }
            if (!is_array($data)) {
                echo json_encode(['success' => false, 'message' => 'Dữ liệu block không hợp lệ']);
                break;
            }
            
            $beforePage = $m->getPage($pageSlug);
            $result = $m->updateBlock($pageSlug, $blockId, $data);
            $historySaved = $result && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'updateBlock', 'Cập nhật block', $beforePage)
                : false;
            echo json_encode([
                'success' => $result,
                'historySaved' => $historySaved,
                'message' => $result ? 'Đã cập nhật block' : 'Không tìm thấy block hoặc dữ liệu không hợp lệ'
            ]);
            break;
            
        case 'deleteBlock':
            $blockId = $_POST['blockId'] ?? '';
            if (!$blockId) {
                echo json_encode(['success' => false, 'message' => 'Block ID required']);
                break;
            }
            
            $beforePage = $m->getPage($pageSlug);
            $result = $m->deleteBlock($pageSlug, $blockId);
            $historySaved = $result && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'deleteBlock', 'Xóa block', $beforePage)
                : false;
            echo json_encode([
                'success' => $result,
                'historySaved' => $historySaved,
                'message' => $result ? 'Đã xóa block' : 'Không tìm thấy block'
            ]);
            break;
            
        case 'reorderBlocks':
            $blockOrder = $_POST['blockOrder'] ?? [];
            if (!is_array($blockOrder)) {
                $blockOrder = json_decode($blockOrder, true);
            }
            
            if (!$blockOrder) {
                echo json_encode(['success' => false, 'message' => 'Block order required']);
                break;
            }
            
            $beforePage = $m->getPage($pageSlug);
            $result = $m->reorderBlocks($pageSlug, $blockOrder);
            $historySaved = $result && $beforePage
                ? $m->recordHistoryTransition($pageSlug, 'reorderBlocks', 'Sắp xếp blocks', $beforePage)
                : false;
            echo json_encode([
                'success' => $result,
                'historySaved' => $historySaved,
                'message' => $result ? 'Đã lưu thứ tự blocks' : 'Thứ tự block không hợp lệ'
            ]);
            break;
            
        case 'uploadImage':
            // Ensure upload directory exists
            $uploadDir = __DIR__ . '/../media/image/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            if (!isset($_FILES['image']) || $_FILES['image']['error'] != 0) {
                echo json_encode(['success' => false, 'message' => 'Upload lỗi']);
                break;
            }
            
            $file = $_FILES['image'];
            if ($file['size'] > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'File quá lớn (max 5MB)']);
                break;
            }

            $imageInfo = @getimagesize($file['tmp_name']);
            $extensionByMime = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ];
            $mimeType = $imageInfo['mime'] ?? '';
            if (!$imageInfo || !isset($extensionByMime[$mimeType])) {
                echo json_encode(['success' => false, 'message' => 'Chỉ hỗ trợ JPG, PNG, GIF, WebP']);
                break;
            }
            
            $ext = $extensionByMime[$mimeType];
            $filename = 'img_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $imageUrl = '/sell-shop-SPU/media/image/uploads/' . $filename;
                echo json_encode(['success' => true, 'imageUrl' => $imageUrl, 'filename' => $filename]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không thể lưu file']);
            }
            break;
            
        case 'updatePageStatus':
            $status = $_POST['status'] ?? '';
            if (!$pageSlug || !$status) {
                echo json_encode(['success' => false, 'message' => 'Missing pageSlug or status']);
                break;
            }
            
            $result = $m->updatePageStatus($pageSlug, $status);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Cập nhật trạng thái thành công' : 'Trạng thái không hợp lệ hoặc không tìm thấy trang'
            ]);
            break;
            
        case 'saveHistory':
            $action = $_POST['historyAction'] ?? 'save';
            $description = $_POST['description'] ?? '';
            $result = $m->saveHistory($pageSlug, $action, $description);
            echo json_encode(['success' => $result]);
            break;
            
        case 'undo':
            $result = $m->undo($pageSlug);
            echo json_encode(['success' => $result]);
            break;
            
        case 'redo':
            $result = $m->redo($pageSlug);
            echo json_encode(['success' => $result]);
            break;
            
        case 'getHistoryState':
            $state = $m->getHistoryState($pageSlug);
            echo json_encode(['success' => true, 'state' => $state]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    error_log('Page Builder API error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Không thể xử lý yêu cầu Page Builder']);
}
?>
