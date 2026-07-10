<?php
error_reporting(E_ALL ^ E_NOTICE);
include("loginCheck.php");
if (isset($_POST['addRemark'])) {
    $memberId = mysqli_real_escape_string($con, $_POST['memberId']);
    $id = mysqli_real_escape_string($con, $_POST['id']);
    $mainStatus = mysqli_real_escape_string($con, $_POST['mainStatus']);
    $fromDate = $_POST['fromDate'];
    $toDate = $_POST['toDate'];
    $userId = $_POST['userId'];
    $withdrawStatus = mysqli_real_escape_string($con, $_POST['withdrawStatus']);
    $remarks = mysqli_real_escape_string($con, $_POST['remarks']);
    $d = date('Y-m-d H:i:s');

    $queryUpdate = mysqli_query($con, "UPDATE meddolic_user_wallet_withdrawal SET remarks='$remarks',payment_date='$d',released='$withdrawStatus' WHERE id='$id'");

    if ($withdrawStatus == 2) {
        // Fetch both amount and which wallet (ROI/Income) this withdrawal was taken from
        $queryAmount = mysqli_query($con, "SELECT amount, withdrwalIn FROM meddolic_user_wallet_withdrawal WHERE id='$id'");
        $valAmount = mysqli_fetch_assoc($queryAmount);
        $amount = $valAmount['amount'];
        $withdrwalIn = $valAmount['withdrwalIn'];

        // 1 = Roi Wallet, 2 = Income Wallet
        $walletColumn = ($withdrwalIn == 1) ? 'roiWallet' : 'wallet';

        mysqli_query($con, "UPDATE meddolic_user_details SET `$walletColumn`=`$walletColumn`+'$amount' WHERE member_id='$memberId'");
        mysqli_query($con, "INSERT INTO meddolic_user_wallet_statement (`member_id`,`wallet_statement_id`,`deb_cr`,`amount`,`date_time`,`trn_id`) VALUES ('$memberId',11,1,'$amount','$d','$id')");
    }
    if ($queryUpdate) { ?>
        <script>
            alert("Action Taken Successfully!!!");
            window.top.location.href = 'walletWithdrawStatus?user_id=<?= $userId ?>&withdrawStatus=<?= $withdrawStatus ?>&from_date=<?= $fromDate ?>&to_date=<?= $toDate ?>';
        </script>
    <?php } else { ?>
        <script>
            alert("Action Failed. Please Try Again!!!");
            window.top.location.href = 'walletWithdrawStatus?user_id=<?= $userId ?>&withdrawStatus=<?= $withdrawStatus ?>&from_date=<?= $fromDate ?>&to_date=<?= $toDate ?>';
        </script>
    <?php }
} ?>
<?php include("../close-connection.php"); ?>