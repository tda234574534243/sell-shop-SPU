<?php
    include_once(__DIR__ . '/../model/m_giohang.php');
    include_once(__DIR__ . '/../model/m_account.php');

    $cart = new M_giohang();
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    $isLoggedIn = isset($_SESSION['user_id']);
    $isAdmin = isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1;

    $maKH = $_SESSION['user_id'] ?? 0;
    $currentPage = basename($_SERVER['PHP_SELF']);

    $currentAccount = null;
    if ($isLoggedIn) {
        $accModel = new M_account();
        $accRes = $accModel->getAccount($maKH);
        if ($accRes && $accRes->num_rows > 0) $currentAccount = $accRes->fetch_assoc();
    }

    include_once(__DIR__ . '/../model/m_notification.php');
    $notifModel = new M_notification();
    $notifCount = $notifModel->countActive($isLoggedIn ? $maKH : null);
    $notifList = $notifModel->getActive(5, $isLoggedIn ? $maKH : null);

    if ($isLoggedIn) {
        $result = $cart->getCartItems($maKH);
        if ($result && $result->num_rows > 0) {
            $cartItems = [];
            while ($row = $result->fetch_assoc()) {
                $cartItems[] = $row; 
            }
        } else {
            $cartItems = [];
        }
    } else {
        $cartItems = [];
    }
    $totalCartQty = 0;
    if (!empty($cartItems)) {
        foreach ($cartItems as $ci) {
            $totalCartQty += isset($ci['SoLuong']) ? (int)$ci['SoLuong'] : 0;
        }
    }
?>

