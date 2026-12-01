<?php
session_start();
require_once("dbconf.inc");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit();
}

$gid = isset($_POST['gid']) ? trim($_POST['gid']) : '';
$num = isset($_POST['num']) ? trim($_POST['num']) : '';

// 商品IDの検証
if (!ctype_digit($gid) || (int)$gid < 1) {
    $_SESSION['errMsg'] = '商品が正しく指定されていません。';
    header('Location: ./index.php');
    exit();
}
$goodsId = (int)$gid;

// 購入数の検証（未入力・数字以外・1未満）
if ($num === '') {
    $_SESSION['errMsg'] = '購入数を入力してください。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}
if (!ctype_digit($num) || (int)$num < 1) {
    $_SESSION['errMsg'] = '購入数は1以上の半角数字で入力してください。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}
$buyNum = (int)$num;

$mysqli = mysqli_connect(DB_URL, DB_USER, DB_PASS, DB_NAME);
if (!$mysqli) {
    $_SESSION['errMsg'] = 'データベースに接続できませんでした。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}
mysqli_set_charset($mysqli, 'utf8');

// 商品の存在・在庫確認
$goodsStmt = mysqli_prepare($mysqli, 'SELECT Stock FROM Goods WHERE GoodsID = ?');
if (!$goodsStmt) {
    mysqli_close($mysqli);
    $_SESSION['errMsg'] = '商品情報の確認に失敗しました。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}
mysqli_stmt_bind_param($goodsStmt, 'i', $goodsId);
mysqli_stmt_execute($goodsStmt);
$goodsRes = mysqli_stmt_get_result($goodsStmt);
$goodsRow = mysqli_fetch_assoc($goodsRes);
mysqli_free_result($goodsRes);
mysqli_stmt_close($goodsStmt);

if (!$goodsRow) {
    mysqli_close($mysqli);
    $_SESSION['errMsg'] = '指定された商品が見つかりません。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}

$stock = (int)$goodsRow['Stock'];
$sessionId = session_id();

// 既に同じ商品がShoppingCartに入っているか確認
$checkStmt = mysqli_prepare(
    $mysqli,
    'SELECT CartAmount FROM ShoppingCart WHERE SessionID = ? AND GoodsID = ?'
);
if (!$checkStmt) {
    mysqli_close($mysqli);
    $_SESSION['errMsg'] = 'ショッピングカートの確認に失敗しました。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}
mysqli_stmt_bind_param($checkStmt, 'si', $sessionId, $goodsId);
mysqli_stmt_execute($checkStmt);
$checkRes = mysqli_stmt_get_result($checkStmt);
$cartRow  = mysqli_fetch_assoc($checkRes);
mysqli_free_result($checkRes);
mysqli_stmt_close($checkStmt);

$currentAmount = $cartRow ? (int)$cartRow['CartAmount'] : 0;
$newAmount     = $currentAmount + $buyNum;

// 在庫数チェック
if ($newAmount > $stock) {
    mysqli_close($mysqli);
    if ($currentAmount > 0) {
        $_SESSION['errMsg'] = '在庫数が足りません。（在庫数：' . $stock . '個／カート内：' . $currentAmount . '個）';
    } else {
        $_SESSION['errMsg'] = '在庫数が足りません。（在庫数：' . $stock . '個）';
    }
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}

// ShoppingCart表へ追加または個数更新
if ($cartRow) {
    $saveStmt = mysqli_prepare(
        $mysqli,
        'UPDATE ShoppingCart SET CartAmount = ? WHERE SessionID = ? AND GoodsID = ?'
    );
    mysqli_stmt_bind_param($saveStmt, 'isi', $newAmount, $sessionId, $goodsId);
} else {
    $saveStmt = mysqli_prepare(
        $mysqli,
        'INSERT INTO ShoppingCart (SessionID, GoodsID, CartAmount) VALUES (?, ?, ?)'
    );
    mysqli_stmt_bind_param($saveStmt, 'sii', $sessionId, $goodsId, $newAmount);
}

$ok = $saveStmt && mysqli_stmt_execute($saveStmt);
if ($saveStmt) {
    mysqli_stmt_close($saveStmt);
}
mysqli_close($mysqli);

if (!$ok) {
    $_SESSION['errMsg'] = 'ショッピングカートへの追加に失敗しました。';
    header('Location: ./GoodsDisplay.php?gid=' . $goodsId);
    exit();
}

header('Location: ./CartDisplay.php');
exit();
?>
