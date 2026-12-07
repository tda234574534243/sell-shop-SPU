<?php
require_once 'm_database.php';

class M_voucher extends M_database {
    public function __construct() {
        parent::__construct();
        $sql = "CREATE TABLE IF NOT EXISTS Vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            Code VARCHAR(100) NOT NULL,
            Description TEXT,
            DiscountPercent INT DEFAULT NULL,
            DiscountAmount DECIMAL(10,2) DEFAULT NULL,
            ValidFrom DATE DEFAULT NULL,
            ValidTo DATE DEFAULT NULL,
            Quantity INT DEFAULT NULL,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->setQuery($sql);
        $this->excuteQuery();
    }

    public function add($data) {
        $conn = $this->getConnection();
        
        // Validate required fields
        if (empty($data['Code'])) {
            error_log("Voucher add: Code is empty");
            return false;
        }
        
        // Build dynamic INSERT with only non-empty values
        $fields = ['Code', 'Description'];
        $values = [$data['Code'], $data['Description'] ?? ''];
        $types = 'ss';
        
        if (!empty($data['DiscountPercent'])) {
            $fields[] = 'DiscountPercent';
            $values[] = intval($data['DiscountPercent']);
            $types .= 'i';
        }
        if (!empty($data['DiscountAmount'])) {
            $fields[] = 'DiscountAmount';
            $values[] = floatval($data['DiscountAmount']);
            $types .= 'd';
        }
        if (!empty($data['ValidFrom'])) {
            $fields[] = 'ValidFrom';
            $values[] = $data['ValidFrom'];
            $types .= 's';
        }
        if (!empty($data['ValidTo'])) {
            $fields[] = 'ValidTo';
            $values[] = $data['ValidTo'];
            $types .= 's';
        }
        if (array_key_exists('Quantity', $data) && $data['Quantity'] !== null && $data['Quantity'] !== '') {
            $fields[] = 'Quantity';
            $values[] = intval($data['Quantity']);
            $types .= 'i';
        }
        
        $fieldStr = implode(', ', $fields);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $sql = "INSERT INTO Vouchers ($fieldStr) VALUES ($placeholders)";
        
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            error_log("Voucher add prepare error: " . $conn->error);
            return false;
        }
        
