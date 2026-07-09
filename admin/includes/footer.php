    </main>

    <!-- JS Toggles for Sidebar -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Lucide icon initialization
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            const mobileBtn = document.getElementById('mobile-menu-btn');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            if (mobileBtn && sidebar && overlay) {
                mobileBtn.addEventListener('click', function() {
                    sidebar.classList.remove('-translate-x-full');
                    overlay.classList.remove('hidden');
                });

                overlay.addEventListener('click', function() {
                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');
                });
            }
        });
    </script>
</body>
</html>
