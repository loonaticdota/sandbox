        </main>

        <footer class="px-3 px-lg-4 py-3 text-center text-md-start text-muted small border-top bg-white">
            &copy; <?= date('Y') ?> <?= $escape($appName) ?> &mdash; <?= $escape($region) ?>.
        </footer>
    </div>

    <script src="<?= BASEURL ?>vendor/twbs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (!empty($pageScript)): ?>
        <?= $pageScript ?>
    <?php endif; ?>
</body>
</html>

