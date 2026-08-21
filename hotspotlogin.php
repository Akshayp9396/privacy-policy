<?php
date_default_timezone_set('Asia/Kolkata');


#
# chilli - ChilliSpot.org. A Wireless LAN Access Point Controller
# Copyright (C) 2003, 2004 Mondru AB.
#
# The contents of this file may be used under the terms of the GNU
# General Public License Version 2, provided that the above copyright
# notice and this permission notice is included in all copies or
# substantial portions of the software.

# Redirects from ChilliSpot daemon:
#
# Redirection when not yet or already authenticated
#   notyet:  ChilliSpot daemon redirects to login page.
#  already: ChilliSpot daemon redirects to success status page.
#
# Response to login:
#   already: Attempt to login when already logged in.
#   failed:  Login failed
#   success: Login succeded
#
# logoff:  Response to a logout
#
#/*
# *********************************************************************************************************
# *
# * Authors:     Liran Tal <liran@enginx.com>
# *
# * daloRADIUS edition - fixed up variable definition through-out the code
# * as well as parted the code for the sake of modularity and ability to
# * to support templates and languages easier.
# * Copyright (C) Enginx and Liran Tal 2007, 2008
# *
# *********************************************************************************************************
# */

// Load database configurations and Capsule securely
include_once "../effispot/vendor/autoload.php";
$user = new UserAccounts;
$capsule = $user->getCapsule();
use Carbon\Carbon;


# Shared secret used to encrypt challenge with. Prevents dictionary attacks.
# You should change this to your own shared secret.
$uamsecret = "testing123";

# Uncomment the following line if you want to use ordinary user-password
# for radius authentication. Must be used together with $uamsecret.
# pap or mschapv2
#$userpassword="pap";
#$userpassword=" ";

# Define your template here
$template_name = "default";
$language = "en";


# Our own path
$loginpath = $_SERVER['PHP_SELF'];

if (empty($template_name))
    $template_name = "default";
if (file_exists("template/" . $template_name)) {
    $template = $template_name;
} else {
    $template = "default";
}

include('util/password.php');




if (isset($_POST['Password']))
    $password = trim($_POST['Password']);
elseif (isset($_GET['Password']))
    $password = trim($_GET['Password']);
else
    $password = "";

if (isset($_POST['challenge']))
    $challenge = $_POST['challenge'];
elseif (isset($_GET['challenge']))
    $challenge = $_GET['challenge'];
else
    $challenge = "";


if (isset($_POST['button']))
    $button = $_POST['button'];
elseif (isset($_GET['button']))
    $button = $_GET['button'];
else
    $button = "";


if (isset($_POST['logout']))
    $logout = $_POST['logout'];
elseif (isset($_GET['logout']))
    $logout = $_GET['logout'];
else
    $logout = "";


if (isset($_POST['prelogin']))
    $prelogin = $_POST['prelogin'];
elseif (isset($_GET['prelogin']))
    $prelogin = $_GET['prelogin'];
else
    $prelogin = "";


if (isset($_POST['res']))
    $res = $_POST['res'];
elseif (isset($_GET['res']))
    $res = $_GET['res'];
else
    $res = "";


if (isset($_POST['uamip']))
    $uamip = $_POST['uamip'];
elseif (isset($_GET['uamip']))
    $uamip = $_GET['uamip'];
else
    $uamip = "";


if (isset($_POST['uamport']))
    $uamport = $_POST['uamport'];
elseif (isset($_GET['uamport']))
    $uamport = $_GET['uamport'];
else
    $uamport = "";


if (isset($_POST['userurl']))
    $userurl = $_POST['userurl'];
elseif (isset($_GET['userurl']))
    $userurl = $_GET['userurl'];
else
    $userurl = "";


if (isset($_POST['timeleft']))
    $timeleft = $_POST['timeleft'];
elseif (isset($_GET['timeleft']))
    $timeleft = $_GET['timeleft'];
else
    $timeleft = "";


if (isset($_POST['redirurl']))
    $redirurl = $_POST['redirurl'];
elseif (isset($_GET['redirurl']))
    $redirurl = $_GET['redirurl'];
else
    $redirurl = "";
