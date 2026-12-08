<?php
// Inline alert used on every auth page.
// Expects $alert = ['type' => 'error'|'success'|'info', 'title' => string, 'message' => string] or null.
if (!empty($alert)):
    $alert_icons = [
        'error'   => 'bx-error-circle',
        'success' => 'bx-check-circle',
        'info'    => 'bx-info-circle',
    ];
    $alert_type = array_key_exists($alert['type'], $alert_icons) ? $alert['type'] : 'error';
?>
<div role="<?php echo $alert_type === 'error' ? 'alert' : 'status'; ?>" class="auth-alert auth-alert--<?php echo $alert_type; ?>">
    <span class="auth-alert__icon"><i class='bx <?php echo $alert_icons[$alert_type]; ?>'></i></span>
    <div class="auth-alert__body">
        <p class="auth-alert__title"><?php echo htmlspecialchars($alert['title'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="auth-alert__text"><?php echo htmlspecialchars($alert['message'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <button type="button" class="auth-alert__close" aria-label="Dismiss message" onclick="this.closest('.auth-alert').remove()">
        <i class='bx bx-x'></i>
    </button>
</div>
<?php endif; ?>
