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
            <a class="nav-link active" href="<?php echo site_url('settings/toggles'); ?>">Toggles</a>
            <a class="nav-link" href="<?php echo site_url('settings/limits'); ?>">Limits</a>
            <a class="nav-link" href="<?php echo site_url('auth/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <h2 class="mb-4">Feature Toggles</h2>

    <?php if ( ! empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($global_kill_switch): ?>
        <div class="alert alert-danger">
            <strong>Global kill switch is ON.</strong> All outbound notifications are disabled regardless of individual toggle states.
        </div>
    <?php endif; ?>

    <?php echo form_open('settings/save_toggles'); ?>

        <div class="card mb-4">
            <div class="card-header bg-danger text-white">Global Kill Switch</div>
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch"
                           id="global_kill_switch" name="global_kill_switch" value="1"
                           <?php echo $global_kill_switch ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="global_kill_switch">
                        Disable all outbound notifications
                    </label>
                </div>
                <div class="form-text">
                    When enabled, no SMS or email notifications will be sent, regardless of individual channel settings.
                    Use this as an emergency shutoff.
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Channel Toggles</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge <?php echo $sms_enabled ? 'bg-success' : 'bg-secondary'; ?> me-2">
                                        <?php echo $sms_enabled ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    <h5 class="card-title mb-0">SMS (Twilio)</h5>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="sms_enabled" name="sms_enabled" value="1"
                                           <?php echo $sms_enabled ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_enabled">Enable SMS delivery</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge <?php echo $email_enabled ? 'bg-success' : 'bg-secondary'; ?> me-2">
                                        <?php echo $email_enabled ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    <h5 class="card-title mb-0">Email (SendGrid)</h5>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="email_enabled" name="email_enabled" value="1"
                                           <?php echo $email_enabled ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="email_enabled">Enable email delivery</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Toggles</button>

    <?php echo form_close(); ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
