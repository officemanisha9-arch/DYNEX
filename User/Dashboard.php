<?php
require_once("loginCheck.php");
require_once('Include/Head.php');
require_once('Include/Sidebar.php');

session_start();

$todayDate = date('Y-m-d');
$queryGe = mysqli_query($con, "SELECT member_id,wallet,topupFlag,activationDate,fundWallet,date_time,rewardRank FROM meddolic_user_details WHERE user_id='$userId'");
$valGe = mysqli_fetch_assoc($queryGe);
$memberId = $valGe['member_id'];
$incomeWallet = $valGe['wallet'];
$topupFlag = $valGe['topupFlag'];
$fundWallet = $valGe['fundWallet'];
$activationDate = $valGe['activationDate'];
$rewardRank = $valGe['rewardRank'];


$queryTeam = mysqli_query($con, "SELECT
      (SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$memberId') AS totalSponser,
      (SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$memberId' AND topupFlag=1) AS activeSponser,
      (SELECT COUNT(1) FROM meddolic_user_details WHERE sponser_id='$memberId' AND topupFlag=0) AS inActiveSponser,
(SELECT COUNT(1) FROM meddolic_user_child_ids WHERE member_id='$memberId' AND level BETWEEN 1 AND 15) AS totalTeam,
    (SELECT COUNT(1) FROM meddolic_user_child_ids WHERE member_id='$memberId' AND topup_status=1 AND level BETWEEN 1 AND 15) AS activeTeam,
    (SELECT COUNT(1) FROM meddolic_user_child_ids WHERE member_id='$memberId' AND topup_status=0 AND level BETWEEN 1 AND 15) AS inActiveTeam");
$valTeam = mysqli_fetch_assoc($queryTeam);
$totalSponser = $valTeam['totalSponser'];
$activeSponser = $valTeam['activeSponser'];
$inActiveSponser = $valTeam['inActiveSponser'];
$totalTeam = $valTeam['totalTeam'];
$activeTeam = $valTeam['activeTeam'];
$inActiveTeam = $valTeam['inActiveTeam'];

$queryLeftTeam = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_child_ids WHERE member_id='$memberId' AND legPosition=2 ");
$valLeftTeam = mysqli_fetch_array($queryLeftTeam);
$leftTeam = $valLeftTeam[0];

$queryRightTeam = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_child_ids WHERE member_id='$memberId' AND legPosition=3 ");
$valRightTeam = mysqli_fetch_array($queryRightTeam);
$rightTeam = $valRightTeam[0];

$queryAll = mysqli_query($con, "SELECT
    (SELECT SUM(levelIncome) FROM meddolic_user_level_income WHERE memberId='$memberId') AS levelIncome,
    (SELECT SUM(incomeAmount) FROM meddolic_user_cashback_income_details WHERE member_id='$memberId' AND status=1 ) AS roiIncome,
    (SELECT SUM(rewardIncome) FROM meddolic_user_rank_income WHERE memberId='$memberId' AND rewardStatus=1) AS rewardIncome,
    (SELECT SUM(matchingIncome) FROM meddolic_user_matching_income WHERE memberId='$memberId' AND status=3) AS matchingIncome,
    (SELECT SUM(referralIncome) FROM meddolic_user_sponsor_income WHERE memberId='$memberId' AND releaseStatus=1) AS directIncome
       
           ");
$valAll = mysqli_fetch_assoc($queryAll);
$levelIncome = $valAll['levelIncome'];
$roiIncome = $valAll['roiIncome'];
$directIncome = $valAll['directIncome'];
$rewardIncome = $valAll['rewardIncome'];
$matchingIncome = $valAll['matchingIncome'];
$totalIncome = $roiIncome + $levelIncome + $rewardIncome + $directIncome + $matchingIncome;

$queryTeam = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id IN ( SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId' AND topup_status=1)");
$valTeam = mysqli_fetch_array($queryTeam);
$teamBusiness = $valTeam[0];

$queryInvest = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id='$memberId'");
$valInvest = mysqli_fetch_array($queryInvest);
$totalInvest = $valInvest[0];

$queryLeftBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=2 AND topup_status=1)");
$valLeftBusi = mysqli_fetch_array($queryLeftBusi);
$leftBusi = $valLeftBusi[0];

$queryRightBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=3 AND topup_status=1)");
$valRightBusi = mysqli_fetch_array($queryRightBusi);
$rightBusi = $valRightBusi[0];


$cappingLimit = $totalInvest * 3;
$remainingLimit = $cappingLimit - $totalIncome;
// $remainingLimit = 0;

$showPopupOnce = false;

// capping over condition
if ($remainingLimit <= 0) {

    // check cookie
    if (!isset($_COOKIE['capping_popup_shown'])) {
        $showPopupOnce = true;

        // set cookie for 1 day (you can change time)
        setcookie("capping_popup_shown", "1", time() + 86400, "/");
    }
}
$queryWithdraw = mysqli_query($con, "SELECT SUM(amount) FROM meddolic_user_wallet_withdrawal WHERE member_id='$memberId' AND released IN (0,1)");
$valWithdraw = mysqli_fetch_array($queryWithdraw);
$totalWithdraw = $valWithdraw[0];

$queryNews = mysqli_query($con, "SELECT news,newStatus FROM meddolic_config_news_list WHERE newStatus=1");
$valNews = mysqli_fetch_assoc($queryNews);

$queryLeftBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE purchaseType=1 AND member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=2 AND topup_status=1)");
$valLeftBusi = mysqli_fetch_array($queryLeftBusi);
$leftBusi = $valLeftBusi[0];

$queryLeftbotBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE  purchaseType=2 AND  member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=2 AND topup_status=1)");
$valLeftbotBusi = mysqli_fetch_array($queryLeftbotBusi);
$leftbotBusi = $valLeftbotBusi[0];

$queryRightBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE purchaseType=1 AND  member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=3 AND topup_status=1)");
$valRightBusi = mysqli_fetch_array($queryRightBusi);
$rightBusi = $valRightBusi[0];

