</main>
<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
                <div class="site-footer__brand"><?= e(APP_NAME) ?></div>
                <p class="site-footer__desc">Thời trang premium cho phong cách năng động. Chất lượng cao, thiết kế hiện đại, trải nghiệm mua sắm tuyệt vời.</p>
            </div>
            <div>
                <div class="site-footer__title">Liên kết</div>
                <ul class="site-footer__links">
                    <li><a href="<?= BASE_URL ?>/">Trang chủ</a></li>
                    <li><a href="<?= BASE_URL ?>/shop.php">Cửa hàng</a></li>
                    <li><a href="<?= BASE_URL ?>/cart.php">Giỏ hàng</a></li>
                </ul>
            </div>
            <div>
                <div class="site-footer__title">Hỗ trợ</div>
                <ul class="site-footer__links">
                    <li><a href="mailto:support@nhom4.vn">support@nhom4.vn</a></li>
                    <li><a href="tel:19001234">1900 1234</a></li>
                    <li><span class="text-muted">COD — Thanh toán khi nhận hàng</span></li>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Đồ án cuối kì — Nhóm 4.
        </div>
    </div>
</footer>
<div class="toast" id="toast"></div>
<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= assetUrl('assets/js/main.js') ?>"></script>
<script src="<?= assetUrl('assets/js/cart.js') ?>"></script>
</body>
</html>