// privacy policy
if (isset($_POST['mac']))
    $mac = $_POST['mac'];
elseif (isset($_GET['mac']))
    $mac = $_GET['mac'];
elseif (isset($_POST['uammac']))
    $mac = $_POST['uammac'];
elseif (isset($_GET['uammac']))
    $mac = $_GET['uammac'];
elseif (isset($_POST['calling']))
    $mac = $_POST['calling'];
elseif (isset($_GET['calling']))
    $mac = $_GET['calling'];
else
    $mac = "";

if (isset($_POST['ip']))
    $userip = $_POST['ip'];
elseif (isset($_GET['ip']))
    $userip = $_GET['ip'];
elseif (isset($_POST['userip']))
    $userip = $_POST['userip'];
elseif (isset($_GET['userip']))
    $userip = $_GET['userip'];
elseif (isset($_POST['clientip']))
    $userip = $_POST['clientip'];
elseif (isset($_GET['clientip']))
    $userip = $_GET['clientip'];
else
    $userip = "";
// end privacy policy
if (isset($_POST['login-type']))
    $logintype = $_POST['login-type'];
elseif (isset($_GET['login-type']))
    $logintype = $_GET['login-type'];


if (isset($_POST['login-type'])) {
    $logintype = $_POST['login-type'];
} elseif (isset($_GET['login-type'])) {
    $logintype = $_GET['login-type'];
}

if (isset($logintype) && $logintype == 'coupon') {
    $username = (isset($_POST['couponCode'])) ? trim($_POST['couponCode']) : (isset($_GET['couponCode']) ? trim($_GET['couponCode']) : "");

    $password = $username;
} else {
    $username = (isset($_POST['UserName'])) ? trim($_POST['UserName']) : (isset($_GET['UserName']) ? trim($_GET['UserName']) : "");
}


