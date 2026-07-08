<?php error_reporting(0); ?>
<?php include("../../conection.php"); ?>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <link href="http://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />

    <style>
        /* ══════════════════════════════════════════
           THEME VARIABLES
        ══════════════════════════════════════════ */
        :root {
            --bg-deep: #050d1a;
            --bg-card: #0a1628;
            --bg-node: #0d1f3c;
            --border-glow: #1e4d8c;
            --border-active: #2a7fff;
            --border-inactive: #1a3050;
            --text-primary: #e8f0ff;
            --text-secondary: #6a9fd8;
            --text-muted: #2d5080;
            --accent-blue: #2a7fff;
            --accent-cyan: #00d4ff;
            --active-glow: rgba(42, 127, 255, 0.18);
            --inactive-bg: #081020;
            --node-w: 80px;
            --avatar-size: 38px;
            --avatar-font: 11px;
            --id-font: 9px;
            --level-gap: 48px;
            /* vertical space between levels */
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: var(--bg-deep);
            font-family: 'Open Sans', sans-serif;
        }

        /* ── OUTER WRAPPER ── */
        .tree-outer {
            width: 100%;
            max-width: 1140px;
            margin: 0 auto;
            padding: 12px;
        }

        /* ── PANEL ── */
        .panel.panel-inverse {
            background: var(--bg-card) !important;
            border: 1px solid var(--border-glow) !important;
            border-radius: 14px !important;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.6) !important;
            overflow: hidden;
        }

        .panel-body {
            background: transparent !important;
            padding: 0 !important;
        }

        /* ── TREE WRAPPER ── */
        #transformIt {
            background: var(--bg-deep);
            border-radius: 14px;
            padding: 28px 16px 32px !important;
            position: relative;
            width: 100%;
            overflow-x: auto;
            /* horizontal scroll if needed on tiny screens */
            overflow-y: visible;
        }

        #transformIt::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse 70% 35% at 50% 0%,
                    rgba(42, 127, 255, 0.07) 0%, transparent 70%);
            pointer-events: none;
        }

        /* ── SVG connector overlay ── */
        #conn-svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: visible z-index: 1;
        }

        /* ── TREE TITLE ── */
        .tree-header {
            text-align: center;
            font-size: 11px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 24px;
            font-weight: 600;
        }

        .tree-header span {
            color: var(--accent-blue);
        }

        /* ══════════════════════════════════════════
           GRID-BASED LEVEL ROWS
           — Each level is a CSS grid with equal cols
           — Nodes sit in the center of each cell
        ══════════════════════════════════════════ */
        .tree-level {
            display: grid;
            width: 100%;
            position: relative;
            z-index: 2;
            padding-top: var(--level-gap);
            /* space for SVG connectors above */
        }

        /* Root: 1 column */
        .tree-level.lv0 {
            grid-template-columns: 1fr;
            padding-top: 0;
            /* no connector above root */
        }

        /* Level 1: 2 equal columns */
        .tree-level.lv1 {
            grid-template-columns: repeat(2, 1fr);
        }

        /* Level 2: 4 equal columns */
        .tree-level.lv2 {
            grid-template-columns: repeat(4, 1fr);
        }

        /* Level 3: 8 equal columns */
        .tree-level.lv3 {
            grid-template-columns: repeat(8, 1fr);
        }

        /* Each grid cell centers its node */
        .binery-background {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            position: relative;
            z-index: 2;
        }

        /* ══════════════════════════════════════════
           NODE CARD
        ══════════════════════════════════════════ */
        .binary-item {
            width: var(--node-w) !important;
            height: auto !important;
            background: var(--bg-node) !important;
            border: 1px solid var(--border-glow);
            border-radius: 10px;
            padding: 9px 5px 8px;
            display: flex !important;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s;
            cursor: pointer;
            flex-shrink: 0;
            position: relative;
        }

        .binary-item:hover {
            transform: translateY(-3px);
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 1px var(--accent-cyan), 0 0 16px rgba(0, 212, 255, 0.18);
        }

        .binary-item.active-node {
            border-color: var(--border-active);
            box-shadow: 0 0 0 1px rgba(42, 127, 255, 0.4), 0 0 18px var(--active-glow);
        }

        .binary-item.inactive-node {
            border-color: var(--border-inactive);
            background: var(--inactive-bg) !important;
            opacity: 0.6;
        }

        .binary-item.inactive-node:hover {
            border-color: var(--border-inactive);
            box-shadow: none;
            transform: none;
        }

        /* ROOT larger */
        .lv0 .binary-item {
            width: calc(var(--node-w) + 12px) !important;
            border-width: 2px;
            border-color: var(--accent-cyan) !important;
            box-shadow: 0 0 0 1px rgba(0, 212, 255, 0.3), 0 0 28px rgba(0, 212, 255, 0.15) !important;
        }

        .lv0 .node-avatar {
            width: calc(var(--avatar-size) + 8px);
            height: calc(var(--avatar-size) + 8px);
            font-size: calc(var(--avatar-font) + 2px);
            border-color: var(--accent-cyan);
            box-shadow: 0 0 16px rgba(0, 212, 255, 0.4);
        }

        /* ── AVATAR ── */
        .node-avatar {
            width: var(--avatar-size);
            height: var(--avatar-size);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--avatar-font);
            font-weight: 700;
            letter-spacing: 0.4px;
            position: relative;
            background: linear-gradient(135deg, #1a3a6e, #0f2750);
            border: 1.5px solid var(--border-active);
            color: var(--accent-cyan);
            box-shadow: 0 0 8px rgba(42, 127, 255, 0.3);
            flex-shrink: 0;
        }

        .inactive-node .node-avatar {
            background: #0a1520;
            border-color: #1a2d44;
            color: var(--text-muted);
            box-shadow: none;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            position: absolute;
            bottom: 1px;
            right: 1px;
            border: 1px solid var(--bg-node);
        }

        .active-node .status-dot {
            background: #00e676;
            box-shadow: 0 0 5px rgba(0, 230, 118, 0.7);
        }

        .inactive-node .status-dot {
            background: #1a3050;
        }

        /* hidden original img */
        .binary-item img.img-circle {
            display: none !important;
        }

        /* ── USER ID LABEL ── */
        .binary-item h4 {
            font-size: var(--id-font) !important;
            margin: 0 !important;
            text-align: center;
            width: 100%;
            line-height: 1.3;
        }

        .binary-item h4 a {
            color: var(--text-secondary) !important;
            text-decoration: none !important;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
            max-width: 100%;
        }

        .binary-item h4 a:hover {
            color: var(--accent-cyan) !important;
        }

        .inactive-node h4 a {
            color: var(--text-muted) !important;
        }

        /* ── LEG BADGES ── */
        .leg-badge {
            font-size: 7px;
            font-weight: 700;
            padding: 1px 4px;
            border-radius: 3px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .leg-L {
            background: rgba(0, 212, 255, 0.1);
            color: #00d4ff;
            border: 0.5px solid rgba(0, 212, 255, 0.3);
        }

        .leg-R {
            background: rgba(42, 127, 255, 0.1);
            color: #2a7fff;
            border: 0.5px solid rgba(42, 127, 255, 0.3);
        }

        /* TOOLTIP HIDDEN BY DEFAULT */
        .binery-tooltip {
            position: absolute;
            top: 105%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;

            opacity: 0;
            visibility: hidden;
            pointer-events: none;

            transition: all 0.25s ease;
        }

        /* SHOW ON HOVER */
        .binary-item:hover .binery-tooltip {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(6px);
        }

        /* TOOLTIP BOX */
        .binery-tooltip .gritter-item-wrapper {
            background: #0d1f3c !important;
            border: 1px solid var(--accent-blue) !important;
            border-radius: 10px !important;
            box-shadow: 0 0 24px rgba(42, 127, 255, 0.25) !important;
            min-width: 190px;
            padding: 10px;
        }

        .binary-item {
            position: relative;
            overflow: visible !important;
        }

        /* ── TOOLTIP (original gritter markup kept) ── */
        .binery-tooltip .gritter-item-wrapper {
            background: #0d1f3c !important;
            border: 1px solid var(--accent-blue) !important;
            border-radius: 10px !important;
            box-shadow: 0 0 24px rgba(42, 127, 255, 0.25) !important;
            min-width: 170px;
        }

        .binery-tooltip .gritter-title {
            color: var(--text-primary) !important;
            font-size: 12px !important;
            font-weight: 600 !important;
        }

        .binery-tooltip .gritter-item p {
            color: var(--text-secondary) !important;
            font-size: 11px !important;
            line-height: 1.6;
        }

        .binery-tooltip .gritter-top,
        .binery-tooltip .gritter-bottom {
            background: transparent !important;
        }

        /* ── STATUS BORDERS (original) ── */
        .red-border {
            box-shadow: 0 0 0 2px #f44242;
        }

        .orange-border {
            box-shadow: 0 0 0 2px #f49b41;
        }

        .yellow_border {
            box-shadow: 0 0 0 2px #f4df41;
        }

        .blue_border {
            box-shadow: 0 0 0 2px #4167f4;
        }

        .sky_border {
            box-shadow: 0 0 0 2px #41f4e5;
        }

        .green_border {
            box-shadow: 0 0 0 2px #67f441;
        }

        .gray_border {
            box-shadow: 0 0 0 2px #ccc5c1;
        }

        /* ── LEGEND ── */
        .tree-legend {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 16px;
            margin-top: 24px;
            padding-top: 14px;
            border-top: 0.5px solid var(--border-glow);
        }

        .tree-legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: var(--text-secondary);
        }

        .legend-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .legend-dot.active-d {
            background: var(--accent-blue);
            box-shadow: 0 0 5px rgba(42, 127, 255, 0.5);
        }

        .legend-dot.inactive-d {
            background: #1a3050;
            border: 1px solid #2d4a6e;
        }

        .legend-dot.online-d {
            background: #00e676;
            box-shadow: 0 0 5px rgba(0, 230, 118, 0.5);
        }

        /* ══════════════════════════════════════════
           RESPONSIVE  — scale CSS vars at breakpoints
        ══════════════════════════════════════════ */
        @media (max-width: 900px) {
            :root {
                --node-w: 66px;
                --avatar-size: 30px;
                --avatar-font: 9px;
                --id-font: 8px;
                --level-gap: 40px;
            }

            .binary-item {
                padding: 7px 3px 6px;
                border-radius: 8px;
            }
        }

        @media (max-width: 680px) {
            :root {
                --node-w: 52px;
                --avatar-size: 24px;
                --avatar-font: 8px;
                --id-font: 7.5px;
                --level-gap: 34px;
            }

            .binary-item {
                padding: 5px 2px 5px;
                border-radius: 7px;
            }

            .leg-badge {
                display: none;
            }

            .tree-header {
                font-size: 9px;
                letter-spacing: 1.5px;
            }
        }

        @media (max-width: 480px) {
            :root {
                --node-w: 40px;
                --avatar-size: 19px;
                --avatar-font: 6.5px;
                --id-font: 6.5px;
                --level-gap: 28px;
            }

            .binary-item {
                padding: 4px 1px 4px;
                border-radius: 6px;
            }

            .status-dot {
                width: 5px;
                height: 5px;
            }

            .tree-outer {
                padding: 6px;
            }

            #transformIt {
                padding: 12px 6px 16px !important;
            }
        }
    </style>
