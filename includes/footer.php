</main> <!-- End of main content wrapper -->

    <!-- Footer (Recreated matching light theme mockup design) -->
    <footer class="bg-white border-t border-slate-100 pt-16 pb-8 text-sm text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-12 border-b border-slate-100">
                
                <!-- Branding column -->
                <div class="md:col-span-2 space-y-4">
                    <a href="/" class="flex items-center space-x-2.5">
                        <div class="h-9 w-9 rounded-lg bg-[#4F46E5] flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                            <i data-lucide="wallet" class="h-5 w-5"></i>
                        </div>
                        <div class="flex flex-col -space-y-1">
                            <span class="text-lg font-bold tracking-tight text-slate-800">E-Wallet</span>
                            <span class="text-[9px] font-semibold text-slate-400 tracking-wider uppercase">Payment Gateway</span>
                        </div>
                    </a>
                    
                    <p class="text-slate-500 leading-relaxed max-w-sm">
                        বাংলাদেশে এজেন্টের জন্য একটি নিরাপদ, কমপ্লায়েন্ট পেমেন্ট প্রসেসিং প্ল্যাটফর্ম। সকল লেনদেন ও KYC ভেরিফিকেশনের মাধ্যমে পরিচালিত হয়।
                    </p>

                    <!-- Trust Indicators / Badges -->
                    <div class="flex flex-wrap gap-2 pt-2 text-xxs font-bold uppercase tracking-wider text-slate-500">
                        <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 flex items-center">
                            <i data-lucide="shield" class="h-3 w-3 mr-1 text-emerald-500"></i> Secure
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 flex items-center">
                            <i data-lucide="check-circle" class="h-3 w-3 mr-1 text-emerald-500"></i> KYC Verified
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 flex items-center">
                            <i data-lucide="eye" class="h-3 w-3 mr-1 text-emerald-500"></i> Admin Reviewed
                        </span>
                    </div>
                </div>

                <!-- Platform Columns -->
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-4">প্লাটফর্ম</h3>
                    <ul class="space-y-2.5 font-semibold text-slate-500">
                        <li><a href="/services" class="hover:text-[#4F46E5] nav-transition">সার্ভিসসমূহ</a></li>
                        <li><a href="/how-it-works" class="hover:text-[#4F46E5] nav-transition">কিভাবে কাজ করে</a></li>
                        <li><a href="/login" class="hover:text-[#4F46E5] nav-transition">লগইন</a></li>
                        <li><a href="/register" class="hover:text-[#4F46E5] nav-transition">রেজিস্ট্রেশন</a></li>
                    </ul>
                </div>

                <!-- Corporate Columns -->
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-4">কর্পোরেট</h3>
                    <ul class="space-y-2.5 font-semibold text-slate-500">
                        <li><a href="/terms" class="hover:text-[#4F46E5] nav-transition">Terms of Service</a></li>
                        <li><a href="/privacy" class="hover:text-[#4F46E5] nav-transition">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-[#4F46E5] nav-transition">KYC Policy</a></li>
                        <li><a href="#" class="hover:text-[#4F46E5] nav-transition">AML Notice</a></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Copyright -->
            <div class="pt-8 flex flex-col md:flex-row justify-between items-center text-xs font-semibold text-slate-400">
                <p>&copy; <?php echo date('Y'); ?> E-Wallet Payment Gateway. সকল অধিকার সংরক্ষিত।</p>
                <div class="flex space-x-6 mt-4 md:mt-0">
                    <span>বাংলাদেশে সবচেয়ে নিরাপদ পেমেন্ট সলিউশন</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Mobile Menu Toggle logic
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const menuIcon = document.getElementById('menu-icon');
        const closeIcon = document.getElementById('close-icon');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                const isHidden = mobileMenu.classList.contains('hidden');
                if (isHidden) {
                    mobileMenu.classList.remove('hidden');
                    menuIcon.classList.add('hidden');
                    closeIcon.classList.remove('hidden');
                } else {
                    mobileMenu.classList.add('hidden');
                    menuIcon.classList.remove('hidden');
                    closeIcon.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