if (isset($_POST['sbt-signup'])) {

    // Fetch  Plan Name AND the Reset Hours 
    $activePlan = $capsule::table('couponplans')->where('is_guest_active', 1)->first();

    if ($activePlan) {
        $commonPlan = is_array($activePlan) ? $activePlan['planname'] : $activePlan->planname;
        $resetGap = is_array($activePlan) ? $activePlan['reset_hours'] : $activePlan->reset_hours;
    } else {
        header("Location: " . $loginpath . "?res=failed&reason=no_active_plan&uamip=$uamip&uamport=$uamport");
        exit;
    }


    $name = $_POST['signup_name'];
    $mobile = $_POST['signup_mobile'];

    // validation for mobile number
    if (!preg_match('/^[0-9]{10}$/', $_POST['signup_mobile'])) {
        header("Location: " . $loginpath . "?res=failed&reason=invalid_mobile&uamip=$uamip&uamport=$uamport");
        exit;
    }

    // validation for name
    if (!preg_match('/^[a-zA-Z\s]+$/', $_POST['signup_name'])) {
        header("Location: " . $loginpath . "?res=failed&reason=invalid_name&uamip=$uamip&uamport=$uamport");
        exit;
    }




    // limit checks 
    $lastLogin = $capsule::table('userinfo as u')
        ->join('radacct as a', 'u.username', '=', 'a.username')
        ->where('u.mobilephone', $mobile)
        ->orderBy('a.acctstarttime', 'desc')
        ->select('a.acctstarttime')
        ->first();

    if ($lastLogin) {
        $acctstarttime = is_array($lastLogin) ? $lastLogin['acctstarttime'] : $lastLogin->acctstarttime;
        // Time Calculations
        $lastLoginTS = strtotime($acctstarttime);
        $currentTimeTS = time();
        $elapsedHours = ($currentTimeTS - $lastLoginTS) / 3600;
        $isSameDay = (date('Y-m-d', $lastLoginTS) == date('Y-m-d', $currentTimeTS));

        // Check if the last login was TODAY
        if ($isSameDay) {
            // Same day reset gap check
            if ($elapsedHours < $resetGap) {
                header("Location: " . $loginpath . "?res=failed&reason=limit_reached&type=reset_gap&uamip=$uamip&uamport=$uamport");
                exit;
            }
        }
    }


    // --- PENDING APPROVAL LOGIC ---

    // 1. expire any requests older than 10 minutes
    $capsule::table('pending_approvals')
        ->where('status', 'pending')
        ->where('requested_at', '<', Carbon::now('Asia/Kolkata')->subMinutes(10))
        ->update([
            'status' => 'expired',
            'action_at' => Carbon::now('Asia/Kolkata')
        ]);

    // 2. Check pending request for this number to avoid duplicates
    $hasPending = $capsule::table('pending_approvals')
        ->where('mobile', $mobile)
        ->where('status', 'pending')
        ->exists();

    if (!$hasPending) {
        $capsule::table('pending_approvals')->insert([
            'name' => $name,
            'mobile' => $mobile,
            'status' => 'pending',
            'requested_at' => Carbon::now('Asia/Kolkata')
        ]);
    }

    header("Location: " . $loginpath . "?res=notyet&login-type=coupon&signup=waiting&mobile=$mobile" .
    // "&uamip=$uamip&uamport=$uamport&challenge=$challenge&userurl=" . urlencode($userurl)); 
    
    //  privacy policy 
        "&uamip=$uamip&uamport=$uamport&mac=" . urlencode($mac) . "&ip=" . urlencode($userip) . "&challenge=$challenge&userurl=" . urlencode($userurl));
        //privacy policy end
    exit;

    /* --- OLD OTP CREATION & REUSE LOGIC  ---
    $otp = "";
    $isNewOtp = true;

    // Check OTP created within the last 10 minutes
    $stmtReuse = $conn->prepare("
        SELECT c.username, UNIX_TIMESTAMP(c.creation_time) as created_at 
        FROM userinfo u 
        JOIN radcheck c ON u.username = c.username 
        WHERE u.mobilephone = ? AND u.creationby = 'Self-Signup' 
        ORDER BY c.creation_time DESC LIMIT 1
    ");
    $stmtReuse->bind_param("s", $mobile);
    $stmtReuse->execute();
    $reuseResult = $stmtReuse->get_result();

    if ($reuseRow = $reuseResult->fetch_assoc()) {
        // We reuse the OTP if it hasn't expired yet 
        if ((time() - $reuseRow['created_at']) <= 600) {
            $otp = $reuseRow['username'];
            $isNewOtp = false;
        }
    }


    if ($isNewOtp) {

        $otp = rand(100000, 999999);

        // Clear ONLY the login tables (So the NEW user can log in)
        // We do NOT delete from userinfo because we want to keep your historical reports accurate.
        $conn->query("DELETE FROM radcheck WHERE username = '$otp'");
        $conn->query("DELETE FROM radusergroup WHERE username = '$otp'");

        $stmtAuth = $conn->prepare("INSERT INTO radcheck (username, attribute, op, value, creation_time) VALUES (?, 'Auth-Type', ':=', 'Accept', NOW())");
        $stmtAuth->bind_param("s", $otp);
        $stmtAuth->execute();

        $stmt2 = $conn->prepare("INSERT INTO radusergroup (username, groupname, priority) VALUES (?, ?, 0)");
        $stmt2->bind_param("ss", $otp, $commonPlan);
        if (!$stmt2->execute()) {
            error_log("PLAN ATTACH FAIL (radusergroup): " . $stmt2->error);
        }


        $creationSource = "Self-Signup";
        $stmt3 = $conn->prepare("INSERT INTO userinfo (username, firstname, mobilephone, creationdate, creationby) VALUES (?, ?, ?, NOW(), ?)");
        $stmt3->bind_param("ssss", $otp, $name, $mobile, $creationSource);
        $stmt3->execute();
    }









    // 4. Send SMS via Kaleyra API
    $smsMsg = "Your OTP for \" Connect\" Wi-Fi is " . $otp . ". For security reasons, do not share it with anyone.Rajagiri Hospital.";

    $apiKey = "";
    $url = "";

    $data = [
        "to" => "+91" . $mobile,
        "sender" => "",
        "body" => $smsMsg,
        "type" => "OTP",
        "template_id" => ""
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "api-key: $apiKey",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $conn->close();
    // header("Location: " . $loginpath . "?res=notyet&login-type=coupon&signup=success" . 
    //        "&uamip=$uamip&uamport=$uamport&challenge=$challenge&userurl=".urlencode($userurl));

    header("Location: " . $loginpath . "?res=notyet&login-type=coupon&signup=new" .
        "&uamip=$uamip&uamport=$uamport&challenge=$challenge&userurl=" . urlencode($userurl));
    exit;
    */
}




