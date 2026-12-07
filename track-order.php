<?php include('template/head.php') ?>
<?php include('template/header.php') ?>
<?php include('template/toastMess.php') ?>
<?php
    if (session_status() == PHP_SESSION_NONE) session_start();

    include_once 'model/m_database.php';
    include_once 'model/m_hoadon.php';
    include_once 'model/m_lsMua.php';
    include_once 'model/m_notification.php';
    include_once 'model/m_voucher.php';

    $db = new M_database();
    $hdModel = new M_hoadon();
    $lsModel = new M_lsMua();
    $nm = new M_notification();
    $vm = new M_voucher();

    $pageSlug = 'track-order';
    // Page builder permission check
    include_once 'model/m_pagebuilder.php';
    $pageBuilder = new M_pagebuilder();
    if (!$pageBuilder->canAccessPage($pageSlug)) {
        die('404 - Trang không tồn tại hoặc bạn không có quyền truy cập');
    }

    $sideNotifs = $nm->getActive(5);
    $sideVouchers = $vm->getAll(5);

    $totalCartQty = 0;
    if(isset($_SESSION['cart'])) {
        foreach($_SESSION['cart'] as $item) {
            $totalCartQty += (isset($item['qty']) ? $item['qty'] : 1);
        }
    }

    $order = null;
    $items = null;
    $orders = null; // for logged-in user's multiple orders
    $message = '';

    // Helper: map order State text (Vietnamese) to badge class
    function getOrderStateClass($state) {
        $s = mb_strtolower(trim((string)$state));
        if ($s === '') return 'state-pending';
        if (mb_stripos($s, 'đã giao') !== false || mb_stripos($s, 'da giao') !== false) return 'state-success';
        if (mb_stripos($s, 'đang giao') !== false) return 'state-pending';
        if (mb_stripos($s, 'đang chuẩn bị') !== false || mb_stripos($s, 'chuẩn bị') !== false) return 'state-pending';
        if (mb_stripos($s, 'hủy') !== false || mb_stripos($s, 'huy') !== false || mb_stripos($s, 'cancel') !== false) return 'state-cancel';
        // default
        return 'state-pending';
    }

    function getOrderTrackingMeta($order) {
        $paymentStatus = trim((string)($order['Status'] ?? ''));
        $normalizedPaymentStatus = mb_strtolower($paymentStatus);
        $itemStates = [];
        foreach (($order['items'] ?? []) as $item) {
            $state = trim((string)($item['State'] ?? ''));
            if ($state !== '') $itemStates[] = $state;
        }

        $paymentFailed = mb_stripos($normalizedPaymentStatus, 'thất bại') !== false
            || mb_stripos($normalizedPaymentStatus, 'hủy') !== false
            || mb_stripos($normalizedPaymentStatus, 'huy') !== false
            || mb_stripos($normalizedPaymentStatus, 'cancel') !== false;
        if ($paymentFailed) {
            return [
                'step' => -1,
                'label' => $paymentStatus !== '' ? $paymentStatus : ($itemStates[0] ?? 'Đơn hàng đã hủy'),
                'terminal' => true
            ];
        }

        $terminalItemStates = [];
        $activeItemStates = [];
        foreach ($itemStates as $state) {
            $normalized = mb_strtolower($state);
            if (
                mb_stripos($normalized, 'thất bại') !== false
                || mb_stripos($normalized, 'hủy') !== false
                || mb_stripos($normalized, 'huy') !== false
                || mb_stripos($normalized, 'cancel') !== false
            ) {
                $terminalItemStates[] = $state;
            } else {
                $activeItemStates[] = $state;
            }
        }

        if ($itemStates && !$activeItemStates) {
            $uniqueTerminalStates = array_values(array_unique($terminalItemStates));
            return [
                'step' => -1,
                'label' => count($uniqueTerminalStates) === 1 ? $uniqueTerminalStates[0] : 'Tất cả sản phẩm đã kết thúc',
                'terminal' => true
            ];
        }

        $ranks = [];
        foreach ($activeItemStates as $state) {
            $normalized = mb_strtolower($state);
            if (mb_stripos($normalized, 'đã giao') !== false) {
                $ranks[] = 3;
            } elseif (mb_stripos($normalized, 'đang giao') !== false) {
                $ranks[] = 2;
            } elseif (mb_stripos($normalized, 'đang chuẩn bị') !== false) {
                $ranks[] = 1;
            } else {
                $ranks[] = 0;
            }
        }

        $uniqueStates = array_values(array_unique($activeItemStates));
        $label = count($uniqueStates) === 1
            ? $uniqueStates[0]
            : (count($uniqueStates) > 1 ? 'Các sản phẩm có tiến độ khác nhau' : $paymentStatus);
        if ($terminalItemStates) {
            $label = 'Một số sản phẩm đã hủy; ' . ($label !== '' ? $label : 'các sản phẩm còn lại đang xử lý');
        }

        return [
            'step' => $ranks ? min($ranks) : 0,
            'label' => $label,
            'terminal' => false
        ];
    }

    // Handle delete request from logged-in user
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['maHD'])) {
        if (!isset($_SESSION['user_id']) || intval($_SESSION['user_id']) <= 0) {
            $message = 'Bạn cần đăng nhập để xóa đơn.';
        } else {
            $delMaHD = intval($_POST['maHD']);
            if ($delMaHD <= 0) {
                $message = 'Mã đơn không hợp lệ.';
            } else {
                $resCheck = $hdModel->getHoaDon($delMaHD);
                if ($resCheck && $resCheck->num_rows > 0) {
                    $rowCheck = $resCheck->fetch_assoc();
                    if (intval($rowCheck['MaTK']) !== intval($_SESSION['user_id'])) {
                        $message = 'Bạn không có quyền xóa đơn này.';
                    } else {
                        // Check item states: prevent deletion if any item is preparing or delivering
                        $orderItemsRes = $lsModel->getLSMua($delMaHD);
                        $forbiddenStates = ['Đang chuẩn bị hàng', 'Đang giao hàng'];
                        $canDelete = true;
                        if ($orderItemsRes && $orderItemsRes->num_rows > 0) {
                            while ($rit = $orderItemsRes->fetch_assoc()) {
                                if (in_array(trim($rit['State']), $forbiddenStates, true)) {
                                    $canDelete = false;
                                    break;
                                }
                            }
                        }

                                if (!$canDelete) {
                                    $message = 'Không thể xóa đơn đang trong trạng thái chuẩn bị hoặc đang giao.';
                                } else {
                                    // Soft-hide invoice for this user so admin data remains intact
                                    $uid = intval($_SESSION['user_id']);
                                    $ok = $hdModel->hideForUser($delMaHD, $uid);
                                    if ($ok === false) {
                                        $message = 'Xóa đơn thất bại, vui lòng thử lại.';
                                    } else {
                                        $message = 'Đã xóa đơn khỏi danh sách của bạn (không ảnh hưởng đến quản trị).';
                                        if (function_exists('log_action')) {
                                            log_action('INFO', 'User hid invoice from their view', ['MaHD' => $delMaHD, 'MaTK' => $uid]);
                                        }
                                    }
                                }
                    }
                } else {
                    $message = 'Đơn không tồn tại.';
                }
            }
        }
    }

    // If user is logged in, load their orders into array and optionally filter by search query
    $ordersArr = [];
    if (isset($_SESSION['user_id']) && intval($_SESSION['user_id']) > 0) {
        $maTK = intval($_SESSION['user_id']);
        $ordersRes = $hdModel->getVisibleHoaDonByMaTK($maTK);
        if ($ordersRes === false || ($ordersRes && $ordersRes->num_rows === 0)) {
            $message = 'Bạn chưa có đơn hàng nào.';
        } else {
            while ($row = $ordersRes->fetch_assoc()) {
                $maHD = $row['MaHD'];
                // fetch items for this order into array
                $itemsRes = $lsModel->getLSMua($maHD);
                $itemsArr = [];
                if ($itemsRes && $itemsRes->num_rows > 0) {
                    while ($it = $itemsRes->fetch_assoc()) $itemsArr[] = $it;
                }
                $row['items'] = $itemsArr;
                $ordersArr[] = $row;
            }
            // If search query provided, filter ordersArr by substring match
            if (!empty($_GET['q'])) {
                $q = mb_strtolower(trim($_GET['q']));
                $filtered = [];
                foreach ($ordersArr as $ord) {
                    $hay = mb_strtolower($ord['MaHD'] . ' ' . ($ord['created_at'] ?? ($ord['createdAt'] ?? '')) . ' ' . ($ord['SoTien'] ?? '') );
                    // also include product names
                    foreach ($ord['items'] as $it) { $hay .= ' ' . mb_strtolower($it['TenSP']); }
                    if (mb_strpos($hay, $q) !== false) $filtered[] = $ord;
                }
                $ordersArr = $filtered;
            }
        }
    } else {
        // Fallback: allow lookup by maHD param
        if (!empty($_GET['maHD'])) {
            $maHD = intval($_GET['maHD']);
            if ($maHD <= 0) {
                $message = 'Mã đơn không hợp lệ.';
            } else {
                $res = $hdModel->getHoaDon($maHD);
                if ($res && $res->num_rows > 0) {
                    $order = $res->fetch_assoc();
                    $items = $lsModel->getLSMua($maHD);
                    $guestItems = [];
                    if ($items && $items->num_rows > 0) {
                        while ($itemRow = $items->fetch_assoc()) $guestItems[] = $itemRow;
                    }
                    $order['items'] = $guestItems;
                    $ordersArr[] = $order;
                } else {
                    $message = 'Không tìm thấy đơn hàng với mã đã cung cấp.';
                }
            }
        }
    }

    if (empty($ordersArr) && $message === '') {
        $message = isset($_SESSION['user_id'])
            ? 'Không tìm thấy đơn hàng phù hợp với nội dung tìm kiếm.'
            : 'Nhập mã đơn hàng để tra cứu, hoặc đăng nhập để xem toàn bộ đơn hàng.';
    }

    $trackingStats = ['total' => count($ordersArr), 'processing' => 0, 'delivered' => 0, 'unpaid' => 0];
    foreach ($ordersArr as $summaryOrder) {
        $meta = getOrderTrackingMeta($summaryOrder);
        $paymentStatus = trim((string)($summaryOrder['Status'] ?? ''));
        if ($meta['terminal']) continue;
        if ($paymentStatus === 'Chờ thanh toán') {
            $trackingStats['unpaid']++;
        } elseif ($meta['step'] === 3) {
            $trackingStats['delivered']++;
        } else {
            $trackingStats['processing']++;
        }
    }
