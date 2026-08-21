<?php


include_once "vendor/autoload.php";
include_once "App/admin_activity_bootstrap.php";
use Philo\Blade\Blade;

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';

if (!is_dir($views))
    mkdir($views, 0777, true);
if (!is_dir($cache))
    mkdir($cache, 0777, true);

// Auto-clean stale compiled view files
foreach (glob($cache . '/*') as $cachedFile) {
    if (is_file($cachedFile)) {
        @unlink($cachedFile);
    }
}

$blade = new Blade($views, $cache);
$user = new UserAccounts;
$images = new Images;
$capsule = $user->getCapsule();

if ($user->isAdmin()) {
    // search suggestions 
    if (isset($_GET['action']) && $_GET['action'] === 'search_suggestions') {
        $q = isset($_GET['query']) ? trim($_GET['query']) : '';
        $suggestions = [];
        if (!empty($q)) {
            $raw = $capsule::table('privacy_consent_logs')
                ->where('status', 'ACCEPTED')
                ->where(function ($query) use ($q) {
                    $query->where('mobile', 'LIKE', "%{$q}%")
                        ->orWhere('username', 'LIKE', "%{$q}%")
                        ->orWhere('consent_id', 'LIKE', "%{$q}%");
                })
                ->select('mobile', 'username', 'consent_id')
                ->distinct()
                ->limit(8)
                ->get();
            $suggestions = json_decode(json_encode($raw), true);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($suggestions);
        exit;
    }

    $data = [
        'type' => 'admin',
        'site_url' => Config::$site_url,
        'page_title' => "Privacy Consent Revocations",
        'logo_file' => $images->getScreenLogo(),
        'name' => 'Administrator',
        'myuser' => $user,
        'revocation_message' => '',
        'revocation_message_type' => 'info'
    ];

    // Handle Consent Revocation Submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? trim($_POST['action']) : '';

        if ($action === 'revoke_consent') {
            $revoke_target = isset($_POST['revoke_target']) ? trim($_POST['revoke_target']) : '';

            if (!empty($revoke_target)) {
                // 1. Fetch consent details BEFORE updating status for detailed activity logging
                $consentDetails = null;
                try {
                    $rawDetail = $capsule::table('privacy_consent_logs')
                        ->where('status', 'ACCEPTED')
                        ->where(function($q) use ($revoke_target) {
                            $q->where('mobile', $revoke_target)
                              ->orWhere('username', $revoke_target)
                              ->orWhere('consent_id', $revoke_target)
                              ->orWhere('ip_address', $revoke_target)
                              ->orWhere('mac_address', $revoke_target);
                        })
                        ->first();
                    $consentDetails = json_decode(json_encode($rawDetail), true);
                } catch (\Exception $e) {
                    
                }

                $affectedRows = $capsule::table('privacy_consent_logs')
                    ->where('mobile', $revoke_target)
                    ->orWhere('username', $revoke_target)
                    ->orWhere('consent_id', $revoke_target)
                    ->orWhere('ip_address', $revoke_target)
                    ->orWhere('mac_address', $revoke_target)
                    ->update(['status' => 'REVOKED']);

                // Terminate active sessions
                $disconnectedSessions = 0;
                try {
                    
                    $targetUsernames = [$revoke_target];
                    try {
                        $rawUserInfo = $capsule::table('userinfo')
                            ->where('mobilephone', $revoke_target)
                            ->orWhere('username', $revoke_target)
                            ->select('username')
                            ->get();
                        
                        $matchedUserInfo = [];
                        foreach ($rawUserInfo as $row) {
                            $u = is_array($row) ? $row['username'] : (isset($row->username) ? $row->username : null);
                            if (!empty($u)) {
                                $matchedUserInfo[] = $u;
                            }
                        }

                        if (!empty($matchedUserInfo)) {
                            $targetUsernames = array_merge($targetUsernames, $matchedUserInfo);
                        }

                        $rawConsent = $capsule::table('privacy_consent_logs')
                            ->where('mobile', $revoke_target)
                            ->orWhere('username', $revoke_target)
                            ->orWhere('ip_address', $revoke_target)
                            ->orWhere('mac_address', $revoke_target)
                            ->select('username')
                            ->get();

                        $matchedConsent = [];
                        foreach ($rawConsent as $row) {
                            $u = is_array($row) ? $row['username'] : (isset($row->username) ? $row->username : null);
                            if (!empty($u)) {
                                $matchedConsent[] = $u;
                            }
                        }

                        if (!empty($matchedConsent)) {
                            $targetUsernames = array_merge($targetUsernames, $matchedConsent);
                        }

                        $targetUsernames = array_unique(array_filter($targetUsernames));
                    } catch (\Exception $e) {
                       
                    }

                   
                    $activeSessions = $capsule::table('radacct')
                        ->whereNull('acctstoptime')
                        ->where(function ($q) use ($revoke_target, $targetUsernames) {
                            $q->whereIn('username', $targetUsernames)
                                ->orWhere('callingstationid', $revoke_target)
                                ->orWhere('framedipaddress', $revoke_target);
                        })
                        ->get();

                    $sessionList = json_decode(json_encode($activeSessions), true);

                    foreach ($sessionList as $session) {
                        $username = $session['username'];
                        $nasip = $session['nasipaddress'];
                        $session_id = $session['acctsessionid'];
                        $framedip = $session['framedipaddress'] ?? '';
                        $macid = $session['callingstationid'] ?? '';

                       
                        if (strpos($framedip, '172.27.') === 0) {
                            
                            if (!empty($macid)) {
                                $mac = escapeshellarg($macid);
                                @shell_exec('/usr/bin/sudo /usr/sbin/chilli_query logout ' . $mac);
                            }
                        } elseif (strpos($framedip, '192.168.') === 0) {
                            $radclient_ip = '192.168.13.39';
                            $radclient_port = 3799;
                            $shared_secret = 'testing123';

                            $radclient_command = sprintf(
                                'echo "Acct-Session-Id = \"%s\",User-Name = \"%s\"" | radclient %s:%d disconnect %s',
                                addcslashes($session_id, "\"\\"),
                                addcslashes($username, "\"\\"),
                                $radclient_ip,
                                $radclient_port,
                                $shared_secret
                            );
                            @shell_exec($radclient_command);
                        } else {
                            $nas = $capsule::table('nas')->where('nasname', $nasip)->first();
                            $nasSecret = $nas ? (is_array($nas) ? $nas['secret'] : $nas->secret) : 'testing123';
                            foreach ([3799, 1700] as $port) {
                                $cmd = "echo \"User-Name = '{$username}', Acct-Session-Id = '{$session_id}'\" | radclient -t 1 -r 1 -x {$nasip}:{$port} disconnect {$nasSecret} 2>&1";
                                @shell_exec($cmd);
                            }
                        }
                        $disconnectedSessions++;
                    }

                    if ($disconnectedSessions > 0) {
                        $capsule::table('radacct')
                            ->whereNull('acctstoptime')
                            ->where(function ($q) use ($revoke_target, $targetUsernames) {
                                $q->whereIn('username', $targetUsernames)
                                    ->orWhere('callingstationid', $revoke_target)
                                    ->orWhere('framedipaddress', $revoke_target);
                            })
                            ->update([
                                'acctstoptime' => date('Y-m-d H:i:s'),
                                'acctterminatecause' => 'Admin-Reset-Consent-Revoked'
                            ]);
                    }
                } catch (\Exception $e) {
                }

                if ($affectedRows > 0) {
                    $sessionMsg = $disconnectedSessions > 0 ? " and {$disconnectedSessions} active Wi-Fi session(s) were instantly disconnected" : "";
                    
                    $details = "Revoked privacy consent. ";
                    if ($consentDetails) {
                        $details .= "Mobile: " . (!empty($consentDetails['mobile']) ? $consentDetails['mobile'] : 'null')
                                 . ", Username: " . (!empty($consentDetails['username']) ? $consentDetails['username'] : 'null')
                                 . ", IP: " . (!empty($consentDetails['ip_address']) ? $consentDetails['ip_address'] : 'null')
                                 . ", MAC: " . (!empty($consentDetails['mac_address']) ? $consentDetails['mac_address'] : 'null')
                                 . ", Auth Method: " . (!empty($consentDetails['auth_method']) ? $consentDetails['auth_method'] : 'null')
                                 . ", Version: " . (!empty($consentDetails['policy_version']) ? $consentDetails['policy_version'] : 'null');
                    } else {
                        $details .= "Target: {$revoke_target}";
                    }
                    $details .= $sessionMsg . ".";

                    if (function_exists('logAdminAction')) {
                        $targetId = ($consentDetails && !empty($consentDetails['mobile']) && $consentDetails['mobile'] !== '-') ? $consentDetails['mobile'] : $revoke_target;
                        
                        logAdminAction(
                            $capsule,
                            $user,
                            'revoke_privacy_consent',
                            $details,
                            'success',
                            'privacy',
                            $targetId
                        );
                    }

                    $data['revocation_message'] = "Consent for user/mobile '{$revoke_target}' has been successfully REVOKED{$sessionMsg}.";
                    $data['revocation_message_type'] = "success";
                } else {
                    $data['revocation_message'] = "No active consent records found matching '{$revoke_target}'.";
                    $data['revocation_message_type'] = "warning";
                }
            } else {
                $data['revocation_message'] = "Please enter a valid Mobile Number, Username, or Consent ID to revoke.";
                $data['revocation_message_type'] = "danger";
            }
        }
    }

    echo $blade->view()->make('admin.privacy-revocations', $data);
} else {
    header('Location: ' . Config::$site_url . 'logout.php');
}
?>