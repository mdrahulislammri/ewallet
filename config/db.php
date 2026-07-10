<?php
// config/db.php - Secure database connection using PDO

// DB Configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ewallet');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => true,  // Reuse connections — prevents "Too many connections"
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error_message = $e->getMessage();
    ?>
    <!DOCTYPE html>
    <html lang="bn" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Database Connection Error — E-Wallet</title>
        <!-- Google Fonts -->
        <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Hind Siliguri', 'Inter', 'sans-serif'],
                        },
                        colors: {
                            darkBg: '#0b0f19',
                            cardBg: '#131b2d',
                            glassBorder: 'rgba(255, 255, 255, 0.08)',
                        }
                    }
                }
            }
        </script>
        <style>
            @keyframes scale-in {
                0% { transform: scale(0.95); opacity: 0; }
                100% { transform: scale(1); opacity: 1; }
            }
            .animate-scale-in {
                animation: scale-in 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
        </style>
    </head>
    <body class="min-h-screen bg-[#0b0f19] text-slate-100 flex items-center justify-center p-4 antialiased selection:bg-rose-500/30">
        <div class="pointer-events-none absolute top-0 left-0 right-0 h-96 bg-rose-500/10 blur-3xl rounded-full"></div>
        
        <div class="w-full max-w-xl bg-[#131b2d]/70 border border-white/10 rounded-[2rem] p-7 md:p-8 backdrop-blur-xl shadow-2xl relative overflow-hidden animate-scale-in">
            <div class="absolute inset-x-0 -top-px h-px bg-gradient-to-r from-transparent via-white/20 to-transparent opacity-80"></div>
            
            <div class="flex flex-col items-center text-center">
                <!-- Glowing Warning Shield -->
                <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-rose-500 to-red-600 flex items-center justify-center shadow-lg shadow-rose-500/20 text-white relative mb-4">
                    <div class="absolute inset-0 rounded-2xl bg-rose-500/20 blur-md animate-pulse"></div>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 relative"><path d="M12 9v4"/><path d="M19 10.07a8 8 0 1 1-14 0"/><circle cx="12" cy="17" r="1"/></svg>
                </div>
                
                <h1 class="text-xl md:text-2xl font-black text-rose-400">ডাটাবেজ সংযোগ ত্রুটি ⚠️</h1>
                <p class="mt-2 text-xs md:text-sm text-slate-400 max-w-md">সার্ভারের ডাটাবেজের সাথে সংযোগ স্থাপন করা সম্ভব হয়নি। সংযোগটি সক্রিয় করতে নিচের ধাপগুলো অনুসরণ করুন।</p>
            </div>
            
            <!-- Steps for local and production environment -->
            <div class="mt-6 space-y-4">
                <div class="rounded-2xl bg-white/5 border border-white/5 p-4 space-y-3">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider">সমাধান নির্দেশিকা (How to Fix)</h3>
                    <ul class="text-xs md:text-sm text-slate-400 space-y-2.5">
                        <li class="flex items-start gap-2.5">
                            <span class="flex-shrink-0 h-5 w-5 rounded-full bg-rose-500/10 text-rose-400 text-xs font-bold flex items-center justify-center mt-0.5">১</span>
                            <span><b>MySQL সার্ভার চালু করুন:</b> আপনার XAMPP/WAMP কন্ট্রোল প্যানেল থেকে MySQL মডিউলটি চালু (Start) করা আছে কিনা নিশ্চিত হোন।</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="flex-shrink-0 h-5 w-5 rounded-full bg-rose-500/10 text-rose-400 text-xs font-bold flex items-center justify-center mt-0.5">২</span>
                            <span><b>কনফিগারেশন ফাইল যাচাই করুন:</b> <code class="bg-white/5 px-1.5 py-0.5 rounded text-rose-300">config/db.php</code> ফাইলে সঠিক Hostname, DB Name, User, এবং Password কনফিগার করা আছে কিনা তা পুনরায় চেক করুন।</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="flex-shrink-0 h-5 w-5 rounded-full bg-rose-500/10 text-rose-400 text-xs font-bold flex items-center justify-center mt-0.5">৩</span>
                            <span><b>ডাটাবেজ ইমপোর্ট করুন:</b> PHPMyAdmin-এ <code class="bg-white/5 px-1.5 py-0.5 rounded text-rose-300">ewallet</code> ডাটাবেজ তৈরি করে <code class="bg-white/5 px-1.5 py-0.5 rounded text-rose-300">schema.sql</code> ফাইলটি ইমপোর্ট করুন।</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Exception Details (Collapsible for Developer) -->
                <details class="group rounded-2xl bg-white/5 border border-white/5 overflow-hidden">
                    <summary class="flex justify-between items-center px-4 py-3 text-xs font-semibold text-slate-400 uppercase tracking-wider cursor-pointer hover:bg-white/[0.02] select-none">
                        <span>ত্রুটির বিবরণ (Technical Details)</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 transform group-open:rotate-180 transition-transform"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="px-4 pb-4 pt-1 font-mono text-[10px] md:text-xs text-rose-300 bg-black/20 break-all select-all">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                </details>
            </div>
            
            <!-- Reload Button -->
            <div class="mt-6">
                <button onclick="window.location.reload()" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-rose-600 via-rose-500 to-red-600 hover:opacity-95 text-white font-bold text-sm shadow-lg shadow-rose-600/10 hover:scale-[1.01] active:scale-[0.99] transition duration-200">
                    পুনরায় চেষ্টা করুন (Reload Page)
                </button>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
