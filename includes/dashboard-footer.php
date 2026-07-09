        </main> <!-- End of dashboard main content area -->
    </div> <!-- End of Main Content Panel wrapper -->

    <!-- Global Dashboard Scripts -->
    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Dashboard Mobile Drawer Toggle logic
        const drawerOpenBtn = document.getElementById('drawer-open-btn');
        const drawerCloseBtn = document.getElementById('drawer-close-btn');
        const drawerOverlay = document.getElementById('drawer-overlay');
        const mobileDrawer = document.getElementById('dashboard-mobile-drawer');

        function openDrawer() {
            if (mobileDrawer) {
                mobileDrawer.classList.remove('hidden');
            }
        }

        function closeDrawer() {
            if (mobileDrawer) {
                mobileDrawer.classList.add('hidden');
            }
        }

        if (drawerOpenBtn) drawerOpenBtn.addEventListener('click', openDrawer);
        if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
        if (drawerOverlay) drawerOverlay.addEventListener('click', closeDrawer);
    </script>
</body>
</html>
