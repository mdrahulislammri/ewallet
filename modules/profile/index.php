<?php
// dashboard/account.php - User Account Profile Details, KYC, Referral, Language, Feedback and About Us Page
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Protect page
require_login();
$user = get_logged_in_user($pdo);

// Multilingual translations dictionary
$lang = $_COOKIE['lang'] ?? 'en'; // Default to English

$translations = [
    'bn' => [
        'account' => 'অ্যাকাউন্ট',
        'kyc_status_unsubmitted' => 'KYC জমা হয়নি',
        'kyc_status_pending' => 'KYC পেন্ডিং',
        'kyc_status_approved' => 'KYC ভেরিফাইড',
        'kyc_status_rejected' => 'KYC বাতিল',
        'wallet' => 'ওয়ালেট',
        'commission' => 'কমিশন',
        'tier' => 'টায়ার',
        'phone' => 'ফোন',
        'email' => 'ইমেইল',
        'user_id' => 'ইউজার আইডি',
        'kyc_verification' => 'KYC ভেরিফিকেশন',
        'vip_level' => 'ভিআইপি লেভেল',
        'invite_earn' => 'ইনভাইট ও আয়',
        'dark_mode' => 'ডার্ক মোড',
        'notification' => 'নোটিফিকেশন',
        'language' => 'ভাষা',
        'settings' => 'সেটিংস',
        'support' => 'সাপোর্ট',
        'feedback' => 'ফিডব্যাক',
        'about_us' => 'আমাদের সম্পর্কে',
        'logout' => 'লগআউট',
        // KYC subpage
        'kyc_desc' => 'সব নথি অ্যাডমিন দ্বারা যাচাই করা হবে। কোনো স্বয়ংক্রিয় অনুমোদন নেই।',
        'kyc_approved_title' => 'ভেরিফিকেশন সম্পন্ন',
        'kyc_approved_desc' => 'আপনার KYC ডকুমেন্ট ভেরিফিকেশন ইতিমধ্যে সফলভাবে সম্পন্ন ও অনুমোদিত হয়েছে।',
        'kyc_pending_title' => 'ভেরিফিকেশন পেন্ডিং',
        'kyc_pending_desc' => 'আপনার KYC ফাইল বর্তমানে রিভিউয়ের অধীনে রয়েছে। অনুগ্রহ করে অ্যাডমিনের অনুমোদনের জন্য অপেক্ষা করুন।',
        'kyc_rejected_title' => 'আপনার পূর্ববর্তী KYC আবেদন বাতিল করা হয়েছে:',
        'kyc_rejected_default_feedback' => 'নথিপত্র স্পষ্ট নয়। অনুগ্রহ করে পুনরায় সঠিক তথ্যসহ আবেদন করুন।',
        'kyc_reviewing_title' => 'আপনার NID যাচাইকরণ চলছে',
        'kyc_pending_admin_review' => 'Pending Admin Review',
        'kyc_pending_footer' => 'এডমিন কর্তৃক যাচাই সম্পন্ন হলে স্ট্যাটাস আপডেট হবে।',
        'kyc_uploading_title' => 'আপনার NID কার্ড সাবমিট হচ্ছে…',
        'kyc_scanning_title' => 'ডকুমেন্টের তথ্য স্ক্যান করা হচ্ছে…',
        'kyc_verifying_title' => 'তথ্য যাচাইকরণ চলছে…',
        'kyc_complete_title' => 'সাবমিশন সম্পন্ন হয়েছে',
        'kyc_wait_desc' => 'অনুগ্রহ করে অপেক্ষা করুন, আমাদের টিম আপনার ডকুমেন্ট যাচাই করবেন।',
        'full_name' => 'পূর্ণ নাম',
        'mobile_number' => 'মোবাইল নাম্বার',
        'address' => 'ঠিকানা',
        'address_placeholder' => 'আপনার বর্তমান ঠিকানা দিন',
        'document_type' => 'ডকুমেন্টের ধরণ',
        'document_number' => 'ডকুমেন্ট নাম্বার',
        'document_number_placeholder' => 'ডকুমেন্ট নাম্বারটি লিখুন',
        'nid_front_image' => 'NID সামনের অংশ',
        'nid_back_image' => 'NID পেছনের অংশ',
        'click_to_upload' => 'আপলোড করতে ক্লিক করুন',
        'submit_verification' => 'আবেদন জমা দিন',
        // Referral subpage
        'invite_banner_desc' => 'বন্ধুকে invite করে ৳1000 বোনাস পান',
        'you_get' => 'আপনি পাবেন',
        'per_invited_user' => 'প্রতিজন আমন্ত্রিত ইউজার',
        'friend_gets' => 'বন্ধু পাবে',
        'first_deposit_bonus' => 'প্রথম ডিপোজিটে ওয়েলকাম বোনাস',
        'your_invite_code' => 'আপনার ইনভাইট কোড',
        'copy' => 'কপি',
        'invite_link' => 'ইনভাইট লিঙ্ক',
        'share_invite_link' => 'লিঙ্ক শেয়ার করুন',
        'rules' => 'নিয়মাবলী',
        'rule_1' => '• বন্ধু আপনার লিঙ্ক দিয়ে রেজিস্টার করে অ্যাকাউন্টে প্রথম ডিপোজিট করলে — আপনি ৳১০০০, বন্ধু ৳২০০০ পাবেন।',
        'rule_2' => '• ডিপোজিট না করলে কোনো বোনাস দেওয়া হবে না।',
        'rule_3' => '• বোনাস আমন্ত্রিত ইউজারের প্রথম অনুমোদিত ব্যালেন্স যুক্তকরণের পর তাৎক্ষণিকভাবে ক্রেডিট হবে।',
        // Feedback subpage
        'rating' => 'রেটিং',
        'your_feedback' => 'আপনার মতামত',
        'feedback_placeholder' => 'আপনার মূল্যবান মতামতটি লিখুন...',
        'submit_feedback' => 'মতামত জমা দিন',
        // About Us subpage
        'about' => 'আমাদের সম্পর্কে',
        'about_desc' => 'বিকাশ, নগদ, রকেট এবং বাইন্যান্স সাপোর্টসহ একটি বিশ্বস্ত পেমেন্ট এজেন্ট প্ল্যাটফর্ম।',
        'version' => 'ভার্সন',
        'compliance' => 'কমপ্লায়েন্স',
        'kyc_admin_review' => 'KYC এবং অ্যাডমিন রিভিউ',
        'copyright_desc' => '© ২০২৬ E-Wallet। সকল পেমেন্ট ভেরিফিকেশন অ্যাডমিন রিভিউ সাপেক্ষে সম্পন্ন করা হয়।',
        // Common & Sidebar
        'home' => 'হোম',
        'history' => 'ইতিহাস',
        'vip' => 'ভিআইপি',
        'insight' => 'ইনসাইট',
        'hello' => 'হ্যালো',
        'welcome_back' => 'স্বাগতম!',
        'change_password' => 'পাসওয়ার্ড পরিবর্তন',
        'change_password_desc' => 'আপনার অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তন করুন',
        'current_password' => 'বর্তমান পাসওয়ার্ড',
        'new_password' => 'নতুন পাসওয়ার্ড',
        'confirm_password' => 'নতুন পাসওয়ার্ড নিশ্চিত করুন',
        'save_password' => 'পাসওয়ার্ড আপডেট করুন',
        'two_factor_auth' => 'দ্বি-স্তর নিরাপত্তা (2FA)',
        'two_factor_desc' => 'আপনার অ্যাকাউন্ট অতিরিক্ত সুরক্ষিত রাখুন',
        'two_factor_status' => '2FA স্ট্যাটাস',
        'login_activity' => 'লগইন অ্যাক্টিভিটি',
        'login_activity_desc' => 'সাম্প্রতিক লগইন সেশনগুলো দেখুন',
        'privacy_policy' => 'প্রাইভেসি পলিসি',
        'privacy_policy_desc' => 'আমাদের প্রাইভেসি পলিসি পড়ুন',
        'terms_conditions' => 'শর্তাবলী ও নিয়মাবলী',
        'terms_conditions_desc' => 'আমাদের ব্যবহার নির্দেশিকা পড়ুন',
        'device' => 'ডিভাইস',
        'ip_address' => 'আইপি অ্যাড্রেস',
        'time' => 'সময়',
        'status' => 'স্ট্যাটাস',
        'active_session' => 'চলতি সেশন',
        'previous_session' => 'পূর্ববর্তী সেশন'
    ],
    'en' => [
        'account' => 'Account',
        'kyc_status_unsubmitted' => 'KYC Unsubmitted',
        'kyc_status_pending' => 'KYC Pending',
        'kyc_status_approved' => 'KYC Verified',
        'kyc_status_rejected' => 'KYC Rejected',
        'wallet' => 'Wallet',
        'commission' => 'Commission',
        'tier' => 'Tier',
        'phone' => 'Phone',
        'email' => 'Email',
        'user_id' => 'User ID',
        'kyc_verification' => 'KYC Verification',
        'vip_level' => 'VIP Level',
        'invite_earn' => 'Invite & Earn',
        'dark_mode' => 'Dark Mode',
        'notification' => 'Notification',
        'language' => 'Language',
        'settings' => 'Settings',
        'support' => 'Support',
        'feedback' => 'Feedback',
        'about_us' => 'About Us',
        'logout' => 'Logout',
        // KYC subpage
        'kyc_desc' => 'All documents will be verified by admin. No automatic approval.',
        'kyc_approved_title' => 'Verification Completed',
        'kyc_approved_desc' => 'Your KYC document verification has been successfully completed and approved.',
        'kyc_pending_title' => 'Verification Pending',
        'kyc_pending_desc' => 'Your KYC file is currently under review. Please wait for admin approval.',
        'kyc_rejected_title' => 'Your previous KYC application has been rejected:',
        'kyc_rejected_default_feedback' => 'Documents are not clear. Please apply again with correct information.',
        'kyc_reviewing_title' => 'Your NID verification is in progress',
        'kyc_pending_admin_review' => 'Pending Admin Review',
        'kyc_pending_footer' => 'Status will update once admin review is complete.',
        'kyc_uploading_title' => 'Uploading your NID…',
        'kyc_scanning_title' => 'Scanning document data…',
        'kyc_verifying_title' => 'Verifying authenticity…',
        'kyc_complete_title' => 'Submission complete',
        'kyc_wait_desc' => 'Please wait, our team will verify your document.',
        'full_name' => 'Full Name',
        'mobile_number' => 'Mobile Number',
        'address' => 'Address',
        'address_placeholder' => 'Enter your current address',
        'document_type' => 'Document Type',
        'document_number' => 'Document Number',
        'document_number_placeholder' => 'Enter document number',
        'nid_front_image' => 'NID Front Image',
        'nid_back_image' => 'NID Back Image',
        'click_to_upload' => 'Click to upload',
        'submit_verification' => 'Submit Verification',
        // Referral subpage
        'invite_banner_desc' => 'Invite your friends and get ৳1000 bonus',
        'you_get' => 'You Get',
        'per_invited_user' => 'Per invited user',
        'friend_gets' => 'Friend Gets',
        'first_deposit_bonus' => 'Welcome bonus on first deposit',
        'your_invite_code' => 'Your Invite Code',
        'copy' => 'Copy',
        'invite_link' => 'Invite Link',
        'share_invite_link' => 'Share Invite Link',
        'rules' => 'Rules & Terms',
        'rule_1' => '• When a friend registers via your link and makes their first deposit — you get ৳1000, friend gets ৳2000.',
        'rule_2' => '• No bonus will be given if no deposit is made.',
        'rule_3' => '• The bonus will be credited instantly after the invited user\'s first approved Add Balance.',
        // Feedback subpage
        'rating' => 'Rating',
        'your_feedback' => 'Your Feedback',
        'feedback_placeholder' => 'Write your valuable feedback here...',
        'submit_feedback' => 'Submit Feedback',
        // About Us subpage
        'about' => 'About',
        'about_desc' => 'A trusted payment agent platform supporting bKash, Nagad, Rocket and Binance with secure admin review.',
        'version' => 'Version',
        'compliance' => 'Compliance',
        'kyc_admin_review' => 'KYC & Admin Review',
        'copyright_desc' => '© 2026 E-Wallet. All payment verification is performed under admin review.',
        // Common & Sidebar
        'home' => 'Home',
        'history' => 'History',
        'vip' => 'VIP',
        'insight' => 'Insight',
        'hello' => 'Hello',
        'welcome_back' => 'Welcome Back!',
        'change_password' => 'Change Password',
        'change_password_desc' => 'Update your account password',
        'current_password' => 'Current Password',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm New Password',
        'save_password' => 'Update Password',
        'two_factor_auth' => 'Two-Factor Authentication',
        'two_factor_desc' => 'Keep your account extra secure',
        'two_factor_status' => '2FA Status',
        'login_activity' => 'Login Activity',
        'login_activity_desc' => 'View recent login sessions',
        'privacy_policy' => 'Privacy Policy',
        'privacy_policy_desc' => 'Read our privacy policy',
        'terms_conditions' => 'Terms & Conditions',
        'terms_conditions_desc' => 'Read our terms of service',
        'device' => 'Device',
        'ip_address' => 'IP Address',
        'time' => 'Time',
        'status' => 'Status',
        'active_session' => 'Active Session',
        'previous_session' => 'Previous Session'
    ]
];

