<?php
    include_once("m_database.php");
    $db = new M_database();
    class M_hoadon extends M_database
    {
       public function thanhToan($maTK, $sotien)
       {
           $this->setQuery("INSERT INTO HoaDon (MaTK, SoTien) VALUES ('$maTK', '$sotien')");
           return $this->excuteQuery();
       }

       /**
        * Create a new invoice (HoaDon) with optional status.
        * Returns inserted MaHD on success, or false on error.
        */
       public function createHoaDon($maTK, $sotien, $status = 'Chờ thanh toán') {
           try {
               $columns = $this->conn->query("SHOW COLUMNS FROM HoaDon LIKE 'Status'");
               if ($columns === false) {
                   return false;
               }

               if ($columns->num_rows === 0) {
                   $this->setQuery("ALTER TABLE HoaDon ADD COLUMN `Status` VARCHAR(50) DEFAULT 'Chờ thanh toán'");
                   if ($this->excuteQuery() === false) {
                       return false;
                   }
               }

               $maTK = $this->real_escape_string($maTK);
               $sotien = $this->real_escape_string($sotien);
               $status = $this->real_escape_string($status);

               $this->setQuery("INSERT INTO HoaDon (MaTK, SoTien, `Status`) VALUES ('$maTK', '$sotien', '$status')");
               $res = $this->excuteQuery();
               if ($res === false) {
                   return false;
               }
               return $this->conn->insert_id;
           } catch (Throwable $e) {
               error_log('[orders] Failed to create invoice: ' . $e->getMessage());
               return false;
           }
       }

       /**
        * Update the Status field for an invoice.
        */
       public function updateStatus($maHD, $status) {
           $maHD = $this->real_escape_string($maHD);
           $status = $this->real_escape_string($status);
           $this->setQuery("UPDATE HoaDon SET `Status` = '$status', NgayThanhToan = NOW() WHERE MaHD = '$maHD'");
           return $this->excuteQuery();
       }

       public function applyVnpayResult($maHD, $amountMinor, $responseCode, $transactionStatus) {
           if (!ctype_digit((string)$maHD) || !ctype_digit((string)$amountMinor)) {
               return ['result' => 'invalid_input'];
           }

           $conn = $this->getConnection();
           if (!$conn->begin_transaction()) {
               return ['result' => 'server_error'];
           }

           try {
               $stmt = $conn->prepare("SELECT SoTien, `Status` FROM HoaDon WHERE MaHD = ? FOR UPDATE");
               if (!$stmt) {
                   throw new RuntimeException($conn->error);
               }
               $orderId = (int)$maHD;
               $stmt->bind_param('i', $orderId);
               if (!$stmt->execute()) {
                   throw new RuntimeException($stmt->error);
               }
               $order = $stmt->get_result()->fetch_assoc();
               if (!$order) {
                   $conn->rollback();
                   return ['result' => 'not_found'];
               }

               $expectedMinor = (int)round((float)$order['SoTien'] * 100);
               if ($expectedMinor !== (int)$amountMinor) {
                   $conn->rollback();
                   return ['result' => 'invalid_amount'];
               }

               if (($order['Status'] ?? '') !== 'Chờ thanh toán') {
                   $conn->commit();
                   return [
                       'result' => 'already_confirmed',
                       'paid' => ($order['Status'] === 'Đã thanh toán')
                   ];
               }

               $paid = ($responseCode === '00' && $transactionStatus === '00');
               $newStatus = $paid ? 'Đã thanh toán' : 'Thanh toán thất bại';
               $itemStatus = $paid ? 'Đang chuẩn bị hàng' : 'Thanh toán thất bại';

               $updateOrder = $conn->prepare("UPDATE HoaDon SET `Status` = ?, NgayThanhToan = NOW() WHERE MaHD = ?");
               if (!$updateOrder) {
                   throw new RuntimeException($conn->error);
               }
               $updateOrder->bind_param('si', $newStatus, $orderId);
               if (!$updateOrder->execute() || $updateOrder->affected_rows !== 1) {
                   throw new RuntimeException($updateOrder->error ?: 'Order status was not updated');
               }

               $updateItems = $conn->prepare("UPDATE LS_Mua SET State = ?, NgayMua = NgayMua WHERE MaHD = ?");
               if (!$updateItems) {
                   throw new RuntimeException($conn->error);
               }
               $updateItems->bind_param('si', $itemStatus, $orderId);
               if (!$updateItems->execute()) {
                   throw new RuntimeException($updateItems->error);
               }

               if (!$conn->commit()) {
                   throw new RuntimeException($conn->error);
               }
               return ['result' => 'confirmed', 'paid' => $paid];
           } catch (Throwable $e) {
               $conn->rollback();
               error_log('[vnpay] Failed to update invoice: ' . $e->getMessage());
               return ['result' => 'server_error'];
           }
       }

        public function getHoaDon($maHD)
        {
            $this->setQuery("SELECT * FROM HoaDon WHERE MaHD = '$maHD'");
            return $this->excuteQuery();
        }

        public function getAllHoaDon()
        {
            $this->setQuery("SELECT * FROM HoaDon");
            return $this->excuteQuery();
        }

        public function getHoaDonByMaTK($maTK)
        {
            $this->setQuery("SELECT * FROM HoaDon WHERE MaTK = '$maTK'");
            return $this->excuteQuery();
        }

        public function getLastHoaDon()
        {
            $this->setQuery("SELECT * FROM HoaDon ORDER BY MaHD DESC LIMIT 1");
            return $this->excuteQuery();
        }

            /**
             * Ensure the table tracking user-hidden invoices exists.
             */
            protected function ensureUserHiddenTable()
            {
                $this->setQuery("CREATE TABLE IF NOT EXISTS User_Hidden_HoaDon (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    MaHD INT NOT NULL,
                    MaTK INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uniq_mahd_matk (MaHD, MaTK)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $this->excuteQuery();
            }

            /**
             * Mark an invoice as hidden for a specific user (soft-delete for user view).
             */
            public function hideForUser($maHD, $maTK)
            {
                $this->ensureUserHiddenTable();
                $maHD = $this->real_escape_string($maHD);
                $maTK = $this->real_escape_string($maTK);
                $this->setQuery("INSERT INTO User_Hidden_HoaDon (MaHD, MaTK) VALUES ('$maHD', '$maTK') ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP");
                return $this->excuteQuery();
            }

            public function unhideForUser($maHD, $maTK)
            {
                $this->ensureUserHiddenTable();
                $maHD = $this->real_escape_string($maHD);
                $maTK = $this->real_escape_string($maTK);
                $this->setQuery("DELETE FROM User_Hidden_HoaDon WHERE MaHD = '$maHD' AND MaTK = '$maTK'");
                return $this->excuteQuery();
            }

            public function isHiddenForUser($maHD, $maTK)
            {
                $this->ensureUserHiddenTable();
                $maHD = $this->real_escape_string($maHD);
                $maTK = $this->real_escape_string($maTK);
                $this->setQuery("SELECT 1 FROM User_Hidden_HoaDon WHERE MaHD = '$maHD' AND MaTK = '$maTK' LIMIT 1");
                $r = $this->excuteQuery();
                return ($r && $r->num_rows > 0);
            }

            /**
             * Get invoices for a user excluding those the user hid.
             */
            public function getVisibleHoaDonByMaTK($maTK)
            {
                $this->ensureUserHiddenTable();
                $maTK = $this->real_escape_string($maTK);
                $q = "SELECT h.* FROM HoaDon h LEFT JOIN User_Hidden_HoaDon uh ON uh.MaHD = h.MaHD AND uh.MaTK = '$maTK' WHERE h.MaTK = '$maTK' AND uh.id IS NULL ORDER BY h.MaHD DESC";
                $this->setQuery($q);
                return $this->excuteQuery();
            }

        /**
         * Xóa hóa đơn theo MaHD
         */
        public function deleteHoaDon($maHD)
        {
            $this->setQuery("DELETE FROM HoaDon WHERE MaHD = '$maHD'");
            return $this->excuteQuery();
        }
    }
?>