$queryRightbotBusi = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE purchaseType=2 AND  member_id IN (SELECT child_id FROM meddolic_user_child_ids WHERE member_id='$memberId'AND legPosition=3 AND topup_status=1)");
$valRightbotBusi = mysqli_fetch_array($queryRightbotBusi);
$rightbotBusi = $valRightbotBusi[0];


$queryPopup = mysqli_query($con, "SELECT dashboardImage, imageStatus FROM meddolic_config_misc_setting LIMIT 1");
$valPopup = mysqli_fetch_assoc($queryPopup);
$popupImage = $valPopup['dashboardImage'] ?? '';
$imageStatus = $valPopup['imageStatus'] ?? 0;

$queryNews = mysqli_query($con, "SELECT news FROM meddolic_config_news_list WHERE newStatus=1");
$newsList = [];

while ($row = mysqli_fetch_assoc($queryNews)) {
    $newsList[] = $row['news'];
}

$queryreward = mysqli_query($con, "SELECT rank FROM meddolic_config_rank_income WHERE rewardId='$rewardRank'");
$valreward = mysqli_fetch_array($queryreward);
$rewardName = $valreward[0];

?>
<div class="dashboard">
    <?php if (!empty($newsList)): ?>
        <div class="news-ticker">
            <div class="news-track">
                <?php
                foreach ($newsList as $news) {
                    echo "<span>" . htmlspecialchars($news) . "</span>";
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
    <div id="toast">Referral Link Copied!</div>
    <div class="gradient-border header-card">
        <div class="inner-content">
            <div class="avatar-box"
                style="display:flex;flex-direction:row;align-items:center;justify-content:space-between; gap:20px;position:relative;padding:15px;">

                <?php
                if ($rewardRank >= 1 && $rewardRank <= 10) {
                    $rankImage = "assets/img/Rank/" . $rewardRank . ".png";
                } else {
                    $rankImage = "assets/img/user.png";
                }
                ?>

                <div style="
        width:90px;
        height:90px;
        border-radius:50%;
        background:linear-gradient(135deg,#FFD700,#FFB300);
        padding:1px;
        box-shadow:0 8px 20px rgba(255, 193, 7, 0.1);
        display:flex;
        align-items:center;
        justify-content:center;
    ">
                    <img src="<?= $rankImage; ?>" alt="Profile" style="
                width:100%;
                height:100%;
                object-fit:cover;
                border-radius:50%;
                background:#000;
            ">
                </div>
                <div>
                    <div class="btn-blue" style="cursor:default; text-align: center;">
                        <?= htmlspecialchars($rewardName ?? 'N/A') ?>
                    </div>

                    <?php if ($rewardRank >= 1 && $rewardRank <= 10) { ?>
                        <div style="
            margin-top:10px;
            background:#FFD700;
            color:#000;
            font-weight:700;
            padding:5px 15px;
            border-radius:20px;
            font-size:14px;
            box-shadow:0 4px 10px rgba(255,193,7,.35);
        ">
                            🏆 Rank <?= $rewardRank; ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <div class="user-title">
                <h1>
                    WELCOME ,
                    <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>
                    (<?= htmlspecialchars($userId, ENT_QUOTES, 'UTF-8'); ?>)
                </h1>

                <div class="user-meta">

                    <?php if ($topupFlag == 1): ?>
                        <span class="badge badge-success">Active</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Inactive</span>
                    <?php endif; ?>

                    Activated: <?= htmlspecialchars($activationDate, ENT_QUOTES, 'UTF-8'); ?>

                </div>
            </div>
        </div>
    </div>
    <div class="top-row">
        <div class="gradient-border trade-box">
            <div class="inner-content split-box">

                <!-- LEFT CONTENT -->
                <div class="content-side">
                    <h3>Start Trading</h3>
                    <p>Begin your Forex trading journey with our trusted partner exchange.</p>
                    <a target="" href="authActiveUser" class="btn-blue">Invest Now</a>
                </div>
                <!-- RIGHT IMAGE -->
                <div class="image-side">
                    <img src="assets/img/investment.png" alt="Investment">
                </div>
            </div>
        </div>

        <div class="gradient-border referral-box" style="margin-top: 10px;">
            <div class="inner-content referral-split">

                <div class="ref-content">
                    <h3>Referral Links</h3>
                    <p>Invite friends and earn rewards instantly 🚀</p>

                    <p>Left Referral</p>
                    <div class="copy-group">
                        <input type="text" id="referralLink"
                            value="http://dynex.world/authUserRegister?affiliateCode=<?= $userId ?>&legPosition=2"
                            readonly>

                        <button class="btn-blue" onclick="copyReferral()">
                            <i class="fa-regular fa-copy"></i> Copy
                        </button>
                    </div>
                    <p>Right Referral</p>
                    <div class="copy-group">
                        <input type="text" id="referralLink1"
                            value="http://dynex.world/authUserRegister?affiliateCode=<?= $userId ?>&legPosition=3"
                            readonly>
                        <button class="btn-blue" onclick="copyReferral1()">
                            <i class="fa-regular fa-copy"></i> Copy
                        </button>
                    </div>
                </div>

                <!-- RIGHT IMAGE -->
                <div class="ref-image">
                    <img src="assets/img/refer.png" alt="Referral">
                </div>

            </div>
        </div>

        <!-- Toast -->
        <div id="toast">Referral Link Copied ✔</div>


    </div>


    <div class="main-grid">
        <div class="gradient-border stat-card">
            <div class="inner-content" style="justify-content:space-between">
                <div style="display: flex; gap:15px;">
                    <div class="ph-icon"><i class="fa-solid fa-wallet"></i></div>
                    <div class="stat-info">
                        <span>FUND WALLET</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $fundWallet, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
                <a href="fundRequest" class="btn-blue">Deposite</a>
            </div>
        </div>

        <div class="gradient-border stat-card">
            <div class="inner-content" style="justify-content:space-between">
                <div style="display: flex; gap:15px;">
                    <div class="ph-icon"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="stat-info">
                        <span>INCOME WALLET</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $incomeWallet, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
                <a href="walletWithdraw" class="btn-blue">Withdrawal</a>
            </div>
        </div>
    </div>
    <div class="main-grid">
        <div class="stats-side">
            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div class="stat-info">
                        <span>ROI WALLET</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $roiWallet, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>
            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div class="stat-info">
                        <span>TOTAL EARNING</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $totalIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-arrow-up-right-from-square"></i></div>
                    <div class="stat-info">
                        <span>TOTAL WITHDRAWAL</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $totalWithdraw, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <div class="stat-info">
                        <span>TOTAL SELF BUSINESS</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $totalBusiness, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <div class="stat-info">
                        <span>TEAM BUSINESS</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $teamBusiness, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <div class="stat-info">
                        <span>LEFT BUSINESS</span>
                        <b>$<?= htmlspecialchars(number_format((float) $leftBusi, 2), ENT_QUOTES, 'UTF-8') ?></b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <div class="stat-info">
                        <span>RIGHT BUSINESS</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $rightBusi, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <!-- <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-briefcase"></i></div>
                    <div class="stat-info">
                        <span>TOTAL CAPPING</span>
                        <b>$<?= htmlspecialchars(number_format((float) $cappingLimit, 2), ENT_QUOTES, 'UTF-8') ?></b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-gift"></i></div>
                    <div class="stat-info">
                        <span>REMAINING CAPPING</span>
                        <b>$<?= htmlspecialchars(number_format((float) $remainingLimit, 2), ENT_QUOTES, 'UTF-8') ?></b>
                    </div>
                </div>
            </div> -->
            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-coins"></i></div>
                    <div class="stat-info">
                        <span>TRADING PROFIT MODEL</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $roiIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>
            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-coins"></i></div>
                    <div class="stat-info">
                        <span>MATCHING INCOME</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $matchingIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-crown"></i></div>
                    <div class="stat-info">
                        <span>DIRECT REFERRAL BONUS</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $directIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>
            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-gift"></i></div>
                    <div class="stat-info">
                        <span>TEAM INCOME</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $levelIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

            <div class="gradient-border stat-card">
                <div class="inner-content">
                    <div class="ph-icon"><i class="fa-solid fa-crown"></i></div>
                    <div class="stat-info">
                        <span>RANK & LEADERSHIP INCOME</span>
                        <b>$
                            <?= htmlspecialchars(number_format((float) $rewardIncome, 2), ENT_QUOTES, 'UTF-8') ?>
                        </b>
                    </div>
                </div>
            </div>

        </div>

        <div class="gradient-border chart-area">
            <div class="inner-content">
                <div id="chart_container">
                    <!-- TradingView Widget BEGIN -->
                    <!-- TradingView Widget BEGIN -->
                    <div class="tradingview-widget-container" style="height:100%;width:100%">
                        <div class="tradingview-widget-container__widget" style="height:calc(100% - 32px);width:100%">
                        </div>

                        <script type="text/javascript"
                            src="https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js" async>
                                {
                                    "allow_symbol_change": true,
                                        "calendar": false,
                                            "details": false,
                                                "hide_side_toolbar": true,
                                                    "hide_top_toolbar": false,
                                                        "hide_legend": false,
                                                            "hide_volume": false,
                                                                "hotlist": false,
                                                                    "interval": "D",
                                                                        "locale": "en",
                                                                            "save_image": true,
                                                                                "style": "2",
                                                                                    "symbol": "OANDA:EURUSD",
                                                                                        "theme": "dark",
                                                                                            "timezone": "Etc/UTC",
                                                                                                "backgroundColor": "#0F0F0F",
                                                                                                    "gridColor": "rgba(242, 242, 242, 0.06)",
                                                                                                        "watchlist": [],
                                                                                                            "withdateranges": false,
                                                                                                                "compareSymbols": [],
                                                                                                                    "studies": [],
                                                                                                                        "autosize": true
                                }
                            </script>
                    </div>
                    <!-- TradingView Widget END -->
                </div>
            </div>
        </div>
    </div>


    <?php if ($imageStatus == 1 && !empty($popupImage)): ?>
        <div id="popupModal">
            <div class="popup-content">
                <span class="close-btn" onclick="closePopup()">&times;</span>
                <img src="../<?= htmlspecialchars($popupImage) ?>" alt="Popup Image">
            </div>
        </div>
    <?php endif; ?>
    <script>
        function closePopup() {
            document.getElementById("popupModal").style.display = "none";
        }
        function closeCappingPopup() {
            document.getElementById("cappingPopup").style.display = "none";
        }
    </script>

    <script>
        function copyReferral() {

            var copyText = document.getElementById("referralLink");

            navigator.clipboard.writeText(copyText.value);

            var toast = document.getElementById("toast");

            toast.classList.add("show");

            setTimeout(function () {
                toast.classList.remove("show");
            }, 2000);
        }
        function copyReferral1() {

            var copyText = document.getElementById("referralLink1");

            navigator.clipboard.writeText(copyText.value);

            var toast = document.getElementById("toast");

            toast.classList.add("show");

            setTimeout(function () {
                toast.classList.remove("show");
            }, 2000);
        }
    </script>
    <script type="module" src="https://widgets.tradingview-widget.com/w/en/tv-ticker-tape.js"></script>

    <?php require_once("Include/Footer.php"); ?>