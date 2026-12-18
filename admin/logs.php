<?php
require_once __DIR__ . '/_bootstrap.php';

// Load logger if available; otherwise provide a minimal fallback to avoid fatal errors
if (file_exists(__DIR__ . '/../helper/logger.php')) {
    require_once __DIR__ . '/../helper/logger.php';
} else {
    function log_action($level, $message, $meta = []) {
        $dir = realpath(__DIR__ . '/../logs') ?: __DIR__ . '/../logs';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $file = $dir . DIRECTORY_SEPARATOR . 'actions.log';
        $time = date('Y-m-d H:i:s');
        $user = $_SESSION['username'] ?? 'unknown';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $uri = $_SERVER['REQUEST_URI'] ?? 'cli';
        $metaStr = '';
        if (!empty($meta)) $metaStr = ' ' . json_encode($meta, JSON_UNESCAPED_UNICODE);
        $line = "[{$time}] [{$level}] [{$user}] [{$ip}] [{$uri}] {$message}" . $metaStr . PHP_EOL;
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}
require_once __DIR__ . '/../model/m_account.php';

$elasticsearchUrl = rtrim(getenv('ELASTICSEARCH_URL') ?: 'http://elasticsearch:9200', '/');
$kibanaUrl = getenv('KIBANA_URL') ?: 'http://127.0.0.1:5601';
$elkSearch = isset($_GET['elk_q']) && is_string($_GET['elk_q']) ? trim($_GET['elk_q']) : '';
$elkLevel = isset($_GET['elk_level']) && is_string($_GET['elk_level']) ? strtoupper(trim($_GET['elk_level'])) : '';
$elkLevels = ['INFO', 'WARN', 'WARNING', 'ERROR', 'EXCEPTION', 'FATAL'];
if (!in_array($elkLevel, $elkLevels, true)) {
    $elkLevel = '';
}
$elkPage = isset($_GET['elk_page']) && is_scalar($_GET['elk_page']) ? max(1, (int)$_GET['elk_page']) : 1;
$elkPage = min($elkPage, 100);
$elkPageSize = 100;
$elkEvents = [];
$elkTotal = 0;
$elkError = '';

$elkFilters = [];
if ($elkLevel !== '') {
    $elkFilters[] = ['term' => ['level.keyword' => $elkLevel]];
}
$elkMust = $elkSearch !== ''
    ? [['multi_match' => ['query' => $elkSearch, 'fields' => ['message', 'user', 'ip', 'uri', 'level', 'meta.*']]]]
    : [['match_all' => new stdClass()]];
$elkPayload = [
    'from' => ($elkPage - 1) * $elkPageSize,
    'size' => $elkPageSize,
    'sort' => [['@timestamp' => ['order' => 'desc', 'unmapped_type' => 'date']]],
    'query' => ['bool' => ['must' => $elkMust, 'filter' => $elkFilters]]
];
$curl = curl_init($elasticsearchUrl . '/sellshop-logs-*/_search');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($elkPayload),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 2,
    CURLOPT_TIMEOUT => 5
]);
$elkResponse = curl_exec($curl);
$elkStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
if ($elkResponse === false) {
    $elkError = 'Không kết nối được Elasticsearch. Hãy khởi động Docker Compose với profile elk.';
} else {
    $elkResult = json_decode($elkResponse, true);
    if ($elkStatus >= 200 && $elkStatus < 300 && isset($elkResult['hits'])) {
        $elkTotal = (int)($elkResult['hits']['total']['value'] ?? 0);
        foreach (($elkResult['hits']['hits'] ?? []) as $hit) {
            if (isset($hit['_source']) && is_array($hit['_source'])) {
                $elkEvents[] = $hit['_source'];
            }
        }
    } elseif ($elkStatus === 404 && ($elkResult['error']['type'] ?? '') === 'index_not_found_exception') {
        $elkError = 'Chưa có log được lập chỉ mục. Tạo một hoạt động trên website rồi tải lại trang.';
    } else {
        $elkError = 'Elasticsearch trả về lỗi HTTP ' . $elkStatus . '. Kiểm tra trạng thái các dịch vụ ELK.';
    }
}
curl_close($curl);

