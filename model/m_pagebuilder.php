<?php
class M_pagebuilder {
    private $dataFile = __DIR__ . '/../public/DATA/pages.json';
    private $historyFile = __DIR__ . '/../public/DATA/pages_history.json';
    private $maxHistoryItems = 50; // Lưu tối đa 50 lần thay đổi
    private $allowedBlockTypes = [
        'banner', 'featured_products', 'announcement', 'vouchers', 'text',
        'html', 'richtext', 'gallery', 'hero', 'contact', 'testimonials'
    ];
    private $allowedSections = ['left', 'center', 'right'];
    
    private $defaultPages = [
        'homepage' => [
            'title' => 'Trang chủ',
            'slug' => 'homepage',
            'status' => 'published',
            'createdAt' => '2026-03-30',
            'updatedAt' => '2026-03-30',
            'blocks' => [
                [
                    'id' => 'block-1',
                    'type' => 'banner',
                    'order' => 1,
                    'data' => [
                        'title' => 'Chào mừng đến với Sup3rDup3rShop',
                        'subtitle' => 'Mua sắm những sản phẩm chất lượng với giá tốt nhất',
                        'buttonText' => 'Mua ngay',
                        'backgroundImage' => '/sell-shop-SPU/media/image/Slider/slider-1.jpg'
                    ]
                ],
                [
                    'id' => 'block-2',
                    'type' => 'featured_products',
                    'order' => 2,
                    'data' => [
                        'title' => 'Sản phẩm nổi bật',
                        'description' => 'Những sản phẩm được yêu thích nhất từ cộng đồng của chúng tôi'
                    ]
                ]
            ]
        ],
        'about' => [
            'title' => 'Giới thiệu',
            'slug' => 'about',
            'status' => 'draft',
            'createdAt' => '2026-03-30',
            'updatedAt' => '2026-03-30',
            'blocks' => []
        ],
        'contact' => [
            'title' => 'Liên hệ',
            'slug' => 'contact',
            'status' => 'draft',
            'createdAt' => '2026-03-30',
            'updatedAt' => '2026-03-30',
            'blocks' => []
        ],
        'faq' => [
            'title' => 'Câu hỏi thường gặp',
            'slug' => 'faq',
            'status' => 'draft',
            'createdAt' => '2026-03-30',
            'updatedAt' => '2026-03-30',
            'blocks' => []
        ],
        'introduce' => [
            'title' => 'Giới thiệu',
            'slug' => 'introduce',
            'status' => 'draft',
            'createdAt' => '2026-03-30',
            'updatedAt' => '2026-03-30',
            'blocks' => []
        ]
    ];
    
    public function __construct() {
        if (!file_exists($this->dataFile)) {
            $this->saveData(['pages' => $this->defaultPages]);
        } else {
            // Ensure default pages exist, add missing ones
            $data = $this->getData();
            $modified = false;
            foreach ($this->defaultPages as $slug => $page) {
                if (!isset($data['pages'][$slug])) {
                    $data['pages'][$slug] = $page;
                    $modified = true;
                }
            }
            if ($modified) {
                $this->saveData($data);
            }
        }
    }
    
    /**
     * Lấy tất cả pages
     */
    public function getAllPages() {
        $data = $this->getData();
        return $data['pages'] ?? [];
    }
    
    /**
     * Lấy một page cụ thể
     */
    public function getPage($slug) {
        $pages = $this->getAllPages();
        return isset($pages[$slug]) ? $pages[$slug] : null;
    }
    
