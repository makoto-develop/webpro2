<?php
session_start();
require_once("dbconf.inc");

// HTMLに表示する文字を安全に変換します。
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$errorMessage = '';
$cartErrMsg   = '';
$cartItems    = array();

if (isset($_SESSION['cartErrMsg'])) {
    $cartErrMsg = $_SESSION['cartErrMsg'];
    unset($_SESSION['cartErrMsg']);
}

$mysqli = mysqli_connect(DB_URL, DB_USER, DB_PASS, DB_NAME);
if (!$mysqli) {
    $errorMessage = 'データベースに接続できませんでした。';
} else {
    mysqli_set_charset($mysqli, 'utf8');
    $sessionId = session_id();

    $sql = 'SELECT ShoppingCart.GoodsID, ShoppingCart.CartAmount, '
         . 'Goods.GoodsName, Goods.Price, Goods.Stock '
         . 'FROM ShoppingCart '
         . 'INNER JOIN Goods ON Goods.GoodsID = ShoppingCart.GoodsID '
         . 'WHERE ShoppingCart.SessionID = ? '
         . 'ORDER BY ShoppingCart.GoodsID';

    $stmt = mysqli_prepare($mysqli, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $sessionId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $cartItems[] = $row;
            }
            mysqli_free_result($result);
        } else {
            $errorMessage = '買い物カゴの情報を取得できませんでした。';
        }
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = '買い物カゴの情報を取得できませんでした。';
    }
    mysqli_close($mysqli);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>買い物カゴ | 日電通販サイト</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f4f6f4;
            color: #222;
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Sans",
                "Yu Gothic", "Meiryo", sans-serif;
        }
        .container {
            width: min(960px, calc(100% - 40px));
            margin: 48px auto;
            background: #fff;
            border: 1px solid #d7ddd7;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }
        header { padding: 24px 32px; background: #078a45; color: #fff; }
        h1 { margin: 0; font-size: 28px; letter-spacing: 0.04em; }
        main { padding: 32px; }
        h2 {
            margin: 0 0 18px;
            padding-bottom: 10px;
            border-bottom: 4px solid #07964c;
            font-size: 22px;
        }
        p { margin: 0 0 16px; line-height: 1.8; }
        .error-msg {
            padding: 10px 14px;
            border-left: 4px solid #c0392b;
            background: #fdf2f2;
            color: #c0392b;
            font-weight: 700;
        }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 10px 12px;
            border: 1px solid #d7ddd7;
        }
        th {
            background: #edf5ee;
            text-align: center;
        }
        td.number {
            text-align: right;
            white-space: nowrap;
        }
        td.action {
            text-align: center;
            white-space: nowrap;
        }
        tr.total-row td {
            background: #f8fbf8;
            font-weight: 700;
        }
        .qty-input {
            width: 72px;
            padding: 5px 8px;
            border: 1px solid #aeb8b1;
            border-radius: 4px;
            font: inherit;
            text-align: right;
        }
        .cart-actions {
            margin-top: 20px;
            border-top: 1px solid #d7ddd7;
            padding-top: 16px;
        }
        .cart-action-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 8px 0;
            flex-wrap: wrap;
        }
        .cart-action-row span {
            flex: 1;
            min-width: 240px;
        }
        .cart-action-row input[type="submit"],
        .cart-action-row input[type="button"] {
            width: 180px;
            padding: 8px 14px;
            border: 1px solid #8a968e;
            border-radius: 4px;
            background: #eef2ef;
            color: #222;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        .cart-action-row input[type="submit"]:hover,
        .cart-action-row input[type="button"]:hover {
            background: #dfe7e1;
        }
        .cart-action-row input.btn-primary {
            border-color: #078a45;
            background: #078a45;
            color: #fff;
        }
        .cart-action-row input.btn-primary:hover {
            background: #056d36;
        }
        a { color: #1269b0; }
        .nav-links {
            margin-top: 24px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        @media (max-width: 600px) {
            .container { width: calc(100% - 24px); margin: 20px auto; }
            header, main { padding: 22px 20px; }
            h1 { font-size: 24px; }
            h2 { font-size: 20px; }
            .cart-action-row input[type="submit"],
            .cart-action-row input[type="button"] { width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>日電通販サイト</h1>
    </header>
    <main>
        <section>
            <h2>買い物カゴ</h2>

            <?php if ($cartErrMsg !== ''): ?>
                <p class="error-msg"><?php echo h($cartErrMsg); ?></p>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <p class="error-msg"><?php echo h($errorMessage); ?></p>
            <?php elseif (count($cartItems) === 0): ?>
                <p>現在、買い物カゴに商品はありません。</p>
            <?php else: ?>
                <p>選択された商品です。</p>
                <form action="./CartChange.php" method="post">
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>商品名</th>
                                <th>単価</th>
                                <th>個数</th>
                                <th>金額</th>
                                <th></th>
                            </tr>
                            <?php
                            $totalCount  = 0;
                            $totalAmount = 0;
                            foreach ($cartItems as $item):
                                $gid      = (int)$item['GoodsID'];
                                $price    = (int)$item['Price'];
                                $amount   = (int)$item['CartAmount'];
                                $subtotal = $price * $amount;
                                $totalCount  += $amount;
                                $totalAmount += $subtotal;
                            ?>
                            <tr>
                                <td><?php echo h($item['GoodsName']); ?></td>
                                <td class="number">¥<?php echo number_format($price); ?></td>
                                <td class="number">
                                    <input class="qty-input" type="text" name="amounts[<?php echo $gid; ?>]" value="<?php echo $amount; ?>">
                                </td>
                                <td class="number">¥<?php echo number_format($subtotal); ?></td>
                                <td class="action">
                                    <a href="./CartDel.php?gid=<?php echo $gid; ?>">商品を削除</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td>合計</td>
                                <td></td>
                                <td class="number"><?php echo $totalCount; ?></td>
                                <td class="number">¥<?php echo number_format($totalAmount); ?></td>
                                <td></td>
                            </tr>
                        </table>
                    </div>

                    <div class="cart-actions">
                        <div class="cart-action-row">
                            <span>商品の個数を変更するには、買い物カゴの個数を変更後、右のボタンをクリックしてください。</span>
                            <input type="submit" value="個数を変更する">
                        </div>
                        <div class="cart-action-row">
                            <span>商品を注文するには右のボタンをクリックして注文ページに進んでください。</span>
                            <input type="button" class="btn-primary" value="商品を注文する" onclick="return;">
                        </div>
                        <div class="cart-action-row">
                            <span>買い物カゴを空にするには右のボタンをクリックしてください。</span>
                            <input type="button" value="買い物カゴを空にする" onclick="document.location='./CartDel.php'">
                        </div>
                    </div>
                </form>
            <?php endif; ?>

            <div class="nav-links">
                <a href="javascript:history.back()">戻る</a>
                <a href="index.php">トップページへ戻る</a>
                <a href="CartDisplay.php">買い物カゴを見る</a>
            </div>
        </section>
    </main>
</div>
</body>
</html>