if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    // Resend Password (IP Login / UHID)
    if ($_GET['action'] == 'resend_password') {
        $uhid = $_GET['uhid'];

        // Find the most recent record for this UHID
        $row = $capsule::table('userinfo')
            ->where('username', $uhid)
            ->orderBy('creationdate', 'desc')
            ->first();

        if ($row) {
            $otp = is_array($row) ? $row['username'] : $row->username;
            $mobile = is_array($row) ? $row['mobilephone'] : $row->mobilephone;

            // Send SMS via Kaleyra API
            $smsMsg = "Your OTP for \" Connect\" Wi-Fi is " . $otp . ". For security reasons, do not share it with anyone. .";

            $apiKey = "";
            $url = "";

            $data = [
                "to" => "+91" . $mobile,
                "sender" => "",
                "body" => $smsMsg,
                "type" => "OTP",
                "template_id" => ""
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "api-key: $apiKey",
                "Content-Type: application/json"
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    }

    // Check Approval Status -- op approval
    if ($_GET['action'] == 'check_approval') {
        $mobile = $_GET['mobile'];

        // Find the most recent request for this mobile number
        $row = $capsule::table('pending_approvals')
            ->where('mobile', $mobile)
            ->orderBy('requested_at', 'desc')
            ->first();

        if ($row) {
            $status = is_array($row) ? $row['status'] : $row->status;
            echo json_encode(['success' => true, 'status' => $status]);
        } else {
            echo json_encode(['success' => true, 'status' => 'not_found']);
        }
    }

    exit;
}

include('lang/main.php');

/* if SSL was not used show an error */
if (!($_SERVER['HTTPS'] == 'on')) {
    include('hotspotlogin-nonssl.php');
    exit(0);
}



// --- START of 10-MINUTE EXPIRY CHECK ---
if ($button == 'Login' && !empty($username)) {
    // 1. Check if this OTP has ALREADY logged in today
    $loginsCount = $capsule::table('radacct')
        ->where('username', $username)
        ->where('acctstarttime', '>=', Carbon::today())
        ->count();
    $alreadyLoggedIn = ($loginsCount > 0);

    // 2. Check creation time for Self-Signup users
    $row = $capsule::table('radcheck as c')
        ->join('userinfo as u', 'c.username', '=', 'u.username')
        ->where('c.username', $username)
        ->where('u.creationby', 'Self-Signup')
        ->selectRaw('TIMESTAMPDIFF(SECOND, c.creation_time, NOW()) as elapsed_sec')
        ->first();

    if ($row) {
        $elapsedSec = is_array($row) ? $row['elapsed_sec'] : $row->elapsed_sec;

        // Only enforce 10-min limit if they HAVE NOT logged in yet
        if (!$alreadyLoggedIn && $elapsedSec > 600) {
            header("Location: " . $loginpath . "?res=failed&reason=otp_expired&uamip=$uamip&uamport=$uamport");
            exit;
        }
    }
}
// --- END of 10-MINUTE EXPIRY CHECK ---




(isset($_GET['reply'])) ? $reply = $_GET['reply'] : $reply = "";

$userurldecode = $userurl;
$redirurldecode = $redirurl;

# If attempt to login
if ($button == 'Login') {

    // DPDP Privacy Policy - Backend Audit Logging
    try {
        // Fetch active policy version
        $activePolicy = $capsule::table('privacy_policy_versions')
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->first();

        $policyVersion = $activePolicy ? (is_array($activePolicy) ? $activePolicy['version_code'] : $activePolicy->version_code) : 'V1.0';

        // Retrieve user info for mobile number & auth method classification
        $mobile = null;
        $authMethod = 'Username/Password';

        if (isset($logintype) && $logintype == 'coupon') {
            $userInfo = $capsule::table('userinfo')->where('username', $username)->first();
            if ($userInfo) {
                $mobile = is_array($userInfo) ? $userInfo['mobilephone'] : $userInfo->mobilephone;
                $creationBy = is_array($userInfo) ? $userInfo['creationby'] : $userInfo->creationby;
                $authMethod = ($creationBy === 'Self-Signup') ? 'OTP' : 'Coupon';
            } else {
                $authMethod = 'Coupon';
            }
        } else {
            $userInfo = $capsule::table('userinfo')->where('username', $username)->first();
            if ($userInfo) {
                $mobile = is_array($userInfo) ? $userInfo['mobilephone'] : $userInfo->mobilephone;
            }
            $authMethod = 'Username/Password';
        }

        // Parse Device MAC address from request parameters
        $macAddr = !empty($mac) ? $mac : (!empty($_REQUEST['mac']) ? $_REQUEST['mac'] : (!empty($_REQUEST['uammac']) ? $_REQUEST['uammac'] : (!empty($_REQUEST['calling']) ? $_REQUEST['calling'] : null)));

        // Parse Device IP address from request parameters
        $deviceIp = !empty($userip) ? $userip : (!empty($uamip) ? $uamip : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null));

        // Record immutable consent log entry
        $insertedId = $capsule::table('privacy_consent_logs')->insertGetId([
            'consent_id' => 'PENDING_' . uniqid(),
            'accepted_at' => Carbon::now('Asia/Kolkata'),
            'policy_version' => $policyVersion,
            'username' => $username,
            'mobile' => $mobile,
            'mac_address' => $macAddr,
            'auth_method' => $authMethod,
            'status' => 'Accepted',
            'ip_address' => $deviceIp,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null
        ]);

        // Format clean sequential consent_id (e.g. C100001, C100002)
        $formattedConsentId = 'C' . (100000 + $insertedId);
        $capsule::table('privacy_consent_logs')
            ->where('id', $insertedId)
            ->update(['consent_id' => $formattedConsentId]);
    } catch (\Exception $e) {

    }
    // end - DPDP Privacy Policy - Backend Audit Logging


    $hexchal = pack("H32", $challenge);
    if ($uamsecret) {
        $newchal = pack("H*", md5($hexchal . $uamsecret));
    } else {
        $newchal = $hexchal;
    }
    $newpwd = pack("a32", $password);

    $response = md5("\0" . $password . $newchal);
    $pappassword = implode("", unpack("H32", ($newpwd ^ $newchal)));


    //$pappassword = getEncryptedPasswordPAP($password, $uamsecret, $challenge);
    //$response = getEncryptedPasswordOther($password, $uamsecret, $challenge);

    echo "<!doctype html>
    <html lang=\"en\">
    <head>
    <!-- Required meta tags -->
    <meta charset=\"utf-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1, shrink-to-fit=no\">
    
  <title>$title</title>
  <meta http-equiv=\"Cache-control\" content=\"no-cache\">
  <meta http-equiv=\"Pragma\" content=\"no-cache\">
  <meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />
  <link rel=\"stylesheet\" href=\"css/bootstrap.min.css\">"
    ;

    if (file_exists("template/" . $template . "/css/style.css")) {
        echo "<link href=\"template/" . $template . "/css/style.css\" rel=\"stylesheet\" type=\"text/css\" />";
    }

    if (isset($uamsecret) && isset($userpassword) && $userpassword == "pap") {
        $login_url = "http://$uamip:$uamport/login?username=$username&password=$pappassword";
    } else {
        $login_url = "http://$uamip:$uamport/login?username=$username&response=$response&userurl=$userurl";
    }



    echo "  <meta http-equiv=\"refresh\" content=\"0;url=$login_url\">";

    echo "</head>";
    echo "<body>";

    include('template/' . $template . '/loggingin.php');

    echo "</body>";
    echo "</html>";

    echo "
<!--
<?xml version=\"1.0\" encoding=\"UTF-8\"?>
<WISPAccessGatewayParam 
  xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\"
  xsi:noNamespaceSchemaLocation=\"http://www.acmewisp.com/WISPAccessGatewayParam.xsd\">
<AuthenticationReply>
<MessageType>120</MessageType>
<ResponseCode>201</ResponseCode>
";
    if (isset($uamsecret) && isset($userpassword) && $userpassword == "pap") {
        echo "<LoginResultsURL>http://$uamip:$uamport/login?username=$username&password=$pappassword</LoginResultsURL>";
    } else {
        echo "<LoginResultsURL>http://$uamip:$uamport/login?username=$username&response=$response&userurl=$userurl</LoginResultsURL>";
    }
    echo "</AuthenticationReply> 
</WISPAccessGatewayParam>
-->
";

    exit(0);
}