function __($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $translations['bn'][$key] ?? $key;
}

$errors = [];
$success = '';

// Fetch user's latest KYC status details
$kyc_status = 'Unsubmitted';
$kyc_feedback = '';
try {
    $stmt = $pdo->prepare("SELECT status, admin_feedback FROM kyc_submissions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$user['id']]);
    $kyc_row = $stmt->fetch();
    if ($kyc_row) {
        $kyc_status = $kyc_row['status'];
        $kyc_feedback = $kyc_row['admin_feedback'];
    }
} catch (PDOException $e) {
    die("ডাটাবেজ ত্রুটি: " . $e->getMessage());
}

// Handle request submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Action 5: AJAX Upload Avatar
    if ($_POST['action'] === 'upload_avatar') {
        header('Content-Type: application/json');
        if (!verify_csrf_token()) {
            echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
            exit;
        }

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
            exit;
        }

        $file = $_FILES['avatar'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid image type. Only JPG, PNG, GIF, WEBP allowed.']);
            exit;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size too large (max 5MB).']);
            exit;
        }

        $upload_dir = __DIR__ . '/../../assets/uploads/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
        $dest_path = $upload_dir . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $dest_path)) {
            if (!empty($user['avatar'])) {
                $old_file = $upload_dir . $user['avatar'];
                if (file_exists($old_file)) {
                    @unlink($old_file);
                }
            }

            try {
                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$new_filename, $user['id']]);
                echo json_encode(['success' => true, 'avatar_url' => '/assets/uploads/avatars/' . $new_filename]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        }
        exit;
    }

    // Action 1: Submit KYC verification
    if ($_POST['action'] === 'submit_kyc') {
        if (!verify_csrf_token()) {
            $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।";
        } else if ($kyc_status === 'Approved' || $kyc_status === 'Pending') {
            $errors[] = "আপনার ইতিমধ্যেই ভেরিফিকেশন আবেদন জমা রয়েছে।";
        } else {
            $full_name = trim($_POST['full_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $document_type = trim($_POST['document_type'] ?? '');
            $document_number = trim($_POST['document_number'] ?? '');

            // Normalize input document type value
            if (strtolower($document_type) === 'nid') $document_type = 'NID';
            elseif (strtolower($document_type) === 'passport') $document_type = 'Passport';
            elseif (strtolower($document_type) === 'dl') $document_type = 'Driving License';

            if (empty($full_name)) $errors[] = "পুরো নাম পূরণ করা আবশ্যক।";
            if (empty($phone)) $errors[] = "মোবাইল নম্বর পূরণ করা আবশ্যক।";
            if (empty($address)) $errors[] = "ঠিকানা পূরণ করা আবশ্যক।";
            if (!in_array($document_type, ['NID', 'Passport', 'Driving License'])) {
                $errors[] = "সঠিক ডকুমেন্ট টাইপ সিলেক্ট করুন।";
            }
            if (empty($document_number)) $errors[] = "ডকুমেন্ট নম্বর পূরণ করা আবশ্যক।";

            if (!isset($_FILES['front_image']) || $_FILES['front_image']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "ডকুমেন্টের সামনের ছবি আপলোড করুন।";
            }
            if ($document_type === 'NID') {
                if (!isset($_FILES['back_image']) || $_FILES['back_image']['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = "ডকুমেন্টের পেছনের ছবি আপলোড করুন।";
                }
            }

            if (empty($errors)) {
                $upload_dir = __DIR__ . '/../../uploads/kyc/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
                
                $f_info = pathinfo($_FILES['front_image']['name']);
                $f_ext = strtolower($f_info['extension'] ?? '');
                
                if (!in_array($f_ext, $allowed_exts)) {
                    $errors[] = "ডকুমেন্টের সামনের ছবির জন্য শুধুমাত্র JPG, JPEG, PNG এবং GIF ফরম্যাটের ছবি আপলোড করা যাবে।";
                }

                $back_filename = null;
                $has_back = ($document_type === 'NID' && isset($_FILES['back_image']) && $_FILES['back_image']['error'] === UPLOAD_ERR_OK);

                if ($has_back) {
                    $b_info = pathinfo($_FILES['back_image']['name']);
                    $b_ext = strtolower($b_info['extension'] ?? '');
                    if (!in_array($b_ext, $allowed_exts)) {
                        $errors[] = "ডকুমেন্টের পেছনের ছবির জন্য শুধুমাত্র JPG, JPEG, PNG এবং GIF ফরম্যাটের ছবি আপলোড করা যাবে।";
                    }
                }

                if (empty($errors)) {
                    $front_filename = md5(uniqid('front_', true)) . '.' . $f_ext;
                    $front_dest = $upload_dir . $front_filename;

                    if (!move_uploaded_file($_FILES['front_image']['tmp_name'], $front_dest)) {
                        $errors[] = "ডকুমেন্টের সামনের ছবি সেভ করতে ব্যর্থ হয়েছে।";
                    }

                    if ($has_back) {
                        $back_filename = md5(uniqid('back_', true)) . '.' . $b_ext;
                        $back_dest = $upload_dir . $back_filename;
                        if (!move_uploaded_file($_FILES['back_image']['tmp_name'], $back_dest)) {
                            $errors[] = "ডকুমেন্টের পেছনের ছবি সেভ করতে ব্যর্থ হয়েছে।";
                        }
                    }

                    if (empty($errors)) {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO kyc_submissions (user_id, full_name, phone, address, document_type, document_number, front_image, back_image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
                            $stmt->execute([
                                $user['id'],
                                $full_name,
                                $phone,
                                $address,
                                $document_type,
                                $document_number,
                                'uploads/kyc/' . $front_filename,
                                $back_filename ? 'uploads/kyc/' . $back_filename : null
                            ]);

                            // Send Telegram Notification
                            $kyc_id = $pdo->lastInsertId();
                            require_once __DIR__ . '/../../includes/telegram_helper.php';
                            $telegram_text = "🔔 <b>নতুন KYC ভেরিফিকেশন আবেদন!</b>\n\n"
                                           . "👤 <b>গ্রাহক:</b> " . esc($user['username']) . "\n"
                                           . "📝 <b>পূর্ণ নাম:</b> " . esc($full_name) . "\n"
                                           . "📞 <b>ফোন:</b> " . esc($phone) . "\n"
                                           . "🆔 <b>ডকুমেন্ট টাইপ:</b> " . esc($document_type) . "\n"
                                           . "🔢 <b>ডকুমেন্ট নম্বর:</b> " . esc($document_number) . "\n"
                                           . "📂 <b>আবেদন আইডি:</b> #{$kyc_id}";
                            $telegram_keyboard = [
                                'inline_keyboard' => [
                                    [
                                        ['text' => '✅ Approve (অনুমোদন)', 'callback_data' => 'approve_kyc_' . $kyc_id],
                                        ['text' => '❌ Reject (বাতিল)', 'callback_data' => 'reject_kyc_' . $kyc_id]
                                    ]
                                ]
                             ];
                            send_telegram_message($telegram_text, $telegram_keyboard);

                            set_flash_message('success', "আপনার KYC ভেরিফিকেশন আবেদন সফলভাবে সাবমিট করা হয়েছে! অনুগ্রহ করে অ্যাডমিনের রিভিউয়ের জন্য অপেক্ষা করুন।");
                            header("Location: /dashboard/account");
                            exit;
                        } catch (PDOException $e) {
                            $errors[] = "আবেদনটি সম্পন্ন করা যায়নি: " . $e->getMessage();
                        }
                    }
                }
            }
        }
    }

    // Action 2: Submit user feedback
    if ($_POST['action'] === 'submit_feedback') {
        if (!verify_csrf_token()) {
            $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।";
        } else {
            $rating = intval($_POST['rating'] ?? 5);
            $message = trim($_POST['message'] ?? '');

            if ($rating < 1 || $rating > 5) {
                $errors[] = "রেটিং অবশ্যই ১ থেকে ৫ এর মধ্যে হতে হবে।";
            }
            if (empty($message)) {
                $errors[] = "মতামতের বিবরণটি লিখুন।";
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO feedbacks (user_id, rating, message) VALUES (?, ?, ?)");
                    $stmt->execute([$user['id'], $rating, $message]);
                    
                    set_flash_message('success', "আপনার গুরুত্বপূর্ণ মতামতটি সফলভাবে জমা হয়েছে! ধন্যবাদ।");
                    header("Location: /dashboard/account");
                    exit;
                } catch (PDOException $e) {
                    $errors[] = "ফিডব্যাক সেভ করা যায়নি: " . $e->getMessage();
                }
            }
        }
    }

    // Action 3: Change Password
    if ($_POST['action'] === 'change_password') {
        if (!verify_csrf_token()) {
            $errors[] = ($lang === 'bn') ? "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।" : "CSRF verification failed. Try again.";
        } else {
            $current_pass = $_POST['current_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
                $errors[] = ($lang === 'bn') ? "সবগুলো ফিল্ড পূরণ করা আবশ্যক।" : "All fields are required.";
            } else if (strlen($new_pass) < 6) {
                $errors[] = ($lang === 'bn') ? "নতুন পাসওয়ার্ড অবশ্যই অন্তত ৬ অক্ষরের হতে হবে।" : "New password must be at least 6 characters.";
            } else if ($new_pass !== $confirm_pass) {
                $errors[] = ($lang === 'bn') ? "নতুন পাসওয়ার্ড দুটি মেলেনি।" : "New passwords do not match.";
            } else {
                // Fetch current password hash from DB
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $db_pass = $stmt->fetchColumn();

                if (!$db_pass || !password_verify($current_pass, $db_pass)) {
                    $errors[] = ($lang === 'bn') ? "বর্তমান পাসওয়ার্ডটি সঠিক নয়।" : "Current password is incorrect.";
                } else {
                    try {
                        $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$new_hash, $user['id']]);

                        set_flash_message('success', ($lang === 'bn') ? "আপনার পাসওয়ার্ড সফলভাবে পরিবর্তিত হয়েছে!" : "Your password has been changed successfully!");
                        header("Location: /dashboard/account");
                        exit;
                    } catch (PDOException $e) {
                        $errors[] = "পাসওয়ার্ড আপডেট করা যায়নি: " . $e->getMessage();
                    }
                }
            }
        }
    }

    // Action 4: Toggle 2FA
    if ($_POST['action'] === 'toggle_2fa') {
        if (!verify_csrf_token()) {
            $errors[] = ($lang === 'bn') ? "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।" : "CSRF verification failed. Try again.";
        } else {
            $two_factor = isset($_POST['two_factor']) ? 1 : 0;
            try {
                $stmt = $pdo->prepare("UPDATE users SET two_factor = ? WHERE id = ?");
                $stmt->execute([$two_factor, $user['id']]);

                $msg = ($two_factor === 1) ? 
                    (($lang === 'bn') ? "দ্বি-স্তর নিরাপত্তা (2FA) সফলভাবে চালু করা হয়েছে!" : "Two-factor authentication has been enabled successfully!") :
                    (($lang === 'bn') ? "দ্বি-স্তর নিরাপত্তা (2FA) নিষ্ক্রিয় করা হয়েছে।" : "Two-factor authentication has been disabled.");
                
                set_flash_message('success', $msg);
                header("Location: /dashboard/account");
                exit;
            } catch (PDOException $e) {
                $errors[] = "2FA আপডেট করা যায়নি: " . $e->getMessage();
            }
        }
    }
}
?>
<?php
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html><html class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>"><head><meta charset="utf-8"><meta name="download_date" content="2026-07-08T13:36:33.735Z"/><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/assets/css/dashboard.css"><meta property="og:title" content="E-Wallet Payment Gateway — বিশ্বস্ত পেমেন্ট এজেন্ট প্ল্যাটফর্ম"><meta property="og:description" content="এজেন্টদের মাধ্যমে দ্রুত Deposit ও Withdraw ম্যানেজ করার নিরাপদ পেমেন্ট গেটওয়ে প্ল্যাটফর্ম। bKash, Nagad, Rocket, Binance সাপোর্ট।"><meta property="og:type" content="website"><meta property="og:site_name" content="E-Wallet Payment Gateway"><meta property="og:url" content="/"><meta name="twitter:title" content="E-Wallet Payment Gateway — বিশ্বস্ত পেমেন্ট এজেন্ট প্ল্যাটফর্ম"><meta name="twitter:description" content="এজেন্টদের মাধ্যমে দ্রুত Deposit ও Withdraw ম্যানেজ করার নিরাপদ পেমেন্ট গেটওয়ে প্ল্যাটফর্ম। bKash, Nagad, Rocket, Binance সাপোর্ট।"><meta property="og:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/5816bca2-77f6-4ab9-828c-f40ad8a7de9b/id-preview-d090a95b--68734c81-61ce-42f4-9ffd-f6fd0d77ef51.lovable.app-1778113120341.png"><meta name="twitter:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/5816bca2-77f6-4ab9-828c-f40ad8a7de9b/id-preview-d090a95b--68734c81-61ce-42f4-9ffd-f6fd0d77ef51.lovable.app-1778113120341.png"><meta name="twitter:card" content="summary_large_image"><meta name="robots" content="noindex, nofollow"><link rel="preconnect" href="https://fonts.googleapis.com/"><link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="anonymous"><title><?php echo __('account'); ?> — E-Wallet</title><meta name="description" content="Profile and settings."><style>
@keyframes pulse-ring {
  0% { box-shadow: 0 0 #7960fb80; }
  70% { box-shadow: 0 0 0 16px #7960fb00; }
  to { box-shadow: 0 0 #7960fb00; }
}
.animate-pulse-ring {
  animation: 1.8s ease-out infinite pulse-ring;
}
@keyframes kyc-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-6px); }
}
.kyc-float {
  animation: 2.2s ease-in-out infinite kyc-float;
}
@keyframes kyc-progress-loop {
  0% { transform: translate(-100%); }
  to { transform: translate(220%); }
}
.kyc-progress-loop {
  animation: 1.8s ease-in-out infinite kyc-progress-loop;
}
@keyframes kyc-scan{0%{transform:translateY(0)}50%{transform:translateY(96px)}to{transform:translateY(0)}}.kyc-scan-bar{animation:1.6s ease-in-out infinite kyc-scan}@keyframes kyc-pop{0%{opacity:0;transform:scale(.5)}60%{opacity:1;transform:scale(1.15)}to{transform:scale(1)}}.kyc-pop{animation:.7s cubic-bezier(.34,1.56,.64,1) both kyc-pop}
</style>
</head><body><div class="min-h-screen bg-gradient-soft pb-24"><header class="sticky top-0 z-30 text-white shadow-soft bg-gradient-card"><div class="mx-auto max-w-2xl px-4 py-4 flex items-center justify-between"><button id="menu-toggle-btn" class="h-10 w-10 rounded-full glass-dark flex items-center justify-center"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu h-5 w-5" aria-hidden="true"><path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path></svg></button><div class="text-center"><div class="text-[11px] opacity-80">Hello, <?php echo esc($user['full_name'] ?: $user['username']); ?></div><div class="text-sm font-semibold flex items-center justify-center gap-1.5">Welcome Back!<span class="inline-flex items-center gap-1 text-[9px] font-bold px-1.5 py-0.5 rounded-full ring-1 ring-white/30 bg-white/20  uppercase tracking-wider"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-2.5 w-2.5" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg> <?php echo esc($user['vip_status']); ?></span></div></div><div class="flex items-center gap-2"><a href="/__l5e/assets-v1/5643e04e-1a41-49a0-a398-d7228ecf6fbd/app-release-4.apk" download="app-release-4.apk" type="application/vnd.android.package-archive" aria-label="App Download" class="relative h-10 px-3 rounded-full glass-dark flex items-center gap-1.5 text-xs font-semibold hover:scale-105 transition-transform"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-download h-4 w-4" aria-hidden="true"><path d="M12 15V3"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path></svg><span class="hidden sm:inline">App</span></a><button id="notif-toggle-btn" class="relative h-11 w-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center transition-all duration-300 hover:bg-white/20 hover:scale-105 active:scale-95 shadow-glow group" aria-label="Notifications"><div class="relative"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-[22px] w-[22px] text-white transition-transform duration-500  group-hover:rotate-[-12deg]" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"></path><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path></svg></div><span class="absolute inset-2 rounded-xl bg-primary/10 blur-lg opacity-0 group-hover:opacity-100 transition-opacity duration-500"></span></button></div></div></header><main class="mx-auto max-w-2xl px-4 py-5 animate-fade-up">
<div class="space-y-5 animate-fade-up">
    
    

    <!-- Screen 1: Original account.html Profile details screen -->
    <div id="account-profile-section">
        <div class="space-y-5 animate-fade-up"><div class="flex items-center gap-3 -mt-1 mb-1"><a href="/dashboard" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></a><h1 class="text-xl font-bold"><?php echo __('account'); ?></h1></div><div class="relative overflow-hidden rounded-3xl text-white p-4 shadow-card" style="background: linear-gradient(135deg, oklch(0.32 0.12 220) 0%, oklch(0.38 0.16 260) 45%, oklch(0.42 0.18 305) 100%);"><div class="absolute -top-16 -right-16 h-40 w-40 rounded-full bg-cyan-400/30 blur-3xl animate-blob"></div><div class="absolute -bottom-16 -left-16 h-40 w-40 rounded-full bg-fuchsia-500/25 blur-3xl animate-blob" style="animation-delay: -6s;"></div><div class="absolute inset-0 glossy-sweep opacity-30"></div><div class="relative flex items-center gap-3"><div class="relative h-16 w-16 shrink-0"><div class="absolute inset-0 vip-holo rounded-full p-[2px] avatar-ring"><div class="h-full w-full rounded-full bg-foreground p-0.5 overflow-hidden flex items-center justify-center"><?php $avatar_url = !empty($user['avatar']) ? '/assets/uploads/avatars/' . $user['avatar'] : ''; ?><img id="profile-avatar-img" alt="" class="h-full w-full rounded-full object-cover <?php echo empty($avatar_url) ? 'hidden' : ''; ?>" src="<?php echo esc($avatar_url); ?>"><div id="profile-avatar-placeholder" class="h-full w-full rounded-full bg-white/20 flex items-center justify-center text-xl font-bold uppercase <?php echo !empty($avatar_url) ? 'hidden' : ''; ?>"><?php echo strtoupper(substr(esc($user['full_name'] ?: $user['username']), 0, 1)); ?></div></div></div><button id="avatar-upload-btn" class="absolute -bottom-1 -right-1 h-6 w-6 rounded-full bg-white text-primary flex items-center justify-center shadow-card hover:scale-110 transition z-10"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-camera h-3 w-3" aria-hidden="true"><path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"></path><circle cx="12" cy="13" r="3"></circle></svg></button><input id="avatar-file-input" accept="image/*" class="hidden" type="file"></div><div class="min-w-0 flex-1"><div class="font-extrabold text-base flex items-center gap-1.5 truncate"><?php echo esc($user['full_name'] ?: $user['username']); ?><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-3.5 w-3.5 text-amber-300 animate-sparkle shrink-0" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg></div><div class="text-[11px] opacity-80 truncate">@<?php echo esc($user['username']); ?> · <span class="font-mono">EW-<?php echo esc($user['id']); ?></span></div><div class="mt-1.5 flex items-center gap-1.5 flex-wrap">
