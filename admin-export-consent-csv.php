<?php
include_once "vendor/autoload.php";
include_once "App/admin_activity_bootstrap.php";

use Carbon\Carbon;

$user = new UserAccounts();
if (!$user->isAdmin()) {
    header('Location: ' . Config::$site_url . 'logout.php');
    exit;
}

$capsule = $user->getCapsule();

$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : (isset($_GET['date-from']) ? trim($_GET['date-from']) : '');
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : (isset($_GET['date-to']) ? trim($_GET['date-to']) : '');

$query = $capsule::table('privacy_consent_logs');

if (!empty($from_date) && !empty($to_date)) {
    try {
        $rawFrom = Carbon::createFromFormat('m/d/Y', $from_date);
        $rawTo = Carbon::createFromFormat('m/d/Y', $to_date);
        $from = $rawFrom->format('Y-m-d');
        $to = $rawTo->format('Y-m-d');
        $query->whereBetween('accepted_at', [$from . " 00:00:00", $to . " 23:59:59"]);
    } catch (\Exception $e) {
        $query->whereBetween('accepted_at', [$from_date . " 00:00:00", $to_date . " 23:59:59"]);
    }
} elseif (!empty($from_date)) {
    $query->where('accepted_at', '>=', $from_date . " 00:00:00");
} elseif (!empty($to_date)) {
    $query->where('accepted_at', '<=', $to_date . " 23:59:59");
}

$rawLogs = $query->orderBy('id', 'desc')->get();
$exportLogs = json_decode(json_encode($rawLogs), true);

$filename = "privacy_consent_logs_" . date('Y-m-d_H-i-s') . ".csv";

// Clear output buffers to ensure clean CSV file delivery without HTML or warnings
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Consent ID', 'Accepted Date & Time', 'Policy Version', 'User Name', 'Mobile', 'IP Address', 'MAC Address', 'Auth Method', 'Status', 'User Agent']);

foreach ($exportLogs as $log) {
    fputcsv($output, [
        isset($log['consent_id']) ? $log['consent_id'] : '-',
        !empty($log['accepted_at']) ? date('d/m/Y H:i:s', strtotime($log['accepted_at'])) : '-',
        isset($log['policy_version']) ? $log['policy_version'] : '-',
        !empty($log['username']) ? $log['username'] : '-',
        !empty($log['mobile']) ? $log['mobile'] : '-',
        !empty($log['ip_address']) ? $log['ip_address'] : '-',
        !empty($log['mac_address']) ? $log['mac_address'] : '-',
        !empty($log['auth_method']) ? ucfirst($log['auth_method']) : '-',
        !empty($log['status']) ? strtoupper($log['status']) : 'ACCEPTED',
        !empty($log['user_agent']) ? $log['user_agent'] : '-'
    ]);
}

fclose($output);
exit;
?>
