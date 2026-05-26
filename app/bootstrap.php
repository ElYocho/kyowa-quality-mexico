<?php

declare(strict_types=1);

require __DIR__ . '/Core/config.php';
require __DIR__ . '/Core/security.php';
require __DIR__ . '/Core/database.php';
require __DIR__ . '/Core/helpers.php';
require __DIR__ . '/Core/audit.php';
require __DIR__ . '/Core/cms.php';
require __DIR__ . '/Core/auth.php';

security_headers();
secure_session_start();
enforce_session_security();
