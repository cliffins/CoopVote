<?php
/** Deployment signing key is kept outside the document root. */
declare(strict_types=1);
$path = dirname(__DIR__, 2) . '/private/integrity-key.php';
if (!is_readable($path)) throw new RuntimeException('Configure a private integrity key or COOPVOTE_INTEGRITY_KEY.');
return require $path;
