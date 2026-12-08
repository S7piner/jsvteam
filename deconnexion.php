<?php
require __DIR__ . '/inc/bootstrap.php';
if (is_post()) {
    check_csrf();
    clear_remember();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('info', 'Vous êtes déconnecté(e).');
}
redirect('index.php');
