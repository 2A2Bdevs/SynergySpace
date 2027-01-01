<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthPage.php';

AuthPage::render('login', 'Log in | SynergySpace', 'login.php');
