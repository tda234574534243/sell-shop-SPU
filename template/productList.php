<?php
    $db = new M_database();

   $db->setQuery("SELECT DISTINCT RIGHT(NSX, 4) as YearOnly FROM products ORDER BY YearOnly DESC");
    $resYear = $db->excuteQuery();
    $years = [];
    while ($row = $resYear->fetch_assoc()) {
        $years[] = $row['YearOnly'];
    }

    // Lấy danh sách phân loại
    $db->setQuery("SELECT DISTINCT PhanLoai FROM products");
    $resCategory = $db->excuteQuery();
    $categories = [];
    while ($row = $resCategory->fetch_assoc()) {
        $categories[] = $row['PhanLoai'];
    }

    // Lấy filter từ URL
    $rawYear = $_GET['year'] ?? '';
    $rawCategory = $_GET['category'] ?? '';
    $rawSortPrice = $_GET['sort'] ?? '';
    $rawQuery = $_GET['query'] ?? '';
    $filterYear = is_string($rawYear) ? $rawYear : '';
    $filterCategory = is_string($rawCategory) ? $rawCategory : '';
    $sortPrice = is_string($rawSortPrice) ? $rawSortPrice : '';
    $query = is_string($rawQuery) ? trim($rawQuery) : '';

    // Xây dựng query động
    $sql = "SELECT * FROM products WHERE 1=1";

    // Lọc theo năm sản xuất
    if ($filterYear !== '' && preg_match('/^\d{4}$/', $filterYear)) {
        $sql .= " AND RIGHT(NSX, 4) = " . (int)$filterYear;
    }

    // Lọc theo phân loại
    if ($filterCategory !== '') {
        $sql .= " AND PhanLoai = '" . $db->conn->real_escape_string($filterCategory) . "'";
    }

    if ($query !== '') {
        $keywords = preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY);
        $searchConditions = [];
        foreach ($keywords as $word) {
            $word = $db->conn->real_escape_string($word);
            $searchConditions[] = "(TenSP LIKE '%$word%' OR MaSP LIKE '%$word%' OR PhanLoai LIKE '%$word%' OR MoTa LIKE '%$word%' OR GiaTien LIKE '%$word%')";
        }
        if ($searchConditions) {
            $sql .= " AND (" . implode(' OR ', $searchConditions) . ")";
        }
    }


    // Order handling: support price sort (sort=asc/desc), order by rating or bestseller via 'order' param
    $rawOrder = $_GET['order'] ?? '';
    $orderParam = is_string($rawOrder) ? $rawOrder : '';

    // Default select (we may need avg rating)
    $useRating = ($orderParam === 'rating');

    if ($useRating) {
        // select with subquery avg rating
        $sql = str_replace("SELECT * FROM products", "SELECT p.*, COALESCE((SELECT AVG(Rating) FROM Comments WHERE MaSP = p.MaSP),0) as avgR FROM products p", $sql);
    }

    // Build ORDER BY clause
    $orderClause = '';
    if ($sortPrice === 'asc') {
        $orderClause = 'GiaTien ASC';
    } elseif ($sortPrice === 'desc') {
        $orderClause = 'GiaTien DESC';
    }

    if ($orderParam === 'rating') {
        $orderClause = 'avgR DESC';
    } elseif ($orderParam === 'bestseller') {
        $orderClause = 'Sold DESC';
    }

    if ($orderClause !== '') {
        $sql .= ' ORDER BY ' . $orderClause;
    }

    // Thực thi query và lấy dữ liệu
    $db->setQuery($sql);
    $result = $db->excuteQuery();

    $products = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }

    $db->close();
?>