switch ($res) {
    case 'success':
        $result = 1;
        break; // If login successful
    case 'failed':
        $result = 2;
        break; // If login failed
    case 'logoff':
        $result = 3;
        break; // If logout successful
    case 'already':
        $result = 4;
        break; // If tried to login while already logged in
    case 'notyet':
        $result = 5;
        break; // If not logged in yet
    case 'smartclient':
        $result = 6;
        break; // If login from smart client
    case 'popup1':
        $result = 11;
        break; // If requested a logging in pop up window
    case 'popup2':
        $result = 12;
        break; // If requested a success pop up window
    case 'popup3':
        $result = 13;
        break; // If requested a logout pop up window
    default:
        $result = 0; // Default: It was not a form request
}

# HTML5 doctype
echo "<!doctype html>
<html lang=\"en\">
<head>
    <!-- Required meta tags -->
    <meta charset=\"utf-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1, shrink-to-fit=no\">


  <title>$title</title>
  <meta http-equiv=\"Cache-control\" content=\"no-cache\">
  <meta http-equiv=\"Pragma\" content=\"no-cache\">
  <meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />
  <link rel=\"stylesheet\" href=\"css/bootstrap.min.css\" integrity=\"sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm\" crossorigin=\"anonymous\">
  
  ";

if (file_exists("template/" . $template . "/css/style.css")) {
    echo "<link href=\"template/" . $template . "/css/style.css\" rel=\"stylesheet\" type=\"text/css\" />";
}

