<?php
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    set_flash('warning', 'Veuillez vous connecter pour accéder à cette page.');
    redirect('/auth/login.php');
}