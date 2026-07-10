<?php
//Wallet Add & Statement Add Code Starts//
function incomeEntry($con, $memberId, $trnId, $incomeAmount, $statementId, $d)
{
  mysqli_query($con, "INSERT INTO meddolic_user_wallet_statement (`member_id`,`wallet_statement_id`,`deb_cr`,`amount`,`date_time`,`trn_id`) VALUES ('$memberId','$statementId',2,'$incomeAmount','$d','$trnId')");
  mysqli_query($con, "UPDATE meddolic_user_details SET wallet=wallet+'$incomeAmount' WHERE member_id='$memberId'");
}
//Wallet Add & Statement Add Code Ends//

//Capping limit code start working code start
function userAllIncomeGet($con, $memberId, $d)
{
  $cappingLimit = 1500;
  $currentDate = date('Y-m-d', strtotime($d));
  $queryAll = mysqli_query($con, "SELECT
       (SELECT SUM(levelIncome) FROM meddolic_user_level_income WHERE memberId='$memberId' AND DATE(dateTime)='$currentDate' ) AS levelIncome,
       (SELECT SUM(referralIncome) FROM meddolic_user_sponsor_income WHERE memberId='$memberId' AND releaseStatus=1 AND DATE(dateTime)='$currentDate' ) AS directIncome,
        (SELECT SUM(rewardIncome) FROM meddolic_user_rank_income WHERE memberId='$memberId' AND rewardStatus=1 AND DATE(dateTime)='$currentDate') AS rewardIncome");
  $valAll = mysqli_fetch_assoc($queryAll);
  $level = $valAll['levelIncome'];
  $directIncome = $valAll['directIncome'];
  $rewardIncome = $valAll['rewardIncome'];
  $totalGet = $level + $directIncome + $rewardIncome;
  $newObj = new stdClass;
  $newObj->totalGet = $totalGet;
  $newObj->cappingLimit = $cappingLimit;
  return $newObj;
}
//Capping limit code start working code start

//=========================================================================================
// reffrel Income code
function releaseReferralIncome($con, $sponserId, $sponserTop, $memberId, $packagePrice, $packageId, $userType, $d)
{

  if ($sponserTop == 1 && $userType == 2) {
    $queryConfig = mysqli_query($con, 'SELECT directPercent  FROM meddolic_config_misc_setting');
    $valConfig = mysqli_fetch_assoc($queryConfig);
    $directPercent = $valConfig['directPercent'];
    $incomeAmount = $packagePrice * $directPercent / 100;
    //capping start 
    $userIncomeGet = userAllIncomeGet($con, $sponserId, $d);
    $totalGet = $userIncomeGet->totalGet;
    $cappingLimit = $userIncomeGet->cappingLimit;
    $totalFinal = $totalGet + $incomeAmount;
    if ($totalFinal >= $cappingLimit) {
      $referralIncome = $cappingLimit - $totalGet;

    } else {
      $referralIncome = $incomeAmount;

    }

    // capping End
    if ($referralIncome > 0) {
      $queryIn = mysqli_query($con, "INSERT INTO meddolic_user_sponsor_income (`memberId`,`childId`,`referralIncome`,`packagePrice`,`dateTime`,`referralPercent`,`releaseStatus`,`packageId`) VALUES ('$sponserId','$memberId','$referralIncome','$packagePrice','$d','$directPercent','1',$packageId)");
      $refIncomeId = $con->insert_id;
      incomeEntry($con, $sponserId, $refIncomeId, $referralIncome, 15, $d);
    }
  }
}
// reffrel income code end

// Level Income Code Ends
function releaseLevelIncome($con, $mainId, $packageId, $packagePrice, $sponserTop, $userType, $d)
{
  $queryNew = mysqli_query($con, "SELECT a.member_id,a.level FROM meddolic_user_child_ids a, meddolic_user_details b WHERE a.child_id='$mainId'  AND a.member_id=b.member_id AND b.topupFlag=1 AND b.acctStatus=1 AND b.userType=2 ORDER BY a.level ASC");
  while ($valNew = mysqli_fetch_assoc($queryNew)) {
    $parentId = $valNew['member_id'];
    $level = $valNew['level'];
    if ($level < 11) {
      if ($level == 1) {
        releaseReferralIncome($con, $parentId, $sponserTop, $mainId, $packagePrice, $packageId, $userType, $d);
      } else {
        $queryConfig = mysqli_query($con, "SELECT levelPercent FROM meddolic_config_level_income WHERE level='$level'");
        $valConfig = mysqli_fetch_assoc($queryConfig);
        $levelPercent = $valConfig['levelPercent'];
        $queryDirect = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$parentId' AND topupFlag=1");
        $valDirect = mysqli_fetch_array($queryDirect);
        $incomeAmount = $packagePrice * $levelPercent / 100;
        // capping Start
        $userIncomeGet = userAllIncomeGet($con, $parentId, $d);
        $totalGet = $userIncomeGet->totalGet;
        $cappingLimit = $userIncomeGet->cappingLimit;
        $totalFinal = $totalGet + $incomeAmount;
        if ($totalFinal >= $cappingLimit) {
          $levelIncome = $cappingLimit - $totalGet;

        } else {
          $levelIncome = $incomeAmount;

        }
        // capping End
        if ($levelIncome > 0) {
          $queryIn = mysqli_query($con, "INSERT INTO meddolic_user_level_income (`memberId`,`childId`,`level`,`levelIncome`,`packagePrice`,`packageId`,`levelPercent`,`dateTime`) VALUES ('$parentId','$mainId','$level',' $levelIncome','$packagePrice','$packageId','$levelPercent','$d')");
          $levelInId = $con->insert_id;
          incomeEntry($con, $parentId, $levelInId, $levelIncome, 16, $d);
        }
      }
    }
  }
}
//Level income code end 
// =========================================================================================== 

// ============================================================================================================

//reward income code start
function releaseRewardIncome($con, $parentId, $rewardId, $rewardIncome, $business, $d)
{

  $totalBus = 0;
  $queryBusss = mysqli_query($con, "SELECT member_id FROM meddolic_user_details WHERE sponser_id='$parentId' ORDER BY activationDate ASC");
  while ($valDirect = mysqli_fetch_assoc($queryBusss)) {
    $directId = $valDirect['member_id'];
    $queryOwn = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id='$directId'");
    $valOwn = mysqli_fetch_array($queryOwn);
    $queryBus = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE  member_id IN ( SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$directId' AND topup_status=1)");
    $valBus = mysqli_fetch_array($queryBus);
    $netBus = $valBus[0] + $valOwn[0];
    $totalBus += $netBus;
  }

  $queryDebit = mysqli_query($con, "SELECT SUM(business) FROM meddolic_user_rank_income WHERE memberId='$parentId'");
  $valDebit = mysqli_fetch_array($queryDebit);
  $preBusiness = $valDebit[0];
  $freshBusiness = $totalBus - $preBusiness;

  if ($freshBusiness >= $business) {

    //capping start 
    $userIncomeGet = userAllIncomeGet($con, $parentId, $d);
    $totalGet = $userIncomeGet->totalGet;
    $cappingLimit = $userIncomeGet->cappingLimit;
    $totalFinal = $totalGet + $rewardIncome;
    if ($totalFinal >= $cappingLimit) {
      $rankIncome = $cappingLimit - $totalGet;

    } else {
      $rankIncome = $rewardIncome;

    }
    // capping End
    $queryLd = mysqli_query($con, "INSERT INTO meddolic_user_rank_income(`memberId`,`rewardId`,`rewardIncome`,`business`,`dateTime`,`rewardStatus`) VALUES ('$parentId','$rewardId','$rankIncome','$business','$d',1)");
    $rewardInId = $con->insert_id;
    incomeEntry($con, $parentId, $rewardInId, $rankIncome, 12, $d);
    mysqli_query($con, "UPDATE meddolic_user_details SET rewardRank = rewardRank +1 WHERE member_id='$parentId'");
    $nextRank = $rewardId + 1;

    if ($nextRank <= 10) {
      $queryCo = mysqli_query($con, "SELECT rewardId,rewardIncome,business FROM meddolic_config_rank_income WHERE rewardId='$nextRank'");
      $valCo = mysqli_fetch_assoc($queryCo);
      $newRewardId = $valCo['rewardId'];
      $rewardIncome = $valCo['rewardIncome'];
      $business = $valCo['business'];

      releaseRewardIncome($con, $parentId, $newRewardId, $rewardIncome, $business, $d);
    }
  }
}

function relayRewardLoop($con, $memberId, $d)
{
  $queryReward = mysqli_query($con, "SELECT a.member_id,b.rewardRank FROM meddolic_user_child_ids a, meddolic_user_details b WHERE a.child_id='$memberId' AND a.member_id=b.member_id");
  while ($valReward = mysqli_fetch_assoc($queryReward)) {
    $parentId = $valReward['member_id'];
    $currentReward = $valReward['rewardRank'];
    $nextReward = $currentReward + 1;
    if ($nextReward <= 10) {
      $queryConfig = mysqli_query($con, "SELECT rewardId,rewardIncome,business FROM meddolic_config_rank_income WHERE rewardId='$nextReward'");
      $valConfig = mysqli_fetch_assoc($queryConfig);
      $rewardId = $valConfig['rewardId'];
      $rewardIncome = $valConfig['rewardIncome'];
      $business = $valConfig['business'];
      releaseRewardIncome($con, $parentId, $rewardId, $rewardIncome, $business, $d);
    }
  }
}
// ============================================================================================================

//Carry Update Code Starts//
function childEntry($con, $memberId, $d, $loginMemberId)
{
  $queryChild = mysqli_query($con, "SELECT member_id,legPosition,date_time FROM meddolic_user_child_ids WHERE child_id='$memberId'");
  while ($valChild = mysqli_fetch_assoc($queryChild)) {
    $parent_id = $valChild['member_id'];
    $legPosition = $valChild['legPosition'];
    $date_time = $valChild['date_time'];

    // echo "True";            
    mysqli_query($con, "INSERT INTO meddolic_user_matching_carry (`memberId`,`childId`,`legPosition`,`activeBy`,`date_time`,`topupDate`) VALUES ('$parent_id','$memberId','$legPosition','$loginMemberId','$date_time','$d')");
  }
}
//Carry Update Code Ends

//Pair Check Function Code Starts//
function checkPair($con, $parentId, $d, $matchingIncome, $todayDate)
{

  $queryLeftDirect = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$parentId' AND topupFlag=1 AND legPosition=2");
  $valLeftDirect = mysqli_fetch_array($queryLeftDirect);
  $leftDirect = $valLeftDirect[0];

  $queryRightDirect = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$parentId' AND topupFlag=1 AND legPosition=3");
  $valRightDirect = mysqli_fetch_array($queryRightDirect);
  $rightDirect = $valRightDirect[0];

  // if ($leftDirect >= 1 && $rightDirect >= 1) {

  $queryLeftCount = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_matching_carry WHERE memberId='$parentId' AND legPosition=2 AND useStatus=0 ");
  $valLeftCount = mysqli_fetch_array($queryLeftCount);
  $leftLegCount = $valLeftCount[0];

  $queryRightCount = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_matching_carry WHERE memberId='$parentId' AND legPosition=3 AND useStatus=0 ");
  $valRightCount = mysqli_fetch_array($queryRightCount);
  $rightLegCount = $valRightCount[0];


  if ($leftLegCount >= 1 && $rightLegCount >= 1) {
    $queryRightId = mysqli_query($con, "SELECT carryId,childId FROM meddolic_user_matching_carry WHERE memberId='$parentId' AND legPosition=3 AND useStatus=0  ORDER BY topupDate ASC");
    $valRightId = mysqli_fetch_array($queryRightId);
    $rightCarry = $valRightId[0];
    $rightId = $valRightId[1];

    mysqli_query($con, "UPDATE meddolic_user_matching_carry SET useStatus=1,useDate='$d' WHERE memberId='$parentId' AND carryId='$rightCarry' AND legPosition=3 AND childId='$rightId'");

    $queryLeftId = mysqli_query($con, "SELECT carryId,childId FROM meddolic_user_matching_carry WHERE memberId='$parentId' AND legPosition=2 AND useStatus=0  ORDER BY topupDate ASC");
    $valLeftId = mysqli_fetch_array($queryLeftId);
    $leftCarry = $valLeftId[0];
    $leftId = $valLeftId[1];

    mysqli_query($con, "UPDATE meddolic_user_matching_carry SET useStatus=1,useDate='$d' WHERE memberId='$parentId' AND carryId='$leftCarry' AND legPosition=2 AND childId='$leftId'");

    $userIncomeGet = userAllIncomeGet($con, $parentId, $d);
    $totalGet = $userIncomeGet->totalGet;
    $cappingLimit = $userIncomeGet->cappingLimit;

    $totalFinal = $totalGet + $matchingIncome;
    if ($totalFinal >= $cappingLimit) {
      $finalBinaryIn = $cappingLimit - $totalGet;
      $newRestBal = $cappingLimit - ($totalGet + $finalBinaryIn);
    } else {
      $finalBinaryIn = $matchingIncome;
      $newRestBal = $cappingLimit - ($totalGet + $finalBinaryIn);
    }
    if ($finalBinaryIn != 0 && $finalBinaryIn != "" && $finalBinaryIn > 0) {
      $queryIn = mysqli_query($con, "INSERT INTO meddolic_user_matching_income (`memberId`,`leftId`,`rightId`,`matchingIncome`,`dateTime`,`sessionDate`) VALUES ('$parentId','$leftId','$rightId','$finalBinaryIn','$d','$todayDate')");
      $binaryId = $con->insert_id;
      incomeEntry($con, $parentId, $binaryId, $finalBinaryIn, 25, $d);
    }
    if ($leftLegCount >= 2 && $rightLegCount >= 2) {
      checkPair($con, $parentId, $d, $matchingIncome, $todayDate);
    }
  }

  return true;
}
//Pair Check Function Code Ends//