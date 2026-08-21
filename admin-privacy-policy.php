<?php
include_once "vendor/autoload.php";
include_once "App/admin_activity_bootstrap.php"; 

use Philo\Blade\Blade;
use Carbon\Carbon;

$user = new UserAccounts();
if (!$user->isAdmin()) {
    header('Location: ' . Config::$site_url . 'logout.php');
    exit;
}

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';
if (!is_dir($views)) mkdir($views, 0777, true);
if (!is_dir($cache)) mkdir($cache, 0777, true);

$blade = new Blade($views, $cache);
$capsule = $user->getCapsule();

$create_message = '';
$create_message_type = 'info';

$table_message = '';
$table_message_type = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'create_version') {
        $version_code = isset($_POST['version_code']) ? trim($_POST['version_code']) : '';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';

        
        if (isset($_POST['sec1_text'])) {
            $sec1_h = isset($_POST['sec1_heading']) && !empty($_POST['sec1_heading']) ? trim($_POST['sec1_heading']) : '1. Personal Data We Collect';
            $sec1_t = isset($_POST['sec1_text']) ? trim($_POST['sec1_text']) : '';

            $sec2_h = isset($_POST['sec2_heading']) && !empty($_POST['sec2_heading']) ? trim($_POST['sec2_heading']) : '2. Purpose of Data Processing';
            $sec2_t = isset($_POST['sec2_text']) ? trim($_POST['sec2_text']) : '';

            $sec3_h = isset($_POST['sec3_heading']) && !empty($_POST['sec3_heading']) ? trim($_POST['sec3_heading']) : '3. Data Security & Confidentiality';
            $sec3_t = isset($_POST['sec3_text']) ? trim($_POST['sec3_text']) : '';

            $sec4_h = isset($_POST['sec4_heading']) && !empty($_POST['sec4_heading']) ? trim($_POST['sec4_heading']) : '4. User Rights & Consent Withdrawal';
            $sec4_t = isset($_POST['sec4_text']) ? trim($_POST['sec4_text']) : '';

            $content = "<h3>" . htmlspecialchars($sec1_h) . "</h3>\n<p>" . htmlspecialchars($sec1_t) . "</p>\n\n"
                     . "<h3>" . htmlspecialchars($sec2_h) . "</h3>\n<p>" . htmlspecialchars($sec2_t) . "</p>\n\n"
                     . "<h3>" . htmlspecialchars($sec3_h) . "</h3>\n<p>" . htmlspecialchars($sec3_t) . "</p>\n\n"
                     . "<h3>" . htmlspecialchars($sec4_h) . "</h3>\n<p>" . htmlspecialchars($sec4_t) . "</p>";
        } else {
            $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        }

        if (empty($version_code) || empty($title) || empty($content)) {
            $create_message = "Please fill in all required fields (Version Code, Title, and Policy Section Contents).";
            $create_message_type = "danger";
        } else {
            
            $exists = $capsule::table('privacy_policy_versions')->where('version_code', $version_code)->exists();
            if ($exists) {
                $create_message = "Policy version code '$version_code' already exists. Please use a unique version code.";
                $create_message_type = "warning";
            } else {
                // Deactivate all previous versions & activate new version automatically
                $capsule::table('privacy_policy_versions')->update(['is_active' => 0]);

                $capsule::table('privacy_policy_versions')->insert([
                    'version_code' => $version_code,
                    'title'        => $title,
                    'content'      => $content,
                    'is_active'    => 1,
                    'created_at'   => Carbon::now('Asia/Kolkata')
                ]);

                if (function_exists('logAdminAction')) {
                    logAdminAction(
                        $capsule,
                        $user,
                        'create_policy_version',
                        "Created privacy policy version $version_code and set as active.",
                        'success',
                        'privacy',
                        $version_code
                    );
                }

           
                header("Location: admin-privacy-policy.php?created=" . urlencode($version_code));
                exit;
            }
        }
    }
}


if (isset($_GET['created'])) {
    $create_message = "Privacy policy version '" . htmlspecialchars($_GET['created']) . "' created and activated successfully!";
    $create_message_type = "success";
}

// Search & Date Range Filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';

$query = $capsule::table('privacy_policy_versions');

if (!empty($search)) {
    $query->where(function($q) use ($search) {
        $q->where('version_code', 'LIKE', "%{$search}%")
          ->orWhere('title', 'LIKE', "%{$search}%");
    });
}

if (!empty($from_date) && !empty($to_date)) {
    if (strtotime($from_date) > strtotime($to_date)) {
        $table_message = "Strict Date Validation Error: 'From Date' ($from_date) cannot be greater than 'To Date' ($to_date).";
        $table_message_type = "danger";
    } else {
        $query->whereBetween('created_at', [$from_date . " 00:00:00", $to_date . " 23:59:59"]);
    }
} elseif (!empty($from_date)) {
    $query->where('created_at', '>=', $from_date . " 00:00:00");
} elseif (!empty($to_date)) {
    $query->where('created_at', '<=', $to_date . " 23:59:59");
}

// Fetch filtered policy versions and format created_at date as d/m/Y H:i:s
$rawVersions = $query->orderBy('id', 'desc')->get();
$versions = json_decode(json_encode($rawVersions), false);

$activePolicy = null;
foreach ($versions as $v) {
    if (!empty($v->is_active) && $v->is_active == 1 && $activePolicy === null) {
        $activePolicy = $v;
    }
    if (!empty($v->created_at)) {
        $v->created_at = date('d/m/Y H:i:s', strtotime($v->created_at));
    }
}

// Fetch highest version ID ever created to calculate strict non-repeating version code 
$maxId = $capsule::table('privacy_policy_versions')->max('id');
$nextNum = ($maxId ? intval($maxId) : 0) + 1;
$next_version_code = 'V' . $nextNum . '.0';

// If active policy not in filtered list, fetch it directly
if ($activePolicy === null) {
    $activePolicyRaw = $capsule::table('privacy_policy_versions')->where('is_active', 1)->orderBy('id', 'desc')->first();
    $activePolicy = $activePolicyRaw ? json_decode(json_encode($activePolicyRaw), false) : null;
    if ($activePolicy && !empty($activePolicy->created_at)) {
        $activePolicy->created_at = date('d/m/Y H:i:s', strtotime($activePolicy->created_at));
    }
}

echo $blade->view()->make('admin.privacy-policy', [
    'site_url' => Config::$site_url,
    'type' => 'admin',
    'name' => 'Administrator',
    'page_title' => 'Privacy Policy Version Management',
    'create_message' => $create_message,
    'create_message_type' => $create_message_type,
    'table_message' => $table_message,
    'table_message_type' => $table_message_type,
    'search' => $search,
    'from_date' => $from_date,
    'to_date' => $to_date,
    'next_version_code' => $next_version_code,
    'activePolicy' => $activePolicy,
    'versions' => $versions
]);
?>