<!-- Modern Luxury Navigation -->
<nav class="storefront-nav" aria-label="Điều hướng chính">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="storefront-nav-inner flex justify-between items-center h-20">
            <!-- Logo & Brand -->
            <div class="storefront-brand flex items-center gap-3">
                <span class="h-10 w-10 rounded-xl glass-effect flex items-center justify-center text-indigo-300" aria-hidden="true"><i class="fas fa-microchip"></i></span>
                <a href="index.php" class="font-montserrat text-2xl font-bold bg-gradient-to-r from-indigo-400 to-rose-400 bg-clip-text text-transparent hover:opacity-80 transition">Sup3rDup3r</a>
            </div>

            <!-- Center Menu -->
            <div class="storefront-nav-links hidden md:flex">
                <a href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?> class="storefront-nav-link text-sm transition">Trang Chủ</a>
                <a href="introduce.php" <?= $currentPage === 'introduce.php' ? 'aria-current="page"' : '' ?> class="storefront-nav-link text-sm transition">Giới Thiệu</a>
                <a href="contact.php" <?= $currentPage === 'contact.php' ? 'aria-current="page"' : '' ?> class="storefront-nav-link text-sm transition">Liên Hệ</a>
                <a href="track-order.php" <?= $currentPage === 'track-order.php' ? 'aria-current="page"' : '' ?> class="storefront-nav-link text-sm transition">Theo Dõi</a>
                <?php if ($isLoggedIn && $isAdmin): ?>
                    <div class="relative group">
                        <button type="button" class="storefront-nav-link text-sm transition flex gap-1" data-site-menu-toggle aria-haspopup="true" aria-expanded="false" aria-controls="adminDropdown">Quản Lý <i class="fas fa-chevron-down text-xs mt-1"></i></button>
                        <div id="adminDropdown" class="storefront-dropdown absolute hidden group-hover:block rounded-xl p-2 min-w-48">
                            <a href="admin/page-builder.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm"><i class="fas fa-wand-magic-sparkles"></i> Builder</a>
                            <a href="admin/analystic_product.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm">Sản Phẩm</a>
                            <a href="admin/analystic_customer.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm">Khách Hàng</a>
                            <a href="admin/notifications.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm">Thông Báo</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Search & Right Icons -->
            <div class="storefront-nav-actions flex items-center gap-6">
                <!-- Mobile menu button -->
                <button id="mobileMenuBtn" class="storefront-menu-toggle md:hidden" type="button" aria-label="Mở menu" aria-controls="mobileMenu" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
                <form method="GET" action="searchProduct.php" class="storefront-search hidden lg:flex">
                    <label class="sr-only" for="header-search">Tìm kiếm sản phẩm</label>
                    <input id="header-search" type="search" name="query" placeholder="Tìm sản phẩm..." class="w-full glass-effect rounded-full px-4 py-2 text-sm placeholder-slate-400 text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-400 transition" required>
                </form>

                <!-- Icons Group -->
                <div class="flex items-center gap-4">
                    <!-- Wishlist -->
                    <a href="wishlist.php" class="storefront-desktop-action storefront-icon-link relative text-xl" title="Yêu Thích" aria-label="Danh sách yêu thích">
                        <i class="fas fa-heart"></i>
                        <?php if ($isLoggedIn) { include_once(__DIR__ . '/../model/m_wishlist.php'); $mw = new M_wishlist(); $ws = $mw->countByUser($maKH); if ($ws>0) echo '<span class="absolute -top-2 -right-2 bg-rose-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">'.($ws>99?'99+':$ws).'</span>'; } ?>
                    </a>

                    <!-- Notifications -->
                    <div class="storefront-nav-notifications relative group">
                        <button type="button" class="storefront-icon-button relative text-xl" title="Thông Báo" aria-label="Thông báo" aria-haspopup="true" aria-expanded="false" aria-controls="notificationDropdown" data-site-menu-toggle>
                            <i class="fas fa-bell"></i>
                            <?php if ($notifCount>0) echo '<span class="absolute -top-2 -right-2 bg-indigo-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">'.($notifCount>99?'99+':$notifCount).'</span>'; ?>
                        </button>
                        <div id="notificationDropdown" class="storefront-dropdown absolute hidden group-hover:block rounded-xl p-3 w-80 right-0 top-full mt-0 transform translate-y-1">
                            <p class="font-montserrat font-semibold text-slate-100 mb-2 text-sm">Thông Báo Mới</p>
                            <div class="max-h-64 overflow-y-auto">
                                <?php if ($notifList && $notifList->num_rows>0): while($n = $notifList->fetch_assoc()): ?>
                                    <a href="/sell-shop-SPU/notification_detail.php?id=<?= $n['id'] ?>" class="block px-3 py-2 rounded-lg hover:bg-indigo-500/20 transition text-slate-300 hover:text-indigo-300 text-xs border-b border-slate-700/30">
                                        <p class="font-semibold"><?= htmlspecialchars($n['Title']) ?></p>
                                        <p class="text-slate-400 text-xs"><?= substr(strip_tags($n['Content']),0,60) ?></p>
                                    </a>
                                <?php endwhile; else: ?>
                                    <p class="text-slate-400 text-xs text-center py-4">Không có thông báo</p>
                                <?php endif; ?>
                            </div>
                            <?php if ($isAdmin) echo '<div class="border-t border-slate-700/30 mt-2 pt-2"><a href="admin/notifications.php" class="block text-center text-indigo-400 hover:text-indigo-300 text-xs font-semibold">Quản Lý Thông Báo</a></div>'; ?>
                        </div>
                    </div>

                    <!-- Cart -->
                    <a href="payProduct.php" class="storefront-icon-link relative text-xl" title="Giỏ Hàng" aria-label="Giỏ hàng">
                        <i class="fas fa-shopping-bag"></i>
                        <?php if ($totalCartQty > 0): ?><span class="absolute -top-2 -right-2 bg-rose-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center"><?php echo $totalCartQty>99? '99+': $totalCartQty; ?></span><?php endif; ?>
                    </a>

                    <!-- User Menu -->
                    <?php if ($isLoggedIn): ?>
                        <div class="relative group">
                            <?php $hdrAvatar = ($currentAccount && !empty($currentAccount['Avatar'])) ? $currentAccount['Avatar'] : 'media/image/avatars/default.png'; ?>
                            <button type="button" class="storefront-profile-toggle" aria-label="Mở menu tài khoản" aria-haspopup="true" aria-expanded="false" aria-controls="accountDropdown" data-site-menu-toggle>
                                <img src="<?= htmlspecialchars($hdrAvatar) ?>" alt="" class="w-9 h-9 rounded-full border-2 border-indigo-400">
                            </button>
                            <div id="accountDropdown" class="storefront-dropdown absolute hidden group-hover:block rounded-xl p-2 min-w-40 right-0 top-full mt-0 transform translate-y-1">
                                <a href="user.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm rounded-lg hover:bg-indigo-500/20">Tài Khoản</a>
                                <a href="wishlist.php" class="block px-4 py-2 hover:text-indigo-400 text-slate-300 transition text-sm rounded-lg hover:bg-indigo-500/20">Yêu Thích</a>
                                <div class="border-t border-slate-700/30 my-1"></div>
                                <a href="controller/c_logout.php" class="block px-4 py-2 hover:text-rose-400 text-slate-300 transition text-sm rounded-lg hover:bg-rose-500/10">Đăng Xuất</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="signIn.php" class="storefront-desktop-action px-4 py-2 rounded-lg text-slate-300 hover:text-indigo-400 transition text-sm font-semibold">Đăng Nhập</a>
                        <a href="signUp.php" class="storefront-desktop-action px-4 py-2 rounded-lg glass-effect border border-indigo-500 text-indigo-300 hover:text-indigo-200 hover:bg-indigo-500/20 transition text-sm font-semibold">Đăng Ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Compact Mobile Search -->
