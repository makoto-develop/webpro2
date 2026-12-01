<?php
session_start();
require_once("dbconf.inc");

$mysqli = mysqli_connect(DB_URL, DB_USER, DB_PASS, DB_NAME);
if (!$mysqli) {
    $_SESSION['cartErrMsg'] = 'データベースに接続できませんでした。';
    header('Location: ./CartDisplay.php');
    exit();
}
mysqli_set_charset($mysqli, 'utf8');

$sessionId = session_id();

if (isset($_GET['gid'])) {
    $gidStr = trim($_GET['gid']);
    if (!ctype_digit($gidStr) || (int)$gidStr < 1) {
        mysqli_close($mysqli);
        $_SESSION['cartErrMsg'] = '削除対象の商品IDが正しくありません。';
        header('Location: ./CartDisplay.php');
        exit();
    }
    $goodsId = (int)$gidStr;

    $stmt = mysqli_prepare(
        $mysqli,
        'DELETE FROM ShoppingCart WHERE SessionID = ? AND GoodsID = ?'
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $sessionId, $goodsId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) {
            $_SESSION['cartErrMsg'] = '商品の削除に失敗しました。';
        }
    } else {
        $_SESSION['cartErrMsg'] = '商品の削除に失敗しました。';
    }
} else {
    // パラメータなしの場合は現在のセッションの買い物カゴを空にする
    $stmt = mysqli_prepare(
        $mysqli,
        'DELETE FROM ShoppingCart WHERE SessionID = ?'
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $sessionId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) {
            $_SESSION['cartErrMsg'] = '買い物カゴを空にできませんでした。';
        }
    } else {
        $_SESSION['cartErrMsg'] = '買い物カゴを空にできませんでした。';
    }
}

mysqli_close($mysqli);
header('Location: ./CartDisplay.php');
exit();
?>
