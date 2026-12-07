<?php
    if (session_status() == PHP_SESSION_NONE) session_start();
    $maTK = $_SESSION['user_id'] ?? 0;
    if (!$maTK) {
        $_SESSION['toast'] = ['title'=>'Lỗi','message'=>'Vui lòng đăng nhập để xem yêu thích','type'=>'error'];
        header('Location: signIn.php'); exit;
    }
    include('template/head.php');
    include('template/header.php');
    include_once 'model/m_wishlist.php';
    include_once 'model/m_giohang.php';
    $mw = new M_wishlist();
    $results = $mw->getByUser($maTK);
?>
<main class="storefront-wishlist-page max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8" style="min-height:60vh;">
    <div class="storefront-wishlist-heading mb-6">
        <p class="text-xs uppercase tracking-[.18em] text-indigo-300 font-semibold mb-2">Bộ sưu tập của bạn</p>
        <h1 class="text-2xl sm:text-3xl font-montserrat font-bold text-slate-100">Sản phẩm yêu thích</h1>
        <p class="text-sm text-slate-300 mt-2">Lưu lại sản phẩm để dễ dàng tìm thấy khi bạn sẵn sàng mua.</p>
    </div>
    <?php if ($results && $results->num_rows>0): ?>
        <div class="storefront-wishlist-grid grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            <?php while($r = $results->fetch_assoc()): ?>
                <article class="storefront-wishlist-card soft-shadow glass-effect rounded-2xl overflow-hidden flex flex-col h-full">
                        <a href="product_detail.php?id=<?= rawurlencode((string)$r['MaSP']) ?>" class="storefront-wishlist-image block w-full h-48 bg-slate-900/70 p-4" tabindex="-1" aria-hidden="true">
                            <img src="<?= htmlspecialchars((string)$r['ImageSP'], ENT_QUOTES, 'UTF-8') ?>" class="object-contain h-full w-full" alt="">
                        </a>
                        <div class="p-4 flex-1 flex flex-col">
                            <h2 class="font-semibold text-sm text-slate-100 mb-2 line-clamp-2">
                                <a href="product_detail.php?id=<?= rawurlencode((string)$r['MaSP']) ?>" class="hover:text-indigo-200 transition"><?= htmlspecialchars((string)$r['TenSP'], ENT_QUOTES, 'UTF-8') ?></a>
                            </h2>
                            <div class="text-rose-300 font-bold text-lg mb-4"><?= number_format((float)$r['GiaTien'], 0, ',', '.') ?>đ</div>
                            <div class="mt-auto flex flex-wrap items-center gap-2">
                                <a href="product_detail.php?id=<?= rawurlencode((string)$r['MaSP']) ?>" class="inline-flex flex-1 justify-center px-3 py-2 rounded-lg border border-indigo-400/50 text-indigo-200 hover:bg-indigo-500/10 transition">Chi tiết</a>
                                <form method="post" action="controller/c_addToCart.php" class="flex-1">
                                    <input type="hidden" name="product_id" value="<?= htmlspecialchars((string)$r['MaSP'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="w-full px-3 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-500 transition" type="submit">Thêm vào giỏ</button>
                                </form>
                                <button type="button" class="storefront-wishlist-remove px-3 py-2 rounded-lg border border-slate-600 text-rose-300 hover:bg-rose-500/10 transition fav-btn" data-product-id="<?= htmlspecialchars((string)$r['MaSP'], ENT_QUOTES, 'UTF-8') ?>" data-favorited="1" title="Bỏ yêu thích" aria-label="Bỏ <?= htmlspecialchars((string)$r['TenSP'], ENT_QUOTES, 'UTF-8') ?> khỏi yêu thích">
                                    <i class="fas fa-heart" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="storefront-wishlist-empty soft-shadow glass-effect rounded-2xl px-6 py-12 text-center" role="status">
            <span class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-rose-400/10 text-rose-200 text-2xl mb-4" aria-hidden="true"><i class="fa-solid fa-heart"></i></span>
            <h2 class="font-montserrat text-lg font-semibold text-slate-100 mb-2">Danh sách yêu thích còn trống</h2>
            <p class="text-sm text-slate-300 mb-5">Khám phá cửa hàng và nhấn biểu tượng trái tim để lưu sản phẩm.</p>
            <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-500 transition">Khám phá sản phẩm <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i></a>
        </div>
    <?php endif; ?>
</main>

<?php include('template/footer.php'); ?>
