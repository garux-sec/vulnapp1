    </main><!-- /main -->
</div><!-- /d-flex -->

<footer class="bg-white border-top py-2 px-4 mt-auto">
    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted">
            &copy; <?= date('Y') ?> Sugar Corp., Ltd. &mdash; HR Portal v<?= defined('APP_VERSION') ? APP_VERSION : '2.1.4' ?>
        </small>
        <!-- VULNERABLE: Server/PHP version visible in footer -->
        <small class="text-muted">
            Server: Apache/2.4 &nbsp;|&nbsp; PHP/<?= phpversion() ?>
        </small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