<div class="storefront-mobile-search md:hidden px-4 py-3">
    <form method="GET" action="searchProduct.php">
        <label class="sr-only" for="mobile-search">Tìm kiếm sản phẩm</label>
        <input id="mobile-search" type="search" name="query" placeholder="Tìm sản phẩm..." class="w-full glass-effect rounded-lg px-4 py-2 text-sm placeholder-slate-400 text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-400 transition" required>
    </form>
</div>

<!-- Mobile Navigation Panel -->
<div id="mobileMenu" class="storefront-mobile-menu md:hidden hidden">
    <div class="px-4 py-3 space-y-2">
        <a href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Trang Chủ</a>
        <a href="introduce.php" <?= $currentPage === 'introduce.php' ? 'aria-current="page"' : '' ?>>Giới Thiệu</a>
        <a href="contact.php" <?= $currentPage === 'contact.php' ? 'aria-current="page"' : '' ?>>Liên Hệ</a>
        <a href="track-order.php" <?= $currentPage === 'track-order.php' ? 'aria-current="page"' : '' ?>>Theo Dõi</a>
        <?php if ($isLoggedIn && $isAdmin): ?>
            <a href="admin/page-builder.php">Quản Lý</a>
        <?php endif; ?>
        <div class="border-t border-slate-700/30 mt-2 pt-2"></div>
        <?php if ($isLoggedIn): ?>
            <a href="user.php">Tài Khoản</a>
            <a href="wishlist.php">Yêu Thích</a>
            <a href="controller/c_logout.php">Đăng Xuất</a>
        <?php else: ?>
            <a href="signIn.php">Đăng Nhập</a>
            <a href="signUp.php">Đăng Ký</a>
        <?php endif; ?>
    </div>
</div>

<script>
    (function(){
        var btn = document.getElementById('mobileMenuBtn');
        var menu = document.getElementById('mobileMenu');
        if (!btn || !menu) return;
        btn.addEventListener('click', function(){
            if (menu.classList.contains('hidden')) {
                menu.classList.remove('hidden');
                menu.classList.add('block');
                btn.setAttribute('aria-expanded', 'true');
                btn.setAttribute('aria-label', 'Đóng menu');
                btn.innerHTML = '<i class="fas fa-times"></i>';
            } else {
                menu.classList.add('hidden');
                menu.classList.remove('block');
                btn.setAttribute('aria-expanded', 'false');
                btn.setAttribute('aria-label', 'Mở menu');
                btn.innerHTML = '<i class="fas fa-bars"></i>';
            }
        });

        document.querySelectorAll('[data-site-menu-toggle]').forEach(function(toggle){
            var dropdown = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!dropdown) return;
            toggle.addEventListener('click', function(){
                var open = toggle.getAttribute('aria-expanded') === 'true';
                document.querySelectorAll('[data-site-menu-toggle]').forEach(function(otherToggle){
                    otherToggle.setAttribute('aria-expanded', 'false');
                    var otherDropdown = document.getElementById(otherToggle.getAttribute('aria-controls'));
                    if (otherDropdown && otherDropdown.parentElement) otherDropdown.parentElement.classList.remove('is-open');
                });
                if (!open) {
                    toggle.setAttribute('aria-expanded', 'true');
                    if (dropdown.parentElement) dropdown.parentElement.classList.add('is-open');
                }
            });
        });

        document.addEventListener('click', function(event){
            document.querySelectorAll('[data-site-menu-toggle]').forEach(function(toggle){
                var dropdown = document.getElementById(toggle.getAttribute('aria-controls'));
                var group = dropdown && dropdown.parentElement;
                if (group && !group.contains(event.target)) {
                    toggle.setAttribute('aria-expanded', 'false');
                    group.classList.remove('is-open');
                }
            });
        });

        document.addEventListener('keydown', function(event){
            if (event.key !== 'Escape') return;
            document.querySelectorAll('[data-site-menu-toggle]').forEach(function(toggle){
                toggle.setAttribute('aria-expanded', 'false');
                var dropdown = document.getElementById(toggle.getAttribute('aria-controls'));
                if (dropdown && dropdown.parentElement) dropdown.parentElement.classList.remove('is-open');
            });
        });
    })();
</script>
