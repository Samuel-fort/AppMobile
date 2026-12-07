<?php
define('DB_PATH', dirname(__DIR__) . '/storage/bibliotheque.sqlite');
define('LOAN_DAYS', 14);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MINUTES', 15);
define('SESSION_IDLE_MINUTES', 30);
define('RESET_TOKEN_MINUTES', 60);
define('MAIL_LOG_PATH', dirname(__DIR__) . '/storage/mails.log');
define('APP_LOG_PATH', dirname(__DIR__) . '/storage/logs/app.log');