<div class="container__product storefront-product-browser max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="storefront-product-heading mb-6">
        <p class="text-xs uppercase tracking-[.2em] text-indigo-300 font-semibold mb-2">Khám phá cửa hàng</p>
        <h2 class="text-slate-100 text-2xl sm:text-3xl font-montserrat font-bold">
            <?= $query !== '' ? 'Kết quả tìm kiếm' : 'Danh sách sản phẩm' ?>
        </h2>
        <?php if ($query !== ''): ?>
            <p class="text-slate-300 mt-2">Từ khóa: <span class="font-semibold text-indigo-200">“<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>”</span></p>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-12 gap-6">
        <!-- Filters -->
        <aside class="col-span-12 lg:col-span-3">
            <div class="storefront-product-filters soft-shadow glass-effect rounded-2xl p-4 sm:p-5">
                <h3 class="font-montserrat font-semibold text-slate-100 mb-1">Lọc sản phẩm</h3>
                <p class="text-xs text-slate-400 mb-4">Tinh chỉnh danh sách theo nhu cầu của bạn.</p>
                <form method="get" class="space-y-3">
                    <div>
                        <label for="product-query" class="block text-sm text-slate-200 mb-1">Từ khóa</label>
                        <input id="product-query" type="search" name="query" class="w-full glass-effect rounded-xl px-3 py-2.5 text-slate-100 placeholder-slate-400 bg-slate-800/40 border border-slate-700" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tên, mã, mô tả...">
                    </div>
                    <div>
                        <label for="product-year" class="block text-sm text-slate-200 mb-1">Năm sản xuất</label>
                        <select id="product-year" name="year" class="w-full glass-effect rounded-xl px-3 py-2.5 text-slate-100 bg-slate-800/40 border border-slate-700">
                            <option value="">Tất cả</option>
                            <?php foreach($years as $y): ?>
                                <option value="<?= htmlspecialchars((string)$y, ENT_QUOTES, 'UTF-8') ?>" <?= $filterYear===(string)$y?'selected':'' ?>><?= htmlspecialchars((string)$y, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="product-category" class="block text-sm text-slate-200 mb-1">Danh mục</label>
                        <select id="product-category" name="category" class="w-full glass-effect rounded-xl px-3 py-2.5 text-slate-100 bg-slate-800/40 border border-slate-700">
                            <option value="">Tất cả</option>
                            <?php foreach($categories as $c): ?>
                                <option value="<?= htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') ?>" <?= $filterCategory===(string)$c?'selected':'' ?>><?= htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="product-sort" class="block text-sm text-slate-200 mb-1">Sắp xếp theo giá</label>
                        <select id="product-sort" name="sort" class="w-full glass-effect rounded-xl px-3 py-2.5 text-slate-100 bg-slate-800/40 border border-slate-700">
                            <option value="">Không</option>
                            <option value="asc" <?= $sortPrice==='asc'?'selected':'' ?>>Giá tăng dần</option>
                            <option value="desc" <?= $sortPrice==='desc'?'selected':'' ?>>Giá giảm dần</option>
                        </select>
                    </div>
                    <div>
                        <label for="product-order" class="block text-sm text-slate-200 mb-1">Ưu tiên hiển thị</label>
                        <select id="product-order" name="order" class="w-full glass-effect rounded-xl px-3 py-2.5 text-slate-100 bg-slate-800/40 border border-slate-700">
                            <option value="">Mặc định</option>
                            <option value="rating" <?= $orderParam==='rating'?'selected':'' ?>>Đánh giá cao</option>
                            <option value="bestseller" <?= $orderParam==='bestseller'?'selected':'' ?>>Bán chạy</option>
                        </select>
                    </div>
                    <div class="space-y-2 pt-1">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white font-semibold transition">Áp dụng bộ lọc</button>
                        <?php if ($query !== '' || $filterYear !== '' || $filterCategory !== '' || $sortPrice !== '' || $orderParam !== ''): ?>
                            <a href="<?= htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?'), ENT_QUOTES, 'UTF-8') ?>" class="block text-center py-2 rounded-xl border border-slate-600/70 text-slate-300 hover:text-white hover:border-indigo-400 transition">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </aside>

        <section class="col-span-12 lg:col-span-9" aria-label="Danh sách sản phẩm">
    <?php
        // Pagination: show at most 3 rows per page. Grid shows 4 columns on large screens => 3 rows * 4 cols = 12 items per page.
        $perPage = 12;
        $total = count($products);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        if ($currentPage > $totalPages) $currentPage = $totalPages;
        $start = ($currentPage - 1) * $perPage;
        $pageItems = array_slice($products, $start, $perPage);
    ?>

        <div class="storefront-product-toolbar flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <p class="text-sm text-slate-300" aria-live="polite">
                Tìm thấy <strong class="text-slate-100"><?= $total ?></strong> sản phẩm
            </p>
            <p class="text-xs text-slate-400">Trang <?= $currentPage ?> / <?= $totalPages ?></p>
        </div>

        <div class="storefront-product-grid grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
                <?php if(empty($products)): ?>
                <div class="storefront-empty-state col-span-full soft-shadow glass-effect rounded-2xl px-6 py-12 text-center">
                    <i class="fa-solid fa-magnifying-glass text-3xl text-indigo-300 mb-3" aria-hidden="true"></i>
                    <h3 class="font-montserrat text-lg font-semibold text-slate-100 mb-2">Chưa tìm thấy sản phẩm phù hợp</h3>
                    <p class="text-slate-300 text-sm">Thử đổi từ khóa hoặc xóa bớt một vài bộ lọc nhé.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pageItems as $product): ?>
                    <article class="storefront-product-card soft-shadow glass-effect rounded-2xl overflow-hidden h-full flex flex-col">
                            <a href="product_detail.php?id=<?= rawurlencode((string)$product['MaSP']) ?>" class="storefront-product-image block h-44 sm:h-48 bg-slate-900/70 p-3" tabindex="-1" aria-hidden="true">
                                <img src="<?= htmlspecialchars((string)$product['ImageSP'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-contain">
                            </a>
                            <div class="storefront-product-info p-4 flex-1 flex flex-col">
                                <?php if (!empty($product['PhanLoai'])): ?>
                                    <span class="storefront-product-category self-start text-xs text-indigo-200 mb-2"><?= htmlspecialchars((string)$product['PhanLoai'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <h3 class="text-sm md:text-base font-semibold text-slate-100 mb-2 line-clamp-2">
                                    <a href="product_detail.php?id=<?= rawurlencode((string)$product['MaSP']) ?>" class="hover:text-indigo-200 transition"><?= htmlspecialchars((string)$product['TenSP'], ENT_QUOTES, 'UTF-8') ?></a>
                                </h3>
                                <?php if (isset($product['Sold'])): ?>
                                    <p class="text-xs text-slate-400 mb-3"><?= (int)$product['Sold'] ?> đã bán</p>
                                <?php endif; ?>
                                <div class="mt-auto">
                                    <div class="text-rose-300 font-bold text-lg"><?= number_format((float)$product['GiaTien'], 0, ',', '.') ?>đ</div>
                                    <a href="product_detail.php?id=<?= rawurlencode((string)$product['MaSP']) ?>" class="storefront-product-cta inline-flex items-center justify-center gap-2 w-full mt-3 py-2.5 rounded-xl bg-indigo-500/15 border border-indigo-300/30 text-indigo-100 font-semibold hover:bg-indigo-500 hover:text-white transition">
                                        Xem chi tiết <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </a>
                                </div>
                                </div>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Product pagination" class="mt-6">
                    <div class="flex justify-center">
                        <div class="inline-flex items-center space-x-2 bg-slate-900/40 soft-shadow glass-effect rounded-full px-3 py-2">
                            <?php
                                $params = $_GET;
                                unset($params['page']);
                                $base = strtok($_SERVER["REQUEST_URI"], '?');
                                $baseQuery = http_build_query($params);
                                if ($baseQuery) $base .= '?' . $baseQuery . '&page='; else $base .= '?page=';
                            ?>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a href="<?= $base . $p ?>" class="px-3 py-1 rounded-md <?php if ($p === $currentPage) echo 'bg-indigo-600 text-white'; else echo 'text-slate-300 hover:bg-slate-800'; ?>"><?php echo $p ?></a>
                            <?php endfor; ?>
                        </div>
                    </div>
                </nav>
            <?php endif; ?>
        </section>
    </div>
</div>