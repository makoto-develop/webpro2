<?php
session_start();
require_once("dbconf.inc");
// HTMLに表示する文字を安全に変換します。
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$errorMessage = '';
$cartErrMsg   = '';
$goods        = null;

if (isset($_SESSION['errMsg'])) {
    $cartErrMsg = $_SESSION['errMsg'];
    unset($_SESSION['errMsg']);
}

$mysqli = mysqli_connect(DB_URL, DB_USER, DB_PASS, DB_NAME);

if (!$mysqli) {
    $errorMessage = 'データベースに接続できませんでした。';
} else {
    mysqli_set_charset($mysqli, 'utf8');

    // gidが数字で1以上のときだけ商品IDとして使います。
    if (!isset($_GET['gid']) || !ctype_digit($_GET['gid']) || (int)$_GET['gid'] < 1) {
        $errorMessage = '商品が指定されていません。';
    } else {
        $goodsId = (int)$_GET['gid'];

        $sql = 'SELECT Goods.GoodsID, Goods.GoodsName, Goods.Price, Goods.Stock, Goods.ImageName, '
             . 'Maker.MakerName, Maker.MakerURL, '
             . 'GoodsCategory.CategoryName '
             . 'FROM Goods '
             . 'INNER JOIN Maker ON Maker.MakerID = Goods.MakerID '
             . 'LEFT JOIN GoodsCategory ON GoodsCategory.CategoryID = Goods.CategoryID '
             . 'WHERE Goods.GoodsID = ?';

        $stmt = mysqli_prepare($mysqli, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $goodsId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $goods  = mysqli_fetch_assoc($result);
            mysqli_free_result($result);
            mysqli_stmt_close($stmt);

            if (!$goods) {
                $errorMessage = '指定された商品が見つかりません。';
            }
        } else {
            $errorMessage = '商品情報を取得できませんでした。';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title><?php echo $goods ? h($goods['GoodsName']) . ' | 日電通販サイト' : '商品詳細 | 日電通販サイト'; ?></title>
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
            width: min(900px, calc(100% - 40px));
            margin: 48px auto;
            background: #fff;
            border: 1px solid #d7ddd7;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }
        header { padding: 24px 32px; background: #078a45; color: #fff; }
        h1 { margin: 0; font-size: 28px; letter-spacing: 0.04em; }
        main { padding: 32px; }
        h2 {
            margin: 0 0 24px;
            padding-bottom: 10px;
            border-bottom: 4px solid #07964c;
            font-size: 22px;
        }
        p { margin: 0 0 14px; line-height: 1.8; }
        .detail-wrap {
            display: flex;
            gap: 32px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .detail-img img {
            max-width: 220px;
            max-height: 220px;
            border: 1px solid #d7ddd7;
            border-radius: 4px;
            object-fit: contain;
            background: #fafafa;
        }
        .detail-img .no-image {
            width: 220px;
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #d7ddd7;
            border-radius: 4px;
            color: #aaa;
            font-size: 14px;
            background: #fafafa;
        }
        .detail-info { flex: 1; min-width: 220px; }
        .detail-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .detail-info th,
        .detail-info td {
            padding: 10px 14px;
            border: 1px solid #d7ddd7;
            text-align: left;
        }
        .detail-info th {
            background: #edf5ee;
            width: 120px;
            white-space: nowrap;
        }
        .price {
            font-size: 1.3em;
            font-weight: bold;
            color: #c0392b;
        }
        .cart-form {
            margin-top: 20px;
            padding: 16px;
            background: #f2f8f3;
            border: 1px solid #d7ddd7;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .cart-form label {
            font-weight: 700;
        }
        .cart-form input[type="text"] {
            width: 80px;
            padding: 8px 10px;
            border: 1px solid #aeb8b1;
            border-radius: 4px;
            font: inherit;
            text-align: right;
        }
        .cart-form input[type="submit"] {
            padding: 9px 18px;
            border: 0;
            border-radius: 4px;
            background: #078a45;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        .cart-form input[type="submit"]:hover {
            background: #056d36;
        }
        .error-msg {
            margin-top: 12px;
            padding: 10px 14px;
            border-left: 4px solid #c0392b;
            background: #fdf2f2;
            color: #c0392b;
            font-weight: 700;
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
            .detail-img img { max-width: 100%; }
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
            <h2>商品詳細</h2>
            <?php
            if ($errorMessage != '') {
                echo '<p>' . h($errorMessage) . '</p>';
            } else {
                $imgFile  = trim((string)($goods['ImageName'] ?? ''));
                $imgPath  = './img/' . $imgFile;
                $makerUrl = trim((string)($goods['MakerURL'] ?? ''));
                $urlParts = $makerUrl ? parse_url($makerUrl) : false;
                $makerLink = ($makerUrl !== '' && $urlParts && isset($urlParts['scheme'])
                              && ($urlParts['scheme'] === 'http' || $urlParts['scheme'] === 'https'))
                           ? '<a href="' . h($makerUrl) . '" target="_blank">' . h($goods['MakerName']) . '</a>'
                           : h($goods['MakerName']);
                ?>
                <div class="detail-wrap">
                    <div class="detail-img">
                        <?php if ($imgFile !== ''): ?>
                            <img src="<?php echo h($imgPath); ?>" alt="<?php echo h($goods['GoodsName']); ?>">
                        <?php else: ?>
                            <div class="no-image">画像なし</div>
                        <?php endif; ?>
                    </div>
                    <div class="detail-info">
                        <table>
                            <tr><th>商品名</th><td><?php echo h($goods['GoodsName']); ?></td></tr>
                            <tr><th>メーカ</th><td><?php echo $makerLink; ?></td></tr>
                            <tr><th>カテゴリ</th><td><?php echo h($goods['CategoryName'] ?? ''); ?></td></tr>
                            <tr><th>単価</th><td class="price">¥<?php echo number_format((int)$goods['Price']); ?></td></tr>
                            <tr><th>在庫数</th><td><?php echo (int)$goods['Stock']; ?> 個</td></tr>
                        </table>

                        <form class="cart-form" action="./CartAdd.php" method="post">
                            <input type="hidden" name="gid" value="<?php echo (int)$goods['GoodsID']; ?>">
                            <label for="num">購入数：</label>
                            <input type="text" id="num" name="num" value="1">
                            <input type="submit" value="買い物カゴへ">
                        </form>

                        <?php if ($cartErrMsg !== ''): ?>
                            <p class="error-msg"><?php echo h($cartErrMsg); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
            ?>
            <div class="nav-links">
                <a href="javascript:history.back()">← 前のページに戻る</a>
                <a href="index.php">トップページへ戻る</a>
                <a href="CartDisplay.php">買い物カゴを見る</a>
            </div>
        </section>
    </main>
</div>
</body>
</html>
<?php
if ($mysqli) { mysqli_close($mysqli); }
?>