        // Bind params dynamically
        $stmt->bind_param($types, ...$values);
        $result = $stmt->execute();
        if (!$result) {
            error_log("Voucher add execute error: " . $stmt->error);
        }
        return $result;
    }

    public function update($id, $data) {
        $conn = $this->getConnection();
        
        // Validate required fields
        if (!$id || empty($data['Code'])) {
            error_log("Voucher update: Invalid ID or empty Code. ID=$id");
            return false;
        }
        
        // Build dynamic UPDATE with only non-empty values
        $updates = [];
        $values = [];
        $types = '';
        
        // Always update Code and Description
        $updates[] = 'Code = ?';
        $values[] = $data['Code'];
        $types .= 's';
        
        $updates[] = 'Description = ?';
        $values[] = $data['Description'] ?? '';
        $types .= 's';
        
        if (!empty($data['DiscountPercent'])) {
            $updates[] = 'DiscountPercent = ?';
            $values[] = intval($data['DiscountPercent']);
            $types .= 'i';
        } else {
            $updates[] = 'DiscountPercent = NULL';
        }
        
        if (!empty($data['DiscountAmount'])) {
            $updates[] = 'DiscountAmount = ?';
            $values[] = floatval($data['DiscountAmount']);
            $types .= 'd';
        } else {
            $updates[] = 'DiscountAmount = NULL';
        }
        
        if (!empty($data['ValidFrom'])) {
            $updates[] = 'ValidFrom = ?';
            $values[] = $data['ValidFrom'];
            $types .= 's';
        } else {
            $updates[] = 'ValidFrom = NULL';
        }
        
        if (!empty($data['ValidTo'])) {
            $updates[] = 'ValidTo = ?';
            $values[] = $data['ValidTo'];
            $types .= 's';
        } else {
            $updates[] = 'ValidTo = NULL';
        }
        
        if (array_key_exists('Quantity', $data) && $data['Quantity'] !== null && $data['Quantity'] !== '') {
            $updates[] = 'Quantity = ?';
            $values[] = intval($data['Quantity']);
            $types .= 'i';
        } else {
            $updates[] = 'Quantity = NULL';
        }
        
        // Add ID at the end
        $values[] = intval($id);
        $types .= 'i';
        
        $updateStr = implode(', ', $updates);
        $sql = "UPDATE Vouchers SET $updateStr WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            error_log("Voucher update prepare error: " . $conn->error);
            return false;
        }
        
        // Bind params dynamically
        $stmt->bind_param($types, ...$values);
        $result = $stmt->execute();
        if (!$result) {
            error_log("Voucher update execute error: " . $stmt->error . " SQL: " . $sql);
        }
        return $result;
    }

    public function delete($id) {
        $conn = $this->getConnection();
        
        if (!$id || !is_numeric($id)) {
            error_log("Voucher delete: Invalid ID. ID=$id");
            return false;
        }
        
        $stmt = $conn->prepare("DELETE FROM Vouchers WHERE id = ?");
        if ($stmt === false) {
            error_log("Voucher delete prepare error: " . $conn->error);
            return false;
        }
        $stmt->bind_param('i', $id);
        $result = $stmt->execute();
        if (!$result) {
            error_log("Voucher delete execute error: " . $stmt->error);
        }
        return $result;
    }

    public function getById($id) {
        $conn = $this->getConnection();
        
        if (!$id || !is_numeric($id)) {
            error_log("Voucher getById: Invalid ID. ID=$id");
            return null;
        }
        
        $stmt = $conn->prepare("SELECT * FROM Vouchers WHERE id = ?");
        if ($stmt === false) {
            error_log("Voucher getById prepare error: " . $conn->error);
            return null;
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            error_log("Voucher getById execute error: " . $stmt->error);
            return null;
        }
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function getByCode($code) {
        $conn = $this->getConnection();
        
        if (empty($code)) {
            error_log("Voucher getByCode: Code is empty");
            return null;
        }
        
        $stmt = $conn->prepare("SELECT * FROM Vouchers WHERE Code = ?");
        if ($stmt === false) {
            error_log("Voucher getByCode prepare error: " . $conn->error);
            return null;
        }
        $stmt->bind_param('s', $code);
        if (!$stmt->execute()) {
            error_log("Voucher getByCode execute error: " . $stmt->error);
            return null;
        }
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function getAll($limit = 50) {
        $conn = $this->getConnection();
        $limit = (int)$limit;
        
        if ($limit <= 0) {
            $limit = 50;
        }
        
        $stmt = $conn->prepare("SELECT * FROM Vouchers ORDER BY CreatedAt DESC LIMIT " . $limit);
        if ($stmt === false) {
            error_log("Voucher getAll prepare error: " . $conn->error);
            return null;
        }
        if (!$stmt->execute()) {
            error_log("Voucher getAll execute error: " . $stmt->error);
            return null;
        }
        return $stmt->get_result();
    }

    public function updateQuantity($id, $quantity) {
        $conn = $this->getConnection();
        
        if (!$id) {
            error_log("Voucher updateQuantity: Invalid ID");
            return false;
        }
        
        $quantity = intval($quantity);
        $stmt = $conn->prepare("UPDATE Vouchers SET Quantity = ? WHERE id = ?");
        if ($stmt === false) {
            error_log("Voucher updateQuantity prepare error: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param('ii', $quantity, $id);
        $result = $stmt->execute();
        
        if (!$result) {
            error_log("Voucher updateQuantity execute error: " . $stmt->error);
            return false;
        }
        
        return true;
    }

    public function validateCode($code, $today = null) {
        $voucher = $this->getByCode(trim((string)$code));
        if (!$voucher) {
            return [
                'valid' => false,
                'reason' => 'not_found',
                'message' => 'Mã giảm giá không tồn tại',
                'voucher' => null
            ];
        }

        $today = $today ?: date('Y-m-d');

        if (!empty($voucher['ValidFrom']) && $voucher['ValidFrom'] > $today) {
            return [
                'valid' => false,
                'reason' => 'not_started',
                'message' => 'Mã giảm giá chưa có hiệu lực',
                'voucher' => $voucher
            ];
        }

        if (!empty($voucher['ValidTo']) && $voucher['ValidTo'] < $today) {
            return [
                'valid' => false,
                'reason' => 'expired',
                'message' => 'Mã giảm giá đã hết hạn',
                'voucher' => $voucher
            ];
        }

        if ($voucher['Quantity'] !== null && intval($voucher['Quantity']) <= 0) {
            return [
                'valid' => false,
                'reason' => 'exhausted',
                'message' => 'Mã giảm giá đã hết',
                'voucher' => $voucher
            ];
        }

        return [
            'valid' => true,
            'reason' => null,
            'message' => 'Mã giảm giá hợp lệ',
            'voucher' => $voucher
        ];
    }

    public function consumeCode($code, $today = null) {
        $validation = $this->validateCode($code, $today);
        if (!$validation['valid']) {
            return $validation;
        }

        $voucher = $validation['voucher'];
        $conn = $this->getConnection();

        if ($voucher['Quantity'] !== null) {
            $stmt = $conn->prepare(
                "UPDATE Vouchers
                 SET Quantity = Quantity - 1
                 WHERE id = ? AND Quantity > 0
                   AND (ValidFrom IS NULL OR ValidFrom <= ?)
                   AND (ValidTo IS NULL OR ValidTo >= ?)"
            );
            if ($stmt === false) {
                return ['valid' => false, 'reason' => 'server_error', 'message' => 'Không thể sử dụng mã giảm giá', 'voucher' => null];
            }
            $today = $today ?: date('Y-m-d');
            $id = intval($voucher['id']);
            $stmt->bind_param('iss', $id, $today, $today);
            if (!$stmt->execute() || $stmt->affected_rows !== 1) {
                return ['valid' => false, 'reason' => 'exhausted', 'message' => 'Mã giảm giá đã hết hoặc không còn hiệu lực', 'voucher' => null];
            }
        } else {
            $stmt = $conn->prepare(
                "SELECT id FROM Vouchers
                 WHERE id = ? AND Quantity IS NULL
                   AND (ValidFrom IS NULL OR ValidFrom <= ?)
                   AND (ValidTo IS NULL OR ValidTo >= ?)"
            );
            if ($stmt === false) {
                return ['valid' => false, 'reason' => 'server_error', 'message' => 'Không thể sử dụng mã giảm giá', 'voucher' => null];
            }
            $today = $today ?: date('Y-m-d');
            $id = intval($voucher['id']);
            $stmt->bind_param('iss', $id, $today, $today);
            if (!$stmt->execute()) {
                return ['valid' => false, 'reason' => 'server_error', 'message' => 'Không thể sử dụng mã giảm giá', 'voucher' => null];
            }
            $result = $stmt->get_result();
            if (!$result || $result->num_rows !== 1) {
                return ['valid' => false, 'reason' => 'expired', 'message' => 'Mã giảm giá không còn hiệu lực', 'voucher' => null];
            }
        }

        return [
            'valid' => true,
            'reason' => null,
            'message' => 'Mã giảm giá hợp lệ',
            'voucher' => $voucher
        ];
    }
}

?>