</head>

<body>
    <?php
    /* ══ ORIGINAL FUNCTIONS — UNTOUCHED ══ */
    function sponserID($con, $sponserId)
    {
        $querySponser = mysqli_query($con, "SELECT user_id FROM meddolic_user_details WHERE member_id='$sponserId'");
        $valSponser = mysqli_fetch_array($querySponser);
        echo $valSponser['user_id'];
    }
    function carryTeam($user_id, $con)
    {
        $queryUser = mysqli_query($con, "SELECT member_id,name,user_id FROM meddolic_user_details WHERE user_id='$user_id'");
        $valUser = mysqli_fetch_array($queryUser);
        $member_id = $valUser['member_id'];

        $querySelf = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id=$member_id");
        $valSelf = mysqli_fetch_array($querySelf);
        $SelfCount = $valSelf[0];
        if ($SelfCount !== null)
            echo "Self Business: " . $SelfCount . "<br>";

        $queryLeft = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id IN (SELECT childId FROM meddolic_user_matrix_team WHERE memberId='$member_id' AND legPosition=2)");
        $valleft = mysqli_fetch_array($queryLeft);
        $LeftCount = $valleft[0];
        if ($LeftCount !== null)
            echo "Left Business: " . $LeftCount . "<br>";

        $queryRight = mysqli_query($con, "SELECT SUM(investPrice) FROM meddolic_user_activation_details WHERE member_id IN (SELECT childId FROM meddolic_user_matrix_team WHERE memberId='$member_id' AND legPosition=3)");
        $valRight = mysqli_fetch_array($queryRight);
        $RightCount = $valRight[0];
        if ($RightCount !== null)
            echo "Right Business: " . $RightCount . "<br>";

        $queryLAct = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_matrix_team WHERE memberId='$member_id' AND legPosition=2");
        $valLAct = mysqli_fetch_array($queryLAct);
        $leftActTeam = $valLAct[0];

        $queryRAct = mysqli_query($con, "SELECT COUNT(1) FROM meddolic_user_matrix_team WHERE memberId='$member_id' AND legPosition=3");
        $valRAct = mysqli_fetch_array($queryRAct);
        $rightActTeam = $valRAct[0];

        echo " Team: " . $leftActTeam . " ( L ) - " . $rightActTeam . " ( R ) <br>";
    }

    /* ══ RENDER HELPERS ══ */
    function nodeInitials($name)
    {
        $parts = explode(' ', trim($name));
        $ini = '';
        foreach (array_slice($parts, 0, 2) as $p)
            $ini .= strtoupper(substr($p, 0, 1));
        return $ini ?: '?';
    }

    function renderNode($val, $leg = null, $extraClass = '')
    {
        $active = ($val['topupFlag'] == 1);
        $nodeClass = $active ? 'active-node' : 'inactive-node';
        $initials = nodeInitials($val['name']);
        $statusLabel = $active ? 'Active' : 'In-Active';
        ?>
        <div class="binary-item <?= $nodeClass ?> <?= $extraClass ?>" id="node-<?= htmlspecialchars($val['member_id']) ?>">
            <div class="node-avatar">
                <?= htmlspecialchars($initials) ?>
                <span class="status-dot"></span>
            </div>
            <img <?php echo $active ? "src='assets/img/silver.png'" : "src='assets/img/0.JPG'"; ?>
                class="img-circle img-responsive" style="display:none;">
            <h4 class="text-center">
                <a target="_parent" href="../treeStructure?userId=<?= htmlspecialchars($val['user_id']) ?>">
                    <?= htmlspecialchars($val['user_id']) ?>
                </a>
            </h4>
            <?php if ($leg): ?>
                <span class="leg-badge leg-<?= $leg ?>"><?= $leg ?></span>
            <?php endif; ?>
            <!-- Original tooltip markup preserved -->
            <div class="binery-tooltip">
                <div class="gritter-item-wrapper my-sticky-class" role="alert">
                    <div class="gritter-top"></div>
                    <div class="gritter-item">
                        <div class="gritter-with-image">
                            <span class="gritter-title"><?= htmlspecialchars($val['name']) ?></span>
                            <p>
                                User Id: <?= htmlspecialchars($val['user_id']) ?><br />
                                Account Status: <?= $statusLabel ?><br />
                                <?php global $con;
                                carryTeam($val['user_id'], $con); ?>
                            </p>
                        </div>
                        <div style="clear:both"></div>
                    </div>
                    <div class="gritter-bottom"></div>
                </div>
            </div>
        </div>
        <?php
    }

    function renderEmptyNode($leg = null)
    { ?>
        <div class="binary-item inactive-node">
            <div class="node-avatar">
                <span style="font-size:13px;color:#1a3050;">?</span>
                <span class="status-dot"></span>
            </div>
            <img src="assets/img/inactive-user.jpg" class="img-circle img-responsive" style="display:none;">
            <?php if ($leg): ?>
                <span class="leg-badge leg-<?= $leg ?>" style="opacity:0.3;"><?= $leg ?></span>
            <?php endif; ?>
        </div>
    <?php }
    ?>

    <div class="tree-outer">
        <div class="panel panel-inverse">
            <div class="panel-body">
                <div id="transformIt" style="position:relative;">

                    <svg id="conn-svg" xmlns="http://www.w3.org/2000/svg"></svg>

                    <div class="tree-header">Binary <span>Network</span> Tree</div>

                    <!-- ════════ ORIGINAL DB LOGIC ════════ -->
                    <?php
                    $member_id = $_GET['member_id'];
                    $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE member_id='$member_id'");
                    $parent_id1 = $parent_id2 = $parent_id3 = 0;
                    $parent_id4 = $parent_id5 = $parent_id6 = $parent_id7 = 0;
                    ?>

                    <!-- ROOT (1 col grid) -->
                    <?php if ($val = mysqli_fetch_array($result)):
                        $parent_id1 = $val['member_id']; ?>
                        <div class="tree-level lv0">
                            <div class="binery-background" id="col-root">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, null, ''); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- LEVEL 1 (2-col grid) -->
                    <div class="tree-level lv1">
                        <?php
                        /* L */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id1' AND legPosition=2");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id2 = $val['member_id']; ?>
                            <div class="binery-background" id="col-l">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'L'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-l"><?php renderEmptyNode('L'); ?></div>
                        <?php endif; ?>

                        <?php
                        /* R */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id1' AND legPosition=3");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id3 = $val['member_id']; ?>
                            <div class="binery-background" id="col-r">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'R'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-r"><?php renderEmptyNode('R'); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- LEVEL 2 (4-col grid) -->
                    <div class="tree-level lv2">
                        <?php
                        /* LL */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id2' AND legPosition=2");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id4 = $val['member_id']; ?>
                            <div class="binery-background" id="col-ll">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'L'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-ll"><?php renderEmptyNode('L'); ?></div>
                        <?php endif; ?>

                        <?php
                        /* LR */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id2' AND legPosition=3");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id5 = $val['member_id']; ?>
                            <div class="binery-background" id="col-lr">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'R'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-lr"><?php renderEmptyNode('R'); ?></div>
                        <?php endif; ?>

                        <?php
                        /* RL */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id3' AND legPosition=2");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id6 = $val['member_id']; ?>
                            <div class="binery-background" id="col-rl">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'L'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-rl"><?php renderEmptyNode('L'); ?></div>
                        <?php endif; ?>

                        <?php
                        /* RR */
                        $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parent_id3' AND legPosition=3");
                        if ($val = mysqli_fetch_array($result)):
                            $parent_id7 = $val['member_id']; ?>
                            <div class="binery-background" id="col-rr">
                                <?php if ($val['topupFlag'] == 1): ?><a
                                        href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                        target="_blank"><?php endif; ?>
                                    <?php renderNode($val, 'R'); ?>
                                    <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="binery-background" id="col-rr"><?php renderEmptyNode('R'); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- LEVEL 3 (8-col grid) -->
                    <div class="tree-level lv3">
                        <?php
                        $l3 = [
                            ['col-lll', $parent_id4, 2, 'L'],
                            ['col-llr', $parent_id4, 3, 'R'],
                            ['col-lrl', $parent_id5, 2, 'L'],
                            ['col-lrr', $parent_id5, 3, 'R'],
                            ['col-rll', $parent_id6, 2, 'L'],
                            ['col-rlr', $parent_id6, 3, 'R'],
                            ['col-rrl', $parent_id7, 2, 'L'],
                            ['col-rrr', $parent_id7, 3, 'R'],
                        ];
                        foreach ($l3 as [$colId, $parentId, $legPos, $leg]):
                            $result = mysqli_query($con, "SELECT member_id,name,user_id,date_time,topupFlag,activationDate,sponser_id FROM meddolic_user_details WHERE placeholderId='$parentId' AND legPosition=$legPos");
                            if ($val = mysqli_fetch_array($result)): ?>
                                <div class="binery-background" id="<?= $colId ?>">
                                    <?php if ($val['topupFlag'] == 1): ?><a
                                            href="https://futurevison.world/authUserRegister?affiliateCode=<?= $val['user_id'] ?>"
                                            target="_blank"><?php endif; ?>
                                        <?php renderNode($val, $leg); ?>
                                        <?php if ($val['topupFlag'] == 1): ?></a><?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="binery-background" id="<?= $colId ?>"><?php renderEmptyNode($leg); ?></div>
                            <?php endif;
                        endforeach; ?>
                    </div>

                    <!-- LEGEND -->
                    <div class="tree-legend">
                        <div class="tree-legend-item">
                            <div class="legend-dot active-d"></div> Active member
                        </div>
                        <div class="tree-legend-item">
                            <div class="legend-dot inactive-d"></div> Inactive / empty
                        </div>
                        <div class="tree-legend-item">
                            <div class="legend-dot online-d"></div> Online now
                        </div>
                    </div>

                </div><!-- /#transformIt -->
            </div>
        </div>
    </div>

    <!-- ══ SVG CONNECTOR SCRIPT ══ -->
    <script>
        (function () {
            /* Get the FIRST .binary-item inside a selector */
            function getNode(sel) {
                return document.querySelector(sel + ' .binary-item') ||
                    document.querySelector(sel + '.binary-item');
            }
            function base() { return document.getElementById('transformIt').getBoundingClientRect(); }
            function midX(el) { var b = base(), r = el.getBoundingClientRect(); return r.left - b.left + r.width / 2; }
            function botY(el) { var b = base(), r = el.getBoundingClientRect(); return r.bottom - b.top; }
            function topY(el) { var b = base(), r = el.getBoundingClientRect(); return r.top - b.top; }

            function draw() {
                var svg = document.getElementById('conn-svg');
                if (!svg) return;
                svg.innerHTML = '';

                /* Define parent-id → [child-id, child-id] */
                var edges = [
                    ['#col-root', ['#col-l', '#col-r']],
                    ['#col-l', ['#col-ll', '#col-lr']],
                    ['#col-r', ['#col-rl', '#col-rr']],
                    ['#col-ll', ['#col-lll', '#col-llr']],
                    ['#col-lr', ['#col-lrl', '#col-lrr']],
                    ['#col-rl', ['#col-rll', '#col-rlr']],
                    ['#col-rr', ['#col-rrl', '#col-rrr']],
                ];

                edges.forEach(function (edge) {
                    var pEl = getNode(edge[0]);
                    if (!pEl) return;
                    var x1 = midX(pEl), y1 = botY(pEl);

                    edge[1].forEach(function (childSel) {
                        var cEl = getNode(childSel);
                        if (!cEl) return;
                        var x2 = midX(cEl), y2 = topY(cEl);
                        var my = (y1 + y2) / 2;

                        var active = pEl.classList.contains('active-node') &&
                            cEl.classList.contains('active-node');
                        var color = active ? '#2a7fff' : '#0d1e30';
                        var w = active ? '1.5' : '0.8';
                        var d = 'M' + x1 + ',' + y1 + ' C' + x1 + ',' + my + ' ' + x2 + ',' + my + ' ' + x2 + ',' + y2;

                        var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                        path.setAttribute('d', d);
                        path.setAttribute('fill', 'none');
                        path.setAttribute('stroke', color);
                        path.setAttribute('stroke-width', w);
                        if (!active) path.setAttribute('stroke-dasharray', '4,3');
                        svg.appendChild(path);

                        if (active) {
                            var dot = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                            dot.setAttribute('r', '3');
                            dot.setAttribute('fill', '#00d4ff');
                            dot.setAttribute('opacity', '0.8');
                            var am = document.createElementNS('http://www.w3.org/2000/svg', 'animateMotion');
                            am.setAttribute('dur', '2.6s');
                            am.setAttribute('repeatCount', 'indefinite');
                            am.setAttribute('path', d);
                            dot.appendChild(am);
                            svg.appendChild(dot);
                        }
                    });
                });
            }

            window.addEventListener('load', function () { setTimeout(draw, 200); });
            window.addEventListener('resize', function () { setTimeout(draw, 60); });
        })();
    </script>

</body>

</html>
<?php include("../../close-connection.php"); ?>