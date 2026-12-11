<?php
// Handles the "Talk to Our Team" enquiry form on /packages/ (the form posts to
// /packages/, which loads this file — see packages/index.php).
// Saves to the enquiries table (Admin → Enquiries), emails the team, and sends
// the customer a confirmation. Protected by CSRF, word verification, a honeypot
// and a short per-session cool-down.
require_once 'includes/config.php';
require_once 'includes/smtp-mailer.php';
require_once 'includes/captcha.php';
require_once 'includes/csrf.php';
require_once 'includes/packages-data.php';

header('Content-Type: application/json');

function pkgEnquiryReply($ok, $message = '', $code = 200) {
    http_response_code($code);
    echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    pkgEnquiryReply(false, 'Forbidden', 403);
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    pkgEnquiryReply(false, 'Your session expired. Please reload the page and try again.');
}

// Honeypot: people never see this field, so anything in it means a bot.
// Pretend it worked so the bot has nothing to learn from.
if (trim($_POST['company_url'] ?? '') !== '') {
    pkgEnquiryReply(true);
}

// Cool-down: one enquiry per 30 seconds per visitor session.
if (!empty($_SESSION['pkg_enquiry_at']) && time() - $_SESSION['pkg_enquiry_at'] < 30) {
    pkgEnquiryReply(false, 'Please wait a few seconds before sending another enquiry.');
}

$field = fn($key, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST[$key] ?? ''))), 0, $max);

$fullName     = $field('full_name', 120);
$businessName = $field('business_name', 160);
$email        = $field('email', 190);
$phone        = $field('phone', 30);
$country      = $field('country', 80);
$website      = $field('website', 255);
$packageSlug  = $field('package', 100);
$requirements = mb_substr(trim((string)($_POST['requirements'] ?? '')), 0, 3000);

$errors = [];
if (mb_strlen($fullName) < 2)                         $errors[] = 'Please enter your full name.';
if (mb_strlen($businessName) < 2)                     $errors[] = 'Please enter your business name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))       $errors[] = 'Please enter a valid email address.';
if (strlen(preg_replace('/\D/', '', $phone)) < 7)     $errors[] = 'Please enter a valid contact number.';
if (mb_strlen($country) < 2)                          $errors[] = 'Please enter your country.';
if ($website !== '' && !preg_match('~^(https?://)?[^\s.]+\.[^\s]{2,}$~i', $website)) {
    $errors[] = 'Please enter a valid website address, or leave it blank.';
}

// The package must be one that's currently shown on the page, or one of the two extra choices.
$db = getDB();
$packageName  = '';
$packagePrice = '';
if ($packageSlug === 'custom') {
    $packageName = 'Custom solution';
} elseif ($packageSlug === 'not-sure') {
    $packageName = 'Not sure yet';
} else {
    foreach (getPackages($db) as $pkg) {
        if ($pkg['slug'] === $packageSlug) {
            $packageName  = $pkg['name'];
            $packagePrice = pkgPriceLabel($pkg);
            break;
        }
    }
    if ($packageName === '') $errors[] = 'Please select a package.';
}

if ($errors) {
    pkgEnquiryReply(false, implode(' ', $errors));
}

// Checked last so a typo in another field doesn't use up the word.
if (!verifyCaptcha($_POST['captcha'] ?? '')) {
    pkgEnquiryReply(false, "The verification word didn't match. Please type the new word shown.");
}

$packageLabel = $packageName . ($packagePrice !== '' ? " ($packagePrice)" : '');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

try {
    try {
        $db->prepare(
            "INSERT INTO enquiries (source, name, email, phone, business_name, country, website, package, package_price, service, message, ip_address)
             VALUES ('packages', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([$fullName, $email, $phone, $businessName, $country, $website, $packageName, $packagePrice,
                    'Package: ' . $packageName, $requirements, $ip]);
    } catch (PDOException $e) {
        // The extra columns haven't been added yet (sql/enquiries-packages.sql) — save the
        // enquiry anyway, with the extra details written into the message.
        if ($e->getCode() !== '42S22') throw $e;
        $details = "Business: $businessName\nCountry: $country\n"
                 . ($website !== '' ? "Website: $website\n" : '')
                 . "Package: $packageLabel\n\n"
                 . ($requirements !== '' ? $requirements : '(No additional requirements)');
        $db->prepare(
            "INSERT INTO enquiries (name, email, phone, service, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([$fullName, $email, $phone, 'Package: ' . $packageName, $details, $ip]);
    }
    $_SESSION['pkg_enquiry_at'] = time();

    // ---- Email to the team (same address as the contact form: Admin → Settings) ----
    $notifyRow = $db->prepare("SELECT setting_value FROM settings WHERE setting_key='enquiry_email'");
    $notifyRow->execute();
    $adminEmail = trim($notifyRow->fetchColumn() ?: '') ?: ADMIN_EMAIL;

    $details = [
        'Package'       => $packageLabel,
        'Full Name'     => $fullName,
        'Business Name' => $businessName,
        'Email'         => $email,
        'Contact No.'   => $phone,
        'Country'       => $country,
        'Website'       => $website,
        'Requirements'  => $requirements,
    ];
    $mailError = null;
    $adminBody = buildEnquiryEmailHtml($details, [
        'heading' => 'New Package Enquiry',
        'footer'  => 'Sent automatically from the Packages page on ' . SITE_URL,
    ]);
    if (!sendAppEmail($db, $adminEmail, "New Package Enquiry: $packageName — $businessName", $adminBody, $email, $mailError, true)) {
        error_log('Package enquiry admin email failed: ' . $mailError);
    }

    // ---- Confirmation to the customer ----
    $firstName = explode(' ', $fullName)[0];
    $customerBody = buildEnquiryEmailHtml(
        array_diff_key($details, ['Full Name' => 1, 'Email' => 1]),
        [
            'heading' => 'We received your enquiry',
            'intro'   => "Hi $firstName,\n\nThank you for contacting " . SITE_NAME . ". We've received your enquiry and a member of our team will get back to you within 24 hours.\n\nHere's a copy of what you sent us:",
            'footer'  => 'You received this email because you sent an enquiry on ' . SITE_URL . '. Simply reply to this email if you have any questions.',
        ]
    );
    $mailError = null;
    if (!sendAppEmail($db, $email, 'We received your enquiry — ' . SITE_NAME, $customerBody, $adminEmail, $mailError, true)) {
        error_log('Package enquiry confirmation email failed: ' . $mailError);
    }

    pkgEnquiryReply(true);
} catch (Exception $e) {
    error_log('Package enquiry failed: ' . $e->getMessage());
    pkgEnquiryReply(false, 'Server error. Please try again.', 500);
}
