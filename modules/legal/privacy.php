<?php
// privacy.php - Privacy Policy Page
include_once __DIR__ . '/../../includes/header.php';
?>

<section class="py-16 bg-[#0D1424] border-b border-slate-900 text-center relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white">Privacy Policy</h1>
        <p class="mt-4 text-sm sm:text-base text-slate-400 max-w-2xl mx-auto">
            Your privacy is highly important to us. Learn how we collect, use, and safeguard your data.
        </p>
    </div>
</section>

<section class="py-20 bg-[#0B0F19]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="prose prose-invert max-w-none text-slate-400 space-y-8 text-sm sm:text-base leading-relaxed">
            
            <div>
                <h2 class="text-xl font-bold text-slate-200 mb-3">1. Information We Collect</h2>
                <p>
                    We collect your username, email address, password hash, and transaction histories. When requesting deposits or withdrawals, we collect payment details such as transaction IDs, sending wallet numbers, or receive addresses.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-200 mb-3">2. How We Use Your Information</h2>
                <p>
                    Your information is used strictly to secure your digital wallet, verify manual deposits/withdrawals, log transactions, and provide support. We do not sell, rent, or distribute your information to third-party advertising companies.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-200 mb-3">3. Data Security and Encryption</h2>
                <p>
                    We implement standard hashing algorithms for passwords (using secure PHP mechanisms like `PASSWORD_BCRYPT`). All session checks and database queries are protected against injection and external leaks using PDO prepared statements.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-200 mb-3">4. Cookies and Session Storage</h2>
                <p>
                    We use session cookies to keep you securely logged in to your dashboard. Session cookies are automatically deleted or invalidated when you log out.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-200 mb-3">5. Data Retention</h2>
                <p>
                    We retain your transaction ledger history indefinitely to ensure financial transparency and audit logs for your account. You can request account suspension via support tickets.
                </p>
            </div>

        </div>
    </div>
</section>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>
