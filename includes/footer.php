    </main>

    <footer class="py-4 text-center mt-auto">
        <div class="container">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div>
                    <span class="text-accent"><i class="bi bi-code-slash"></i></span> KeySprint
                </div>
                <div>
                    <a href="<?= $base_path ?>/typing.php" class="me-3">test</a>
                    <a href="#" class="me-3 text-sub" onclick="event.preventDefault(); if(typeof openPalette === 'function') openPalette();"><i class="bi bi-palette-fill me-1"></i> themes</a>
                    <a href="https://github.com" target="_blank" rel="noopener"><i class="bi bi-github"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Command Palette Modal -->
    <div class="command-palette-backdrop" id="palette-backdrop">
        <div class="command-palette-container" id="palette-container">
            <div class="palette-search-wrapper">
                <i class="bi bi-search palette-search-icon"></i>
                <input type="text" class="palette-search-input" id="palette-search" placeholder="Theme..." autocomplete="off">
            </div>
            <div class="palette-list" id="palette-list">
                <!-- Dynamically populated theme items -->
            </div>
            <div class="palette-footer">
                <span>Use <kbd>↑</kbd> <kbd>↓</kbd> to navigate, <kbd>Enter</kbd> to select, <kbd>Esc</kbd> to close</span>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Palette JS -->
    <script src="<?= $base_path ?>/assets/js/palette.js?v=<?= time() ?>"></script>
</body>
</html>
