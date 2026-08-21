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
if (!is_dir($views))
    mkdir($views, 0777, true);
if (!is_dir($cache))
    mkdir($cache, 0777, true);


foreach (glob($cache . '/*') as $cachedFile) {
    if (is_file($cachedFile)) {
        @unlink($cachedFile);
    }
}

$blade = new Blade($views, $cache);
$capsule = $user->getCapsule();

$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';


$query = $capsule::table('privacy_consent_logs');

if (!empty($from_date) && !empty($to_date)) {
    if (strtotime($from_date) <= strtotime($to_date)) {
        $query->whereBetween('accepted_at', [$from_date . " 00:00:00", $to_date . " 23:59:59"]);
    }
} elseif (!empty($from_date)) {
    $query->where('accepted_at', '>=', $from_date . " 00:00:00");
} elseif (!empty($to_date)) {
    $query->where('accepted_at', '<=', $to_date . " 23:59:59");
}

$rawLogs = $query->orderBy('id', 'desc')->get();
$logs = json_decode(json_encode($rawLogs), false);

foreach ($logs as $log) {
    $log->accepted_at_formatted = !empty($log->accepted_at) ? date('d/m/Y H:i:s', strtotime($log->accepted_at)) : '-';
    $log->username_display = !empty($log->username) ? $log->username : '-';
    $log->mobile_display = !empty($log->mobile) ? $log->mobile : '-';
    $log->ip_display = !empty($log->ip_address) ? $log->ip_address : '-';
    $log->mac_display = !empty($log->mac_address) ? $log->mac_address : '-';
    $log->auth_display = !empty($log->auth_method) ? ucfirst($log->auth_method) : '-';
    $log->status_upper = !empty($log->status) ? strtoupper($log->status) : 'ACCEPTED';
}

echo $blade->view()->make('admin.consent-logs', [
    'site_url' => Config::$site_url,
    'type' => 'admin',
    'name' => 'Administrator',
    'page_title' => 'Privacy Consent Audit Logs',
    'from_date' => $from_date,
    'to_date' => $to_date,
    'logs' => $logs
]);
?>