<?php
require_once 'm_database.php';
require_once __DIR__ . '/../helper/review_images.php';

class M_comment extends M_database {
    public function __construct() {
        parent::__construct();
        // Ensure table exists
        $sql = "CREATE TABLE IF NOT EXISTS Comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            MaSP VARCHAR(20) NOT NULL,
            MaTK INT NOT NULL,
            Content TEXT,
            Rating TINYINT NULL,
            ImagePaths TEXT NULL,
            Hidden TINYINT(1) NOT NULL DEFAULT 0,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UpdatedAt TIMESTAMP NULL
        )";
        $this->setQuery($sql);
        if (!$this->excuteQuery()) {
            throw new RuntimeException('Không thể khởi tạo bảng đánh giá.');
        }

        $conn = $this->getConnection();
        $imageColumn = $conn->query("SHOW COLUMNS FROM Comments LIKE 'ImagePaths'");
        if ($imageColumn === false) {
            throw new RuntimeException('Không thể kiểm tra cấu trúc ảnh đánh giá.');
        }
        if ($imageColumn->num_rows === 0 && !$conn->query('ALTER TABLE Comments ADD COLUMN ImagePaths TEXT NULL')) {
            throw new RuntimeException('Không thể nâng cấp cấu trúc ảnh đánh giá.');
        }
    }

    public function productExists($MaSP) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SELECT 1 FROM Products WHERE MaSP = ? LIMIT 1");
        if ($stmt === false) {
            throw new RuntimeException('Không thể kiểm tra sản phẩm.');
        }

        $stmt->bind_param('s', $MaSP);
        if (!$stmt->execute()) {
            throw new RuntimeException('Không thể kiểm tra sản phẩm.');
        }

        $result = $stmt->get_result();
        return $result && $result->num_rows > 0;
    }

    public function userCanReview($MaSP, $MaTK) {
        $conn = $this->getConnection();
        $statusColumn = $conn->query("SHOW COLUMNS FROM HoaDon LIKE 'Status'");
        if ($statusColumn === false) {
            throw new RuntimeException('Không thể xác minh quyền đánh giá sản phẩm.');
        }
        $paidOrderCondition = $statusColumn->num_rows > 0
            ? "(hd.`Status` = 'Đã thanh toán' OR ls.State IN ('Đã giao', 'Đã giao hàng'))"
            : "ls.State IN ('Đã giao', 'Đã giao hàng')";

        $stmt = $conn->prepare("
            SELECT 1
            FROM LS_Mua ls
            JOIN HoaDon hd ON hd.MaHD = ls.MaHD
            WHERE ls.MaTK = ?
              AND ls.MaSP = ?
              AND $paidOrderCondition
              AND ls.State NOT IN ('Đã hủy', 'Thanh toán thất bại')
            LIMIT 1
        ");
        if ($stmt === false) {
            throw new RuntimeException('Không thể xác minh quyền đánh giá sản phẩm.');
        }

        $userId = (int)$MaTK;
        $stmt->bind_param('is', $userId, $MaSP);
        if (!$stmt->execute()) {
            throw new RuntimeException('Không thể xác minh quyền đánh giá sản phẩm.');
        }

        $result = $stmt->get_result();
        return $result && $result->num_rows > 0;
    }

    public function addComment($MaSP, $MaTK, $content, $rating = null, array $imagePaths = []) {
        if (
            !$this->productExists($MaSP)
            || !$this->userCanReview($MaSP, $MaTK)
            || $this->userHasComment($MaSP, $MaTK)
            || (trim($content) === '' && $rating === null)
            || ($rating !== null && ($rating < 1 || $rating > 5))
            || count($imagePaths) > 3
        ) {
            return false;
        }
        foreach ($imagePaths as $imagePath) {
            if (!review_image_is_valid_public_path($imagePath)) {
                return false;
            }
        }

        $imagePathsJson = json_encode($imagePaths, JSON_UNESCAPED_SLASHES);
        if ($imagePathsJson === false) {
            throw new RuntimeException('Không thể mã hóa ảnh đánh giá.');
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare("INSERT INTO Comments (MaSP, MaTK, Content, Rating, ImagePaths) VALUES (?, ?, ?, ?, ?)");
        if ($stmt === false) {
            throw new RuntimeException('Không thể tạo câu lệnh lưu đánh giá.');
        }
        $stmt->bind_param('sisis', $MaSP, $MaTK, $content, $rating, $imagePathsJson);
        return $stmt->execute();
    }

    public function userHasComment($MaSP, $MaTK) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM Comments WHERE MaSP = ? AND MaTK = ?");
        $stmt->bind_param('si', $MaSP, $MaTK);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            return intval($row['cnt']) > 0;
        }
        return false;
    }

    public function getCommentsByProduct($MaSP) {
        $conn = $this->getConnection();
        $avatarColumn = $conn->query("SHOW COLUMNS FROM Account LIKE 'Avatar'");
        $avatarField = $avatarColumn && $avatarColumn->num_rows > 0
            ? 'a.Avatar'
            : 'NULL AS Avatar';
        $stmt = $conn->prepare("SELECT c.*, a.TenTK, $avatarField FROM Comments c JOIN Account a ON a.MaTK = c.MaTK WHERE c.MaSP = ? ORDER BY c.CreatedAt DESC");
        if ($stmt === false) {
            error_log('Unable to prepare product comments query: ' . $conn->error);
            return false;
        }

        $stmt->bind_param('s', $MaSP);
        if (!$stmt->execute()) {
            error_log('Unable to load product comments: ' . $stmt->error);
            return false;
        }
        return $stmt->get_result();
    }

    public function getCommentById($id) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SELECT * FROM Comments WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function getAverageRating($MaSP) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SELECT AVG(Rating) as avgR, COUNT(Rating) as cnt FROM Comments WHERE MaSP = ? AND Hidden = 0 AND Rating BETWEEN 1 AND 5");
        $stmt->bind_param('s', $MaSP);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        return ['avg' => round($row['avgR'] ?? 0,1), 'count' => intval($row['cnt'])];
    }

    public function getUserRating($MaSP, $MaTK) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare("SELECT Rating FROM Comments WHERE MaSP = ? AND MaTK = ? ORDER BY CreatedAt DESC LIMIT 1");
        $stmt->bind_param('si', $MaSP, $MaTK);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) return $row['Rating'];
        return null;
    }

    public function editComment($id, $MaTK, $content, $rating = null, $isAdmin = false) {
        $conn = $this->getConnection();
        if (!$isAdmin) {
            $stmt = $conn->prepare("UPDATE Comments SET Content = ?, Rating = ?, UpdatedAt = CURRENT_TIMESTAMP WHERE id = ? AND MaTK = ?");
            $stmt->bind_param('siii', $content, $rating, $id, $MaTK);
        } else {
            $stmt = $conn->prepare("UPDATE Comments SET Content = ?, Rating = ?, UpdatedAt = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param('sii', $content, $rating, $id);
        }
        return $stmt->execute();
    }

    public function deleteComment($id, $MaTK = null, $isAdmin = false) {
        $conn = $this->getConnection();
        if ($isAdmin) {
            $stmt = $conn->prepare("DELETE FROM Comments WHERE id = ?");
            $stmt->bind_param('i', $id);
        } else {
            $stmt = $conn->prepare("DELETE FROM Comments WHERE id = ? AND MaTK = ?");
            $stmt->bind_param('ii', $id, $MaTK);
        }
        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    public function setHidden($id, $MaTK, $hidden = 1, $isAdmin = false) {
        $conn = $this->getConnection();
        if ($isAdmin) {
            $stmt = $conn->prepare("UPDATE Comments SET Hidden = ? WHERE id = ?");
            $stmt->bind_param('ii', $hidden, $id);
        } else {
            $stmt = $conn->prepare("UPDATE Comments SET Hidden = ? WHERE id = ? AND MaTK = ?");
            $stmt->bind_param('iii', $hidden, $id, $MaTK);
        }
        return $stmt->execute();
    }
}

?>