?>

<style>
    .tracking-hero {
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(129, 140, 248, .28);
        background:
            radial-gradient(ellipse at 82% 12%, rgba(99, 102, 241, .28), transparent 40%),
            linear-gradient(120deg, #172554 0%, #1e1b4b 52%, #111827 100%);
        box-shadow: 0 18px 48px rgba(2, 6, 23, .28);
    }
    .tracking-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .55rem;
        color: #c7d2fe;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .13em;
    }
    .tracking-stat, .tracking-panel, .tracking-order-card {
        border: 1px solid rgba(148, 163, 184, .16);
        background: linear-gradient(145deg, rgba(30, 41, 59, .88), rgba(15, 23, 42, .94));
        box-shadow: 0 12px 30px rgba(2, 6, 23, .17);
    }
    .tracking-stat {
        display: flex;
        align-items: center;
        gap: .9rem;
        min-height: 88px;
        padding: 1rem 1.15rem;
        border-radius: 1.15rem;
    }
    .tracking-stat-icon {
        display: grid;
        width: 2.7rem;
        height: 2.7rem;
        flex: 0 0 auto;
        place-items: center;
        border-radius: .9rem;
        background: rgba(99, 102, 241, .12);
        font-size: 1.1rem;
    }
    .tracking-stat-label { color: #cbd5e1; font-size: .78rem; }
    .tracking-stat-value { margin-top: .15rem; color: #fff; font-size: 1.45rem; font-weight: 700; line-height: 1.2; }
    .tracking-search {
        position: relative;
        display: flex;
        align-items: center;
        gap: .65rem;
        min-height: 3.5rem;
        padding: .4rem;
        border: 1px solid rgba(148, 163, 184, .24);
        border-radius: 1rem;
        background: rgba(2, 6, 23, .44);
        transition: border-color .2s ease, box-shadow .2s ease;
    }
    .tracking-search:focus-within {
        border-color: rgba(129, 140, 248, .85);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, .18);
    }
    .tracking-search > i { margin-left: .85rem; color: #a5b4fc; }
    .tracking-search input {
        width: 100%;
        min-width: 0;
        padding: .65rem .15rem;
        border: 0;
        outline: 0;
        color: #f8fafc;
        background: transparent;
        font-size: .9rem;
    }
    .tracking-search input::placeholder { color: #94a3b8; }
    .tracking-search-button {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        min-height: 2.7rem;
        padding: .6rem 1rem;
        border: 0;
        border-radius: .75rem;
        color: #fff;
        background: linear-gradient(120deg, #6366f1, #4f46e5);
        font-size: .85rem;
        font-weight: 700;
        transition: filter .2s ease, transform .2s ease;
    }
    .tracking-search-button:hover { filter: brightness(1.13); transform: translateY(-1px); }
    .tracking-empty, .tracking-terminal {
        display: flex;
        align-items: flex-start;
        gap: .9rem;
        padding: 1rem;
        border: 1px solid rgba(251, 191, 36, .28);
        border-radius: 1rem;
        background: rgba(120, 53, 15, .16);
    }
    .tracking-empty-icon { color: #fcd34d; font-size: 1.2rem; }
    .tracking-order-card { border-radius: 1.25rem; }
    .order-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        max-width: 100%;
        padding: .38rem .72rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 700;
        line-height: 1.25;
        text-align: center;
    }
    .order-badge--success { border-color: rgba(52, 211, 153, .3); color: #a7f3d0; background: rgba(16, 185, 129, .13); }
    .order-badge--waiting { border-color: rgba(251, 191, 36, .3); color: #fde68a; background: rgba(245, 158, 11, .13); }
    .order-badge--danger { border-color: rgba(251, 113, 133, .32); color: #fecdd3; background: rgba(244, 63, 94, .13); }
    .order-badge--neutral { border-color: rgba(148, 163, 184, .3); color: #e2e8f0; background: rgba(100, 116, 139, .16); }
    .tracking-current-status {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: #c7d2fe;
        font-size: .78rem;
        font-weight: 600;
    }
    .tracking-current-status > span {
        width: .5rem;
        height: .5rem;
        border-radius: 50%;
        background: #818cf8;
        box-shadow: 0 0 0 4px rgba(129, 140, 248, .14);
    }
    .tracking-steps {
        position: relative;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: .25rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .tracking-step {
        position: relative;
        z-index: 0;
        display: flex;
        min-width: 0;
        flex-direction: column;
        align-items: center;
        gap: .6rem;
        color: #94a3b8;
        text-align: center;
    }
    .tracking-step:not(:last-child)::after {
        position: absolute;
        z-index: -1;
        top: 1rem;
        left: calc(50% + 1rem);
        width: calc(100% - 2rem);
        height: 2px;
        background: rgba(100, 116, 139, .42);
        content: "";
    }
    .tracking-step--complete:not(:last-child)::after { background: #34d399; }
    .tracking-step-node {
        display: grid;
        width: 2rem;
        height: 2rem;
        place-items: center;
        border: 1px solid rgba(148, 163, 184, .35);
        border-radius: 50%;
        color: #cbd5e1;
        background: #1e293b;
        font-size: .75rem;
        font-weight: 700;
    }
    .tracking-step--complete .tracking-step-node { border-color: #34d399; color: #052e25; background: #6ee7b7; }
    .tracking-step--current .tracking-step-node {
        border: 2px solid #a5b4fc;
        color: #fff;
        background: #4f46e5;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, .2);
    }
    .tracking-step--current { color: #e0e7ff; }
    .tracking-step-label { max-width: 8rem; font-size: .7rem; line-height: 1.35; }
    .tracking-product-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .85rem;
        padding: .9rem;
        border: 1px solid rgba(148, 163, 184, .12);
        border-radius: .9rem;
        background: rgba(2, 6, 23, .28);
    }
    .tracking-delete-button {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .5rem .75rem;
        border: 1px solid rgba(251, 113, 133, .32);
        border-radius: .7rem;
        color: #fda4af;
        background: rgba(244, 63, 94, .08);
        font-size: .75rem;
        font-weight: 600;
        transition: background .2s ease;
    }
    .tracking-delete-button:hover { background: rgba(244, 63, 94, .18); }
    .tracking-terminal { border-color: rgba(251, 113, 133, .32); color: #fecdd3; background: rgba(159, 18, 57, .16); }
    @media (max-width: 520px) {
        .tracking-search { gap: .35rem; }
        .tracking-search > i { margin-left: .55rem; }
        .tracking-search-button { gap: .35rem; padding-right: .7rem; padding-left: .7rem; }
        .tracking-step-label { font-size: .62rem; }
        .tracking-product-row { align-items: flex-start; }
        .tracking-product-row .order-badge { flex: 0 0 auto; max-width: 45%; }
    }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-12 gap-6">
        <!-- Left Sidebar -->
        <aside class="hidden">
            <div class="space-y-4">
                <!-- Notifications Widget -->
                <div class="soft-shadow glass-effect rounded-2xl p-4 border border-indigo-500/20">
                    <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2">
                        <i class="fas fa-bell text-indigo-400"></i> Tin Mới
                    </h6>
                    <div class="space-y-2">
                        <?php if ($sideNotifs && $sideNotifs->num_rows > 0): while($s = $sideNotifs->fetch_assoc()): ?>
                            <a href="notification_detail.php?id=<?= $s['id'] ?>" class="block text-slate-300 hover:text-indigo-400 text-xs hover:translate-x-1 transition">
                                <p class="font-semibold truncate"><?= htmlspecialchars($s['Title']) ?></p>
                            </a>
                        <?php endwhile; endif; ?>
                    </div>
                </div>

                <!-- Vouchers Widget -->
                <?php if ($sideVouchers && $sideVouchers->num_rows > 0): ?>
                    <div class="soft-shadow glass-effect rounded-2xl p-4 border border-rose-500/20">
                        <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2">
                            <i class="fas fa-gift text-rose-400"></i> Voucher
                        </h6>
                        <div class="space-y-2">
                            <?php while($vv = $sideVouchers->fetch_assoc()): ?>
                                <div class="p-2 rounded-lg glass-effect border border-dashed border-rose-400/30 hover:border-rose-400/60 transition">
                                    <p class="text-rose-400 font-bold text-xs"><?= htmlspecialchars($vv['Code']) ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="col-span-12">
            <div class="space-y-6">
                <section class="tracking-hero rounded-3xl p-6 md:p-8">
                    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                        <div>
                            <span class="tracking-eyebrow"><i class="fa-solid fa-truck-fast"></i> HÀNH TRÌNH ĐƠN HÀNG</span>
                            <h1 class="mt-3 text-3xl md:text-4xl font-bold text-white">Theo dõi đơn hàng</h1>
                            <p class="mt-2 max-w-2xl text-sm md:text-base text-slate-300">Xem trạng thái xử lý và tiến độ giao từng sản phẩm của bạn.</p>
                        </div>
                        <a href="index.php" class="inline-flex items-center gap-2 text-sm font-semibold text-indigo-200 hover:text-white transition">
                            <i class="fa-solid fa-arrow-left"></i> Tiếp tục mua sắm
                        </a>
                    </div>
                </section>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3" aria-label="Tổng quan đơn hàng">
                        <div class="tracking-stat">
                            <span class="tracking-stat-icon text-indigo-300"><i class="fa-solid fa-boxes-stacked"></i></span>
                            <div><p class="tracking-stat-label">Tổng đơn</p><p class="tracking-stat-value"><?= $trackingStats['total'] ?></p></div>
                        </div>
                        <div class="tracking-stat">
                            <span class="tracking-stat-icon text-amber-300"><i class="fa-regular fa-clock"></i></span>
                            <div><p class="tracking-stat-label">Chờ thanh toán</p><p class="tracking-stat-value"><?= $trackingStats['unpaid'] ?></p></div>
                        </div>
                        <div class="tracking-stat">
                            <span class="tracking-stat-icon text-sky-300"><i class="fa-solid fa-truck"></i></span>
                            <div><p class="tracking-stat-label">Đang xử lý</p><p class="tracking-stat-value"><?= $trackingStats['processing'] ?></p></div>
                        </div>
                        <div class="tracking-stat">
                            <span class="tracking-stat-icon text-emerald-300"><i class="fa-solid fa-circle-check"></i></span>
                            <div><p class="tracking-stat-label">Đã giao</p><p class="tracking-stat-value"><?= $trackingStats['delivered'] ?></p></div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Track Card -->
                <div class="tracking-panel rounded-3xl p-4 md:p-6">
                    <div class="mb-5">
                        <h2 class="text-xl md:text-2xl font-bold text-white">Tra cứu đơn hàng</h2>
                        <p class="mt-1 text-sm text-slate-300">
                            <?= !empty($_SESSION['user_id']) ? 'Tìm theo mã đơn hoặc tên sản phẩm trong lịch sử của bạn.' : 'Nhập mã đơn hàng để xem tiến độ.' ?>
                        </p>
                    </div>

                    <!-- Search Form -->
                    <form class="tracking-search mb-5" method="GET" action="track-order.php">
                        <label class="sr-only" for="order-search"><?= !empty($_SESSION['user_id']) ? 'Tìm đơn hàng' : 'Mã đơn hàng' ?></label>
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input id="order-search" type="<?= !empty($_SESSION['user_id']) ? 'search' : 'text' ?>" name="<?= !empty($_SESSION['user_id']) ? 'q' : 'maHD' ?>" placeholder="<?= !empty($_SESSION['user_id']) ? 'Mã đơn, tên sản phẩm...' : 'Ví dụ: 1024' ?>" value="<?= htmlspecialchars((string)($_GET[!empty($_SESSION['user_id']) ? 'q' : 'maHD'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= empty($_SESSION['user_id']) ? 'inputmode="numeric" pattern="[0-9]*"' : '' ?> autocomplete="off">
                        <button type="submit" class="tracking-search-button"><i class="fa-solid fa-magnifying-glass"></i><span>Tra cứu</span></button>
                    </form>

                    <?php if (!empty($_GET['q']) || !empty($_GET['maHD'])): ?>
                        <a href="track-order.php" class="mb-4 inline-flex items-center gap-2 text-sm text-indigo-200 hover:text-white">
                            <i class="fa-solid fa-xmark"></i> Xóa tìm kiếm
                        </a>
                    <?php endif; ?>

                    <?php if ($message): ?>
                        <div class="tracking-empty mb-5" role="status">
                            <span class="tracking-empty-icon"><i class="fa-solid fa-box-open"></i></span>
                            <div>
                                <p class="font-semibold text-white"><?= empty($ordersArr) && empty($_GET['q']) && empty($_GET['maHD']) && empty($_SESSION['user_id']) ? 'Bắt đầu tra cứu' : 'Chưa có kết quả' ?></p>
                                <p class="mt-1 text-sm text-slate-300"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if (empty($_SESSION['user_id'])): ?>
                                    <a class="mt-3 inline-flex text-sm font-semibold text-indigo-200 hover:text-white" href="signin.php">Đăng nhập để xem tất cả đơn hàng <span class="ml-1" aria-hidden="true">→</span></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($ordersArr)): ?>
                        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                            <div>
                                <h3 class="text-lg font-bold text-white"><?= !empty($_SESSION['user_id']) ? 'Đơn hàng của bạn' : 'Kết quả tra cứu' ?></h3>
                                <p class="mt-1 text-sm text-slate-300"><?= count($ordersArr) ?> đơn hàng</p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <?php foreach ($ordersArr as $o):
                                $orderItems = $o['items'] ?? [];
                                $tracking = getOrderTrackingMeta($o);
                                $paymentStatus = trim((string)($o['Status'] ?? 'Chưa cập nhật'));
                                $paymentLower = mb_strtolower($paymentStatus);
                                $paymentClass = mb_stripos($paymentLower, 'thất bại') !== false || mb_stripos($paymentLower, 'hủy') !== false
                                    ? 'order-badge--danger'
                                    : (mb_stripos($paymentLower, 'chờ thanh toán') !== false
                                        ? 'order-badge--waiting'
                                        : (mb_stripos($paymentLower, 'đã thanh toán') !== false ? 'order-badge--success' : 'order-badge--neutral'));
                                $forbiddenStates = ['Đang chuẩn bị hàng', 'Đang giao hàng'];
                                $deletable = true;
                                foreach ($orderItems as $orderItem) {
                                    if (in_array(trim((string)($orderItem['State'] ?? '')), $forbiddenStates, true)) {
                                        $deletable = false;
                                        break;
                                    }
                                }
                                $createdAt = $o['created_at'] ?? ($o['createdAt'] ?? '');
                                $createdTimestamp = $createdAt !== '' ? strtotime($createdAt) : false;
                                $displayCreatedAt = $createdTimestamp !== false ? date('d/m/Y - H:i', $createdTimestamp) : $createdAt;
                                $progressStep = max(0, min(3, (int)$tracking['step']));
                                $progressLabels = ['Đã đặt hàng', 'Đang chuẩn bị', 'Đang giao hàng', 'Đã giao hàng'];
                            ?>
                                <article class="tracking-order-card rounded-2xl p-4 md:p-6">
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mã đơn hàng</p>
                                            <h4 class="mt-1 text-xl font-bold text-white">#<?= htmlspecialchars((string)$o['MaHD'], ENT_QUOTES, 'UTF-8') ?></h4>
                                            <?php if ($displayCreatedAt !== ''): ?>
                                                <p class="mt-1 text-sm text-slate-300"><i class="fa-regular fa-calendar mr-1.5"></i><?= htmlspecialchars((string)$displayCreatedAt, ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                            <span class="order-badge <?= $paymentClass ?>"><?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?></span>
                                            <p class="w-full text-left text-xl font-bold text-rose-300 sm:text-right">₫<?= number_format((float)($o['SoTien'] ?? 0), 0, ',', '.') ?></p>
                                        </div>
                                    </div>

                                    <?php if ($tracking['terminal']): ?>
                                        <div class="tracking-terminal mt-5" role="status">
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                            <div>
                                                <p class="font-semibold"><?= htmlspecialchars($tracking['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                                <p class="mt-1 text-sm">Đơn hàng đã kết thúc ở trạng thái này.</p>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-5 rounded-2xl bg-slate-950/30 p-4 md:p-5">
                                            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                                                <p class="text-sm font-semibold text-white">Tiến độ giao hàng</p>
                                                <span class="tracking-current-status"><span aria-hidden="true"></span><?= htmlspecialchars($tracking['label'] !== '' ? $tracking['label'] : 'Đơn hàng đã tiếp nhận', ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <ol class="tracking-steps" aria-label="Các bước giao hàng">
                                                <?php foreach ($progressLabels as $stepIndex => $stepLabel):
                                                    $stepClass = $stepIndex < $progressStep ? 'tracking-step--complete' : ($stepIndex === $progressStep ? 'tracking-step--current' : 'tracking-step--upcoming');
                                                ?>
                                                    <li class="tracking-step <?= $stepClass ?>" <?= $stepIndex === $progressStep ? 'aria-current="step"' : '' ?>>
                                                        <span class="tracking-step-node">
                                                            <?php if ($stepIndex < $progressStep): ?><i class="fa-solid fa-check" aria-hidden="true"></i><?php else: ?><span><?= $stepIndex + 1 ?></span><?php endif; ?>
                                                        </span>
                                                        <span class="tracking-step-label"><?= htmlspecialchars($stepLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ol>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-5">
                                        <div class="mb-3 flex items-center justify-between gap-2">
                                            <h5 class="font-semibold text-white">Sản phẩm</h5>
                                            <span class="text-xs text-slate-300"><?= count($orderItems) ?> mặt hàng</span>
                                        </div>
                                        <?php if ($orderItems): ?>
                                            <div class="space-y-2">
                                                <?php foreach ($orderItems as $it):
                                                    $stateRaw = trim((string)($it['State'] ?? 'Chưa cập nhật'));
                                                    $stateClass = getOrderStateClass($stateRaw);
                                                    $itemBadgeClass = $stateClass === 'state-success'
                                                        ? 'order-badge--success'
                                                        : ($stateClass === 'state-cancel' ? 'order-badge--danger' : 'order-badge--waiting');
                                                ?>
                                                    <div class="tracking-product-row">
                                                        <div class="min-w-0">
                                                            <p class="truncate font-semibold text-slate-100"><?= htmlspecialchars((string)($it['TenSP'] ?? 'Sản phẩm'), ENT_QUOTES, 'UTF-8') ?></p>
                                                            <p class="mt-1 text-sm text-slate-300">SL: <?= (int)($it['SoLuong'] ?? 0) ?> <span class="mx-1 text-slate-500">|</span> ₫<?= number_format((float)($it['GiaTien'] ?? 0), 0, ',', '.') ?></p>
                                                        </div>
                                                        <span class="order-badge <?= $itemBadgeClass ?>"><?= htmlspecialchars($stateRaw, ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <p class="rounded-xl bg-slate-950/30 p-4 text-sm text-slate-300">Không có mặt hàng trong đơn.</p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($_SESSION['user_id'])): ?>
                                        <div class="mt-4 flex justify-end border-t border-white/10 pt-4">
                                            <?php if ($deletable): ?>
                                                <form method="POST" onsubmit="return confirm('Bạn chắc chắn muốn xóa đơn #<?= htmlspecialchars((string)$o['MaHD'], ENT_QUOTES, 'UTF-8') ?>?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="maHD" value="<?= htmlspecialchars((string)$o['MaHD'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <button type="submit" class="tracking-delete-button"><i class="fa-regular fa-trash-can"></i> Ẩn đơn hàng</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400"><i class="fa-solid fa-lock mr-1"></i>Đơn đang được xử lý</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- Right Sidebar -->
        <aside class="hidden">
            <div class="space-y-4">
                <!-- Cart Widget -->
                <div class="soft-shadow glass-effect rounded-2xl p-4 border border-indigo-500/20">
                    <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2">
                        <i class="fas fa-shopping-cart text-indigo-400"></i> Giỏ Hàng
                    </h6>
                    <div class="space-y-3">
                        <?php if($totalCartQty > 0): ?>
                            <p class="text-sm text-slate-300 mb-2">
                                Bạn đang có <strong class="text-rose-400"><?= $totalCartQty ?></strong> sản phẩm.
                            </p>
                            <a href="payProduct.php" class="block px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 text-white text-center font-semibold text-sm transition">
                                Thanh Toán
                            </a>
                        <?php else: ?>
                            <p class="text-xs text-slate-400">Chưa có sản phẩm trong giỏ hàng.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php include('template/footer.php') ?>