$logsDir = realpath(__DIR__ . '/../logs');
if ($logsDir === false) $logsDir = __DIR__ . '/../logs';

$available = [];
if (is_dir($logsDir)) {
    $files = scandir($logsDir);
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') continue;
        if (is_file($logsDir . DIRECTORY_SEPARATOR . $f) && preg_match('/\.log$/i', $f)) {
            $available[] = $f;
        }
    }
}

$selected = $_GET['file'] ?? ($_POST['file'] ?? ($available[0] ?? ''));
if ($selected && !in_array($selected, $available)) {
    $selected = '';
}

$message = '';

// Download
if (!empty($_GET['download']) && $selected) {
    $path = $logsDir . DIRECTORY_SEPARATOR . $selected;
    if (is_file($path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}

// Reset file (requires password)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset' && $selected) {
    $pwd = $_POST['admin_password'] ?? '';
    if (empty($pwd)) {
        $message = 'Vui lòng nhập mật khẩu để xác nhận.';
    } else {
        $acct = new M_account();
        $res = $acct->getAccount($_SESSION['user_id'] ?? 0);
        $row = ($res && $res->num_rows) ? $res->fetch_assoc() : null;
        $hash = $row['Password'] ?? '';
        if ($hash && password_verify($pwd, $hash)) {
            $path = $logsDir . DIRECTORY_SEPARATOR . $selected;
            if (is_file($path)) {
                file_put_contents($path, "");
                $message = 'Đã xóa nội dung file ' . htmlspecialchars($selected);
                log_action('INFO', 'Log file reset by admin', ['file' => $selected, 'user' => $_SESSION['username'] ?? 'admin']);
            } else {
                $message = 'File không tồn tại.';
            }
        } else {
            $message = 'Mật khẩu không đúng.';
            log_action('WARNING', 'Failed log reset attempt', ['user' => $_SESSION['username'] ?? 'unknown']);
        }
    }
}

// Clear file without password (legacy clear) - disabled
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear' && $selected) {
    $message = 'Sử dụng chức năng reset (với mật khẩu) để xóa log.';
}

function tail_file($file, $lines = 200) {
    if (!is_file($file)) return '';
    $f = fopen($file, 'rb');
    if (!$f) return '';
    $buffer = '';
    $chunk = 4096;
    fseek($f, 0, SEEK_END);
    $pos = ftell($f);
    $linecnt = 0;
    while ($pos > 0 && $linecnt <= $lines) {
        $read = ($pos - $chunk) > 0 ? $chunk : $pos;
        $pos -= $read;
        fseek($f, $pos);
        $data = fread($f, $read);
        $buffer = $data . $buffer;
        $linecnt = substr_count($buffer, "\n");
    }
    fclose($f);
    $linesArr = preg_split('/\r?\n/', trim($buffer));
    $last = array_slice($linesArr, -$lines);
    return implode("\n", $last);
}

$content = '';
if ($selected) {
    $path = $logsDir . DIRECTORY_SEPARATOR . $selected;
    $content = tail_file($path, 1000);
}

