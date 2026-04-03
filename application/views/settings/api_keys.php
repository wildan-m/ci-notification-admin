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
            <a class="nav-link active" href="<?php echo site_url('settings/api_keys'); ?>">API Keys</a>
            <a class="nav-link" href="<?php echo site_url('settings/toggles'); ?>">Toggles</a>
            <a class="nav-link" href="<?php echo site_url('settings/limits'); ?>">Limits</a>
            <a class="nav-link" href="<?php echo site_url('auth/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <h2 class="mb-4">API Key Management</h2>

    <?php if ( ! empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ( ! empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php foreach ($keys as $key_name => $key_info): ?>
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong><?php echo htmlspecialchars($key_info['label']); ?></strong>
                <?php if ( ! empty($key_info['updated_at'])): ?>
                    <small class="text-muted">Last rotated: <?php echo htmlspecialchars($key_info['updated_at']); ?></small>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Current Value</label>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace" readonly
                               value="<?php echo htmlspecialchars($key_info['masked_value'] ?? 'Not configured'); ?>">
                        <button type="button" class="btn btn-outline-secondary btn-test-connection"
                                data-provider="<?php echo htmlspecialchars($key_name === 'sendgrid_api_key' ? 'sendgrid' : 'twilio'); ?>">
                            Test Connection
                        </button>
                    </div>
                </div>

                <?php echo form_open('settings/save_key'); ?>
                    <input type="hidden" name="key_name" value="<?php echo htmlspecialchars($key_name); ?>">
                    <div class="input-group">
                        <input type="password" name="key_value" class="form-control"
                               placeholder="Enter new key value" autocomplete="off" minlength="8" required>
                        <button type="submit" class="btn btn-primary">Rotate Key</button>
                    </div>
                    <div class="form-text">Enter the new credential value. The previous value will be replaced and cannot be recovered.</div>
                <?php echo form_close(); ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div id="test-result" class="mt-3" style="display:none;"></div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.btn-test-connection').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var provider = this.getAttribute('data-provider');
        var resultDiv = document.getElementById('test-result');
        var button = this;

        button.disabled = true;
        button.textContent = 'Testing...';
        resultDiv.style.display = 'none';

        var formData = new FormData();
        formData.append('provider', provider);
        formData.append('<?php echo $this->security->get_csrf_token_name(); ?>',
                        '<?php echo $this->security->get_csrf_hash(); ?>');

        fetch('<?php echo site_url("settings/test_connection"); ?>', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            resultDiv.style.display = 'block';
            resultDiv.className = 'mt-3 alert ' + (data.success ? 'alert-success' : 'alert-danger');
            resultDiv.textContent = provider.charAt(0).toUpperCase() + provider.slice(1) + ': ' + data.message;
        })
        .catch(function() {
            resultDiv.style.display = 'block';
            resultDiv.className = 'mt-3 alert alert-danger';
            resultDiv.textContent = 'Request failed. Check your network connection.';
        })
        .finally(function() {
            button.disabled = false;
            button.textContent = 'Test Connection';
        });
    });
});
</script>
</body>
</html>
