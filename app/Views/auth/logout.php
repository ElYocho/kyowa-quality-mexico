<?php
$user = auth_user();
if ($user) {
    audit_log('auth.logout', (int)$user['id'], 'usuarios', (int)$user['id']);
}
auth_logout();
redirect('home');
