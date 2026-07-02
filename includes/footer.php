<?php
//Footer chung + nút scroll to top (link anchor #top, không dùng JavaScript).
?>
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
                    <li><a href="mailto:support@nhom4.vn">pq6789@gmail.com</a></li>
                    <li><a href="tel:19001234">12345679</a></li>
                    <li><span class="text-muted">COD — Thanh toán khi nhận hàng</span></li>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Bài tập lớn.
        </div>
    </div>
</footer>
<a href="#top" class="scroll-top" aria-label="Cuộn lên đầu trang">
    <img src="<?= assetUrl('assets/images/totop.png') ?>" alt="" width="48" height="48">
</a>
</body>
</html>