    /**
     * Tạo page mới
     */
    public function createPage($slug, $title) {
        // Validate slug to prevent path traversal and invalid filenames
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug) || trim($title) === '') {
            error_log("Invalid page slug attempted: {$slug}");
            return false;
        }
        $data = $this->getData();
        if (isset($data['pages'][$slug])) {
            return false; // Page đã tồn tại
        }

        $rootDir = dirname(dirname(__FILE__));
        $filePath = $rootDir . DIRECTORY_SEPARATOR . $slug . '.php';
        if (file_exists($filePath)) {
            error_log("Cannot create page '{$slug}': a PHP route already exists");
            return false;
        }
        
        $now = date('Y-m-d H:i:s');
        $data['pages'][$slug] = [
            'title' => $title,
            'slug' => $slug,
            'status' => 'draft',
            'createdAt' => $now,
            'updatedAt' => $now,
            'blocks' => []
        ];

        if (!$this->createPageFile($slug, $title)) {
            return false;
        }

        if (!$this->saveData($data)) {
            if (file_exists($filePath) && strpos(file_get_contents($filePath), 'Page Builder generated page') !== false) {
                unlink($filePath);
            }
            return false;
        }

        return true;
    }
    
    /**
     * Tạo file PHP cho trang mới
     */
    private function createPageFile($slug, $title) {
        try {
            $rootDir = dirname(dirname(__FILE__));
            // Ensure slug is safe
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
                throw new Exception('Invalid slug');
            }
            $filePath = $rootDir . DIRECTORY_SEPARATOR . $slug . '.php';
            
            // Nếu file đã tồn tại, không tạo
            if (file_exists($filePath)) {
                return false;
            }
            
            // Template PHP cho trang mới (Tailwind + glass styling)
            $phpContent = '<?php /* Page Builder generated page */ ?>
<?php include(\'template/head.php\') ?>
<?php include(\'template/header.php\') ?>
<?php include(\'template/toastMess.php\') ?>
<?php
    if (session_status() == PHP_SESSION_NONE) session_start();
    
    // Load page builder
    include_once \'model/m_pagebuilder.php\';
    include_once \'model/m_database.php\';
    include_once \'model/m_notification.php\';
    include_once \'model/m_voucher.php\';
    include_once \'helper/block_renderer.php\';

    $db = new M_database();
    $pageBuilder = new M_pagebuilder();
    $nm = new M_notification();
    $vm = new M_voucher();

    // Page slug
    $pageSlug = \'' . addslashes($slug) . '\';
    
    // Kiểm tra quyền truy cập trang
    if (!$pageBuilder->canAccessPage($pageSlug)) {
        die("404 - Trang không tồn tại hoặc bạn không có quyền truy cập");
    }
    
    // Load blocks từ page builder
    $leftBlocks = $pageBuilder->getBlocksBySection($pageSlug, \'left\');
    $centerBlocks = $pageBuilder->getBlocksBySection($pageSlug, \'center\');
    $rightBlocks = $pageBuilder->getBlocksBySection($pageSlug, \'right\');
    
    // Default data
    $sideNotifs = $nm->getActive(5);
    $sideVouchers = $vm->getAll(5);
    
    $totalCartQty = 0;
    if(isset($_SESSION[\'cart\'])) {
        foreach($_SESSION[\'cart\'] as $item) {
            $totalCartQty += (isset($item[\'qty\']) ? $item[\'qty\'] : 1);
        }
    }
?>

<style>
    #prev, #next {
        display: none;
    }
</style>

<main class="py-4">
    <div class="grid grid-cols-1 md:grid-cols-[16rem_1fr_16rem] gap-4 px-4 max-w-7xl mx-auto">
        <!-- Left Sidebar -->
        <aside class="hidden md:block">
            <div class="space-y-3">
                <?php if (!empty($leftBlocks)): foreach ($leftBlocks as $block): ?>
                    <div><?= renderBlock($block) ?></div>
                <?php endforeach; endif; ?>

                <!-- Notifications Widget -->
                <div class="glass-effect soft-shadow rounded-2xl p-4 border border-slate-700/30">
                    <h6 class="font-bold mb-3 text-sm uppercase text-slate-200"><i class="fas fa-bell text-amber-400 mr-2"></i>Tin mới</h6>
                    <div class="space-y-2">
                        <?php if ($sideNotifs && $sideNotifs->num_rows > 0): while($s = $sideNotifs->fetch_assoc()): ?>
                            <div class="pb-2 border-b border-slate-700/20 last:border-0">
                                <a href="notification_detail.php?id=<?= $s[\'id\'] ?>" class="text-sm text-slate-300 hover:text-indigo-400 font-semibold line-clamp-2"><?= htmlspecialchars($s[\'Title\']) ?></a>
                            </div>
                        <?php endwhile; endif; ?>
                    </div>
                </div>

                <!-- Vouchers Widget -->
                <?php if ($sideVouchers && $sideVouchers->num_rows > 0): ?>
                    <div class="glass-effect soft-shadow rounded-2xl p-4 border border-slate-700/30">
                        <h6 class="font-bold mb-3 text-sm uppercase text-slate-200"><i class="fas fa-ticket-alt text-rose-400 mr-2"></i>Voucher</h6>
                        <div class="space-y-2">
                            <?php while($vv = $sideVouchers->fetch_assoc()): ?>
                                <div class="p-2 rounded-lg bg-slate-900/40 border border-dashed border-slate-600/30">
                                    <strong class="text-emerald-400 text-xs block"><?= htmlspecialchars($vv[\'Code\']) ?></strong>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content -->
        <main>
            <div class="main__container">
                <?php if (!empty($centerBlocks)): ?>
                    <!-- Page Builder Blocks -->
                    <?php foreach ($centerBlocks as $block): ?>
                        <div class="mb-4"><?= renderBlock($block) ?></div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Default Content -->
                    <div class="glass-effect soft-shadow rounded-2xl p-6 border border-indigo-500/20 bg-indigo-600/5">
                        <h4 class="font-montserrat text-2xl font-bold text-indigo-300 mb-2">' . htmlspecialchars($title) . '</h4>
                        <p class="text-slate-300 mb-3">Sử dụng Page Builder trong Admin để thêm nội dung cho trang này.</p>
                        <hr class="border-slate-700/30 my-3">
                        <p class="text-slate-400 text-sm mb-0">Vào <strong class="text-slate-200">Admin > Quản lý trang > ' . htmlspecialchars($title) . '</strong> để bắt đầu chỉnh sửa.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Right Sidebar -->
        <aside class="hidden md:block">
            <div class="space-y-3">
                <!-- Right Blocks -->
                <?php if (!empty($rightBlocks)): foreach ($rightBlocks as $block): ?>
                    <div><?= renderBlock($block) ?></div>
                <?php endforeach; endif; ?>
            </div>
        </aside>
    </div>
</main>

<?php include(\'template/footer.php\') ?>
';
            
            if (file_put_contents($filePath, $phpContent, LOCK_EX) === false) {
                error_log("Failed to create page file: {$filePath}");
                return false;
            }
            return true;
        } catch (Exception $e) {
            error_log("Error creating page file for slug '{$slug}': " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cập nhật title page
     */
    public function updatePageTitle($slug, $title) {
        $data = $this->getData();
        if (!isset($data['pages'][$slug])) {
            return false;
        }
        
        $data['pages'][$slug]['title'] = $title;
        $data['pages'][$slug]['updatedAt'] = date('Y-m-d H:i:s');
        return $this->saveData($data);
    }
    
    /**
     * Cập nhật status page
     */
    public function updatePageStatus($slug, $status) {
        $data = $this->getData();
        if (!isset($data['pages'][$slug])) {
            return false;
        }
        
        if (!in_array($status, ['draft', 'published', 'private'])) {
            return false;
        }
        
        $data['pages'][$slug]['status'] = $status;
        $data['pages'][$slug]['updatedAt'] = date('Y-m-d H:i:s');
        return $this->saveData($data);
    }
    
    /**
     * Lấy status page
     */
    public function getPageStatus($slug) {
        $page = $this->getPage($slug);
        return $page['status'] ?? 'draft';
    }
    
    /**
     * Xóa page
     */
    public function deletePage($slug) {
        try {
            // Validate slug
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug) || $slug === 'homepage') {
                error_log("Invalid page slug for delete: {$slug}");
                return false;
            }
            $data = $this->getData();
            if (!isset($data['pages'][$slug])) {
                error_log("Cannot delete page: '{$slug}' not found in data");
                return false;
            }
            
            unset($data['pages'][$slug]);
            if (!$this->saveData($data)) {
                error_log("Failed to save data after deleting page: '{$slug}'");
                return false;
            }

            $history = $this->getHistoryData();
            if (isset($history[$slug])) {
                unset($history[$slug]);
                if (!$this->saveHistoryData($history)) {
                    error_log("Failed to clear history for deleted page: '{$slug}'");
                }
            }

            $rootDir = dirname(dirname(__FILE__));
            $filePath = $rootDir . DIRECTORY_SEPARATOR . $slug . '.php';
            if (file_exists($filePath)) {
                $fileContents = file_get_contents($filePath);
                if ($fileContents !== false && strpos($fileContents, 'Page Builder generated page') !== false
                    && !unlink($filePath)) {
                    error_log("Failed to remove generated page file: {$filePath}");
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("Error deleting page '{$slug}': " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Lấy tất cả blocks của một page (từ tất cả sections)
     */
    public function getBlocks($pageSlug) {
        $page = $this->getPage($pageSlug);
        if (!$page) return [];
        
        $blocks = $page['blocks'] ?? [];
        // Đảm bảo blocks là array
        if (is_object($blocks) || (is_array($blocks) && !empty($blocks) && !isset($blocks[0]))) {
            $blocks = array_values((array)$blocks);
        }
        
        // Sort by section order and block order
        usort($blocks, function($a, $b) {
            $sectionOrder = ['left' => 0, 'center' => 1, 'right' => 2];
            $sectionA = $sectionOrder[$a['section'] ?? 'center'] ?? 1;
            $sectionB = $sectionOrder[$b['section'] ?? 'center'] ?? 1;
            
            if ($sectionA === $sectionB) {
                return $a['order'] - $b['order'];
            }
            return $sectionA - $sectionB;
        });
        
        return $blocks;
    }
    
    /**
     * Lấy blocks của một section
     */
    public function getBlocksBySection($pageSlug, $section = 'center') {
        $page = $this->getPage($pageSlug);
        if (!$page) return [];
        
        $blocks = $page['blocks'] ?? [];
        // Đảm bảo blocks là array
        if (is_object($blocks) || (is_array($blocks) && !empty($blocks) && !isset($blocks[0]))) {
            $blocks = array_values((array)$blocks);
        }
        
        $sectionBlocks = array_filter($blocks, function($b) use ($section) {
            return ($b['section'] ?? 'center') === $section;
        });
        
        // Re-index array sau filter để tránh gaps
        $sectionBlocks = array_values($sectionBlocks);
        
        usort($sectionBlocks, function($a, $b) {
            return $a['order'] - $b['order'];
        });
        
        return $sectionBlocks;
    }
    
    /**
     * Thêm block vào page
     */
    public function addBlock($pageSlug, $type, $data = [], $section = 'center') {
        if (!in_array($type, $this->allowedBlockTypes, true)
            || !in_array($section, $this->allowedSections, true)
            || !is_array($data)) {
            return false;
        }

        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug])) {
            return false;
        }
        
        $page = &$data_obj['pages'][$pageSlug];
        
        // Tìm order cao nhất cho section này
        $maxOrder = 0;
        foreach ($page['blocks'] as $block) {
            if (($block['section'] ?? 'center') === $section && $block['order'] > $maxOrder) {
                $maxOrder = $block['order'];
            }
        }
        
        $blockId = 'block-' . uniqid();
        $page['blocks'][] = [
            'id' => $blockId,
            'type' => $type,
            'section' => $section,
            'order' => $maxOrder + 1,
            'data' => $data
        ];
        $page['updatedAt'] = date('Y-m-d H:i:s');
        
        return $this->saveData($data_obj) ? $blockId : false;
    }

    /**
     * Duplicate a block immediately after its source in the same section.
     */
    public function duplicateBlock($pageSlug, $blockId) {
        if ($blockId === '') {
            return false;
        }

        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug])
            || !is_array($data_obj['pages'][$pageSlug]['blocks'] ?? null)) {
            return false;
        }

        $page = &$data_obj['pages'][$pageSlug];
        $sourceIndex = null;
        $sourceBlock = null;
        foreach ($page['blocks'] as $index => $block) {
            if (is_array($block) && ($block['id'] ?? '') === $blockId) {
                $sourceIndex = $index;
                $sourceBlock = $block;
                break;
            }
        }

        if ($sourceIndex === null
            || !in_array($sourceBlock['type'] ?? '', $this->allowedBlockTypes, true)
            || !is_array($sourceBlock['data'] ?? null)) {
            return false;
        }

        $section = $sourceBlock['section'] ?? 'center';
        if (!in_array($section, $this->allowedSections, true)) {
            return false;
        }

        $duplicateOrder = (int)($sourceBlock['order'] ?? 0) + 1;
        foreach ($page['blocks'] as &$block) {
            if (($block['section'] ?? 'center') === $section
                && (int)($block['order'] ?? 0) >= $duplicateOrder) {
                $block['order'] = (int)($block['order'] ?? 0) + 1;
            }
        }
        unset($block);

        $duplicateId = 'block-' . uniqid();
        $existingIds = array_column($page['blocks'], 'id');
        $collisionIndex = 1;
        while (in_array($duplicateId, $existingIds, true)) {
            $duplicateId = 'block-' . uniqid() . '-' . $collisionIndex++;
        }

        $duplicateBlock = $sourceBlock;
        $duplicateBlock['id'] = $duplicateId;
        $duplicateBlock['section'] = $section;
        $duplicateBlock['order'] = $duplicateOrder;
        array_splice($page['blocks'], $sourceIndex + 1, 0, [$duplicateBlock]);

        $page['updatedAt'] = date('Y-m-d H:i:s');
        return $this->saveData($data_obj) ? $duplicateId : false;
    }

    /**
     * Add a predefined multi-block layout to the center section as one change.
     */
    public function addBlockPattern($pageSlug, $patternKey) {
        $patterns = [
            'storefront' => [
                [
                    'type' => 'hero',
                    'data' => [
                        'title' => 'Khám phá bộ sưu tập mới',
                        'subtitle' => 'Tìm sản phẩm phù hợp với phong cách của bạn.',
                        'buttonText' => 'Mua ngay',
                        'buttonLink' => '#products',
                        'backgroundImage' => '/sell-shop-SPU/media/image/Slider/slider1_1.png'
                    ]
                ],
                [
                    'type' => 'featured_products',
                    'data' => [
                        'title' => 'Sản phẩm nổi bật',
                        'description' => 'Những sản phẩm được yêu thích tại cửa hàng.'
                    ]
                ]
            ],
            'promotion' => [
                [
                    'type' => 'announcement',
                    'data' => [
                        'enabled' => true,
                        'message' => 'Khám phá các ưu đãi mới nhất tại cửa hàng.',
                        'type' => 'success'
                    ]
                ],
                [
                    'type' => 'featured_products',
                    'data' => [
                        'title' => 'Gợi ý dành cho bạn',
                        'description' => 'Xem những sản phẩm đang được quan tâm.'
                    ]
                ]
            ],
            'about' => [
                [
                    'type' => 'hero',
                    'data' => [
                        'title' => 'Câu chuyện của chúng tôi',
                        'subtitle' => 'Chia sẻ điều làm cửa hàng của bạn trở nên khác biệt.',
                        'buttonText' => 'Khám phá',
                        'buttonLink' => '#',
                        'backgroundImage' => '/sell-shop-SPU/media/image/Slider/slider1_1.png'
                    ]
                ],
                [
                    'type' => 'richtext',
                    'data' => [
                        'content' => '<h2>Giá trị chúng tôi theo đuổi</h2><p>Chọn Chỉnh sửa để thay nội dung mẫu bằng câu chuyện của cửa hàng bạn.</p>'
                    ]
                ]
            ]
        ];

        if (!isset($patterns[$patternKey])) {
            return false;
        }

        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug]) || !is_array($data_obj['pages'][$pageSlug]['blocks'] ?? null)) {
            return false;
        }

        $page = &$data_obj['pages'][$pageSlug];
        $maxOrder = 0;
        foreach ($page['blocks'] as $block) {
            if (($block['section'] ?? 'center') === 'center') {
                $maxOrder = max($maxOrder, (int)($block['order'] ?? 0));
            }
        }

        foreach ($patterns[$patternKey] as $index => $block) {
            if (!in_array($block['type'], $this->allowedBlockTypes, true) || !is_array($block['data'])) {
                return false;
            }

            $page['blocks'][] = [
                'id' => 'block-' . uniqid(),
                'type' => $block['type'],
                'section' => 'center',
                'order' => $maxOrder + $index + 1,
                'data' => $block['data']
            ];
        }

        $page['updatedAt'] = date('Y-m-d H:i:s');
        return $this->saveData($data_obj) ? count($patterns[$patternKey]) : false;
    }
    
    /**
     * Cập nhật block
     */
    public function updateBlock($pageSlug, $blockId, $data) {
        if (!is_array($data) || $blockId === '') {
            return false;
        }

        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug])) {
            return false;
        }
        
        $page = &$data_obj['pages'][$pageSlug];
        foreach ($page['blocks'] as &$block) {
            if ($block['id'] === $blockId) {
                $block['data'] = array_merge($block['data'] ?? [], $data);
                $page['updatedAt'] = date('Y-m-d H:i:s');
                return $this->saveData($data_obj);
            }
        }
        
        return false;
    }
    
    /**
     * Xóa block
     */
    public function deleteBlock($pageSlug, $blockId) {
        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug])) {
            return false;
        }
        
        $page = &$data_obj['pages'][$pageSlug];
        $originalCount = count($page['blocks'] ?? []);
        $page['blocks'] = array_filter($page['blocks'], function($block) use ($blockId) {
            return $block['id'] !== $blockId;
        });
        if (count($page['blocks']) === $originalCount) {
            return false;
        }
        $page['blocks'] = array_values($page['blocks']);
        $page['updatedAt'] = date('Y-m-d H:i:s');
        
        return $this->saveData($data_obj);
    }
    
    /**
     * Sắp xếp lại block (drag & drop)
     */
    public function reorderBlocks($pageSlug, $blockOrder) {
        if (!is_array($blockOrder)) {
            return false;
        }

        $data_obj = $this->getData();
        if (!isset($data_obj['pages'][$pageSlug])) {
            return false;
        }
        
        $page = &$data_obj['pages'][$pageSlug];
        $existingBlocks = $page['blocks'] ?? [];
        if (count($blockOrder) !== count($existingBlocks)) {
            return false;
        }

        $blocksById = [];
        foreach ($existingBlocks as $block) {
            if (empty($block['id']) || isset($blocksById[$block['id']])) {
                return false;
            }
            $blocksById[$block['id']] = $block;
        }

        $seen = [];
        $sectionOrders = [];
        $orderedBlocks = [];
        
        foreach (array_values($blockOrder) as $item) {
            if (is_string($item)) {
                $blockId = $item;
                $section = 'center';
            } else {
                if (!is_array($item)) {
                    return false;
                }
                $blockId = $item['id'] ?? null;
                $section = $item['section'] ?? 'center';
            }
            
            if (!is_string($blockId)
                || !isset($blocksById[$blockId])
                || isset($seen[$blockId])
                || !in_array($section, $this->allowedSections, true)) {
                return false;
            }

            $seen[$blockId] = true;
            $sectionOrders[$section] = ($sectionOrders[$section] ?? 0) + 1;
            $block = $blocksById[$blockId];
            $block['section'] = $section;
            $block['order'] = $sectionOrders[$section];
            $orderedBlocks[] = $block;
        }
        
        if (count($seen) !== count($blocksById)) {
            return false;
        }

        $page['blocks'] = $orderedBlocks;
        $page['updatedAt'] = date('Y-m-d H:i:s');
        return $this->saveData($data_obj);
    }
    
    /**
     * Lấy block cụ thể
     */
    public function getBlock($pageSlug, $blockId) {
        $page = $this->getPage($pageSlug);
        if (!$page) return null;
        
        foreach ($page['blocks'] as $block) {
            if ($block['id'] === $blockId) {
                return $block;
            }
        }
        
        return null;
    }
    
    /**
     * Lấy toàn bộ dữ liệu
     */
    private function getData() {
        if (file_exists($this->dataFile)) {
            $json = file_get_contents($this->dataFile);
            $data = json_decode($json, true);
            // Normalize blocks format
            if (!empty($data['pages'])) {
                foreach ($data['pages'] as &$page) {
                    if (isset($page['blocks']) && (is_object($page['blocks']) || (is_array($page['blocks']) && !empty($page['blocks']) && !isset($page['blocks'][0])))) {
                        $page['blocks'] = array_values((array)$page['blocks']);
                    }
                }
            }
            return $data ?: ['pages' => []];
        }
        return ['pages' => []];
    }
    
    /**
     * Lưu dữ liệu
     */
    private function saveData($data) {
        try {
            // Normalize blocks to ensure they're arrays
            if (!empty($data['pages'])) {
                foreach ($data['pages'] as &$page) {
                    if (isset($page['blocks'])) {
                        // Ensure blocks is an array
                        $blocks = $page['blocks'];
                        if (is_object($blocks) || !isset($blocks[0])) {
                            $blocks = array_values((array)$blocks);
                        }
                        $page['blocks'] = $blocks;
                    }
                }
            }
            
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            if ($json === false) {
                error_log("JSON encode error: " . json_last_error_msg());
                return false;
            }
            
            $result = file_put_contents($this->dataFile, $json, LOCK_EX);
            
            if ($result === false) {
                error_log("Failed to write to file: {$this->dataFile} (check file permissions)");
                return false;
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error saving pages data: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Reset về mặc định
     */
    public function resetToDefault() {
        return $this->saveData(['pages' => $this->defaultPages]);
    }
    
    /**
     * Lưu vào history (Undo/Redo)
     */
    public function saveHistory($pageSlug, $action, $description = '') {
        $history = $this->getHistoryData();
        if (!isset($history[$pageSlug])) {
            $history[$pageSlug] = [
                'current' => 0,
                'items' => []
            ];
        }
        
        // Xóa redo history nếu có thay đổi mới
        if ($history[$pageSlug]['current'] < count($history[$pageSlug]['items']) - 1) {
            $history[$pageSlug]['items'] = array_slice($history[$pageSlug]['items'], 0, $history[$pageSlug]['current'] + 1);
        }
        
        $data = $this->getData();
        $history[$pageSlug]['items'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'description' => $description,
            'data' => $data['pages'][$pageSlug] ?? []
        ];
        
        // Giới hạn lịch sử
        if (count($history[$pageSlug]['items']) > $this->maxHistoryItems) {
            $history[$pageSlug]['items'] = array_slice($history[$pageSlug]['items'], -$this->maxHistoryItems);
        }
        
        $history[$pageSlug]['current'] = count($history[$pageSlug]['items']) - 1;
        return $this->saveHistoryData($history);
    }

    /**
     * Record both sides of a change so the first edit can be undone.
     */
    public function recordHistoryTransition($pageSlug, $action, $description, $beforePage) {
        $data = $this->getData();
        if (!isset($data['pages'][$pageSlug]) || !is_array($beforePage)) {
            return false;
        }

        $history = $this->getHistoryData();
        if (!isset($history[$pageSlug]) || !is_array($history[$pageSlug]['items'] ?? null)) {
            $history[$pageSlug] = ['current' => -1, 'items' => []];
        }

        $items = $history[$pageSlug]['items'];
        $current = (int)($history[$pageSlug]['current'] ?? -1);
        if ($current < count($items) - 1) {
            $items = array_slice($items, 0, $current + 1);
        }

        $currentData = $current >= 0 && isset($items[$current]['data'])
            ? $items[$current]['data']
            : null;
        if ($currentData !== $beforePage) {
            $items[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'action' => $action,
                'description' => 'Trước: ' . $description,
                'data' => $beforePage
            ];
        }

        $items[] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'description' => $description,
            'data' => $data['pages'][$pageSlug]
        ];

        if (count($items) > $this->maxHistoryItems) {
            $items = array_slice($items, -$this->maxHistoryItems);
        }

        $history[$pageSlug] = [
            'current' => count($items) - 1,
            'items' => $items
        ];

        return $this->saveHistoryData($history);
    }
    
    /**
     * Undo
     */
    public function undo($pageSlug) {
        $history = $this->getHistoryData();
        if (!isset($history[$pageSlug]) || $history[$pageSlug]['current'] <= 0) {
            return false;
        }
        
        $previousIndex = $history[$pageSlug]['current'];
        $history[$pageSlug]['current']--;
        $data = $this->getData();
        $data['pages'][$pageSlug] = $history[$pageSlug]['items'][$history[$pageSlug]['current']]['data'];
        if (!$this->saveData($data)) {
            return false;
        }

        if (!$this->saveHistoryData($history)) {
            $history[$pageSlug]['current'] = $previousIndex;
            $this->saveHistoryData($history);
            return false;
        }

        return true;
    }
    
    /**
     * Redo
     */
    public function redo($pageSlug) {
        $history = $this->getHistoryData();
        if (!isset($history[$pageSlug]) || $history[$pageSlug]['current'] >= count($history[$pageSlug]['items']) - 1) {
            return false;
        }
        
        $previousIndex = $history[$pageSlug]['current'];
        $history[$pageSlug]['current']++;
        $data = $this->getData();
        $data['pages'][$pageSlug] = $history[$pageSlug]['items'][$history[$pageSlug]['current']]['data'];
        if (!$this->saveData($data)) {
            return false;
        }

        if (!$this->saveHistoryData($history)) {
            $history[$pageSlug]['current'] = $previousIndex;
            $this->saveHistoryData($history);
            return false;
        }

        return true;
    }
    
    /**
     * Lấy trạng thái undo/redo
     */
    public function getHistoryState($pageSlug) {
        $history = $this->getHistoryData();
        if (!isset($history[$pageSlug])) {
            return ['canUndo' => false, 'canRedo' => false];
        }
        
        $current = $history[$pageSlug]['current'];
        $total = count($history[$pageSlug]['items']);
        
        return [
            'canUndo' => $current > 0,
            'canRedo' => $current < $total - 1,
            'current' => $current,
            'total' => $total
        ];
    }
    
    /**
     * Lấy toàn bộ history data
     */
    private function getHistoryData() {
        if (file_exists($this->historyFile)) {
            $json = file_get_contents($this->historyFile);
            return json_decode($json, true) ?: [];
        }
        return [];
    }
    
    /**
     * Lưu history data
     */
    private function saveHistoryData($data) {
        try {
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            return file_put_contents($this->historyFile, $json, LOCK_EX) !== false;
        } catch (Exception $e) {
            error_log("Error saving history: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Kiểm tra xem user có thể truy cập trang hay không
     * Trả về true nếu:
     * - Trang được published
     * - Người dùng là admin (levelID = 1)
     */
    public function canAccessPage($pageSlug) {
        $page = $this->getPage($pageSlug);
        
        if (!$page) {
            return false; // Trang không tồn tại
        }
        
        $status = $page['status'] ?? 'draft';
        
        // Nếu trang được published, ai cũng có thể truy cập
        if ($status === 'published') {
            return true;
        }
        
        // Nếu chưa published, chỉ admin mới truy cập được
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['levelID']) && $_SESSION['levelID'] == 1;
    }
}
?>

