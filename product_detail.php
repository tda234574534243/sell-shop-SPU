<?php include('template/head.php') ?>
<?php include('template/header.php') ?>
<?php include('template/toastMess.php') ?>
<?php include_once 'model/m_wishlist.php'; ?>

<?php
    $id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
    $db = new M_database();
    $conn = $db->getConnection();
    $product = null;
    if ($stmt = $conn->prepare("SELECT * FROM Products WHERE MaSP = ?")) {
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    } else {
        // fallback to safe escaped query if prepare fails
        $safeId = $db->real_escape_string($id);
        $db->setQuery("SELECT * FROM Products WHERE MaSP = '$safeId'");
        $result = $db->excuteQuery();
        $product = $result ? $result->fetch_assoc() : null;
    }
    $db->close();

    if (!$product) {
        echo "<div class='container py-5'><h3 class='text-danger'>Sản phẩm không tồn tại</h3></div>";
        include('template/footer.php');
        exit;
    }

    require_once 'model/m_comment.php';
    require_once 'helper/review_images.php';
    $cm = new M_comment();
    $avg = $cm->getAverageRating($product['MaSP']);
    $commentsResult = $cm->getCommentsByProduct($product['MaSP']);
    $reviews = [];
    $ratingDistribution = array_fill(1, 5, 0);
    $viewerId = $_SESSION['user_id'] ?? null;
    $viewerIsAdmin = isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1;
    $viewerReviewId = null;

    if ($commentsResult) {
        while ($review = $commentsResult->fetch_assoc()) {
            $review['isOwner'] = $viewerId !== null && $viewerId == $review['MaTK'];
            $review['canEdit'] = $viewerIsAdmin
                || ($review['isOwner'] && $cm->userCanReview($product['MaSP'], $review['MaTK']));
            if (!empty($review['Hidden']) && !$review['isOwner'] && !$viewerIsAdmin) {
                continue;
            }

            if ($review['isOwner'] && $viewerReviewId === null) {
                $viewerReviewId = (int)$review['id'];
            }
            $reviews[] = $review;
            $rating = (int)($review['Rating'] ?? 0);
            if (empty($review['Hidden']) && $rating >= 1 && $rating <= 5) {
                $ratingDistribution[$rating]++;
            }
        }
    }

    $ratingCount = array_sum($ratingDistribution);
    $averageRating = (float)($avg['avg'] ?? 0);
    $roundedRating = (int)round($averageRating);
    $hasReview = false;
    $canReview = false;
    if ($viewerId !== null) {
        $hasReview = $cm->userHasComment($product['MaSP'], $viewerId);
        $canReview = $cm->userCanReview($product['MaSP'], $viewerId);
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
                    <span class="storefront-product-category inline-flex items-center text-xs font-semibold text-indigo-200 mb-3"><?= htmlspecialchars((string)$product['PhanLoai'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <h1 class="text-2xl sm:text-3xl font-montserrat font-bold text-slate-100 mb-3"><?= htmlspecialchars((string)$product['TenSP'], ENT_QUOTES, 'UTF-8') ?></h1>
            <a class="storefront-rating-link" href="#reviews" aria-label="Xem <?= $ratingCount ?> đánh giá, điểm trung bình <?= number_format($averageRating, 1) ?> trên 5">
                <span class="storefront-rating-stars" aria-hidden="true">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                        <span class="<?= $star <= $roundedRating ? 'is-filled' : '' ?>">★</span>
                    <?php endfor; ?>
                </span>
                <strong><?= $ratingCount > 0 ? number_format($averageRating, 1) . ' / 5' : 'Chưa có đánh giá' ?></strong>
                <?php if ($ratingCount > 0): ?>
                    <span class="storefront-rating-count"><?= $ratingCount ?> đánh giá</span>
                <?php endif; ?>
                <span class="storefront-rating-link-text">Xem đánh giá</span>
            </a>
                <p class="text-sm text-slate-400">
                    Mã sản phẩm: <span class="text-slate-200"><?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!empty($product['NSX'])): ?>
                        <span class="mx-1 text-slate-600" aria-hidden="true">·</span>
                        Ngày sản xuất: <span class="text-slate-200"><?= htmlspecialchars((string)$product['NSX'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if (!empty($product['BaoHanh'])): ?>
                        <span class="mx-1 text-slate-600" aria-hidden="true">·</span>
                        Bảo hành: <span class="text-slate-200"><?= htmlspecialchars((string)$product['BaoHanh'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </p>
                <div class="mt-5 mb-5 p-4 sm:p-5 rounded-2xl bg-slate-950/30 border border-slate-600/30">
                    <div class="text-xs uppercase tracking-wider text-slate-400">Giá bán</div>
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

        </div>
    </div>
    </div>

    <section id="reviews" class="storefront-reviews" aria-labelledby="reviews-title">
        <div class="storefront-reviews-heading">
            <div>
                <p class="storefront-eyebrow">TRẢI NGHIỆM KHÁCH HÀNG</p>
                <h2 id="reviews-title">Đánh giá sản phẩm</h2>
                <p>Đánh giá thực tế giúp bạn chọn sản phẩm phù hợp hơn.</p>
            </div>
            <a class="storefront-review-cta" href="#write-review">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                Viết đánh giá
            </a>
        </div>

        <div class="storefront-review-layout">
            <aside class="storefront-rating-summary" aria-label="Tổng quan đánh giá">
                <div class="storefront-rating-overview">
                    <strong class="storefront-rating-average"><?= $ratingCount > 0 ? number_format($averageRating, 1) : '—' ?></strong>
                    <span class="storefront-rating-out-of">/ 5</span>
                </div>
                <div class="storefront-rating-stars storefront-rating-stars-large" aria-label="Trung bình <?= number_format($averageRating, 1) ?> trên 5 sao">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                        <span class="<?= $star <= $roundedRating ? 'is-filled' : '' ?>" aria-hidden="true">★</span>
                    <?php endfor; ?>
                </div>
                <p class="storefront-rating-total">Dựa trên <?= $ratingCount ?> đánh giá</p>

                <div class="storefront-rating-breakdown" aria-label="Phân bố số sao">
                    <?php for ($star = 5; $star >= 1; $star--):
                        $starCount = $ratingDistribution[$star];
                        $starPercent = $ratingCount > 0 ? (int)round(($starCount / $ratingCount) * 100) : 0;
                    ?>
                        <div class="storefront-rating-row">
                            <span class="storefront-rating-label"><?= $star ?> <span aria-hidden="true">★</span></span>
                            <span class="storefront-rating-track" role="progressbar" aria-label="<?= $star ?> sao" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $starPercent ?>">
                                <span style="width: <?= $starPercent ?>%"></span>
                            </span>
                            <span class="storefront-rating-row-count"><?= $starCount ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </aside>

            <div class="storefront-review-content">
                <section id="write-review" class="storefront-review-form-card" aria-labelledby="write-review-title">
                    <div class="storefront-review-form-heading">
                        <div>
                            <h3 id="write-review-title">Chia sẻ trải nghiệm của bạn</h3>
                            <p>Đánh giá chỉ dành cho khách đã thanh toán hoặc nhận sản phẩm.</p>
                        </div>
                        <span class="storefront-review-form-icon" aria-hidden="true">
                            <i class="fa-regular fa-star"></i>
                        </span>
                    </div>

                    <?php if ($viewerId === null): ?>
                        <div class="storefront-review-notice">
                            <p>Đăng nhập để xem điều kiện và gửi đánh giá sản phẩm.</p>
                            <a href="signIn.php" class="storefront-review-action">Đăng nhập</a>
                        </div>
                    <?php elseif (!$canReview): ?>
                        <p class="storefront-review-notice" role="status">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                            Chỉ khách hàng đã thanh toán hoặc đã nhận sản phẩm này mới được đánh giá.
                        </p>
                    <?php elseif ($hasReview): ?>
                        <p class="storefront-review-notice" role="status">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            Bạn đã gửi đánh giá cho sản phẩm này.
                            <?php if ($viewerReviewId !== null): ?>
                                <a href="#review-<?= $viewerReviewId ?>">Xem đánh giá của bạn</a>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <form method="post" action="controller/c_comment.php" class="storefront-review-form" id="comment-form" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="MaSP" value="<?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?>">

                            <fieldset class="storefront-rating-fieldset" data-rating-widget>
                                <legend>Chọn số sao <span>(không bắt buộc)</span></legend>
                                <div class="storefront-rating-options">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <input class="storefront-rating-input" type="radio" name="Rating" id="review-rating-<?= $star ?>" value="<?= $star ?>">
                                        <label class="storefront-rating-option" for="review-rating-<?= $star ?>" data-value="<?= $star ?>">
                                            <span aria-hidden="true">☆</span>
                                            <span class="sr-only"><?= $star ?> sao</span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                                <p id="rating-selection" class="storefront-rating-selection" aria-live="polite">Chưa chọn số sao</p>
                            </fieldset>

                            <div class="storefront-review-field">
                                <label for="review-content">Bình luận</label>
                                <textarea id="review-content" name="Content" rows="4" maxlength="2000" placeholder="Điều gì bạn thích nhất ở sản phẩm này?"></textarea>
                                <p class="storefront-review-hint">Chia sẻ ngắn gọn về chất lượng, trải nghiệm sử dụng hoặc điểm cần lưu ý.</p>
                            </div>

                            <div class="storefront-review-field">
                                <label for="review-images">Ảnh minh chứng <span>(không bắt buộc)</span></label>
                                <input
                                    id="review-images"
                                    class="storefront-review-file-input"
                                    type="file"
                                    name="ReviewImages[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                >
                                <p class="storefront-review-hint">Tối đa 3 ảnh JPG, PNG hoặc WebP; mỗi ảnh không quá 2 MB.</p>
                                <div id="review-image-preview" class="storefront-review-image-preview" aria-live="polite"></div>
                            </div>

                            <button type="submit" class="storefront-review-submit">
                                <i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
                                Gửi đánh giá
                            </button>
                        </form>
                    <?php endif; ?>
                </section>

                <div id="review-list" class="storefront-review-list-heading">
                    <div>
                        <h3>Nhận xét từ khách hàng</h3>
                        <p><?= count($reviews) ?> nhận xét · <?= $ratingCount ?> lượt chấm sao</p>
                    </div>
                </div>

                <?php if ($reviews): ?>
                    <div class="storefront-review-list">
                        <?php foreach ($reviews as $review):
                            $reviewRating = (int)($review['Rating'] ?? 0);
                            $reviewImages = review_decode_image_paths($review['ImagePaths'] ?? null);
                            $reviewTimestamp = strtotime((string)$review['CreatedAt']);
                            $reviewDateTime = $reviewTimestamp !== false ? date(DATE_ATOM, $reviewTimestamp) : (string)$review['CreatedAt'];
                            $reviewDateLabel = $reviewTimestamp !== false ? date('d/m/Y H:i', $reviewTimestamp) : (string)$review['CreatedAt'];
                        ?>
                            <article id="review-<?= (int)$review['id'] ?>" class="storefront-review-card <?= !empty($review['Hidden']) ? 'is-hidden' : '' ?>">
                                <div class="storefront-review-avatar">
                                    <?php if (!empty($review['Avatar'])): ?>
                                        <img src="<?= htmlspecialchars((string)$review['Avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="storefront-review-body">
                                    <div class="storefront-review-meta">
                                        <div>
                                            <div class="storefront-review-author">
                                                <strong><?= htmlspecialchars((string)$review['TenTK'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <?php if (!empty($review['Hidden'])): ?>
                                                    <span class="storefront-review-hidden-label">Đang ẩn</span>
                                                <?php endif; ?>
                                            </div>
                                            <time class="storefront-review-date" datetime="<?= htmlspecialchars($reviewDateTime, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($reviewDateLabel, ENT_QUOTES, 'UTF-8') ?></time>
                                        </div>
                                        <?php if ($reviewRating > 0): ?>
                                            <span class="storefront-review-score" aria-label="<?= $reviewRating ?> trên 5 sao">
                                                <span aria-hidden="true">★</span> <?= $reviewRating ?>.0/5
                                            </span>
                                        <?php else: ?>
                                            <span class="storefront-review-text-label">Bình luận</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (trim((string)$review['Content']) !== ''): ?>
                                        <p class="storefront-review-text"><?= nl2br(htmlspecialchars((string)$review['Content'], ENT_QUOTES, 'UTF-8')) ?></p>
                                    <?php endif; ?>

                                    <?php if ($reviewImages): ?>
                                        <div class="storefront-review-images" aria-label="Ảnh minh chứng trong đánh giá">
                                            <?php foreach ($reviewImages as $imageIndex => $imagePath): ?>
                                                <a href="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                                    <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh minh chứng <?= $imageIndex + 1 ?>" loading="lazy">
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($review['isOwner'] || $viewerIsAdmin): ?>
                                        <div class="storefront-review-actions">
                                            <?php if ($review['canEdit']): ?>
                                                <details class="storefront-review-edit">
                                                    <summary>Chỉnh sửa</summary>
                                                    <form method="post" action="controller/c_comment.php" class="storefront-edit-form">
                                                        <input type="hidden" name="action" value="edit">
                                                        <input type="hidden" name="id" value="<?= (int)$review['id'] ?>">
                                                        <input type="hidden" name="MaSP" value="<?= htmlspecialchars((string)$product['MaSP'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <label for="edit-rating-<?= (int)$review['id'] ?>">Số sao</label>
                                                        <select id="edit-rating-<?= (int)$review['id'] ?>" name="Rating">
                                                            <option value="">Không chấm sao</option>
                                                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                                                <option value="<?= $star ?>" <?= $reviewRating === $star ? 'selected' : '' ?>><?= $star ?> sao</option>
                                                            <?php endfor; ?>
                                                        </select>
                                                        <label for="edit-content-<?= (int)$review['id'] ?>">Bình luận</label>
                                                        <textarea id="edit-content-<?= (int)$review['id'] ?>" name="Content" rows="3"><?= htmlspecialchars((string)$review['Content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        <button type="submit" class="storefront-review-action">Lưu thay đổi</button>
                                                    </form>
                                                </details>
                                            <?php endif; ?>
                                            <a class="storefront-review-delete" href="controller/c_comment.php?action=delete&id=<?= (int)$review['id'] ?>&amp;MaSP=<?= rawurlencode((string)$product['MaSP']) ?>" onclick="return confirm('Xóa đánh giá này?')">Xóa</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="storefront-review-empty">
                        <span aria-hidden="true"><i class="fa-regular fa-comments"></i></span>
                        <h4>Chưa có nhận xét nào</h4>
                        <p>Hãy là người đầu tiên chia sẻ trải nghiệm về sản phẩm này.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var imageInput = document.getElementById('review-images');
        var imagePreview = document.getElementById('review-image-preview');
        if (imageInput && imagePreview) {
            var previewUrls = [];
            imageInput.addEventListener('change', function () {
                previewUrls.forEach(function (url) { URL.revokeObjectURL(url); });
                previewUrls = [];
                imagePreview.replaceChildren();

                Array.prototype.forEach.call(imageInput.files, function (file) {
                    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return;
                    var url = URL.createObjectURL(file);
                    previewUrls.push(url);
                    var image = document.createElement('img');
                    image.src = url;
                    image.alt = file.name;
                    imagePreview.appendChild(image);
                });
            });
        }

        var ratingWidget = document.querySelector('[data-rating-widget]');
        if (!ratingWidget) return;

        var inputs = ratingWidget.querySelectorAll('.storefront-rating-input');
        var labels = ratingWidget.querySelectorAll('.storefront-rating-option');
        var status = document.getElementById('rating-selection');

        function selectedValue() {
            var selected = ratingWidget.querySelector('.storefront-rating-input:checked');
            return selected ? parseInt(selected.value, 10) : 0;
        }

        function paint(value) {
            labels.forEach(function (label) {
                var active = parseInt(label.dataset.value, 10) <= value;
                label.classList.toggle('is-lit', active);
                var star = label.querySelector('[aria-hidden="true"]');
                if (star) star.textContent = active ? '★' : '☆';
            });
        }

        inputs.forEach(function (input) {
            input.addEventListener('change', function () {
                paint(selectedValue());
                if (status) status.textContent = 'Bạn đã chọn ' + input.value + ' sao';
            });
            input.addEventListener('focus', function () {
                paint(parseInt(input.value, 10));
            });
        });

        labels.forEach(function (label) {
            label.addEventListener('mouseenter', function () {
                paint(parseInt(label.dataset.value, 10));
            });
        });

        ratingWidget.addEventListener('mouseleave', function () {
            paint(selectedValue());
        });
        ratingWidget.addEventListener('focusout', function (event) {
            if (!ratingWidget.contains(event.relatedTarget)) paint(selectedValue());
        });
    });
</script>

<?php include('template/footer.php') ?>
