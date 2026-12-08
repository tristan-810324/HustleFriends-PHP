<?php
// Flash messages for the auth pages.
// Set a message right before a redirect; it is shown once on the next page.
// Types: 'error', 'success', 'info'.

if (!function_exists('auth_flash')) {
    function auth_flash(string $type, string $title, string $message): void
    {
        $_SESSION['auth_flash'] = [
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
        ];
    }
}

if (!function_exists('auth_flash_take')) {
    function auth_flash_take(): ?array
    {
        if (empty($_SESSION['auth_flash'])) {
            return null;
        }
        $flash = $_SESSION['auth_flash'];
        unset($_SESSION['auth_flash']);
        return $flash;
    }
}
