<?php
include("loginCheck.php");
// require('../PHPMailer/EncrptyModel.php');
require_once("authIncomeFunction.php");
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
		$coin_amount = $_POST['withdrawAmount'];
		$withdrwalIn = $_POST['withdrwalIn'];
		$minimumPayout = $_POST['minimumWithdraw'];
		$paymentId = $_POST['paymentId'];
		$trnPassword = $_POST['trnPassword'];
		$walletAddress = $_POST['walletAddress'];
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
		// if ($topupFlag == 0) { ?>
		//
		<script>
			// 		alert("Your ID is inactive. Withdrawal is not allowed!");
			// 		window.top.location.href = 'walletWithdraw';
			// 	</script>
		// <?php
		// 	exit;
		// }

		//check capping compleate
		$userIncomeGet = userAllIncomeGet($con, $memberId);
		$totalGet = $userIncomeGet->totalGet;
		$cappingLimit = $userIncomeGet->cappingLimit;
		$remainingLimit = $cappingLimit - $totalGet;

		//check capping compleate

		if ($remainingLimit == 0) { ?>
			<script>
				alert("Your capping limit has been reached. Please re-top up to continue withdrawing.");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}


		$queryWithdraw = mysqli_query($con, "SELECT minWithdraw,coinrate FROM meddolic_config_misc_setting");
		$valWithdraw = mysqli_fetch_assoc($queryWithdraw);
		$minimumWithdraw = $valWithdraw['minWithdraw'];
		$coinrate = $valWithdraw['coinrate'];

		$withdraw_amount = $coin_amount / $coinrate;

		if ($withdraw_amount == 0 || $withdraw_amount < 0) { ?>
			<script>
				alert("Invalid Withdraw Amount!!!");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}



		if ($withdraw_amount < $minimumWithdraw) { ?>
			<script>
				alert("The Minimum withdraw amount is $ <?= $minimumWithdraw; ?>");
				history.go(-1);
			</script>
			<?php
			exit;
		}
		if ($withdraw_amount % 10 != 0) { ?>
			<script>
				alert("Invalid withdrawal amount! Please enter an amount that is a multiple of 10.");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}


		$queryOld = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_wallet_withdrawal WHERE member_id='$memberId' AND (released=4 OR released=0)");
		$valOld = mysqli_fetch_array($queryOld);
		if ($valOld[0] >= 1) { ?>
			<script>
				alert("Your Previous Withdraw is in Process!!!");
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
		$queryWallet = mysqli_query($con, "SELECT wallet FROM meddolic_user_details WHERE member_id='$memberId'");
		$valWallet = mysqli_fetch_array($queryWallet);
		$current_wallet = $valWallet[0];
		if ($current_wallet < $withdraw_amount) { ?>
			<script>
				alert("Insufficient Balance in Your Wallet To Withdraw");
				window.top.location.href = 'walletWithdraw';
			</script>
			<?php
			exit;
		}


		if ($withdrwalIn == 2) {

			$queryWallet = mysqli_query($con, "SELECT ifsc,account_no,bankName,branchName FROM meddolic_user_details WHERE member_id='$memberId'");
			$valWallet = mysqli_fetch_array($queryWallet);
			$ifsc = $valWallet['ifsc'];
			$account_number = $valWallet['account_no'];
			$bank = $valWallet['bankName'];
			$account_name = $valWallet['branchName'];
			if (empty($ifsc) || empty($account_number) || empty($bank) || empty($account_name)) { ?>
				<script>
					alert("Please fill in your bank details!");
					window.top.location.href = 'walletWithdraw';
				</script>
				<?php
				exit;
			}
		} else {

			$queryWallet = mysqli_query($con, "SELECT walletAddress FROM meddolic_user_wallet_address_details WHERE payment_id='$paymentId' AND member_id='$memberId'");
			$valWallet = mysqli_fetch_array($queryWallet);
			$walletAddress = $valWallet['walletAddress'];
			if ($walletAddress == '') { ?>
				<script>
					alert("Please Fill Wallet Address!!!");
					window.top.location.href = 'walletWithdraw';
				</script>
				<?php
				exit;
			}
		}

		$orderId = rand(11101, 99999) . $memberId . date('s') . date('h');

		$queryCharge = mysqli_query($con, "SELECT withdrawCharge FROM meddolic_config_misc_setting");
		$valCharge = mysqli_fetch_assoc($queryCharge);
		$withdrawCharge = $valCharge['withdrawCharge'];

		$Charge = $withdraw_amount * $withdrawCharge / 100;

		$netAmount = $withdraw_amount - $Charge;


		$queryIn = mysqli_query($con, "INSERT INTO meddolic_user_wallet_withdrawal (`member_id`,`withdrawal_date`,`date_time`,`amount`,`withdrawCharge`,`netAmount`, `walletAddress`,`orderid`,`paymentId`,`withdrwalIn`) VALUES ('$memberId','$todayDate','$d','$withdraw_amount','$Charge','$netAmount', '$walletAddress','$orderId','$paymentId','$withdrwalIn')");
		$lastWithdraw = $con->insert_id;

		mysqli_query($con, "UPDATE meddolic_user_details SET wallet=wallet-'$withdraw_amount' WHERE member_id='$memberId'");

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