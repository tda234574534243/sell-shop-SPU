<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
chdir(__DIR__ . '/..');

require_once 'model/m_wishlist.php';

function assertWishlist($label, $condition)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "[PASS] $label\n";
}

$model = new M_wishlist();
$conn = $model->getConnection();
$accountId = 1;
$productId = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
$baselineCount = null;

try {
    $baselineCount = $model->countByUser($accountId);

    assertWishlist('first add creates a favorite', $model->add($accountId, $productId));
    assertWishlist('duplicate add is ignored', !$model->add($accountId, $productId));
    assertWishlist('favorite lookup finds the product', $model->isFavorited($accountId, $productId));
    assertWishlist('favorite count increments', $model->countByUser($accountId) === $baselineCount + 1);
    assertWishlist('remove deletes the favorite', $model->remove($accountId, $productId));
    assertWishlist('removing a missing favorite returns false', !$model->remove($accountId, $productId));
    assertWishlist('favorite lookup returns false after removal', !$model->isFavorited($accountId, $productId));
    assertWishlist('favorite count returns to baseline', $model->countByUser($accountId) === $baselineCount);
} finally {
    $model->remove($accountId, $productId);
    $conn->close();
}
