<?php
// includes/header.php - Reusable public header (Recreated matching light theme mockup design)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
$flash = get_flash_message();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Wallet - বিশ্বস্ত পেমেন্ট গেটওয়ে এজেন্ট প্ল্যাটফর্ম</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Hind Siliguri', 'sans-serif'],
                    },
                    colors: {
                        brandBlue: '#4F46E5',
                        brandPurple: '#9333EA',
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Outfit', 'Hind Siliguri', 'sans-serif';
        }
        .nav-transition {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-800 min-h-screen flex flex-col">

    <!-- Header Navigation -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center">
                    <a href="/" class="flex items-center space-x-2.5">
                        <div class="h-9 w-9 rounded-lg bg-[#4F46E5] flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                            <i data-lucide="wallet" class="h-5 w-5"></i>
                        </div>
                        <div class="flex flex-col -space-y-1">
                            <span class="text-lg font-bold tracking-tight text-slate-800">E-Wallet</span>
                            <span class="text-[9px] font-semibold text-slate-400 tracking-wider uppercase">Payment Gateway</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Nav Links -->
                <nav class="hidden md:flex space-x-8 text-sm font-semibold text-slate-600">
                    <a href="/" class="hover:text-[#4F46E5] nav-transition py-2 <?php echo ($_SERVER['REQUEST_URI'] === '/' || $_SERVER['REQUEST_URI'] === '/index') ? 'text-[#4F46E5]' : ''; ?>">হোম</a>
                    <a href="/services" class="hover:text-[#4F46E5] nav-transition py-2 <?php echo (strpos($_SERVER['REQUEST_URI'], '/services') !== false) ? 'text-[#4F46E5]' : ''; ?>">সার্ভিস</a>
                    <a href="/how-it-works" class="hover:text-[#4F46E5] nav-transition py-2 <?php echo (strpos($_SERVER['REQUEST_URI'], '/how-it-works') !== false) ? 'text-[#4F46E5]' : ''; ?>">কিভাবে কাজ করে</a>
                    <a href="/trust" class="hover:text-[#4F46E5] nav-transition py-2 <?php echo (strpos($_SERVER['REQUEST_URI'], '/trust') !== false) ? 'text-[#4F46E5]' : ''; ?>">বিশ্বস্ততা</a>
                </nav>

                <!-- Desktop CTA Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <?php if (is_logged_in()): ?>
                        <a href="/dashboard" class="flex items-center space-x-2 bg-gradient-to-r from-[#4F46E5] to-[#9333EA] text-white px-5 py-2.5 rounded-xl font-semibold shadow-md shadow-indigo-500/10 hover:opacity-95 nav-transition">
                            <i data-lucide="layout-dashboard" class="h-4.5 w-4.5"></i>
                            <span>ড্যাশবোর্ড</span>
                        </a>
                    <?php else: ?>
                        <a href="/login" class="text-[#4F46E5] hover:text-indigo-700 font-bold px-4 py-2 nav-transition">লগইন</a>
                        <a href="/register" class="bg-gradient-to-r from-[#4F46E5] to-[#9333EA] text-white px-5 py-2.5 rounded-xl font-bold shadow-md shadow-indigo-500/10 hover:opacity-95 nav-transition">রেজিস্ট্রেশন</a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <div class="flex md:hidden">
                    <button id="mobile-menu-btn" type="button" class="inline-flex items-center justify-center p-2 rounded-lg text-slate-500 hover:text-[#4F46E5] hover:bg-slate-50 nav-transition focus:outline-none">
                        <i data-lucide="menu" id="menu-icon" class="h-6 w-6"></i>
                        <i data-lucide="x" id="close-icon" class="h-6 w-6 hidden"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-b border-slate-100">
            <div class="px-4 pt-2 pb-4 space-y-1 text-sm font-semibold text-slate-600">
                <a href="/" class="block px-3 py-2.5 rounded-lg hover:text-[#4F46E5] hover:bg-slate-50">হোম</a>
                <a href="/services" class="block px-3 py-2.5 rounded-lg hover:text-[#4F46E5] hover:bg-slate-50">সার্ভিস</a>
                <a href="/how-it-works" class="block px-3 py-2.5 rounded-lg hover:text-[#4F46E5] hover:bg-slate-50">কিভাবে কাজ করে</a>
                <a href="/trust" class="block px-3 py-2.5 rounded-lg hover:text-[#4F46E5] hover:bg-slate-50">বিশ্বস্ততা</a>
                <div class="border-t border-slate-100 my-2 pt-3">
                    <?php if (is_logged_in()): ?>
                        <a href="/dashboard" class="block w-full text-center bg-gradient-to-r from-[#4F46E5] to-[#9333EA] text-white px-4 py-2.5 rounded-xl font-bold">ড্যাশবোর্ড</a>
                    <?php else: ?>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="/login" class="text-center text-[#4F46E5] border border-slate-100 hover:bg-slate-50 font-bold py-2.5 rounded-xl">লগইন</a>
                            <a href="/register" class="text-center bg-gradient-to-r from-[#4F46E5] to-[#9333EA] text-white px-4 py-2.5 rounded-xl font-bold">রেজিস্ট্রেশন</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Flash message alerts -->
    <?php if ($flash): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="flex items-center p-4 rounded-2xl border <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-100 text-emerald-600' : 'bg-rose-50 border-rose-100 text-rose-600'; ?>">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="h-5 w-5 mr-3 flex-shrink-0"></i>
                <div class="text-xs font-bold flex-grow"><?php echo esc($flash['text']); ?></div>
                <button type="button" class="ml-auto text-slate-400 hover:text-slate-600" onclick="this.parentElement.style.display='none'">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content wrapper -->
    <main class="flex-grow">
