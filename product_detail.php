<?php include('template/head.php') ?>
<?php include('template/header.php') ?>
<?php include('template/toastMess.php') ?>
<?php include_once 'model/m_wishlist.php'; ?>

<?php
    $id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
    $db = new M_database();
    $conn = $db->getConnection();
    $product = null;
    if ($stmt = $conn->prepare("SELECT * FROM products WHERE MaSP = ?")) {
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    } else {
        // fallback to safe escaped query if prepare fails
        $safeId = $db->real_escape_string($id);
        $db->setQuery("SELECT * FROM products WHERE MaSP = '$safeId'");
        $result = $db->excuteQuery();
        $product = $result ? $result->fetch_assoc() : null;
    }
    $db->close();

    if (!$product) {
        echo "<div class='container py-5'><h3 class='text-danger'>Sản phẩm không tồn tại</h3></div>";
        include('template/footer.php');
        exit;
    }
?>

<main class="storefront-product-detail max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-400">
        <a href="index.php" class="hover:text-indigo-200 transition">Trang chủ</a>
        <span class="mx-2 text-slate-600" aria-hidden="true">/</span>
        <span class="text-slate-200" aria-current="page"><?= htmlspecialchars((string)$product['TenSP'], ENT_QUOTES, 'UTF-8') ?></span>
    </nav>
    <div class="grid grid-cols-12 gap-6 items-start">
        <div class="col-span-12 md:col-span-5">
            <div class="storefront-product-detail-image soft-shadow glass-effect rounded-2xl overflow-hidden p-4 sm:p-6">
                <img src="<?= htmlspecialchars((string)$product['ImageSP'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-72 sm:h-96 object-contain bg-slate-900/60 rounded-xl" alt="<?= htmlspecialchars((string)$product['TenSP'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-span-12 md:col-span-7">
            <div class="storefront-product-summary soft-shadow glass-effect rounded-2xl p-5 sm:p-7">
                <?php if (!empty($product['PhanLoai'])): ?>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-400/10 border border-indigo-300/20 text-xs font-semibold text-indigo-200 mb-3"><?= htmlspecialchars((string)$product['PhanLoai'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <h1 class="text-2xl sm:text-3xl font-montserrat font-bold text-slate-100 mb-3"><?= htmlspecialchars((string)$product['TenSP'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php
                require_once 'model/m_comment.php';
                $cm = new M_comment();
                $avg = $cm->getAverageRating($product['MaSP']);
            ?>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mb-4 text-sm">
                <span class="text-amber-300" aria-label="Đánh giá trung bình <?= number_format((float)($avg['avg'] ?? 0), 1) ?> trên 5">
                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                    <strong><?= number_format((float)($avg['avg'] ?? 0), 1) ?> / 5</strong>
                </span>
                <span class="text-slate-400">(<?= (int)($avg['count'] ?? 0) ?> đánh giá)</span>
            </div>
            <script>
                (function(){
                    // Star rating widget
                    function initStars(containerSelector){
                        document.querySelectorAll(containerSelector).forEach(function(container){
                            var stars = container.querySelectorAll('.star');
                            var inputId = container.getAttribute('data-target-input');
                            var input = document.getElementById(inputId);
                            var setRating = function(value){
                                stars.forEach(function(s){
                                    var v = parseInt(s.dataset.value);
                                    var filled = v <= value;
                                    s.classList.toggle('filled', filled);
                                    s.innerText = filled ? '★' : '☆';
                                });
                                if (input) input.value = value || '';
                            };
                            stars.forEach(function(s){
                                s.addEventListener('mouseenter', function(){ setRating(parseInt(s.dataset.value)); });
                                s.addEventListener('click', function(){ setRating(parseInt(s.dataset.value)); });
                            });
                            container.addEventListener('mouseleave', function(){
                                // preserve selected value
                                var v = input ? parseInt(input.value||0) : 0;
                                setRating(v);
                            });
                        });
                    }
                    document.addEventListener('DOMContentLoaded', function(){ initStars('.star-rating'); });
                })();
            </script>
                <p class="text-sm text-slate-400">
                    Mã sản phẩm: <span class="text-slate-200"><?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!empty($product['NSX'])): ?>
                        <span class="mx-1 text-slate-600" aria-hidden="true">·</span>
                        Năm sản xuất: <span class="text-slate-200"><?= htmlspecialchars((string)$product['NSX'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </p>
                <div class="mt-5 mb-5 p-4 sm:p-5 rounded-2xl bg-slate-950/30 border border-slate-600/30">
                    <div class="text-3xl text-rose-300 font-bold"><?= number_format((float)$product['GiaTien'], 0, ',', '.') ?>đ</div>
                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-300 mt-3">
                        <div>Đã bán: <span class="font-semibold text-slate-100"><?= (int)($product['Sold'] ?? 0) ?></span></div>
                        <div class="<?= (int)($product['SoLuong'] ?? 0) > 0 ? 'text-emerald-300' : 'text-rose-300' ?>">
                            <?= (int)($product['SoLuong'] ?? 0) > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?>
                            <?php if ((int)($product['SoLuong'] ?? 0) > 0): ?>
                                <span class="text-slate-300">· <?= (int)$product['SoLuong'] ?> sản phẩm</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mb-5 text-slate-200">
                    <h2 class="font-semibold text-slate-100">Thông tin sản phẩm</h2>
                    <div class="mt-2 text-sm leading-7 text-slate-300"><?= nl2br(htmlspecialchars((string)$product['MoTa'], ENT_QUOTES, 'UTF-8')) ?></div>
                </div>

                <form method="post" action="controller/c_addToCart.php" class="storefront-add-to-cart mt-5 flex flex-col sm:flex-row sm:items-end gap-3">
                    <input type="hidden" id="product_id" name="product_id" value="<?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="flex items-center gap-3">
                        <label for="quantity" class="text-sm text-slate-300">Số lượng:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= (int)$product['SoLuong'] ?>" class="w-24 rounded-lg bg-slate-900/40 px-3 py-2.5 text-slate-100 border border-slate-600/60" <?= (int)$product['SoLuong'] > 0 ? 'required' : 'disabled' ?>>
                    </div>

                    <div class="flex flex-wrap gap-2 mt-2 sm:mt-0">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed" <?= (int)$product['SoLuong'] > 0 ? '' : 'disabled' ?>>
                            <i class="fa-solid fa-cart-plus" aria-hidden="true"></i> <?= (int)$product['SoLuong'] > 0 ? 'Thêm vào giỏ hàng' : 'Hết hàng' ?>
                        </button>
                        <?php $fav = ($isLoggedIn) ? (new M_wishlist())->isFavorited($maKH, $product['MaSP']) : false; ?>
                        <button type="button" class="px-4 py-2 rounded-xl border border-rose-500 text-rose-400 fav-btn" data-product-id="<?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?>" data-favorited="<?= $fav?1:0 ?>">
                            <i class="fas fa-heart <?= $fav? 'text-rose-400':'' ?>"></i>
                        </button>
                        <a href="index.php" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 text-slate-300">← Quay lại</a>
                    </div>
                </form>

            <script>
                (function(){
                    try {
                        document.querySelectorAll('.fav-btn').forEach(function(btn){
                            btn.addEventListener('click', function(e){
                                var productId = this.getAttribute('data-product-id');
                                var fav = this.getAttribute('data-favorited') === '1';
                                var action = fav ? 'remove' : 'add';
                                fetch('controller/c_wishlist.php', {
                                    method: 'POST',
                                    headers: {'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},
                                    body: 'action=' + encodeURIComponent(action) + '&product_id=' + encodeURIComponent(productId)
                                }).then(function(r){ return r.json(); }).then(function(data){
                                    if (data && data.success) {
                                        btn.setAttribute('data-favorited', fav ? '0' : '1');
                                        var ic = btn.querySelector('i.fas'); if (ic) {
                                            if (fav) { ic.classList.remove('text-rose-400'); ic.classList.add('text-slate-300'); }
                                            else { ic.classList.remove('text-slate-300'); ic.classList.add('text-rose-400'); }
                                        }
                                        var badge = document.querySelector('.wishlist-count'); if (badge) badge.innerText = data.count>99? '99+' : data.count;
                                    } else if (data && data.message) {
                                        alert(data.message);
                                    }
                                }).catch(function(err){ console.error(err); alert('Lỗi kết nối tới server'); });
                            });
                        });
                    } catch(e) { console.error(e); }
                })();
            </script>

            <hr class="my-6 border-slate-700/40">
            <div class="mt-4">
                <h4 class="text-lg font-semibold text-slate-100 mb-3">Đánh giá và bình luận</h4>
                <?php if (isset($_SESSION['user_id'])):
                    $hasComment = $cm->userHasComment($product['MaSP'], $_SESSION['user_id']);
                ?>
                    <?php if (!$hasComment): ?>
                    <form method="post" action="controller/c_comment.php" class="mb-4" id="comment-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="MaSP" value="<?= htmlspecialchars($product['MaSP']) ?>">
                        <div class="mb-2">
                            <label class="block text-sm text-slate-300 mb-1">Đánh giá:</label>
                            <div class="star-rating flex gap-1" data-target-input="rating-input">
                                <button type="button" class="star text-2xl px-3 py-2 rounded-md touch-manage" data-value="1">☆</button>
                                <button type="button" class="star text-2xl px-3 py-2 rounded-md touch-manage" data-value="2">☆</button>
                                <button type="button" class="star text-2xl px-3 py-2 rounded-md touch-manage" data-value="3">☆</button>
                                <button type="button" class="star text-2xl px-3 py-2 rounded-md touch-manage" data-value="4">☆</button>
                                <button type="button" class="star text-2xl px-3 py-2 rounded-md touch-manage" data-value="5">☆</button>
                            </div>
                            <input type="hidden" name="Rating" id="rating-input" value="">
                        </div>
                        <div class="mb-2">
                            <textarea name="Content" class="w-full rounded-lg bg-slate-900/40 px-3 py-2 text-slate-100 min-h-[80px]" placeholder="Viết bình luận..."></textarea>
                        </div>
                        <button class="px-4 py-2 rounded-lg bg-indigo-600 text-white w-full sm:w-auto">Gửi</button>
                    </form>
                    <?php else: ?>
                        <p class="text-slate-300">Bạn đã gửi đánh giá/bình luận cho sản phẩm này. Nếu muốn chỉnh sửa, tìm bình luận của bạn bên dưới và chọn <strong>Sửa</strong>.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p><a href="signIn.php" class="text-indigo-400">Đăng nhập</a> để đánh giá hoặc bình luận.</p>
                <?php endif; ?>

                <?php
                    $comments = $cm->getCommentsByProduct($product['MaSP']);
                    if ($comments && $comments->num_rows > 0):
                        while ($c = $comments->fetch_assoc()):
                            if ($c['Hidden']) {
                                $isOwner = (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $c['MaTK']);
                                $isAdmin = isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1;
                                if (!($isOwner || $isAdmin)) continue;
                            }
                ?>
                    <?php $hiddenClass = (isset($c['Hidden']) && $c['Hidden']) ? 'opacity-60' : ''; ?>
                    <div class="p-3 rounded-lg mb-3 bg-slate-900/30 <?= $hiddenClass ?>">
                        <div class="flex flex-col sm:flex-row items-start gap-3">
                            <?php $avatarSrc = !empty($c['Avatar']) ? $c['Avatar'] : 'media/image/avatars/default.png'; ?>
                            <img src="<?= htmlspecialchars($avatarSrc) ?>" alt="avatar" class="w-12 h-12 rounded-full object-cover comment-avatar mb-2 sm:mb-0">
                            <div class="flex-1">
                                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
                                    <div>
                                        <strong class="text-slate-100"><?= htmlspecialchars($c['TenTK']) ?></strong>
                                        <?php if (!empty($c['Rating'])): ?><span class="text-amber-400"> - <?= intval($c['Rating']) ?>★</span><?php endif; ?>
                                        <div class="text-xs text-slate-400"><?= htmlspecialchars((string)$c['CreatedAt'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                    <div class="text-right mt-2 sm:mt-0">
                                        <?php $isOwner = (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $c['MaTK']); $isAdmin = isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1; ?>
                                        <?php if ($isAdmin || $isOwner): ?>
                                            <div class="comment-actions">
                                                <a href="#" onclick="document.getElementById('edit-<?= $c['id'] ?>').style.display='block';return false;" class="inline-block text-sm text-indigo-400 mr-2">Sửa</a>
                                                <a href="controller/c_comment.php?action=delete&id=<?= $c['id'] ?>&MaSP=<?= urlencode($product['MaSP']) ?>" onclick="return confirm('Xóa bình luận này?')" class="inline-block text-sm text-rose-400">Xóa</a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mt-2 text-sm text-slate-200"><?= nl2br(htmlspecialchars($c['Content'])) ?></div>

                                <div id="edit-<?= $c['id'] ?>" style="display:none;margin-top:8px;">
                                    <form method="post" action="controller/c_comment.php" class="mt-3 space-y-2">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                        <input type="hidden" name="MaSP" value="<?= htmlspecialchars($product['MaSP']) ?>">
                                        <div>
                                            <select name="Rating" class="rounded-lg bg-slate-900/40 px-2 py-1 text-slate-100 w-full sm:w-auto">
                                                <option value="">Không đánh giá</option>
                                                <?php for ($r=5;$r>=1;$r--): ?>
                                                    <option value="<?= $r ?>" <?= (isset($c['Rating']) && $c['Rating']==$r)?'selected':'' ?>><?= $r ?> sao</option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <textarea name="Content" class="w-full rounded-lg bg-slate-900/40 px-3 py-2 text-slate-100 min-h-[80px]"><?= htmlspecialchars($c['Content']) ?></textarea>
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <button class="px-3 py-2 rounded bg-indigo-600 text-white w-full sm:w-auto" type="submit">Lưu</button>
                                            <button class="px-3 py-2 rounded bg-slate-700 text-slate-200 w-full sm:w-auto" type="button" onclick="this.closest('#edit-<?= $c['id'] ?>').style.display='none'">Hủy</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php
                        endwhile;
                    else:
                ?>
                    <p class="text-slate-400">Chưa có bình luận nào.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include('template/footer.php') ?>
