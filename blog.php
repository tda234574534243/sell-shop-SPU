<?php include('template/head.php') ?>
<?php include('template/header.php') ?>
<?php include('template/toastMess.php') ?>
<?php
    if (session_status() == PHP_SESSION_NONE) session_start();
    
    // Load page builder
    include_once 'model/m_pagebuilder.php';
    include_once 'model/m_database.php';
    include_once 'model/m_notification.php';
    include_once 'model/m_voucher.php';
    include_once 'helper/block_renderer.php';

    $db = new M_database();
    $pageBuilder = new M_pagebuilder();
    $nm = new M_notification();
    $vm = new M_voucher();

    // Page slug
    $pageSlug = 'blog';
    
    // Kiểm tra quyền truy cập trang
    if (!$pageBuilder->canAccessPage($pageSlug)) {
        die("404 - Trang không tồn tại hoặc bạn không có quyền truy cập");
    }
    
    // Load blocks từ page builder
    $leftBlocks = $pageBuilder->getBlocksBySection($pageSlug, 'left');
    $centerBlocks = $pageBuilder->getBlocksBySection($pageSlug, 'center');
    $rightBlocks = $pageBuilder->getBlocksBySection($pageSlug, 'right');
    
    // Default data
    $sideNotifs = $nm->getActive(5);
    $sideVouchers = $vm->getAll(5);
    
    $totalCartQty = 0;
    if(isset($_SESSION['cart'])) {
        foreach($_SESSION['cart'] as $item) {
            $totalCartQty += (isset($item['qty']) ? $item['qty'] : 1);
        }
    }
?>

<div class="storefront-builder-layout max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-12 gap-6">
        <aside class="col-span-12 lg:col-span-2 hidden lg:block">
            <div class="space-y-4">
                <?php if (!empty($leftBlocks)): foreach ($leftBlocks as $block): ?>
                    <div class="soft-shadow glass-effect rounded-2xl p-4"><?= renderBlock($block) ?></div>
                <?php endforeach; endif; ?>

                <div class="soft-shadow rounded-2xl p-4 border border-indigo-500/20 bg-gradient-to-br from-white/3 to-white/2">
                    <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2"><i class="fas fa-bell text-indigo-400"></i> Tin mới</h6>
                    <div class="space-y-2">
                        <?php if ($sideNotifs && $sideNotifs->num_rows > 0): while($s = $sideNotifs->fetch_assoc()): ?>
                            <a href="notification_detail.php?id=<?= $s['id'] ?>" class="block text-slate-300 hover:text-indigo-400 text-xs truncate"><?= htmlspecialchars($s['Title']) ?></a>
                        <?php endwhile; endif; ?>
                    </div>
                </div>

                <?php if ($sideVouchers && $sideVouchers->num_rows > 0): ?>
                    <div class="soft-shadow rounded-2xl p-4 border border-rose-500/20">
                        <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2"><i class="fas fa-ticket-alt text-rose-400"></i> Voucher</h6>
                        <div class="space-y-2">
                            <?php while($vv = $sideVouchers->fetch_assoc()): ?>
                                <div class="p-2 rounded-lg glass-effect border border-dashed border-rose-400/30">
                                    <p class="text-rose-400 font-bold text-xs"><?= htmlspecialchars($vv['Code']) ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <main class="storefront-builder-main col-span-12 lg:col-span-8">
            <div class="soft-shadow glass-effect rounded-2xl p-6">
                <?php if (!empty($centerBlocks)): ?>
                    <?php foreach ($centerBlocks as $block): ?>
                        <div class="mb-4"><?= renderBlock($block) ?></div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="storefront-page-placeholder soft-shadow glass-effect rounded-2xl p-6 sm:p-8 text-slate-200">
                        <div class="storefront-placeholder-icon"><i class="fa-solid fa-newspaper" aria-hidden="true"></i></div>
                        <div>
                            <p class="text-xs uppercase tracking-[.18em] text-indigo-300 font-semibold mb-2">Góc công nghệ</p>
                            <h1 class="font-montserrat text-2xl sm:text-3xl font-bold text-slate-100 mb-3">Bài viết mới sẽ sớm có mặt</h1>
                            <p class="text-slate-300 mb-5">Chúng tôi đang chuẩn bị nội dung hữu ích về sản phẩm và công nghệ. Trong lúc chờ, hãy khám phá các sản phẩm đang có tại cửa hàng.</p>
                            <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-500 transition">Khám phá sản phẩm <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i></a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <aside class="col-span-12 lg:col-span-2 hidden lg:block">
            <div class="space-y-4">
                <div class="soft-shadow rounded-2xl p-4 border border-indigo-500/10">
                    <h6 class="font-montserrat font-bold text-slate-100 mb-3 text-sm flex items-center gap-2"><i class="fas fa-shopping-basket text-indigo-400"></i> Giỏ hàng</h6>
                    <div>
                        <?php if($totalCartQty > 0): ?>
                            <p class="text-sm text-slate-300 mb-2">Bạn đang có <strong class="text-rose-400"><?= $totalCartQty ?></strong> món.</p>
                            <a href="payProduct.php" class="inline-block w-full text-center px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 text-white text-sm font-semibold">THANH TOÁN</a>
                        <?php else: ?>
                            <p class="text-slate-400 text-sm">Chưa có sản phẩm nào.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($rightBlocks)): foreach ($rightBlocks as $block): ?>
                    <div class="soft-shadow rounded-2xl p-4"><?= renderBlock($block) ?></div>
                <?php endforeach; endif; ?>
            </div>
        </aside>
    </div>
</div>

<?php include('template/footer.php') ?>
