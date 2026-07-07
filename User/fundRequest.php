<?php
require_once("loginCheck.php");
require_once('Include/Head.php');
require_once('Include/Sidebar.php');

$limit = 10; // records per page

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;

$offset = ($page - 1) * $limit;

// Total records count
$totalQuery = mysqli_query($con, "SELECT COUNT(*) as total FROM meddolic_user_fund_request WHERE member_id = '$memberId'");
$totalData = mysqli_fetch_assoc($totalQuery);
$totalRecords = $totalData['total'];

$totalPages = ceil($totalRecords / $limit);
?>


<div class="dashboard">
    <div class="ph" style="display:grid;">
        <h1 class="ph-title" style="font-size: 2.5rem;">Secure Funding</h1>
        <p class="ph-sub">Initiate capital transfers to your operational wallet.</p>
    </div>
    <div class="bento-grid">


        <div class="bento-tile tile-form">
            <h4 class="mb-4">New Deposit</h4>
            <form action="fundRequestProcess" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="memberId" value="<?= $mId ?>">

                <label class="bento-label">Amount ($)</label>
                <input type="number" name="requestFund" class="bento-input" placeholder="0.00" step="0.01" required>

                <label class="bento-label">Network / Gateway</label>
                <select name="payment_id" class="bento-input" required onchange="loadGate(this.value)">
                    <option value="">Select Protocol</option>
                    <?php
                    $res = mysqli_query($con, "SELECT * FROM meddolic_config_payment_details WHERE status=1");
                    while ($m = mysqli_fetch_assoc($res)) {
                        echo "<option value='{$m['payment_id']}'>{$m['paymentName']}</option>";
                    }
                    ?>
                </select>

                <label class="bento-label">Transaction Reference</label>
                <input type="text" name="paymentHash" class="bento-input" placeholder="Paste Hash" required>

                <div class="row">
                    <div class="col-6">
                        <label class="bento-label">Receipt File</label>
                        <input type="file" name="transactionImage" class="bento-input" style="font-size: 10px;"
                            required>
                    </div>
                    <div class="col-6">
                        <label class="bento-label">PIN</label>
                        <input type="password" name="trnPassword" class="bento-input" placeholder="••••" required>
                    </div>
                </div>

                <button type="submit" name="fundRequest" class="purchase-btn">CONFIRM REQUEST</button>
            </form>
        </div>

        <div class="bento-tile tile-info">
            <div id="gateInfo">
                <div class="text-center py-3">
                    <i class="fa fa-info-circle mb-2" style="color: var(--neon-blue);"></i>
                    <p class="small text-muted m-0">Select a payment protocol to view transfer instructions and QR
                        codes.</p>
                </div>
            </div>
        </div>

        <div class="bento-tile tile-history">
            <h4 class="mb-4">Live Ledger</h4>
            <div class="table-responsive">
                <table class="bento-table">
                    <thead>
                        <tr>
                            <th>Asset</th>
                            <th>Value</th>
                            <th>Status</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $hist = mysqli_query($con, "SELECT r.*, p.paymentName 
    FROM meddolic_user_fund_request r 
    JOIN meddolic_config_payment_details p ON r.payment_id = p.payment_id 
    WHERE r.member_id = '$memberId' 
    ORDER BY r.date_time DESC 
    LIMIT $limit OFFSET $offset");
                        while ($h = mysqli_fetch_assoc($hist)) {
                            $color = match ($h['status']) { '1' => '#00ff88', '2' => '#ff3131', default => '#ffaa00'};
                            ?>
                            <tr>
                                <td><?= $h['paymentName'] ?></td>
                                <td class="fw-bold">$<?= number_format($h['requestFund'], 2) ?></td>
                                <td style="color: <?= $color ?>;">
                                    <span class="status-dot" style="background: <?= $color ?>;"></span>
                                    <?= match ($h['status']) { '1' => 'SUCCESS', '2' => 'DENIED', default => 'PENDING'} ?>
                                </td>
                                <td><small class="text-muted"><?= date("H:i", strtotime($h['date_time'])) ?></small></td>
                            </tr>
                        <?php } ?>
                    </tbody>

                </table>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>">« Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="<?= ($i == $page) ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>">Next »</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    function loadGate(val) {
        const target = $("#gateInfo");
        if (!val) { target.html('<p class="small text-muted">Select protocol.</p>'); return; }
        $.ajax({
            url: "ajaxCalls/fetchPaymentDetailsAjax.php",
            type: "POST",
            data: { paymentId: val },
            success: function (d) { target.html(d); }
        });
    }
</script>

<?php require_once("Include/Footer.php"); ?>