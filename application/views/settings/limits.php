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
            <a class="nav-link active" href="<?php echo site_url('settings/limits'); ?>">Limits</a>
            <a class="nav-link" href="<?php echo site_url('auth/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <h2 class="mb-4">Rate Limits &amp; Cost Controls</h2>

    <?php if ( ! empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ( ! empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php echo form_open('settings/save_limits'); ?>

        <div class="card mb-4">
            <div class="card-header">Global Monthly Message Cap</div>
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <label for="monthly_message_cap" class="form-label">Maximum messages per calendar month</label>
                        <input type="number" class="form-control" id="monthly_message_cap"
                               name="monthly_message_cap" min="1" step="1" required
                               value="<?php echo htmlspecialchars($monthly_message_cap); ?>">
                        <div class="form-text">
                            When this limit is reached, all outbound notifications are paused until the next billing period
                            or the cap is raised.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Per-User Rate Limit</div>
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <label for="per_user_rate_limit" class="form-label">Maximum requests per minute per user</label>
                        <input type="number" class="form-control" id="per_user_rate_limit"
                               name="per_user_rate_limit" min="1" step="1" required
                               value="<?php echo htmlspecialchars($per_user_rate_limit); ?>">
                        <div class="form-text">
                            Requests exceeding this limit will receive HTTP 429 responses. Applies per API-authenticated user.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Alert Threshold</div>
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <label for="alert_threshold_pct" class="form-label">Alert when usage reaches (% of monthly cap)</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="alert_threshold_pct"
                                   name="alert_threshold_pct" min="1" max="100" step="1" required
                                   value="<?php echo htmlspecialchars($alert_threshold_pct); ?>">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text">
                            A warning banner will appear on the dashboard when monthly usage reaches this percentage of the cap.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Limits</button>

    <?php echo form_close(); ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
