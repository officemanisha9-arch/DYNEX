<?php
require_once("loginCheck.php");
require_once('Include/Head.php');
require_once('Include/Sidebar.php');
?>

<div class="dashboard">
    <div class="income-report-container">
        <div class="page-breadcrumb">
            <p>Financial Report / <span>Rank & Leadership Income</span></p>
        </div>

        <div class="report-card">

            <div class="table-responsive">
                <table class="income-table" id="example">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>UserId</th>
                            <th>Name</th>
                            <th>Rank</th>
                            <th>Reward Income</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $count = 0;
                        $queryInvest = mysqli_query($con, "SELECT a.memberId, a.rewardId, a.rewardIncome, a.dateTime, a.rewardStatus, b.user_id, b.name, c.rank AS rankName FROM meddolic_user_rank_income a, meddolic_user_details b, meddolic_config_rank_income c WHERE a.memberId='$memberId' AND a.memberId=b.member_id AND a.rewardId=c.rewardId ORDER BY a.dateTime DESC");
                        while ($valInvest = mysqli_fetch_assoc($queryInvest)) {
                            $count++;

                            $rewardRank = (int) $valInvest['rewardId'];
                            if ($rewardRank >= 1 && $rewardRank <= 10) {
                                $rankImage = "assets/img/Rank/" . $rewardRank . ".png";
                            } else {
                                $rankImage = "assets/img/user.png";
                            }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($count, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($valInvest['user_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($valInvest['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div class="rank-cell">
                                        <img src="<?= htmlspecialchars($rankImage, ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars($valInvest['rankName'], ENT_QUOTES, 'UTF-8') ?>"
                                            class="rank-img">
                                        <span
                                            class="rank-name"><?= htmlspecialchars($valInvest['rankName'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td><span class="badge badge-success">$
                                        <?= htmlspecialchars($valInvest['rewardIncome'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><i class="fa fa-clock-o"></i>
                                    <?= htmlspecialchars(date("d-m-Y H:i:s", strtotime($valInvest['dateTime'])), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?php
                                    if ($valInvest['rewardStatus'] == 3)
                                        echo "<span class='badge badge-warning'>ACHIEVED</span>";
                                    else if ($valInvest['rewardStatus'] == 2)
                                        echo "<span class='badge badge-danger'>STOP</span>";
                                    else if ($valInvest['rewardStatus'] == 1)
                                        echo "<span class='badge badge-success'>RELEASED</span>";
                                    ?>
                                </td>
                            </tr>

                        <?php } ?>
                    </tbody>
                </table>
            </div>


        </div>
    </div>
</div>

<style>
    .rank-cell {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rank-img {
        width: 100px;
        height: 100px;
        object-fit: contain;
    }

    .rank-name {
        font-weight: 600;
    }
</style>

<?php require_once("Include/Footer.php"); ?>