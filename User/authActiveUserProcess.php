<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once("loginCheck.php");
require_once("authIncomeFunction.php");
if (isset($_POST['upgradeNow'])) {

    $queryAccess = mysqli_query($con, "SELECT member_id FROM meddolic_user_details  WHERE user_id='{$_SESSION['member_user_id']}'");
    $valAccess = mysqli_fetch_assoc($queryAccess);
    if (!$valAccess) {
        echo "<script>
        alert('Invalid session. Please log in again.'); window.top.location.href='LoginAuth';
        </script>";
        exit;
    }

    $loginMemberId = $valAccess['member_id'];
    $user_id1 = $_POST['sponser_id'];
    $investAmount = $_POST['investAmount'];
    $packageId = $_POST['packageId'];
    $d = date("Y-m-d H:i:s");
    $todayDate = date("Y-m-d");

    $queryNew = mysqli_query($con, "SELECT member_id FROM meddolic_user_details WHERE user_id='$user_id1' AND userType=2 AND acctStatus=1");
    if (!mysqli_num_rows($queryNew)) { ?>
<script>
alert("Invalid User Id!!!");
window.top.location.href = "authActiveUser";
</script>
<?php
        exit;
    }

    $queryWallet = mysqli_query($con, "SELECT fundWallet FROM meddolic_user_details WHERE member_id='$loginMemberId'");
    $valWallet = mysqli_fetch_array($queryWallet);
    $currentWallet = $valWallet[0];
    if ($currentWallet <= 0) { ?>
<script>
alert("Insufficient Balance in Wallet to Purchase");
window.top.location.href = "authActiveUser";
</script>
<?php
        exit;
    }
    if ($currentWallet < $investAmount || 0 >= $investAmount) { ?>
<script>
alert("Insufficient Balance in Wallet to Purchase");
window.top.location.href = "authActiveUser";
</script>
<?php
        exit;
    }



    $queryDetail = mysqli_query($con, "SELECT a.member_id,a.sponser_id,a.topupFlag,a.rewardRank,a.userType,b.activationDate AS spActDate,b.topupFlag AS sponserTop FROM meddolic_user_details a, meddolic_user_details b WHERE a.user_id='$user_id1' AND a.sponser_id=b.member_id");
    $valDetail = mysqli_fetch_assoc($queryDetail);
    $memberId = $valDetail['member_id'];
    $sponserId = $valDetail['sponser_id'];
    $topupFlag = $valDetail['topupFlag'];
    $spActDate = $valDetail['spActDate'];
    $sponserTop = $valDetail['sponserTop'];
    $userType = $valDetail['userType'];
    $rewardRank = $valDetail['rewardRank'];
    $nextRank = $rewardRank + 1;


    // Activation & Update Code Starts//
    if ($topupFlag == 0) {
        mysqli_query($con, "UPDATE meddolic_user_details SET topupFlag=1,activationDate='$d' WHERE member_id='$memberId'");
        mysqli_query($con, "UPDATE meddolic_user_child_ids SET topup_status=1,topup_date='$d' WHERE child_id='$memberId'");

    }

    $queryIn = mysqli_query($con, "INSERT INTO meddolic_user_activation_details (`member_id`,`sponser_id`,`investPrice`,`date_time`,`purchaseType`,`activate_by`) VALUES ('$memberId','$sponserId','$investAmount','$d',1,'$loginMemberId')");
    $purchaseId = $con->insert_id;

    mysqli_query($con, "UPDATE meddolic_user_details SET fundWallet=fundWallet-'$investAmount' WHERE member_id='$loginMemberId'");

    mysqli_query($con, "INSERT INTO meddolic_user_wallet_statement (`member_id`,`wallet_statement_id`,`deb_cr`,`amount`,`date_time`)VALUES('$loginMemberId',8,1,'$investAmount','$d')");
    //Activation & Update Code Ends//

    $dueDate = date('Y-m-d H:i:s', strtotime($d . ' +10  minutes'));
    // $dueDate = date('Y-m-d H:i:s', strtotime($d . ' +30  Day'));
    $queryIn = mysqli_query($con, "INSERT INTO meddolic_user_cashback_income_summary(`member_id`,`packagePrice`,`date_time`, `dueDate`,`packageId`,`status`) VALUES ('$memberId','$investAmount','$d','$dueDate','$packageId',1)");
    //cashback income code end

    //level income code start
    releaseLevelIncome($con, $memberId, $packageId, $investAmount, $sponserTop, $userType, $d);
    //level income code end

    //reward income code start
    if ($nextRank <= 10) {
        $queryCo = mysqli_query($con, "SELECT rewardId,rewardIncome,business FROM meddolic_config_rank_income WHERE rewardId='$nextRank'");
        $valCo = mysqli_fetch_assoc($queryCo);
        $newRewardId = $valCo['rewardId'];
        $rewardIncome = $valCo['rewardIncome'];
        $business = $valCo['business'];

        releaseRewardIncome($con, $memberId, $newRewardId, $rewardIncome, $business, $d);
    }
    relayRewardLoop($con, $memberId, $d);

    //reward income code end

    //Carry Update Code Starts//
    childEntry($con, $memberId, $d, $loginMemberId);
    //Carry Update Code Ends
    $matchingIncome = 10;
    // Pair Check Send Code Ends//
    checkPair($con, $memberId, $d, $matchingIncome, $todayDate);
    function relayLoop($con, $memberId, $d, $matchingIncome, $todayDate)
    {
        $query_main = mysqli_query($con, "SELECT a.placeholderId,b.topupFlag FROM meddolic_user_details a, meddolic_user_details b WHERE a.member_id='$memberId' AND a.placeholderId=b.member_id");
        $val_main = mysqli_fetch_array($query_main);
        $parentId = $val_main[0];
        $topupFlag = $val_main[1];
        while ($parentId) {
            if ($topupFlag == 1) {
                checkPair($con, $parentId, $d, $matchingIncome, $todayDate);
            }
            $queryMain = mysqli_query($con, "SELECT a.placeholderId,b.topupFlag FROM meddolic_user_details a, meddolic_user_details b WHERE a.member_id='$parentId' AND a.placeholderId=b.member_id");
            $valMain = mysqli_fetch_array($queryMain);
            $parentId = $valMain[0];
            $topupFlag = $valMain[1];
        }
    }
    relayLoop($con, $memberId, $d, $matchingIncome, $todayDate);
    //Pair Check Send Code Ends//


    echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script>
       window.onload = function () {

            Swal.fire({
        title: "Congratulations!",
        text: "Package Purchased Successfully!!!",
        icon: "success",
        confirmButtonText: "OK"
    }).then(function(result) {

                if (result.isConfirmed) {
            window.top.location.href = "authActiveUser.php";
        }

            });

        };
</script>';

}
?>
<?php require_once("../close-connection.php"); ?>