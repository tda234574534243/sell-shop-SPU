<?php include('template/head.php') ?>
<?php include('template/header.php') ?>
<?php include('template/toastMess.php') ?>

<style>
    /* Mobile-first responsive design for user profile */
    body {
        font-family: Inter, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 0;
        background: transparent;
    }

    .main__container {
        max-width: 100%;
        margin: 16px;
        padding: 16px;
        border-radius: 12px;
    }
    @media screen and (min-width: 768px) {
        .main__container {
            max-width: 920px;
            margin: 36px auto;
            padding: 28px;
        }
    }

    h2 {
        color: #e6eef9;
        border-bottom: 2px solid rgba(99,102,241,0.3);
        padding-bottom: 12px;
        margin-bottom: 20px;
        margin-top: 24px;
        font-size: 1.3rem;
        font-weight: 600;
    }
    h2:first-of-type { margin-top: 0; }

    h3 {
        color: #cbd5e1;
        font-size: 1rem;
        font-weight: 600;
        margin: 16px 0 12px 0;
    }

    label {
        display: block;
        color: #cbd5e1;
        font-size: 0.95rem;
        font-weight: 500;
        margin-bottom: 8px;
        margin-top: 12px;
    }

    form input[type="text"],
    form input[type="email"],
    form input[type="password"],
    form textarea,
    form input[type="file"] {
        width: 100%;
        padding: 10px 12px;
        margin-bottom: 12px;
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 8px;
        transition: border 0.18s ease, box-shadow 0.18s ease;
        background: rgba(15,23,42,0.45);
        color: #e6eef9;
        font-size: 16px;
        box-sizing: border-box;
    }

    @media screen and (max-width: 640px) {
        form input[type="text"],
        form input[type="email"],
        form input[type="password"],
        form textarea,
        form input[type="file"] {
            padding: 14px 14px;
            font-size: 16px;
            min-height: 48px;
            border-radius: 10px;
        }
    }

    /* Visually mute readonly email field to indicate non-editable */
    input.readonly-muted {
        opacity: 0.6;
        background: rgba(255,255,255,0.02);
        color: #bfcfe8;
        cursor: not-allowed;
        pointer-events: none;
    }

    form input:focus,
    form textarea:focus {
        border-color: rgba(99,102,241,0.9);
        outline: none;
        box-shadow: 0 0 0 2px rgba(99,102,241,0.15);
    }

    form button {
        min-height: 44px;
        padding: 10px 18px;
        background-color: linear-gradient(90deg,#6366f1,#4f46e5);
        color: white;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: background 0.18s ease, transform 0.08s ease;
        box-shadow: 0 6px 18px rgba(20,20,40,0.25);
        font-size: 16px;
        font-weight: 500;
        width: auto;
    }

    @media screen and (max-width: 640px) {
        form button {
            width: 100%;
            min-height: 48px;
            padding: 14px 20px;
            font-size: 16px;
        }
    }

    form button:hover { transform: translateY(-1px); }

    /* Profile Grid - Single column on mobile, 2 cols on desktop */
    .profile-grid {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    @media screen and (min-width: 768px) {
        .profile-grid {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 24px;
            align-items: start;
        }
    }

    .avatar-box {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .avatar-box img {
        width: 100%;
        max-width: 140px;
        height: auto;
        aspect-ratio: 1;
        object-fit: cover;
        border-radius: 12px;
        border: 1px solid rgba(255,255,255,0.04);
    }
    @media screen and (max-width: 640px) {
        .avatar-box img {
            max-width: 120px;
        }
    }

    .profile-card { padding: 0; background: transparent; border-radius: 10px; }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        display: none;
    }

    table th, table td {
        text-align: left;
        padding: 10px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        color: #dbeafe;
    }

    table th {
        background-color: rgba(255,255,255,0.02);
        color: #c7d2fe;
    }

    table tr:hover {
        background-color: rgba(255,255,255,0.02);
    }

    /* Mobile card-based order display */
    .orders-wrap {
        max-height: none;
        overflow-y: visible;
        border-radius: 0;
        padding: 0;
    }
    .order-card {
        background: rgba(99,102,241,0.08);
        border: 1px solid rgba(99,102,241,0.2);
        border-left: 4px solid rgba(99,102,241,0.6);
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .order-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }
    .order-card-title {
        font-weight: 600;
        color: #cbd5e1;
        font-size: 0.95rem;
    }
    .order-card-date {
        color: #94a3b8;
        font-size: 0.85rem;
    }
    .order-card-items {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .order-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255,255,255,0.02);
        font-size: 0.9rem;
    }
    .order-item-left {
        flex: 1;
    }
    .order-item-name {
        color: #dbeafe;
        font-weight: 500;
        margin-bottom: 4px;
    }
    .order-item-qty {
        color: #94a3b8;
        font-size: 0.85rem;
    }
    .order-item-right {
        text-align: right;
        color: #a5f3fc;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
    }
    .order-status {
        color: #a5f3fc;
        font-size: 0.85rem;
    }
    .order-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        margin-top: 12px;
        border-top: 1px solid rgba(99,102,241,0.3);
        font-weight: 600;
        color: #e0e7ff;
    }
    .empty-note {
        color: #94a3b8;
        font-size: 0.95rem;
        padding: 20px 16px;
        text-align: center;
        background: rgba(30,41,59,0.5);
        border-radius: 10px;
        border: 1px dashed rgba(255,255,255,0.05);
    }

    @media screen and (max-width: 600px) {
        .main__container { padding: 20px; }
        table, thead, tbody, th, td, tr { display: block; }
        table tr { margin-bottom: 15px; background: transparent; padding: 10px; border-radius: 8px; }
        table td { text-align: right; padding-left: 50%; position: relative; }
        table td::before { content: attr(data-label); position: absolute; left: 10px; width: 45%; font-weight: bold; text-align: left; }
    }
