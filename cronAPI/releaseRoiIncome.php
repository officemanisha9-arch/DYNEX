<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../conection.php");
require_once('../User/authIncomeFunction.php');
$d = date("Y-m-d H:i:s");
$todayDate = date("Y-m-d", strtotime($d));
ini_set('memory_limit', '-1');
$hour = date("H");
$currentDate = date('d');

// roi income code start
$queryNo = mysqli_query($con, "SELECT a.member_id,a.packagePrice,a.dueDate,a.summary_id,a.packageId FROM meddolic_user_cashback_income_summary a, meddolic_user_details b WHERE a.dueDate <='$d' AND a.member_id=b.member_id AND a.status = 1 AND b.topupFlag=1 ORDER BY a.summary_id ASC");
while ($valNo = mysqli_fetch_assoc($queryNo)) {
  $memberId = $valNo['member_id'];
  $packagePrice = $valNo['packagePrice'];
  $summary_id = $valNo['summary_id'];
  $dueDate = $valNo['dueDate'];
  $packageId = $valNo['packageId'];
  //recive income percent from package id
  $queryPackage = mysqli_query($con, "SELECT returnRoi FROM meddolic_config_package_type WHERE packageId='$packageId'");
  $valPackage = mysqli_fetch_assoc($queryPackage);
  $dailyPercent = $valPackage['returnRoi'];
  // calculate roi
  $dailyRoi = ($packagePrice * $dailyPercent) / 100;

  //capping start nonworking 
  $checkTotalRoi = mysqli_query($con, "SELECT SUM(incomeAmount) as totalROI FROM meddolic_user_cashback_income_details WHERE member_id='$memberId' AND summary_id='$summary_id'");
  $valTotal = mysqli_fetch_assoc($checkTotalRoi);
  $totalROI = $valTotal['totalROI'] ?? 0;
  $roiCap = $packagePrice * 3; // 300% of package price
  if ($totalROI == $roiCap) {
    mysqli_query($con, "UPDATE meddolic_user_cashback_income_summary SET status=0 WHERE summary_id='$summary_id' AND member_id='$memberId'");
    continue;
  }
  if ($totalROI + $dailyRoi > $roiCap) {
    $dailyRoi = $roiCap - $totalROI;
  }
  //capping code end
  $queryLv = mysqli_query($con, "INSERT INTO meddolic_user_cashback_income_details (`summary_id`,`member_id`,`incomeAmount`,`roiPercent`,`date_time`) VALUES ('$summary_id','$memberId','$dailyRoi','$dailyPercent','$d')");
  $roiIncomeId = $con->insert_id;

  mysqli_query($con, "UPDATE meddolic_user_details SET roiWallet= roiWallet + $dailyRoi WHERE member_id='$memberId'");
  // $nextDueDate = date('Y-m-d H:i:s', strtotime($dueDate . ' +30 Days'));
  $nextDueDate = date('Y-m-d H:i:s', strtotime($dueDate . ' +10 minutes'));

  mysqli_query($con, "UPDATE meddolic_user_cashback_income_summary SET dueDate ='$nextDueDate' WHERE member_id='$memberId'  AND summary_id='$summary_id '");

}

echo "E.O.F";
include("../../close-connection.php");