<?php
include("loginCheck.php");
// require('../PHPMailer/EncrptyModel.php');
if (isset($_POST['walletWithdraw'])) {
	$newToken = $_SESSION['withdrawTokenSet'];
	$goodFile = mysqli_real_escape_string($con, $_POST['goodFile']);
	if ($goodFile == $newToken) {
		$queryAccess = mysqli_query($con, "SELECT member_id,topupFlag FROM meddolic_user_details 
    WHERE user_id='{$_SESSION['member_user_id']}'");
		$valAccess = mysqli_fetch_array($queryAccess);
		if (!$valAccess) {
			echo "<script>alert('Invalid session. Please log in again.'); window.top.location.href='LoginAuth';</script>";
			exit;
		}
		$memberId = $valAccess['member_id'];
		$topupFlag = $valAccess['topupFlag'];
		$withdraw_amount = $_POST['withdrawAmount'];
		$minimumPayout = $_POST['minimumWithdraw'];
		$paymentId = $_POST['paymentId'];
		$walletType = $_POST['walletType']; // 1 = Roi Wallet, 2 = Income Wallet
		$trnPassword = $_POST['trnPassword'];
		$d = date("Y-m-d H:i:s");
		$todayDate = date('Y-m-d');
		$todayDay = date('l'); // Get current day name

		// $otp = md5($_POST['WidralOtp']);
		// $sessionOtp = $_SESSION['walletWidOtp'];
		// // Remove it from session


		// if ($otp != $sessionOtp) {
		// 	 ?>
		//
		<script>
			// 		alert("Incorrect OTP");
			// 		history.go(-1);
			// 	</script>
		// <?php
		// 	unset($_SESSION['walletWidOtp']);
		// 	exit;
		// }

		if ($withdraw_amount == 0 || $withdraw_amount < 0) { ?>
			<script>
				alert("Invalid Withdraw Amount!!!");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}

		// Validate walletType is one of the allowed values
		if ($walletType != 1 && $walletType != 2) { ?>
			<script>
				alert("Please Select a Valid Wallet!!!");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}

		$queryWithdraw = mysqli_query($con, "SELECT minWithdraw FROM meddolic_config_misc_setting");
		$valWithdraw = mysqli_fetch_assoc($queryWithdraw);
		$minimumWithdraw = $valWithdraw['minWithdraw'];
		if ($withdraw_amount < $minimumWithdraw) { ?>
			<script>
				alert("The Minimum withdraw amount is $ <?= $minimumWithdraw; ?>");
				history.go(-1);
			</script>
			<?php
			exit;
		}

		$queryCheck = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_details WHERE member_id='$memberId' AND trnPassword='$trnPassword'");
		$valCheck = mysqli_fetch_array($queryCheck);
		if ($valCheck[0] == 0) { ?>
			<script>
				alert("Incorrect Transaction Password!!!");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}

		// $result=mysqli_query($con,"SELECT COUNT(1) FROM meddolic_user_wallet_withdrawal_crypto WHERE member_id='$memberId' AND CAST(withdrawal_date AS date)='$todayDate' AND (released=1 OR released=0)");
		// $val=mysqli_fetch_array($result);
		// if($val[0]>=1){ 
		?>
		//
		<script>
			// 		alert("The Maximun Withdraw Limit Reached today");
			// 		window.top.location.href='walletWithdraw';
			// 	
		</script>
		// <?php
		// 	exit;
		// }

		// ── Pick the correct wallet column based on walletType ──
		// 1 = Roi Wallet, 2 = Income Wallet
		$walletColumn = ($walletType == 1) ? 'roiWallet' : 'wallet';

		$queryWallet = mysqli_query($con, "SELECT `$walletColumn` FROM meddolic_user_details WHERE member_id='$memberId'");
		$valWallet = mysqli_fetch_array($queryWallet);
		$current_wallet = $valWallet[0];

		if ($current_wallet < $withdraw_amount) {
			$walletLabel = ($walletType == 1) ? 'Roi Wallet' : 'Income Wallet'; ?>
			<script>
				alert("Insufficient Balance in Your <?= $walletLabel; ?> To Withdraw");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}

		$queryWalletAddr = mysqli_query($con, "SELECT walletAddress FROM meddolic_user_wallet_address_details WHERE payment_id='$paymentId' AND member_id='$memberId'");
		$valWalletAddr = mysqli_fetch_array($queryWalletAddr);
		$walletAddress = $valWalletAddr['walletAddress'];
		if ($walletAddress == '') { ?>
			<script>
				alert("Please Fill Wallet Address!!!");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}

		$orderId = rand(11101, 99999) . $memberId . date('s') . date('h');

		$queryCharge = mysqli_query($con, "SELECT withdrawCharge FROM meddolic_config_misc_setting");
		$valCharge = mysqli_fetch_assoc($queryCharge);
		$withdrawCharge = $valCharge['withdrawCharge'];

		$Charge = $withdraw_amount * $withdrawCharge / 100;

		$netAmount = $withdraw_amount - $Charge;

		$queryIn = mysqli_query($con, "INSERT INTO meddolic_user_wallet_withdrawal (`member_id`,`withdrawal_date`,`date_time`,`amount`,`withdrawCharge`,`netAmount`, `walletAddress`,`orderid`,`paymentId`,`walletType`) VALUES ('$memberId','$todayDate','$d','$withdraw_amount','$Charge','$netAmount', '$walletAddress','$orderId','$paymentId','$walletType')");
		$lastWithdraw = $con->insert_id;

		// Deduct from the correct wallet column only
		mysqli_query($con, "UPDATE meddolic_user_details SET `$walletColumn`=`$walletColumn`-'$withdraw_amount' WHERE member_id='$memberId'");

		mysqli_query($con, "INSERT INTO meddolic_user_wallet_statement (`member_id`,`wallet_statement_id`,`deb_cr`,`amount`,`date_time`,`trn_id`) VALUES ('$memberId',10,1,'$withdraw_amount','$d','$lastWithdraw')"); ?>
		<script>
			alert("Wallet Withdraw Successfully");
			window.top.location.href = "walletWithdraw";
		</script>
	<?php } else { ?>
		<script>
			alert('Your Session Expired.Please re Submit your Request Again');
			window.top.location.href = 'walletWithdraw';
		</script>
	<?php }
} ?>
<?php include("../close-connection.php"); ?>