</style>

<style>
.profile-page {
    width: min(1180px, calc(100% - 32px));
    margin: 32px auto 48px;
}
.profile-hero,
.profile-shell,
.order-card {
    border: 1px solid rgba(148, 163, 184, 0.12);
    background: linear-gradient(145deg, rgba(30, 41, 59, 0.92), rgba(15, 23, 42, 0.82));
    box-shadow: 0 18px 50px rgba(2, 6, 23, 0.28);
}
.profile-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 24px 28px;
    border-radius: 20px;
    margin-bottom: 20px;
}
.profile-hero::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    right: -70px;
    top: -130px;
    border-radius: 50%;
    background: rgba(99, 102, 241, 0.16);
    filter: blur(2px);
}
.profile-hero-avatar,
.profile-avatar {
    position: relative;
    z-index: 1;
    width: 72px;
    height: 72px;
    flex: 0 0 72px;
    border-radius: 18px;
    object-fit: cover;
    border: 3px solid rgba(129, 140, 248, 0.72);
    box-shadow: 0 10px 24px rgba(79, 70, 229, 0.24);
}
.profile-avatar-placeholder {
    display: grid;
    place-items: center;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    font-size: 1.65rem;
    font-weight: 800;
}
.profile-hero-copy { position: relative; z-index: 1; min-width: 0; }
.profile-hero-copy h1 {
    margin: 0 0 6px;
    color: #f8fafc;
    font-size: clamp(1.35rem, 3vw, 1.75rem);
}
.profile-hero-copy p {
    margin: 0;
    color: #94a3b8;
    font-size: 0.92rem;
}
.profile-shell {
    display: grid;
    grid-template-columns: 230px minmax(0, 1fr);
    gap: 28px;
    padding: 28px;
    border-radius: 20px;
}
.profile-sidebar {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    padding: 20px 16px;
    border-radius: 16px;
    background: rgba(15, 23, 42, 0.48);
    border: 1px solid rgba(148, 163, 184, 0.08);
}
.profile-avatar-wrap {
    width: 150px;
    text-align: center;
}
.profile-avatar-wrap .profile-avatar,
.profile-avatar-wrap .profile-avatar-placeholder {
    width: 150px;
    height: 150px;
    flex-basis: 150px;
    border-radius: 24px;
}
.profile-avatar-wrap .profile-avatar-placeholder {
    margin: 0 auto;
    font-size: 3.2rem;
}
.avatar-upload {
    width: 100%;
}
.avatar-upload input[type="file"] {
    height: auto !important;
    min-height: 42px !important;
    padding: 8px !important;
    font-size: 0.78rem !important;
    color: #94a3b8;
}
.profile-meta {
    width: 100%;
    display: grid;
    gap: 8px;
    margin-top: 4px;
}
.profile-meta div {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #cbd5e1;
    font-size: 0.82rem;
    padding: 8px 10px;
    border-radius: 10px;
    background: rgba(148, 163, 184, 0.05);
}
.profile-meta i { color: #818cf8; width: 16px; text-align: center; }
.profile-form { min-width: 0; }
.profile-section-title,
.history-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 18px;
    padding: 0 0 14px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.1);
    color: #f1f5f9;
    font-size: 1.15rem;
}
.profile-section-title i,
.history-title i { color: #818cf8; }
.profile-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px 18px;
}
.profile-field.full { grid-column: 1 / -1; }
.profile-field label,
.password-section label {
    display: block;
    margin: 0 0 7px;
    color: #cbd5e1;
    font-size: 0.82rem;
    font-weight: 700;
}
.profile-field input,
.profile-field textarea,
.password-section input {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid rgba(148, 163, 184, 0.14);
    border-radius: 11px;
    background: rgba(2, 6, 23, 0.34);
    color: #e2e8f0;
    padding: 12px 14px;
    outline: none;
    transition: 0.18s ease;
}
.profile-field textarea { min-height: 88px; resize: vertical; }
.profile-field input:focus,
.profile-field textarea:focus,
.password-section input:focus {
    border-color: rgba(129, 140, 248, 0.75);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
}
.profile-field input.readonly-muted {
    cursor: not-allowed;
    color: #94a3b8;
    background: rgba(148, 163, 184, 0.05);
}
.field-hint {
    display: block;
    margin-top: 6px;
    color: #64748b;
    font-size: 0.75rem;
}
.password-section {
    margin-top: 22px;
    padding-top: 20px;
    border-top: 1px solid rgba(148, 163, 184, 0.1);
}
.password-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
.profile-submit-row {
    display: flex;
    justify-content: flex-end;
    margin-top: 18px;
}
.profile-submit {
    min-height: 46px;
    border: 0;
    border-radius: 11px;
    padding: 12px 20px;
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: white;
    font-weight: 800;
    box-shadow: 0 10px 24px rgba(79, 70, 229, 0.24);
}
.profile-submit i { margin-right: 7px; }
.history-section { margin-top: 24px; }
.history-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}
.order-card {
    border-radius: 16px;
    padding: 18px;
}
.order-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.order-card-title {
    color: #f1f5f9;
    font-weight: 800;
    font-size: 0.92rem;
}
.order-status,
.order-card-date {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 6px 9px;
    background: rgba(99, 102, 241, 0.12);
    color: #a5b4fc;
    font-size: 0.75rem;
    font-weight: 700;
}
.order-card-items { display: grid; gap: 8px; }
.order-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    background: rgba(2, 6, 23, 0.22);
    border: 0;
}
.order-item-name { color: #e2e8f0; }
.order-item-qty { color: #94a3b8; }
.order-item-right { color: #c7d2fe; font-weight: 800; white-space: nowrap; }
.order-total {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid rgba(148, 163, 184, 0.1);
}
.empty-note {
    grid-column: 1 / -1;
    border-radius: 14px;
    background: rgba(30, 41, 59, 0.46);
}
@media (max-width: 900px) {
    .profile-shell { grid-template-columns: 180px minmax(0, 1fr); gap: 20px; }
    .profile-avatar-wrap, .profile-avatar-wrap .profile-avatar, .profile-avatar-wrap .profile-avatar-placeholder { width: 130px; height: 130px; flex-basis: 130px; }
    .password-grid { grid-template-columns: 1fr; }
}
@media (max-width: 700px) {
    .profile-page { width: min(100% - 20px, 1180px); margin-top: 16px; }
    .profile-hero { padding: 18px; border-radius: 16px; }
    .profile-shell { grid-template-columns: 1fr; padding: 16px; border-radius: 16px; }
    .profile-sidebar { align-items: flex-start; }
    .profile-avatar-wrap { width: 120px; }
    .profile-avatar-wrap .profile-avatar, .profile-avatar-wrap .profile-avatar-placeholder { width: 120px; height: 120px; flex-basis: 120px; }
    .avatar-upload { max-width: 220px; }
    .profile-fields { grid-template-columns: 1fr; }
    .profile-field.full { grid-column: auto; }
    .profile-submit-row { justify-content: stretch; }
    .profile-submit { width: 100%; }
    .history-grid { grid-template-columns: 1fr; }
}
</style>

<div class="profile-page">
    <?php
        include_once('model/m_account.php');
        include_once('model/m_giohang.php');
        include_once('model/m_lsMua.php');

        $acc = new M_account();
        $lsMua = new M_lsMua();
        $cart = new M_giohang();


        $maKH = $_SESSION['user_id'] ?? 0;
        if ($maKH <= 0) die("Vui lòng đăng nhập");
        $user = $acc->getAccount($maKH)->fetch_assoc();
      
        $orders1 = $cart->getCartItems($maKH);
        $orders2 = $lsMua->getLSMuaByMaTK($maKH);

        $acc->close();
        $cart->close();
        $lsMua->close();
    ?>

    <?php
        $displayName = trim((string)($user['TenTK'] ?? 'Người dùng'));
        $nameParts = preg_split('/\s+/', $displayName);
        $initials = '';
        if (is_array($nameParts)) {
            $initials = mb_substr($nameParts[0], 0, 1, 'UTF-8');
            if (count($nameParts) > 1) $initials .= mb_substr(end($nameParts), 0, 1, 'UTF-8');
        }
    ?>

    <section class="profile-hero">
        <?php if (!empty($user['Avatar'])): ?>
            <img class="profile-hero-avatar" src="<?= htmlspecialchars($user['Avatar']) ?>" alt="Avatar của <?= htmlspecialchars($displayName) ?>">
        <?php else: ?>
            <div class="profile-hero-avatar profile-avatar-placeholder"><?= htmlspecialchars(strtoupper($initials)) ?></div>
        <?php endif; ?>
        <div class="profile-hero-copy">
            <h1><?= htmlspecialchars($displayName) ?></h1>
            <p><i class="fas fa-envelope" style="margin-right:6px;color:#818cf8;"></i><?= htmlspecialchars($user['Email']) ?></p>
        </div>
    </section>

    <section class="profile-shell">
        <aside class="profile-sidebar">
            <div class="profile-avatar-wrap">
                <?php if (!empty($user['Avatar'])): ?>
                    <img class="profile-avatar" src="<?= htmlspecialchars($user['Avatar']) ?>" alt="Avatar của <?= htmlspecialchars($displayName) ?>">
                <?php else: ?>
                    <div class="profile-avatar profile-avatar-placeholder"><?= htmlspecialchars(strtoupper($initials)) ?></div>
                <?php endif; ?>
            </div>
            <form class="avatar-upload" action="controller/c_updateProfile.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="HoTen" value="<?= htmlspecialchars($displayName) ?>">
                <input type="hidden" name="SDT" value="<?= htmlspecialchars($user['SDT']) ?>">
                <input type="hidden" name="DiaChi" value="<?= htmlspecialchars($user['DiaChi']) ?>">
                <input type="file" name="Avatar" accept="image/*" onchange="this.form.submit()">
            </form>
            <div class="profile-meta">
                <div><i class="fas fa-phone"></i><span><?= htmlspecialchars($user['SDT']) ?></span></div>
                <div><i class="fas fa-location-dot"></i><span><?= htmlspecialchars($user['DiaChi']) ?></span></div>
            </div>
        </aside>

        <form class="profile-form" action="controller/c_updateProfile.php" method="post" enctype="multipart/form-data">
            <h2 class="profile-section-title"><i class="fas fa-user-pen"></i>Thông tin cá nhân</h2>
            <div class="profile-fields">
                <div class="profile-field">
                    <label for="HoTen">Họ và tên</label>
                    <input type="text" id="HoTen" name="HoTen" value="<?= htmlspecialchars($displayName) ?>" required>
                </div>
                <div class="profile-field">
                    <label for="Email">Email</label>
                    <input type="email" id="Email" name="Email" value="<?= htmlspecialchars($user['Email']) ?>" readonly class="readonly-muted" aria-disabled="true">
                    <small class="field-hint">Email chỉ được thay đổi bởi quản trị viên.</small>
                </div>
                <div class="profile-field">
                    <label for="SDT">Số điện thoại</label>
                    <input type="text" id="SDT" name="SDT" value="<?= htmlspecialchars($user['SDT']) ?>">
                </div>
                <div class="profile-field">
                    <label for="DiaChi">Địa chỉ</label>
                    <input type="text" id="DiaChi" name="DiaChi" value="<?= htmlspecialchars($user['DiaChi']) ?>">
                </div>
            </div>

            <div class="password-section">
                <h3 class="profile-section-title"><i class="fas fa-shield-halved"></i>Đổi mật khẩu</h3>
                <div class="password-grid">
                    <div>
                        <label for="CurrentPassword">Mật khẩu hiện tại</label>
                        <input type="password" id="CurrentPassword" name="CurrentPassword" autocomplete="current-password">
                    </div>
                    <div>
                        <label for="NewPassword">Mật khẩu mới</label>
                        <input type="password" id="NewPassword" name="NewPassword" autocomplete="new-password">
                    </div>
                    <div>
                        <label for="ConfirmPassword">Xác nhận mật khẩu</label>
                        <input type="password" id="ConfirmPassword" name="ConfirmPassword" autocomplete="new-password">
                    </div>
                </div>
            </div>
            <div class="profile-submit-row">
                <button class="profile-submit" type="submit"><i class="fas fa-floppy-disk"></i>Lưu thay đổi</button>
            </div>
        </form>
    </section>

    <section class="history-section">
        <h2 class="history-title"><i class="fas fa-clock-rotate-left"></i>Lịch sử mua hàng</h2>
        <div class="history-grid">
    <?php 
        // Display pending cart items
        $hasRows = false;
        while ($row = $orders1->fetch_assoc()): 
            $hasRows = true; 
    ?>
        <div class="order-card">
            <div class="order-card-items">
                <div class="order-item">
                    <div class="order-item-left">
                        <div class="order-item-name"><?= htmlspecialchars($row['TenSP']) ?></div>
                        <div class="order-item-qty">Số lượng: <?= intval($row['SoLuong']) ?></div>
                    </div>
                    <div class="order-item-right"><?= number_format($row['GiaTien']*$row['SoLuong'], 0, ',', '.') ?>đ</div>
                </div>
            </div>
            <div class="order-total">
                <span>Ngày mua: <?= date_format(new DateTime($row['NgayMua']), "d/m/Y H:i") ?></span>
                <span class="order-status"><?= htmlspecialchars($row['State']) ?></span>
            </div>
        </div>
    <?php endwhile; 
    if (!$hasRows): ?>
        <div class="empty-note">Không có đặt hàng chờ xử lý.</div>
    <?php endif; ?>
    
    <?php
        // Group lsMua rows by MaHD
        include_once('model/m_hoadon.php');
        $hoadonModel = new M_hoadon();

        $lsRows = [];
        while ($r = $orders2->fetch_assoc()) {
            $maHD = $r['MaHD'] ?? 0;
            if (!isset($lsRows[$maHD])) $lsRows[$maHD] = ['items' => [], 'date' => $r['NgayMua'] ?? null];
            $lsRows[$maHD]['items'][] = $r;
        }

        foreach ($lsRows as $maHD => $group) {
            // compute sum of line items
            $sumItems = 0;
            foreach ($group['items'] as $it) {
                $sumItems += floatval($it['GiaTien']) * intval($it['SoLuong']);
            }

            // load shipping config
            $shippingFee = 0;
            $shippingThreshold = 10000000;
            $shippingConfigPath = __DIR__ . '/public/DATA/shipping.json';
            if (file_exists($shippingConfigPath)) {
                $raw = file_get_contents($shippingConfigPath);
                $j = json_decode($raw, true);
                if (is_array($j)) {
                    if (isset($j['threshold'])) $shippingThreshold = floatval($j['threshold']);
                    if (isset($j['fee'])) $shippingFee = floatval($j['fee']);
                }
            }

            // determine if shipping fee applies
            $appliedFee = 0;
            if ($shippingFee > 0) {
                foreach ($group['items'] as $it) {
                    if (floatval($it['GiaTien']) > $shippingThreshold) {
                        $appliedFee = $shippingFee;
                        break;
                    }
                }
            }

            $orderTotal = $sumItems + $appliedFee;
    ?>
        <div class="order-card">
            <div class="order-card-header">
                <div class="order-card-title">Hoá đơn #<?= htmlspecialchars($maHD) ?></div>
                <div class="order-card-date"><?= date_format(new DateTime($group['date']), "d/m/Y H:i") ?></div>
            </div>
            <div class="order-card-items">
    <?php foreach ($group['items'] as $item): ?>
                <div class="order-item">
                    <div class="order-item-left">
                        <div class="order-item-name"><?= htmlspecialchars($item['TenSP']) ?></div>
                        <div class="order-item-qty">SL: <?= $item['SoLuong'] ?> × <?= number_format($item['GiaTien'], 0, ',', '.') ?>đ</div>
                    </div>
                    <div class="order-item-right"><?= number_format($item['GiaTien']*$item['SoLuong'], 0, ',', '.') ?>đ</div>
                </div>
    <?php endforeach; ?>
            </div>
            <div class="order-total">
                <div>
                    <span>Tổng cộng</span>
                    <?php if($appliedFee>0): ?>
                    <div style="font-size:0.85rem;color:#94a3b8;margin-top:4px;">Phí vận chuyển: <?= number_format($appliedFee,0,',','.') ?>đ</div>
                    <?php endif; ?>
                </div>
                <div style="font-size:1.1rem;font-weight:700;color:#a5f3fc;"><?= number_format($orderTotal,0,',','.') ?>đ</div>
            </div>
        </div>
    <?php
        }
        $hoadonModel->close();
    ?>
        </div>
    </section>
</div>
<?php include('template/footer.php') ?>
