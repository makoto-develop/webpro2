<?php
session_start();
require_once("dbconf.inc");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['amounts']) || !is_array($_POST['amounts'])) {
    $_SESSION['cartErrMsg'] = '変更する個数が正しく送信されませんでした。';
    header('Location: ./CartDisplay.php');
    exit();
}

$mysqli = mysqli_connect(DB_URL, DB_USER, DB_PASS, DB_NAME);
if (!$mysqli) {
    $_SESSION['cartErrMsg'] = 'データベースに接続できませんでした。';
    header('Location: ./CartDisplay.php');
    exit();
}
mysqli_set_charset($mysqli, 'utf8');

$sessionId = session_id();
$updates   = array();

// 先に全商品の入力値と在庫数を検証
$stockStmt = mysqli_prepare($mysqli, 'SELECT GoodsName, Stock FROM Goods WHERE GoodsID = ?');
if (!$stockStmt) {
    mysqli_close($mysqli);
    $_SESSION['cartErrMsg'] = '在庫の確認に失敗しました。';
    header('Location: ./CartDisplay.php');
    exit();
}

foreach ($_POST['amounts'] as $gidKey => $amountVal) {
    $gidStr    = trim((string)$gidKey);
    $amountStr = trim((string)$amountVal);

    if (!ctype_digit($gidStr) || (int)$gidStr < 1) {
        mysqli_stmt_close($stockStmt);
        mysqli_close($mysqli);
        $_SESSION['cartErrMsg'] = '商品IDが不正です。';
        header('Location: ./CartDisplay.php');
        exit();
    }
    if ($amountStr === '' || !ctype_digit($amountStr) || (int)$amountStr < 1) {
        mysqli_stmt_close($stockStmt);
        mysqli_close($mysqli);
        $_SESSION['cartErrMsg'] = '個数は1以上の半角数字で入力してください。';
        header('Location: ./CartDisplay.php');
        exit();
    }

    $goodsId   = (int)$gidStr;
    $newAmount = (int)$amountStr;

    mysqli_stmt_bind_param($stockStmt, 'i', $goodsId);
    mysqli_stmt_execute($stockStmt);
    $res = mysqli_stmt_get_result($stockStmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_free_result($res);

    if (!$row) {
        mysqli_stmt_close($stockStmt);
        mysqli_close($mysqli);
        $_SESSION['cartErrMsg'] = '存在しない商品が含まれています。';
        header('Location: ./CartDisplay.php');
        exit();
    }

    if ($newAmount > (int)$row['Stock']) {
        mysqli_stmt_close($stockStmt);
        mysqli_close($mysqli);
        $_SESSION['cartErrMsg'] = $row['GoodsName'] . ' の在庫数が足りません。（在庫数：' . (int)$row['Stock'] . '個）';
        header('Location: ./CartDisplay.php');
        exit();
    }

    $updates[$goodsId] = $newAmount;
}
mysqli_stmt_close($stockStmt);

// すべてOKならUPDATE実行
$updateStmt = mysqli_prepare(
    $mysqli,
    'UPDATE ShoppingCart SET CartAmount = ? WHERE SessionID = ? AND GoodsID = ?'
);
if (!$updateStmt) {
    mysqli_close($mysqli);
    $_SESSION['cartErrMsg'] = '個数の更新に失敗しました。';
    header('Location: ./CartDisplay.php');
    exit();
}

foreach ($updates as $goodsId => $newAmount) {
    mysqli_stmt_bind_param($updateStmt, 'isi', $newAmount, $sessionId, $goodsId);
    if (!mysqli_stmt_execute($updateStmt)) {
        $_SESSION['cartErrMsg'] = '個数の更新に失敗しました。';
        break;
    }
}

mysqli_stmt_close($updateStmt);
mysqli_close($mysqli);
header('Location: ./CartDisplay.php');
exit();
?>