if (file_exists("template/" . $template . "/js/style.js")) {
    echo "<script src=\"template/" . $template . "/js/style.js\" ></script>";
}

echo "<script language=\"javascript\">";
include('js/hotspotlogin.js');
echo "</script>";

echo "</head>";
echo "<body onBlur = 'javascript:doOnBlur($result)' style=\"background: url('backdrop.jpg');background-size: 100% 125%;background-repeat: no-repeat;background-attachment:fixed;background-size:cover;background-position:center;\" >";
if ($result == 2) {
    include('template/' . $template . '/login-failed-notification.php');
}

if ($result == 2 || $result == 5) {
    // DPDP Active Policy Retrieval for Dynamic Modal
    try {
        $activePolicyData = $capsule::table('privacy_policy_versions')
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->first();
        $currentPolicyVersion = $activePolicyData ? (is_array($activePolicyData) ? $activePolicyData['version_code'] : $activePolicyData->version_code) : 'V1.0';
        $currentPolicyTitle = $activePolicyData ? (is_array($activePolicyData) ? $activePolicyData['title'] : $activePolicyData->title) : 'Guest Wi-Fi Privacy Policy & Data Terms';
        $currentPolicyContent = $activePolicyData ? (is_array($activePolicyData) ? $activePolicyData['content'] : $activePolicyData->content) : null;
    } catch (\Exception $e) {
        $currentPolicyVersion = 'V1.0';
        $currentPolicyTitle = 'Guest Wi-Fi Privacy Policy & Data Terms';
        $currentPolicyContent = null;
    }

    include('template/' . $template . '/loginform-header.php');
    include('template/' . $template . '/loginform-login.php');
    include('template/' . $template . '/loginform-footer.php');
}

if ($result == 1) {
    include('template/' . $template . '/login-successful.php');
}

if (($result == 4) || ($result == 12)) {
    include('template/' . $template . '/logoff.php');
}


if ($result == 11) {
    include('template/' . $template . '/loggingin-popup.php');
}


if (($result == 3) || ($result == 13)) {
    include('template/' . $template . '/prelogin.php');
}

echo "<script src=\"js/jquery-3.2.1.slim.min.js\"></script>";
echo "<script src=\"js/popper.min.js\"></script>";
echo "<script src=\"js/bootstrap.min.js\"></script>";
?>