<?php if ($kyc_status === 'Approved'): ?>
    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-2.5 w-2.5" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg> <?php echo __('kyc_status_approved'); ?>
    </span>
<?php elseif ($kyc_status === 'Pending'): ?>
    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">
        <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse mr-0.5"></span> <?php echo __('kyc_status_pending'); ?>
    </span>
<?php elseif ($kyc_status === 'Rejected'): ?>
    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/30">
        <span class="h-1.5 w-1.5 rounded-full bg-rose-500 mr-0.5"></span> <?php echo __('kyc_status_rejected'); ?>
    </span>
<?php else: ?>
    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-white/15 text-white/90">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-2.5 w-2.5" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg> <?php echo __('kyc_status_unsubmitted'); ?>
    </span>
<?php endif; ?>
</div></div></div><div class="relative mt-3 grid grid-cols-3 gap-1.5"><div class="glass-dark rounded-xl px-2 py-1.5"><div class="text-[8px] opacity-70 uppercase tracking-widest"><?php echo __('wallet'); ?></div><div class="text-xs font-extrabold mt-0.5 truncate">৳<?php echo number_format($user['balance'], 2); ?></div></div><div class="glass-dark rounded-xl px-2 py-1.5"><div class="text-[8px] opacity-70 uppercase tracking-widest"><?php echo __('commission'); ?></div><div class="text-xs font-extrabold mt-0.5 truncate">৳<?php echo number_format($user['commission'], 2); ?></div></div><div class="glass-dark rounded-xl px-2 py-1.5"><div class="text-[8px] opacity-70 uppercase tracking-widest"><?php echo __('tier'); ?></div><div class="text-xs font-extrabold mt-0.5 truncate"><?php echo esc($user['vip_status']); ?></div></div></div></div><div class="grid grid-cols-1 sm:grid-cols-3 gap-2"><div class="rounded-2xl border bg-card p-3 shadow-soft card-3d animate-tx-slide" style="animation-delay: 0ms;"><div class="flex items-center gap-2.5"><div class="h-9 w-9 rounded-xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white flex items-center justify-center shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4" aria-hidden="true"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg></div><div class="min-w-0"><div class="text-[10px] uppercase tracking-widest text-muted-foreground"><?php echo __('phone'); ?></div><div class="text-sm font-bold truncate"><?php echo esc($user['phone'] ?: '—'); ?></div></div></div></div><div class="rounded-2xl border bg-card p-3 shadow-soft card-3d animate-tx-slide" style="animation-delay: 70ms;"><div class="flex items-center gap-2.5"><div class="h-9 w-9 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-4 w-4" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path><rect x="2" y="4" width="20" height="16" rx="2"></rect></svg></div><div class="min-w-0"><div class="text-[10px] uppercase tracking-widest text-muted-foreground"><?php echo __('email'); ?></div><div class="text-sm font-bold truncate"><?php echo esc($user['email'] ?: '—'); ?></div></div></div></div><div class="rounded-2xl border bg-card p-3 shadow-soft card-3d animate-tx-slide" style="animation-delay: 140ms;"><div class="flex items-center gap-2.5"><div class="h-9 w-9 rounded-xl bg-gradient-to-br from-violet-400 to-fuchsia-600 text-white flex items-center justify-center shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-hash h-4 w-4" aria-hidden="true"><line x1="4" x2="20" y1="9" y2="9"></line><line x1="4" x2="20" y1="15" y2="15"></line><line x1="10" x2="8" y1="3" y2="21"></line><line x1="16" x2="14" y1="3" y2="21"></line></svg></div><div class="min-w-0"><div class="text-[10px] uppercase tracking-widest text-muted-foreground"><?php echo __('user_id'); ?></div><div class="text-sm font-bold truncate">EW-<?php echo esc($user['id']); ?></div></div></div></div></div><div class="rounded-3xl border bg-card overflow-hidden shadow-soft"><button type="button" onclick="openKycScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 0ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4.5 w-4.5" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg></span><span class="font-semibold"><?php echo __('kyc_verification'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><a href="/dashboard/vip" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 40ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-amber-400 to-fuchsia-500 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-4.5 w-4.5" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg></span><span class="font-semibold"><?php echo __('vip_level'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><button type="button" onclick="openReferralScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 80ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-rose-400 to-fuchsia-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-gift h-4.5 w-4.5" aria-hidden="true"><path d="M12 7v14"></path><path d="M20 11v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8"></path><path d="M7.5 7a1 1 0 0 1 0-5A4.8 8 0 0 1 12 7a4.8 8 0 0 1 4.5-5 1 1 0 0 1 0 5"></path><rect x="3" y="7" width="18" height="4" rx="1"></rect></svg></span><span class="font-semibold"><?php echo __('invite_earn'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><button type="button" onclick="toggleDarkMode()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 120ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-slate-600 to-indigo-700 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-moon h-4.5 w-4.5" aria-hidden="true"><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"></path></svg></span><span class="font-semibold"><?php echo __('dark_mode'); ?></span></span><span id="dark-mode-track" class="h-5 w-9 rounded-full transition relative <?php echo ($theme === 'dark' ? 'bg-primary' : 'bg-muted'); ?>"><span id="dark-mode-thumb" class="absolute top-0.5 h-4 w-4 rounded-full bg-white transition <?php echo ($theme === 'dark' ? 'left-[18px]' : 'left-0.5'); ?>"></span></span></button><?php
$notifications_enabled = isset($_COOKIE['notifications']) ? (int)$_COOKIE['notifications'] : 1;
?>
<button type="button" onclick="toggleNotifications()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 160ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-orange-400 to-rose-500 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-4.5 w-4.5" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"></path><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path></svg></span><span class="font-semibold"><?php echo __('notification'); ?></span></span><span id="notif-toggle-track" class="h-5 w-9 rounded-full transition relative <?php echo ($notifications_enabled ? 'bg-primary' : 'bg-muted'); ?>"><span id="notif-toggle-thumb" class="absolute top-0.5 h-4 w-4 rounded-full bg-white transition <?php echo ($notifications_enabled ? 'left-[18px]' : 'left-0.5'); ?>"></span></span></button><button type="button" onclick="openLanguageScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 200ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-globe h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path></svg></span><span class="font-semibold"><?php echo __('language'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><button type="button" onclick="openSettingsScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 240ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-violet-400 to-violet-700 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings h-4.5 w-4.5" aria-hidden="true"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"></path><circle cx="12" cy="12" r="3"></circle></svg></span><span class="font-semibold"><?php echo __('settings'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><a href="https://t.me/ewalletbd247" target="_blank" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 280ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-cyan-400 to-teal-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-life-buoy h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m4.93 4.93 4.24 4.24"></path><path d="m14.83 9.17 4.24-4.24"></path><path d="m14.83 14.83 4.24 4.24"></path><path d="m9.17 14.83-4.24 4.24"></path><circle cx="12" cy="12" r="4"></circle></svg></span><span class="font-semibold"><?php echo __('support'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><button type="button" onclick="openFeedbackScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 320ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-pink-400 to-fuchsia-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-message-square h-4.5 w-4.5" aria-hidden="true"><path d="M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z"></path></svg></span><span class="font-semibold"><?php echo __('feedback'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><button type="button" onclick="openAboutScreen()" class="account-tile tap-pop w-full flex items-center justify-between p-4 text-sm border-b last:border-0 animate-tx-slide" style="animation-delay: 360ms;"><span class="flex items-center gap-3 relative"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-zinc-400 to-zinc-600 text-white flex items-center justify-center shadow-soft transition-transform group-active:rotate-12"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-info h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg></span><span class="font-semibold"><?php echo __('about_us'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground relative" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button><a href="/logout" class="account-tile tap-pop w-full flex items-center gap-3 p-4 text-sm text-destructive font-semibold"><span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out h-4.5 w-4.5" aria-hidden="true"><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path></svg></span><?php echo __('logout'); ?></a></div></div>
    </div>

    <!-- Screen 2: Original account2.html KYC submission form screen -->
    <div id="account-kyc-section" class="hidden">
        <div class="space-y-4"><div class="flex items-center gap-3 -mt-1 mb-1"><button type="button" onclick="closeKycScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></button><h1 class="text-xl font-bold"><?php echo __('kyc_verification'); ?></h1></div><p class="text-xs text-muted-foreground"><?php echo __('kyc_desc'); ?></p>
<?php if ($kyc_status === 'Approved'): ?>
    <div class="rounded-3xl border bg-card p-8 text-center shadow-soft">
        <div class="h-16 w-16 bg-emerald-500/10 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 scale-110">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-8 w-8"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>
        </div>
        <h3 class="font-extrabold text-slate-800 text-lg"><?php echo __('kyc_approved_title'); ?></h3>
        <p class="text-sm text-muted-foreground mt-2 leading-relaxed"><?php echo __('kyc_approved_desc'); ?></p>
    </div>
<?php elseif ($kyc_status === 'Pending'): ?>
    <div class="rounded-3xl border bg-card p-6 mt-3 overflow-hidden">
        <div class="relative mx-auto h-28 w-44">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-primary/15 to-emerald-500/15 border border-primary/30"></div>
            <div class="absolute inset-2 rounded-xl bg-background/60 backdrop-blur flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-10 w-10 text-primary/70" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>
            </div>
            <div class="absolute left-2 right-2 top-2 bottom-2 overflow-hidden rounded-xl pointer-events-none">
                <div class="absolute left-0 right-0 h-1 bg-gradient-to-r from-transparent via-emerald-400 to-transparent kyc-scan-bar shadow-[0_0_18px_2px_rgba(16,185,129,0.7)]"></div>
            </div>
        </div>
        <ol class="mt-6 space-y-3">
            <li class="flex items-center gap-3 rounded-xl border p-3 transition-all border-primary bg-primary/5 animate-fade-in">
                <div class="h-9 w-9 rounded-full flex items-center justify-center bg-primary/20 text-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-loader-circle h-4 w-4 animate-spin" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold"><?php echo __('kyc_uploading_title'); ?></div>
                    <div class="text-[11px] text-muted-foreground">Uploading your NID…</div>
                </div>
            </li>
            <li class="flex items-center gap-3 rounded-xl border p-3 transition-all border-border opacity-60">
                <div class="h-9 w-9 rounded-full flex items-center justify-center bg-muted text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-fingerprint-pattern h-4 w-4" aria-hidden="true"><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"></path><path d="M14 13.12c0 2.38 0 6.38-1 8.88"></path><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"></path><path d="M2 12a10 10 0 0 1 18-6"></path><path d="M2 16h.01"></path><path d="M21.8 16c.2-2 .131-5.354 0-6"></path><path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"></path><path d="M8.65 22c.21-.66.45-1.32.57-2"></path><path d="M9 6.8a6 6 0 0 1 9 5.2v2"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold"><?php echo __('kyc_scanning_title'); ?></div>
                    <div class="text-[11px] text-muted-foreground">Scanning document data…</div>
                </div>
            </li>
            <li class="flex items-center gap-3 rounded-xl border p-3 transition-all border-border opacity-60">
                <div class="h-9 w-9 rounded-full flex items-center justify-center bg-muted text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4 w-4" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold"><?php echo __('kyc_verifying_title'); ?></div>
                    <div class="text-[11px] text-muted-foreground">Verifying authenticity…</div>
                </div>
            </li>
            <li class="flex items-center gap-3 rounded-xl border p-3 transition-all border-border opacity-60">
                <div class="h-9 w-9 rounded-full flex items-center justify-center bg-muted text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-check-corner h-4 w-4" aria-hidden="true"><path d="M10.5 22H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v6"></path><path d="M14 2v5a1 1 0 0 0 1 1h5"></path><path d="m14 20 2 2 4-4"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold"><?php echo __('kyc_complete_title'); ?></div>
                    <div class="text-[11px] text-muted-foreground">Submission complete</div>
                </div>
            </li>
        </ol>
        <div class="mt-5 text-center text-xs text-muted-foreground">
            <?php echo __('kyc_wait_desc'); ?>
        </div>
    </div>
<?php else: ?>
    <?php if ($kyc_status === 'Rejected'): ?>
        <div class="p-4 rounded-2xl bg-rose-500/5 border border-rose-500/10 text-rose-500 text-xs font-semibold mb-4 leading-relaxed flex gap-2 items-start">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alert-triangle h-4 w-4 shrink-0"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" x2="12" y1="9" y2="13"></line><line x1="12" x2="12" y1="17" y2="17"></line></svg>
            <div>
                <strong><?php echo __('kyc_rejected_title'); ?></strong><br>
                <?php echo esc($kyc_feedback ?: __('kyc_rejected_default_feedback')); ?>
            </div>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="rounded-3xl border bg-card p-5 space-y-3 shadow-soft">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <input type="hidden" name="action" value="submit_kyc">
<label class="block"><span class="text-sm font-medium"><?php echo __('full_name'); ?></span><input class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring font-semibold" type="text" name="full_name" required value="<?php echo esc($user['full_name'] ?: ''); ?>"></label><label class="block"><span class="text-sm font-medium"><?php echo __('mobile_number'); ?></span><input class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring font-semibold" type="text" name="phone" required value="<?php echo esc($user['phone'] ?: ''); ?>"></label><label class="block"><span class="text-sm font-medium"><?php echo __('address'); ?></span><input class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring font-semibold" type="text" name="address" required placeholder="<?php echo esc(__('address_placeholder')); ?>"></label><label class="block"><span class="text-sm font-medium"><?php echo __('document_type'); ?></span><select id="kyc-doc-type" onchange="updateKycLabels()" name="document_type" required class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring font-semibold"><option value="NID">NID (National ID)</option><option value="Passport">Passport</option><option value="Driving License">Driving License</option></select></label><label class="block"><span id="kyc-doc-num-label" class="text-sm font-medium"><?php echo __('document_number'); ?></span><input id="kyc-doc-num-input" class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring font-semibold" type="text" name="document_number" required placeholder="<?php echo esc(__('document_number_placeholder')); ?>"></label><label class="block"><span id="kyc-front-img-label" class="text-sm font-medium"><?php echo __('nid_front_image'); ?></span><div class="mt-1.5 rounded-xl border-2 border-dashed border-input p-3 text-center"><input accept="image/*" style="opacity: 0; position: absolute; z-index: -1;" id="docFront" name="front_image" required type="file"><label for="docFront" class="cursor-pointer block"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-upload h-4 w-4 text-muted-foreground mx-auto" aria-hidden="true"><path d="M12 3v12"></path><path d="m17 8-5-5-5 5"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path></svg><div class="mt-1 text-xs text-muted-foreground truncate font-semibold" id="docFront-lbl"><?php echo __('click_to_upload'); ?></div></label></div></label><label id="kyc-back-img-wrapper" class="block"><span id="kyc-back-img-label" class="text-sm font-medium"><?php echo __('nid_back_image'); ?></span><div class="mt-1.5 rounded-xl border-2 border-dashed border-input p-3 text-center"><input accept="image/*" style="opacity: 0; position: absolute; z-index: -1;" id="docBack" name="back_image" required type="file"><label for="docBack" class="cursor-pointer block"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-upload h-4 w-4 text-muted-foreground mx-auto" aria-hidden="true"><path d="M12 3v12"></path><path d="m17 8-5-5-5 5"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path></svg><div class="mt-1 text-xs text-muted-foreground truncate font-semibold" id="docBack-lbl"><?php echo __('click_to_upload'); ?></div></label></div></label><button type="submit" class="w-full rounded-full bg-gradient-brand px-5 py-3 text-sm font-semibold text-white shadow-soft disabled:opacity-60 disabled:cursor-not-allowed"><?php echo __('submit_verification'); ?></button></form><?php endif; ?></div>
    </div>

    <!-- Screen 3: Original account3.html Referral Invite & Earn screen -->
    <div id="account-referral-section" class="hidden">
        <div class="space-y-4"><div class="flex items-center gap-3 -mt-1 mb-1"><button type="button" onclick="closeReferralScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></button><h1 class="text-xl font-bold">Invite &amp; Earn</h1></div><div class="relative overflow-hidden rounded-3xl p-5 shadow-card text-white" style="background: linear-gradient(135deg, oklch(0.55 0.22 30) 0%, oklch(0.55 0.22 350) 50%, oklch(0.5 0.22 295) 100%);"><div class="absolute -top-16 -right-16 h-44 w-44 rounded-full bg-white/15 blur-3xl animate-blob"></div><div class="absolute inset-0 glossy-sweep opacity-25"></div><div class="relative"><div class="flex items-center gap-3"><div class="h-11 w-11 rounded-2xl bg-white/20 flex items-center justify-center shadow-glow"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-gift h-5 w-5" aria-hidden="true"><path d="M12 7v14"></path><path d="M20 11v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8"></path><path d="M7.5 7a1 1 0 0 1 0-5A4.8 8 0 0 1 12 7a4.8 8 0 0 1 4.5-5 1 1 0 0 1 0 5"></path><rect x="3" y="7" width="18" height="4" rx="1"></rect></svg></div><div><div class="font-extrabold text-lg flex items-center gap-1.5">Invite &amp; Earn <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-4 w-4 animate-sparkle" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg></div><div class="text-[11px] opacity-90">বন্ধুকে invite করে ৳1000 বোনাস পান</div></div></div><div class="mt-4 grid grid-cols-2 gap-2"><div class="rounded-2xl glass-dark p-3 text-center"><div class="text-[10px] uppercase tracking-widest opacity-80">আপনি পাবেন</div><div class="text-xl font-extrabold mt-1">৳1,000</div><div class="text-[10px] opacity-80">প্রতিজন invited user</div></div><div class="rounded-2xl glass-dark p-3 text-center"><div class="text-[10px] uppercase tracking-widest opacity-80">বন্ধু পাবে</div><div class="text-xl font-extrabold mt-1">৳2,000</div><div class="text-[10px] opacity-80">প্রথম deposit এ welcome বোনাস</div></div></div><div class="mt-4 rounded-2xl glass-dark p-3"><div class="flex items-center justify-between gap-2"><div class="min-w-0"><div class="text-[10px] opacity-80 uppercase tracking-widest">Your invite code</div><div class="font-mono font-bold text-base truncate">EW-<?php echo esc($user['id']); ?></div></div><button type="button" onclick="copyInviteCode()" class="tap-pop h-9 px-3 rounded-full bg-white/20 hover:bg-white/30 transition text-xs font-bold inline-flex items-center gap-1.5"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-copy h-3.5 w-3.5" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path></svg> Copy</button></div></div><div class="mt-2 rounded-2xl glass-dark p-3"><div class="text-[10px] opacity-80 uppercase tracking-widest">Invite link</div><div class="mt-1 flex items-center gap-2"><div class="flex-1 font-mono text-[11px] truncate"><?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . "/register?ref=EW-" . esc($user['id']); ?></div><button type="button" onclick="copyInviteLink()" class="tap-pop h-8 w-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-copy h-3.5 w-3.5" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path></svg></button></div></div><button class="tap-pop mt-4 w-full rounded-full bg-white text-foreground font-bold py-3 inline-flex items-center justify-center gap-2 hover:scale-[1.02] active:scale-95 transition shadow-card animate-glow-pulse"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-share2 lucide-share-2 h-4 w-4" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"></line><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"></line></svg> Share Invite Link</button><div class="mt-4 rounded-2xl bg-white/10 p-3 text-[11px] leading-relaxed space-y-1.5"><div class="font-bold flex items-center gap-1.5"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users h-3.5 w-3.5" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><path d="M16 3.128a4 4 0 0 1 0 7.744"></path><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><circle cx="9" cy="7" r="4"></circle></svg> নিয়মাবলী</div><div class="opacity-95">• বন্ধু আপনার link দিয়ে register করে account এ প্রথম deposit করলে — আপনি ৳1000, বন্ধু ৳2000 পাবে।</div><div class="opacity-95">• Deposit না করলে কোনো বোনাস দেওয়া হবে না।</div><div class="opacity-95">• বোনাস invited user-এর প্রথম approved Add Balance-এর পর তাৎক্ষণিকভাবে credit হবে।</div></div></div></div></div>
    </div>

    <!-- Screen 4: Original account4.html Language selection screen -->
    <div id="account-lang-section" class="hidden">
        <div class="space-y-4"><div class="flex items-center gap-3 -mt-1 mb-1"><button type="button" onclick="closeLanguageScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></button><h1 class="text-xl font-bold"><?php echo __('language'); ?></h1></div><div class="rounded-2xl border bg-card divide-y overflow-hidden"><button type="button" onclick="selectLanguage('bn')" class="w-full flex items-center justify-between p-4 text-sm hover:bg-accent"><span class="font-medium">বাংলা</span><span id="lang-bn-indicator" class="h-5 w-5 rounded-full border-2 border-primary bg-primary"></span></button><button type="button" onclick="selectLanguage('en')" class="w-full flex items-center justify-between p-4 text-sm hover:bg-accent"><span class="font-medium">English</span><span id="lang-en-indicator" class="h-5 w-5 rounded-full border-2 border-muted"></span></button></div></div>
    </div>

    <!-- Screen 5: Original account5.html Feedback submission screen -->
    <div id="account-feedback-section" class="hidden">
        <div class="space-y-4"><div class="flex items-center gap-3 -mt-1 mb-1"><button type="button" onclick="closeFeedbackScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></button><h1 class="text-xl font-bold"><?php echo __('feedback'); ?></h1></div>
<form action="" method="POST" class="rounded-3xl border bg-card p-5 space-y-4 shadow-soft">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="action" value="submit_feedback">
    <input type="hidden" name="rating" id="feedback-rating-val" value="5">
<div><span class="text-sm font-medium"><?php echo __('rating'); ?></span><div class="mt-2 flex gap-2">
<button type="button" id="feedback-star-1" onclick="setFeedbackRating(1)" class="h-10 w-10 rounded-full text-lg font-bold bg-warning text-white">★</button>
<button type="button" id="feedback-star-2" onclick="setFeedbackRating(2)" class="h-10 w-10 rounded-full text-lg font-bold bg-warning text-white">★</button>
<button type="button" id="feedback-star-3" onclick="setFeedbackRating(3)" class="h-10 w-10 rounded-full text-lg font-bold bg-warning text-white">★</button>
<button type="button" id="feedback-star-4" onclick="setFeedbackRating(4)" class="h-10 w-10 rounded-full text-lg font-bold bg-warning text-white">★</button>
<button type="button" id="feedback-star-5" onclick="setFeedbackRating(5)" class="h-10 w-10 rounded-full text-lg font-bold bg-warning text-white">★</button>
</div></div><label class="block"><span class="text-sm font-medium"><?php echo __('your_feedback'); ?></span><textarea rows="5" name="message" required class="mt-1.5 w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring" placeholder="<?php echo esc(__('feedback_placeholder')); ?>"></textarea></label><button class="w-full rounded-full bg-gradient-brand px-5 py-3 text-sm font-semibold text-white shadow-soft"><?php echo __('submit_feedback'); ?></button></form></div>
    </div>

    <!-- Screen 6: Original account6.html About Us details screen -->
    <div id="account-about-section" class="hidden">
        <div class="space-y-4"><div class="flex items-center gap-3 -mt-1 mb-1"><button type="button" onclick="closeAboutScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg></button><h1 class="text-xl font-bold"><?php echo __('about_us'); ?></h1></div><div class="space-y-3"><div class="rounded-3xl bg-gradient-card text-white p-5 shadow-card"><div class="text-xs opacity-80"><?php echo __('about'); ?></div><div class="mt-1 text-2xl font-bold">E-Wallet Payment Gateway</div><p class="mt-2 text-sm opacity-90"><?php echo __('about_desc'); ?></p></div><div class="rounded-2xl border bg-card divide-y"><div class="flex items-center justify-between p-4 text-sm"><span class="text-muted-foreground"><?php echo __('version'); ?></span><span class="font-medium">1.0.0</span></div><div class="flex items-center justify-between p-4 text-sm"><span class="text-muted-foreground"><?php echo __('compliance'); ?></span><span class="font-medium"><?php echo __('kyc_admin_review'); ?></span></div><div class="flex items-center justify-between p-4 text-sm"><span class="text-muted-foreground"><?php echo __('support'); ?></span><span class="font-medium">+44 7490 328171</span></div></div><p class="text-[11px] text-muted-foreground text-center"><?php echo __('copyright_desc'); ?></p></div></div>
    </div>

    <!-- Screen 7: Settings menu screen -->
    <div id="account-settings-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closeSettingsScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('settings'); ?></h1>
            </div>
            <div class="rounded-2xl border bg-card divide-y overflow-hidden shadow-soft">
                <!-- Change Password Button -->
                <button type="button" onclick="openChangePassScreen()" class="w-full flex items-center justify-between p-4 text-left hover:bg-accent/50 transition">
                    <span class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-violet-400 to-violet-700 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-4.5 w-4.5" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span>
                        <span>
                            <div class="text-sm font-semibold"><?php echo __('change_password'); ?></div>
                            <div class="text-[11px] text-muted-foreground"><?php echo __('change_password_desc'); ?></div>
                        </span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
                <!-- 2FA Button -->
                <button type="button" onclick="openTwoFactorScreen()" class="w-full flex items-center justify-between p-4 text-left hover:bg-accent/50 transition">
                    <span class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4.5 w-4.5" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg></span>
                        <span>
                            <div class="text-sm font-semibold"><?php echo __('two_factor_auth'); ?></div>
                            <div class="text-[11px] text-muted-foreground"><?php echo __('two_factor_desc'); ?></div>
                        </span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
                <!-- Login Activity Button -->
                <button type="button" onclick="openLoginActivityScreen()" class="w-full flex items-center justify-between p-4 text-left hover:bg-accent/50 transition">
                    <span class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-orange-400 to-rose-500 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-4.5 w-4.5" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"></path><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path></svg></span>
                        <span>
                            <div class="text-sm font-semibold"><?php echo __('login_activity'); ?></div>
                            <div class="text-[11px] text-muted-foreground"><?php echo __('login_activity_desc'); ?></div>
                        </span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
                <!-- Privacy Policy Button -->
                <button type="button" onclick="openPrivacyScreen()" class="w-full flex items-center justify-between p-4 text-left hover:bg-accent/50 transition">
                    <span class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-globe h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path></svg></span>
                        <span>
                            <div class="text-sm font-semibold"><?php echo __('privacy_policy'); ?></div>
                            <div class="text-[11px] text-muted-foreground"><?php echo __('privacy_policy_desc'); ?></div>
                        </span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
                <!-- Terms and Conditions Button -->
                <button type="button" onclick="openTermsScreen()" class="w-full flex items-center justify-between p-4 text-left hover:bg-accent/50 transition">
                    <span class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-gradient-to-br from-cyan-400 to-teal-600 text-white flex items-center justify-center shadow-soft"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-info h-4.5 w-4.5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg></span>
                        <span>
                            <div class="text-sm font-semibold"><?php echo __('terms_conditions'); ?></div>
                            <div class="text-[11px] text-muted-foreground"><?php echo __('terms_conditions_desc'); ?></div>
                        </span>
                    </span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4 text-muted-foreground" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Screen 8: Change Password Screen -->
    <div id="account-changepass-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closeChangePassScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('change_password'); ?></h1>
            </div>
            <form action="" method="POST" class="rounded-3xl border bg-card p-5 space-y-4 shadow-soft">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="change_password">
                <div>
                    <label class="block text-sm font-medium text-muted-foreground mb-1.5"><?php echo __('current_password'); ?></label>
                    <input type="password" name="current_password" required class="w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring">
                </div>
                <div>
                    <label class="block text-sm font-medium text-muted-foreground mb-1.5"><?php echo __('new_password'); ?></label>
                    <input type="password" name="new_password" required class="w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring">
                </div>
                <div>
                    <label class="block text-sm font-medium text-muted-foreground mb-1.5"><?php echo __('confirm_password'); ?></label>
                    <input type="password" name="confirm_password" required class="w-full rounded-xl border border-input bg-background px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-ring">
                </div>
                <button type="submit" class="w-full rounded-full bg-gradient-brand px-5 py-3 text-sm font-semibold text-white shadow-soft hover:scale-[1.01] active:scale-[0.99] transition"><?php echo __('save_password'); ?></button>
            </form>
        </div>
    </div>

    <!-- Screen 9: Two-Factor Authentication Screen -->
    <div id="account-twofactor-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closeTwoFactorScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('two_factor_auth'); ?></h1>
            </div>
            <div class="rounded-3xl border bg-card p-5 space-y-4 shadow-soft">
                <form id="form-2fa" action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="toggle_2fa">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold"><?php echo __('two_factor_status'); ?></h2>
                            <p class="text-xs text-muted-foreground mt-0.5"><?php echo __('two_factor_desc'); ?></p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="two_factor" onchange="this.form.submit()" <?php echo ($user['two_factor'] ? 'checked' : ''); ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-muted peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Screen 10: Login Activity Screen -->
    <div id="account-loginactivity-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closeLoginActivityScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('login_activity'); ?></h1>
            </div>
            <div class="space-y-3">
                <!-- Active Session -->
                <div class="rounded-2xl border bg-card p-4 space-y-2 shadow-soft">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-primary"><?php echo __('active_session'); ?></span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Active Now
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs pt-1.5 border-t border-dashed">
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('device'); ?></span>
                            <span class="font-medium">
                                <?php
                                $agent = $_SERVER['HTTP_USER_AGENT'];
                                if (preg_match('/Chrome/i', $agent)) echo 'Chrome';
                                elseif (preg_match('/Safari/i', $agent)) echo 'Safari';
                                elseif (preg_match('/Firefox/i', $agent)) echo 'Firefox';
                                else echo 'Browser';
                                echo ' on ';
                                if (preg_match('/Windows/i', $agent)) echo 'Windows';
                                elseif (preg_match('/Macintosh|Mac/i', $agent)) echo 'macOS';
                                elseif (preg_match('/iPhone|iPad/i', $agent)) echo 'iOS';
                                elseif (preg_match('/Android/i', $agent)) echo 'Android';
                                else echo 'OS';
                                ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('ip_address'); ?></span>
                            <span class="font-medium"><?php echo esc($_SERVER['REMOTE_ADDR']); ?></span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-muted-foreground block"><?php echo __('time'); ?></span>
                            <span class="font-medium"><?php echo date('Y-m-d H:i:s'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Simulated Session 2 -->
                <div class="rounded-2xl border bg-card p-4 space-y-2 shadow-soft opacity-80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-muted-foreground"><?php echo __('previous_session'); ?></span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-muted text-muted-foreground border">
                            Closed
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs pt-1.5 border-t border-dashed">
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('device'); ?></span>
                            <span class="font-medium">Chrome on Android</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('ip_address'); ?></span>
                            <span class="font-medium">103.145.244.3</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-muted-foreground block"><?php echo __('time'); ?></span>
                            <span class="font-medium"><?php echo date('Y-m-d H:i:s', time() - 86400); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Simulated Session 3 -->
                <div class="rounded-2xl border bg-card p-4 space-y-2 shadow-soft opacity-80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-muted-foreground"><?php echo __('previous_session'); ?></span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold bg-muted text-muted-foreground border">
                            Closed
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs pt-1.5 border-t border-dashed">
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('device'); ?></span>
                            <span class="font-medium">Safari on iPhone</span>
                        </div>
                        <div>
                            <span class="text-muted-foreground block"><?php echo __('ip_address'); ?></span>
                            <span class="font-medium">103.145.244.12</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-muted-foreground block"><?php echo __('time'); ?></span>
                            <span class="font-medium"><?php echo date('Y-m-d H:i:s', time() - 259200); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Screen 11: Privacy Policy Screen -->
    <div id="account-privacy-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closePrivacyScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('privacy_policy'); ?></h1>
            </div>
            <div class="rounded-3xl border bg-card p-5 space-y-4 shadow-soft text-sm leading-relaxed text-muted-foreground">
                <p>Welcome to E-Wallet. We are committed to protecting your personal information and your right to privacy. If you have any questions or concerns about our policy, or our practices with regards to your personal information, please contact us.</p>
                <p>When you visit our website, and use our services, you trust us with your personal information. We take your privacy very seriously. In this privacy notice, we describe our privacy policy. We seek to explain to you in the clearest way possible what information we collect, how we use it and what rights you have in relation to it.</p>
                <p class="font-semibold text-foreground">1. Information We Collect</p>
                <p>We collect personal information that you voluntarily provide to us when registering at the Express Portal, expressing an interest in obtaining information about us or our products and services, or otherwise contacting us.</p>
                <p class="font-semibold text-foreground">2. How We Use Your Information</p>
                <p>We use personal information collected via our website for a variety of business purposes described below. We process your personal information for these purposes in reliance on our legitimate business interests, in order to enter into or perform a contract with you, with your consent, and/or for compliance with our legal obligations.</p>
            </div>
        </div>
    </div>

    <!-- Screen 12: Terms & Conditions Screen -->
    <div id="account-terms-section" class="hidden">
        <div class="space-y-4">
            <div class="flex items-center gap-3 -mt-1 mb-1">
                <button type="button" onclick="closeTermsScreen()" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </button>
                <h1 class="text-xl font-bold"><?php echo __('terms_conditions'); ?></h1>
            </div>
            <div class="rounded-3xl border bg-card p-5 space-y-4 shadow-soft text-sm leading-relaxed text-muted-foreground">
                <p>Please read these Terms and Conditions carefully before using our platform. By accessing or using the Service, you agree to be bound by these Terms. If you disagree with any part of the terms then you may not access the Service.</p>
                <p class="font-semibold text-foreground">1. Account Security</p>
                <p>When you create an account with us, you must provide us information that is accurate, complete, and current at all times. Failure to do so constitutes a breach of the Terms, which may result in immediate termination of your account on our Service.</p>
                <p>You are responsible for safeguarding the password and transaction PIN that you use to access the Service and for any activities or actions under your credentials.</p>
                <p class="font-semibold text-foreground">2. Prohibited Uses</p>
                <p>You agree not to use the Service for any unlawful purpose, fraud, money laundering, or illegal transaction facilitation. Any suspicious transaction will be flagged and reported to regulatory authorities, and your account will be immediately suspended pending admin review.</p>
            </div>
        </div>
    </div>
</div>
</main><a href="https://t.me/ewalletbd247" target="_blank" rel="noopener noreferrer" aria-label="Telegram Support" class="fixed bottom-24 right-4 z-40 h-14 w-14 rounded-full bg-white shadow-card ring-2 ring-primary/30 flex items-center justify-center hover:scale-110 transition-transform animate-pulse-soft"><img alt="Support" class="h-10 w-10 object-contain" src="data:image/png;base64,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"><span class="absolute -top-1 -right-1 h-3 w-3 rounded-full bg-success ring-2 ring-white animate-ping-soft"></span></a><nav class="fixed bottom-0 left-0 right-0 z-30 border-t bg-card/95 backdrop-blur-md"><div class="mx-auto max-w-2xl px-4 py-2 flex items-center justify-around relative"><a class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary active" href="/dashboard" data-status="active" aria-current="page"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house h-5 w-5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg><span class="text-[10px] font-medium"><?php echo __('home'); ?></span></a><a href="/dashboard/transactions" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt h-5 w-5" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path></svg><span class="text-[10px] font-medium"><?php echo __('history'); ?></span></a><a href="/dashboard/vip" class="relative -mt-8 h-16 w-16 rounded-full vip-holo flex items-center justify-center shadow-card text-white ring-4 ring-background ring-pulse"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-7 w-7 drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg><span class="absolute -bottom-5 text-[10px] font-bold text-primary"><?php echo __('vip'); ?></span></a><a href="/dashboard/insight" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chart-column h-5 w-5" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg><span class="text-[10px] font-medium"><?php echo __('insight'); ?></span></a><a href="." class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-primary scale-110 active" data-status="active" aria-current="page"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-5 w-5" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg><span class="text-[10px] font-medium"><?php echo __('account'); ?></span></a></div></nav></div>
<script>
function hideAllScreens() {
    const screens = [
        'account-profile-section',
        'account-kyc-section',
        'account-referral-section',
        'account-lang-section',
        'account-feedback-section',
        'account-about-section',
        'account-settings-section',
        'account-changepass-section',
        'account-twofactor-section',
        'account-loginactivity-section',
        'account-privacy-section',
        'account-terms-section'
    ];
    screens.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });
}

function openKycScreen() {
    hideAllScreens();
    document.getElementById('account-kyc-section').classList.remove('hidden');
}

function closeKycScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openReferralScreen() {
    hideAllScreens();
    document.getElementById('account-referral-section').classList.remove('hidden');
}

function closeReferralScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openLanguageScreen() {
    hideAllScreens();
    document.getElementById('account-lang-section').classList.remove('hidden');
    // Read current language cookie
    const match = document.cookie.match(new RegExp('(^| )lang=([^;]+)'));
    const currentLang = match ? match[2] : 'bn';
    setLanguageIndicators(currentLang);
}

function closeLanguageScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openFeedbackScreen() {
    hideAllScreens();
    document.getElementById('account-feedback-section').classList.remove('hidden');
    setFeedbackRating(5);
}

function closeFeedbackScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openAboutScreen() {
    hideAllScreens();
    document.getElementById('account-about-section').classList.remove('hidden');
}

function closeAboutScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openSettingsScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function closeSettingsScreen() {
    hideAllScreens();
    document.getElementById('account-profile-section').classList.remove('hidden');
}

function openChangePassScreen() {
    hideAllScreens();
    document.getElementById('account-changepass-section').classList.remove('hidden');
}

function closeChangePassScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function openTwoFactorScreen() {
    hideAllScreens();
    document.getElementById('account-twofactor-section').classList.remove('hidden');
}

function closeTwoFactorScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function openLoginActivityScreen() {
    hideAllScreens();
    document.getElementById('account-loginactivity-section').classList.remove('hidden');
}

function closeLoginActivityScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function openPrivacyScreen() {
    hideAllScreens();
    document.getElementById('account-privacy-section').classList.remove('hidden');
}

function closePrivacyScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function openTermsScreen() {
    hideAllScreens();
    document.getElementById('account-terms-section').classList.remove('hidden');
}

function closeTermsScreen() {
    hideAllScreens();
    document.getElementById('account-settings-section').classList.remove('hidden');
}

function toggleDarkMode() {
    const isDark = document.documentElement.classList.toggle('dark');
    const track = document.getElementById('dark-mode-track');
    const thumb = document.getElementById('dark-mode-thumb');
    
    if (isDark) {
        track.className = 'h-5 w-9 rounded-full transition relative bg-primary';
        thumb.className = 'absolute top-0.5 h-4 w-4 rounded-full bg-white transition left-[18px]';
        document.cookie = "theme=dark;path=/;max-age=31536000";
    } else {
        track.className = 'h-5 w-9 rounded-full transition relative bg-muted';
        thumb.className = 'absolute top-0.5 h-4 w-4 rounded-full bg-white transition left-0.5';
        document.cookie = "theme=light;path=/;max-age=31536000";
    }
}

function toggleNotifications() {
    const track = document.getElementById('notif-toggle-track');
    const thumb = document.getElementById('notif-toggle-thumb');
    const isEnabled = track.classList.contains('bg-primary');
    
    if (isEnabled) {
        track.className = 'h-5 w-9 rounded-full transition relative bg-muted';
        thumb.className = 'absolute top-0.5 h-4 w-4 rounded-full bg-white transition left-0.5';
        document.cookie = "notifications=0;path=/;max-age=31536000";
    } else {
        track.className = 'h-5 w-9 rounded-full transition relative bg-primary';
        thumb.className = 'absolute top-0.5 h-4 w-4 rounded-full bg-white transition left-[18px]';
        document.cookie = "notifications=1;path=/;max-age=31536000";
    }
}

// Bind upload label changes to display actual file name
document.getElementById('docFront').addEventListener('change', function(e) {
    const label = document.getElementById('docFront-lbl');
    if (this.files && this.files[0]) {
        label.innerText = this.files[0].name;
        label.classList.add('text-primary', 'font-bold');
    } else {
        label.innerText = 'Click to upload';
        label.classList.remove('text-primary', 'font-bold');
    }
});

document.getElementById('docBack').addEventListener('change', function(e) {
    const label = document.getElementById('docBack-lbl');
    if (this.files && this.files[0]) {
        label.innerText = this.files[0].name;
        label.classList.add('text-primary', 'font-bold');
    } else {
        label.innerText = 'Click to upload';
        label.classList.remove('text-primary', 'font-bold');
    }
});

function copyInviteCode() {
    const code = 'EW-<?php echo esc($user['id']); ?>';
    navigator.clipboard.writeText(code).then(() => {
        alert('Invite code copied successfully!');
    });
}

function copyInviteLink() {
    const link = '<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . "/register?ref=EW-" . esc($user['id']); ?>';
    navigator.clipboard.writeText(link).then(() => {
        alert('Invite link copied successfully!');
    });
}

// Avatar Upload AJAX handler
(function() {
    const uploadBtn = document.getElementById('avatar-upload-btn');
    const fileInput = document.getElementById('avatar-file-input');
    
    if (uploadBtn && fileInput) {
        uploadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            fileInput.click();
        });
        
        fileInput.addEventListener('change', function() {
            if (!fileInput.files || !fileInput.files[0]) return;
            
            const file = fileInput.files[0];
            const formData = new FormData();
            formData.append('avatar', file);
            formData.append('action', 'upload_avatar');
            formData.append('csrf_token', '<?php echo esc($_SESSION['csrf_token'] ?? ''); ?>');
            
            // Show dynamic upload effect
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = `<svg class="animate-spin h-3.5 w-3.5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 0 1 4 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
            
            fetch('/dashboard/account', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-camera h-3.5 w-3.5" aria-hidden="true"><path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"></path><circle cx="12" cy="13" r="3"></circle></svg>`;
                
                if (data.success && data.avatar_url) {
                    const profileImg = document.getElementById('profile-avatar-img');
                    const profilePlaceholder = document.getElementById('profile-avatar-placeholder');
                    if (profileImg) {
                        profileImg.src = data.avatar_url;
                        profileImg.classList.remove('hidden');
                    }
                    if (profilePlaceholder) {
                        profilePlaceholder.classList.add('hidden');
                    }
                    
                    const sidebarImg = document.getElementById('sidebar-avatar-img');
                    const sidebarPlaceholder = document.getElementById('sidebar-avatar-placeholder');
                    if (sidebarImg) {
                        sidebarImg.src = data.avatar_url;
                        sidebarImg.classList.remove('hidden');
                    }
                    if (sidebarPlaceholder) {
                        sidebarPlaceholder.classList.add('hidden');
                    }
                } else {
                    alert(data.message || 'Avatar upload failed.');
                }
            })
            .catch(err => {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-camera h-3.5 w-3.5" aria-hidden="true"><path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"></path><circle cx="12" cy="13" r="3"></circle></svg>`;
                console.error(err);
                alert('An error occurred during file upload.');
            });
        });
    }
})();
</script>




<div id="sidebar-drawer" class="fixed inset-0 z-50 flex hidden"><div id="sidebar-overlay" class="flex-1 bg-foreground/40 backdrop-blur-sm animate-fade-up"></div><aside class="w-80 max-w-[85vw] bg-card shadow-card overflow-y-auto animate-scale-in relative"><div class="relative p-5 bg-gradient-card text-white overflow-hidden"><div class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-white/10 blur-3xl animate-pulse-soft"></div><div class="absolute -bottom-20 -left-10 h-40 w-40 rounded-full bg-primary/30 blur-3xl animate-pulse-soft" style="animation-delay: 1s;"></div><div class="absolute inset-0 opacity-[0.12]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0px); background-size: 16px 16px;"></div><div class="relative flex items-center justify-between"><div class="flex items-center gap-3"><div class="relative"><div class="absolute inset-0 rounded-full bg-gradient-to-br from-white/40 to-white/0 blur-md animate-pulse-soft"></div><div class="relative h-12 w-12 rounded-full bg-white/20 backdrop-blur-md ring-2 ring-white/30 flex items-center justify-center text-lg font-bold overflow-hidden"><?php $avatar_url = !empty($user['avatar']) ? '/assets/uploads/avatars/' . $user['avatar'] : ''; ?><img id="sidebar-avatar-img" alt="" class="h-full w-full object-cover <?php echo empty($avatar_url) ? 'hidden' : ''; ?>" src="<?php echo esc($avatar_url); ?>"><div id="sidebar-avatar-placeholder" class="h-full w-full flex items-center justify-center text-lg font-bold uppercase <?php echo !empty($avatar_url) ? 'hidden' : ''; ?>"><?php echo strtoupper(substr(esc($user['full_name'] ?: $user['username']), 0, 1)); ?></div><span class="absolute -bottom-0.5 -right-0.5 h-3.5 w-3.5 rounded-full bg-success ring-2 ring-white animate-ping-soft"></span></div></div><div><div class="font-semibold flex items-center gap-1.5"><?php echo esc($user['full_name'] ?: $user['username']); ?><span class="text-[9px] px-1.5 py-0.5 rounded-full bg-white/20 backdrop-blur uppercase tracking-wider"><?php echo esc($user['vip_status']); ?></span></div><div class="text-xs opacity-80 font-mono">EW-<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></div></div></div><button id="sidebar-close-btn" class="h-9 w-9 rounded-full glass-dark flex items-center justify-center hover:rotate-90 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg></button></div></div><div class="p-3 space-y-1.5"><a class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active" href="." data-status="active" aria-current="page" style="animation-delay: 0ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg><span class="absolute inset-0 rounded-xl ring-2 ring-white/60 animate-ping-soft"></span></span><span class="truncate"><?php echo __('dashboard'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-100 text-primary translate-x-0" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/add-balance" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 45ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rocket h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09"></path><path d="M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05"></path></svg></span><span class="truncate"><?php echo __('add_balance'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/withdraw" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 90ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-pink-500 to-rose-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-send h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path><path d="m21.854 2.147-10.94 10.939"></path></svg></span><span class="truncate"><?php echo __('withdraw'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/gateway" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 135ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-network h-4.5 w-4.5 drop-shadow" aria-hidden="true"><rect x="16" y="16" width="6" height="6" rx="1"></rect><rect x="2" y="16" width="6" height="6" rx="1"></rect><rect x="9" y="2" width="6" height="6" rx="1"></rect><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"></path><path d="M12 12V8"></path></svg></span><span class="truncate"><?php echo __('gateway'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/vip" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 180ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg></span><span class="truncate"><?php echo __('vip'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/user-requests" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 225ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-fuchsia-500 to-purple-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left-right h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M8 3 4 7l4 4"></path><path d="M4 7h16"></path><path d="m16 21 4-4-4-4"></path><path d="M20 17H4"></path></svg></span><span class="truncate"><?php echo __('user_deposit_withdraw'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/transactions" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 270ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-cyan-500 to-sky-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path></svg></span><span class="truncate"><?php echo __('transactions'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/insight" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 315ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-lime-500 to-emerald-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chart-column h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg></span><span class="truncate"><?php echo __('insight'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/account" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 360ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-slate-500 to-slate-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span><span class="truncate"><?php echo __('account'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/support" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 405ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-life-buoy h-4.5 w-4.5 drop-shadow" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m4.93 4.93 4.24 4.24"></path><path d="m14.83 9.17 4.24-4.24"></path><path d="m14.83 14.83 4.24 4.24"></path><path d="m9.17 14.83-4.24 4.24"></path><circle cx="12" cy="12" r="4"></circle></svg></span><span class="truncate"><?php echo __('support'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a>
<?php if (!empty($user['is_admin']) && $user['is_admin'] == 1): ?>
<a href="<?php echo esc(get_admin_url()); ?>/" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 hover:bg-accent/60">
    <span class="relative flex items-center gap-3">
        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings-2 h-4.5 w-4.5" aria-hidden="true">
                <path d="M20 7h-9"></path>
                <path d="M14 17H5"></path>
                <circle cx="17" cy="17" r="3"></circle>
                <circle cx="7" cy="7" r="3"></circle>
            </svg>
        </span>
        <span class="truncate"><?php echo ($lang ?? 'bn') === 'bn' ? 'অ্যাডমিন প্যানেল' : 'Admin Panel'; ?></span>
    </span>
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
</a>
<?php endif; ?>
<div class="my-2 h-px bg-gradient-to-r from-transparent via-border to-transparent"></div><a href="/dashboard/account" class="group flex items-center gap-3 rounded-2xl px-2.5 py-2 text-sm hover:bg-accent/60 hover:translate-x-1 transition-all"><span class="h-9 w-9 rounded-xl bg-gradient-to-br from-zinc-400 to-zinc-600 flex items-center justify-center text-white shadow-soft group-hover:rotate-90 transition-transform duration-500"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings h-4.5 w-4.5" aria-hidden="true"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"></path><circle cx="12" cy="12" r="3"></circle></svg></span><?php echo __('settings'); ?></a><a href="/logout" class="group w-full flex items-center gap-3 rounded-2xl px-2.5 py-2 text-sm text-destructive hover:bg-destructive/10 hover:translate-x-1 transition-all"><span class="h-9 w-9 rounded-xl bg-gradient-to-br from-red-500 to-rose-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 transition-transform"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out h-4.5 w-4.5" aria-hidden="true"><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path></svg></span><?php echo __('sidebar_logout'); ?></a><div class="mt-3 px-2 text-center text-[10px] text-muted-foreground"><span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-success animate-ping-soft"></span><?php echo __('all_systems_live'); ?></span></div></div></aside></div>

<div id="notif-drawer" class="fixed inset-0 z-50 flex items-start justify-end hidden">
    <div id="notif-overlay" class="absolute inset-1 bg-black/25 backdrop-blur-sm animate-notif-backdrop"></div>
    <div class="relative w-full max-w-sm sm:w-96 sm:max-w-sm mt-4 mr-4 sm:mr-6 rounded-3xl shadow-2xl overflow-hidden animate-notif-panel bg-gradient-to-b from-[#0b1d36] via-[#0e2444] to-[#0a1830] ring-1 ring-white/10 border border-white/10" style="max-height: calc(-80px + 100dvh);">
        <div class="relative overflow-hidden">
            <div class="relative bg-gradient-to-br from-[#132a52] via-[#1c3e73] to-[#0f2140] px-5 pt-5 pb-4">
                <div class="absolute inset-0 opacity-[0.15] bg-[radial-gradient(circle_at_20%_0%,#ffd27a_0%,transparent_45%),radial-gradient(circle_at_100%_100%,#7ab5ff_0%,transparent_50%)]"></div>
                <div class="absolute -top-8 -right-8 w-32 h-32 rounded-full bg-amber-300/10 blur-2xl"></div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-7 w-7 rounded-full bg-gradient-to-br from-amber-300 to-amber-500 flex items-center justify-center shadow-[0_0_18px_rgba(251,191,36,0.55)] ring-1 ring-amber-200/60">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-3.5 w-3.5 text-[#3a2600]" aria-hidden="true">
                                    <path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path>
                                    <path d="M20 2v4"></path>
                                    <path d="M22 4h-4"></path>
                                    <circle cx="4" cy="20" r="2"></circle>
                                </svg>
                            </span>
                            <h2 class="text-white font-semibold text-lg tracking-tight bg-gradient-to-r from-white via-amber-100 to-white bg-clip-text text-transparent"><?php echo __('notifications'); ?></h2>
                        </div>
                        <p class="text-white/55 text-[11px] mt-1 tracking-wide uppercase"><?php echo sprintf(__('messages_count'), 0); ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="notif-close-btn" class="h-9 w-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors border border-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4 text-white" aria-hidden="true">
                                <path d="M18 6 6 18"></path>
                                <path d="m6 6 12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="overflow-y-auto custom-scrollbar" style="max-height: calc(-200px + 100dvh);">
            <div class="flex flex-col items-center justify-center py-16 px-6">
                <div class="relative">
                    <div class="h-20 w-20 rounded-full bg-gradient-to-br from-white/10 to-white/5 border border-white/10 flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-10 w-10 text-white/40" aria-hidden="true">
                            <path d="M10.268 21a2 2 0 0 0 3.464 0"></path>
                            <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path>
                        </svg>
                    </div>
                    <span class="absolute top-2 right-2 h-4 w-4 rounded-full bg-amber-300/40 animate-ping"></span>
                </div>
                <p class="text-sm font-semibold text-white/85"><?php echo __('all_caught_up'); ?></p>
                <p class="text-xs text-white/50 mt-1 text-center"><?php echo __('no_notifications'); ?></p>
            </div>
        </div>
    </div>
</div>

<script>
    function initDrawers() {
        const menuBtn = document.getElementById('menu-toggle-btn');
        const closeBtn = document.getElementById('sidebar-close-btn');
        const overlay = document.getElementById('sidebar-overlay');
        const drawer = document.getElementById('sidebar-drawer');

        if (menuBtn && drawer) {
            menuBtn.addEventListener('click', function() {
                drawer.classList.remove('hidden');
            });
        }

        function closeSidebar() {
            if (drawer) {
                drawer.classList.add('hidden');
            }
        }

        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        // Notifications toggling logic
        const notifBtn = document.getElementById('notif-toggle-btn');
        const notifCloseBtn = document.getElementById('notif-close-btn');
        const notifOverlay = document.getElementById('notif-overlay');
        const notifDrawer = document.getElementById('notif-drawer');

        if (notifBtn && notifDrawer) {
            notifBtn.addEventListener('click', function() {
                notifDrawer.classList.remove('hidden');
            });
        }

        function closeNotif() {
            if (notifDrawer) {
                notifDrawer.classList.add('hidden');
            }
        }

        if (notifCloseBtn) notifCloseBtn.addEventListener('click', closeNotif);
        if (notifOverlay) notifOverlay.addEventListener('click', closeNotif);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDrawers);
    } else {
        initDrawers();
    }
    </script>


<?php render_toasts($errors, $success); ?>

<!-- Real-time live update polling system -->
<script>
function initLiveUpdates() {
    if (!document.getElementById('live-toast-styles')) {
        const style = document.createElement('style');
        style.id = 'live-toast-styles';
        style.textContent = `
            .live-toast-card {
                animation: toast-slide-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            }
            @keyframes toast-slide-in {
                from { transform: translateY(-20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }

    function showLiveToast(message, status = 'Approved') {
        const toast = document.createElement('div');
        toast.className = 'live-toast-card fixed top-5 right-5 z-50 flex items-center gap-3 rounded-2xl p-4 shadow-lg border text-white transition-all duration-300';
        
        if (status === 'Approved') {
            toast.style.background = 'linear-gradient(135deg, rgb(16, 185, 129) 0%, rgb(4, 120, 87) 100%)';
            toast.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        } else {
            toast.style.background = 'linear-gradient(135deg, rgb(239, 68, 68) 0%, rgb(185, 28, 28) 100%)';
            toast.style.borderColor = 'rgba(239, 68, 68, 0.3)';
        }
        
        toast.innerHTML = `
            <div class="h-6 w-6 rounded-full bg-white/20 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <div class="text-sm font-semibold">${message}</div>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transform = 'translateY(-20px)';
            toast.style.opacity = '0';
            setTimeout(() => { toast.remove(); }, 300);
        }, 5000);
    }

    function pollUpdates() {
        fetch('/modules/dashboard/live_update.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const balanceEl = document.getElementById('wallet-balance-amount');
                    if (balanceEl) {
                        const isHidden = balanceEl.innerText === '••••••';
                        balanceEl.setAttribute('data-amount', data.formatted_balance);
                        if (!isHidden) {
                            balanceEl.innerText = data.formatted_balance;
                        }
                    }
                    
                    if (data.alerts && data.alerts.length > 0) {
                        data.alerts.forEach(alert => {
                            showLiveToast(alert.message, alert.status);
                            try {
                                const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav');
                                audio.volume = 0.5;
                                audio.play();
                            } catch(e) {}
                        });
                    }
                }
            })
            .catch(err => console.error('Live update polling failed', err));
    }
    
    setInterval(pollUpdates, 5000);
    pollUpdates();
}

function updateKycLabels() {
    const docTypeEl = document.getElementById('kyc-doc-type');
    if (!docTypeEl) return;
    
    const docType = docTypeEl.value;
    const lang = document.cookie.split('; ').find(row => row.startsWith('lang='))?.split('=')[1] || 'bn';
    
    const labelDocNum = document.getElementById('kyc-doc-num-label');
    const inputDocNum = document.getElementById('kyc-doc-num-input');
    const labelFront = document.getElementById('kyc-front-img-label');
    const labelBack = document.getElementById('kyc-back-img-label');
    const backWrapper = document.getElementById('kyc-back-img-wrapper');
    const backInput = document.getElementById('docBack');
    
    if (!labelDocNum || !inputDocNum || !labelFront || !labelBack || !backWrapper || !backInput) return;
    
    if (docType === 'NID') {
        backWrapper.style.display = 'block';
        backInput.required = true;
        
        if (lang === 'bn') {
            labelDocNum.innerText = 'এনআইডি নম্বর (NID Number)';
            inputDocNum.placeholder = 'আপনার এনআইডি নম্বর লিখুন';
            labelFront.innerText = 'এনআইডি সামনের অংশ (Front)';
            labelBack.innerText = 'এনআইডি পেছনের অংশ (Back)';
        } else {
            labelDocNum.innerText = 'NID Number';
            inputDocNum.placeholder = 'Enter your NID number';
            labelFront.innerText = 'NID Front Image';
            labelBack.innerText = 'NID Back Image';
        }
    } else {
        backWrapper.style.display = 'none';
        backInput.required = false;
        
        if (docType === 'Passport') {
            if (lang === 'bn') {
                labelDocNum.innerText = 'পাসপোর্ট নম্বর';
                inputDocNum.placeholder = 'আপনার পাসপোর্ট নম্বর লিখুন';
                labelFront.innerText = 'পাসপোর্ট তথ্য পাতা (Information Page)';
            } else {
                labelDocNum.innerText = 'Passport Number';
                inputDocNum.placeholder = 'Enter your Passport number';
                labelFront.innerText = 'Passport Front Image';
            }
        } else if (docType === 'Driving License') {
            if (lang === 'bn') {
                labelDocNum.innerText = 'ড্রাইভিং লাইসেন্স নম্বর';
                inputDocNum.placeholder = 'আপনার ড্রাইভিং লাইসেন্স নম্বর লিখুন';
                labelFront.innerText = 'ড্রাইভিং লাইসেন্স সামনের অংশ (Front)';
            } else {
                labelDocNum.innerText = 'Driving License Number';
                inputDocNum.placeholder = 'Enter your Driving License number';
                labelFront.innerText = 'Driving License Front Image';
            }
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initLiveUpdates();
        updateKycLabels();
    });
} else {
    initLiveUpdates();
    updateKycLabels();
}
</script>
<script src="/assets/js/spa-navigation.js"></script>
</body>