?>
<?php include "../template/sidebar.php"; ?>
<div class="container" style="margin-left:260px;padding:20px;">
    <h4 class="fw-bold">Xem Log</h4>
    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="mb-1">Theo dõi tập trung (Elasticsearch)</h5>
                    <div class="text-muted small"><?php echo number_format($elkTotal); ?> sự kiện phù hợp</div>
                </div>
                <a class="btn btn-warning" href="<?php echo htmlspecialchars($kibanaUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Mở Kibana</a>
            </div>
            <?php if ($elkError !== ''): ?>
                <div class="alert alert-warning"><?php echo htmlspecialchars($elkError, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form method="get" class="row g-2 mb-3">
                <div class="col-md-7">
                    <label class="form-label" for="elk_q">Tìm nội dung, tài khoản, IP hoặc URL</label>
                    <input class="form-control" id="elk_q" name="elk_q" value="<?php echo htmlspecialchars($elkSearch, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="elk_level">Mức độ</label>
                    <select class="form-select" id="elk_level" name="elk_level">
                        <option value="">Tất cả</option>
                        <?php foreach ($elkLevels as $level): ?>
                            <option value="<?php echo $level; ?>" <?php echo $level === $elkLevel ? 'selected' : ''; ?>><?php echo $level; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">Tìm kiếm</button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle">
                    <thead>
                        <tr><th>Thời gian</th><th>Mức độ</th><th>Tài khoản</th><th>IP</th><th>Sự kiện</th><th>URL</th><th>Chi tiết</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($elkEvents as $event): ?>
                            <tr>
                                <td class="text-nowrap"><?php echo htmlspecialchars((string)($event['@timestamp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string)($event['level'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string)($event['user'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string)($event['ip'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string)($event['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string)($event['uri'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if (!empty($event['meta'])): ?>
                                        <details>
                                            <summary>Xem</summary>
                                            <pre class="mb-0"><?php echo htmlspecialchars(json_encode($event['meta'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '', ENT_QUOTES, 'UTF-8'); ?></pre>
                                        </details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$elkEvents): ?>
                            <tr><td colspan="7" class="text-center text-muted">Không có sự kiện phù hợp.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($elkTotal > $elkPageSize): ?>
                <nav aria-label="Phân trang log Elasticsearch">
                    <ul class="pagination mb-0">
                        <?php if ($elkPage > 1): ?>
                            <li class="page-item"><a class="page-link" href="?<?php echo htmlspecialchars(http_build_query(['elk_q' => $elkSearch, 'elk_level' => $elkLevel, 'elk_page' => $elkPage - 1]), ENT_QUOTES, 'UTF-8'); ?>">Trước</a></li>
                        <?php endif; ?>
                        <li class="page-item disabled"><span class="page-link"><?php echo $elkPage; ?> / <?php echo (int)ceil($elkTotal / $elkPageSize); ?></span></li>
                        <?php if ($elkPage * $elkPageSize < $elkTotal): ?>
                            <li class="page-item"><a class="page-link" href="?<?php echo htmlspecialchars(http_build_query(['elk_q' => $elkSearch, 'elk_level' => $elkLevel, 'elk_page' => $elkPage + 1]), ENT_QUOTES, 'UTF-8'); ?>">Sau</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
    <h5 class="fw-bold">Tệp log cục bộ</h5>
    <form method="post" class="mb-3">
        <div class="row">
            <div class="col-md-6">
                <label class="form-label">Chọn file log</label>
                <select name="file" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Chọn --</option>
                    <?php foreach ($available as $f): ?>
                        <option value="<?php echo htmlspecialchars($f); ?>" <?php echo ($f === $selected) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="btn-group ms-2">
                    <a class="btn btn-secondary" href="?file=<?php echo urlencode($selected); ?>&download=1">Tải xuống</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card mb-3">
        <div class="card-body" style="white-space:pre-wrap; font-family: monospace; max-height:60vh; overflow:auto;">
            <?php echo htmlspecialchars($content); ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5>Xóa/Reset file log (yêu cầu mật khẩu admin)</h5>
            <p class="text-muted">Reset chỉ xóa tệp log cục bộ; sự kiện đã lập chỉ mục trong Elasticsearch được giữ nguyên.</p>
            <form method="post" onsubmit="return confirm('Bạn chắc chắn muốn reset file log?');">
                <input type="hidden" name="file" value="<?php echo htmlspecialchars($selected); ?>" />
                <input type="hidden" name="action" value="reset" />
                <div class="mb-2">
                    <label class="form-label">Nhập mật khẩu hiện tại của bạn</label>
                    <input type="password" name="admin_password" class="form-control" required />
                </div>
                <button class="btn btn-danger" type="submit">Reset log</button>
            </form>
        </div>
    </div>
</div>
