<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($title); ?> - Notification Control Panel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo site_url('settings'); ?>">Notification Control Panel</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="<?php echo site_url('settings'); ?>">Dashboard</a>
            <a class="nav-link" href="<?php echo site_url('settings/api_keys'); ?>">API Keys</a>
            <a class="nav-link" href="<?php echo site_url('settings/toggles'); ?>">Toggles</a>
            <a class="nav-link" href="<?php echo site_url('settings/limits'); ?>">Limits</a>
            <a class="nav-link" href="<?php echo site_url('auth/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <?php if ( ! empty($cap_exceeded)): ?>
        <div class="alert alert-danger">
            <strong>Monthly message cap exceeded.</strong> All outbound notifications are paused until the cap is raised or the billing period resets.
        </div>
    <?php elseif ( ! empty($near_cap)): ?>
        <div class="alert alert-warning">
            <strong>Approaching monthly cap.</strong> <?php echo number_format($messages_month); ?> of <?php echo number_format($monthly_cap); ?> messages used
            (<?php echo round($messages_month / max($monthly_cap, 1) * 100); ?>%).
        </div>
    <?php endif; ?>

    <h2 class="mb-4">Usage Overview</h2>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <h6 class="card-title">Messages Today</h6>
                    <p class="card-text display-6"><?php echo number_format($messages_today); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-info">
                <div class="card-body">
                    <h6 class="card-title">Messages This Month</h6>
                    <p class="card-text display-6"><?php echo number_format($messages_month); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-danger">
                <div class="card-body">
                    <h6 class="card-title">Failures Today</h6>
                    <p class="card-text display-6"><?php echo number_format($failures_today); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-secondary">
                <div class="card-body">
                    <h6 class="card-title">Avg Response Time</h6>
                    <p class="card-text display-6"><?php echo htmlspecialchars($avg_response); ?> ms</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Monthly Cap Progress</div>
                <div class="card-body">
                    <?php
                        $pct = ($monthly_cap > 0) ? min(100, round($messages_month / $monthly_cap * 100)) : 0;
                        $bar_class = $pct >= 90 ? 'bg-danger' : ($pct >= (int) $alert_pct ? 'bg-warning' : 'bg-success');
                    ?>
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar <?php echo $bar_class; ?>" role="progressbar"
                             style="width: <?php echo $pct; ?>%"
                             aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php echo $pct; ?>%
                        </div>
                    </div>
                    <p class="mt-2 text-muted">
                        <?php echo number_format($messages_month); ?> / <?php echo number_format($monthly_cap); ?> messages
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Failures This Month</div>
                <div class="card-body">
                    <p class="display-6 text-danger"><?php echo number_format($failures_month); ?></p>
                    <?php if ($messages_month > 0): ?>
                        <p class="text-muted">
                            Failure rate: <?php echo round($failures_month / $messages_month * 100, 2); ?>%
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <h3 class="mb-3">Breakdown by Provider</h3>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Provider</th>
                <th>Total Messages</th>
                <th>Successful</th>
                <th>Failed</th>
                <th>Avg Response (ms)</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( ! empty($by_provider)): ?>
                <?php foreach ($by_provider as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(ucfirst($row->provider)); ?></td>
                        <td><?php echo number_format($row->total); ?></td>
                        <td><?php echo number_format($row->success_count); ?></td>
                        <td><?php echo number_format($row->failure_count); ?></td>
                        <td><?php echo htmlspecialchars($row->avg_ms); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-muted text-center">No usage data for this period.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
