<?php
/** Authenticated backup encryption: legacy AES-GCM helpers and streaming v2 archives. */
declare(strict_types=1);

function backup_key(): string
{
    require_once __DIR__ . '/../config/runtime.php';
    $path = deployment_value('COOPVOTE_BACKUP_KEY_FILE', 'backup_key_file', '');
    $real = is_string($path) && $path !== '' ? @realpath($path) : false;
    $web = realpath(__DIR__ . '/..');
    if (!$real || !is_file($real) || !is_readable($real) || str_starts_with($real, $web . DIRECTORY_SEPARATOR)
        || (PHP_OS_FAMILY !== 'Windows' && (fileperms($real) & 0077) !== 0)) {
        throw new RuntimeException('Encrypted backup is unavailable. Contact the hosting administrator.');
    }
    $hex = trim((string) @file_get_contents($real));
    if (!preg_match('/^[a-f0-9]{64}$/iD', $hex)) {
        throw new RuntimeException('Encrypted backup is unavailable. Contact the hosting administrator.');
    }
    return hex2bin($hex);
}

function backup_encrypt(string $plaintext, string $key): string
{
    if (strlen($key) !== 32) throw new InvalidArgumentException('Expected a 256-bit key.');
    $nonce = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, 'CoopVote-backup-v1', 16);
    if ($ciphertext === false) throw new RuntimeException('Backup encryption failed.');
    return "CVBACKUP1\n" . $nonce . $tag . $ciphertext;
}

function backup_decrypt(string $envelope, string $key): string
{
    if (strlen($key) !== 32 || strlen($envelope) < 38 || substr($envelope, 0, 10) !== "CVBACKUP1\n") {
        throw new RuntimeException('Invalid encrypted backup.');
    }
    $plaintext = openssl_decrypt(substr($envelope, 38), 'aes-256-gcm', $key, OPENSSL_RAW_DATA,
        substr($envelope, 10, 12), substr($envelope, 22, 16), 'CoopVote-backup-v1');
    if ($plaintext === false) throw new RuntimeException('Backup authentication failed: wrong key or modified file.');
    return $plaintext;
}

/** Version 2 uses libsodium's authenticated file stream with bounded memory. */
function backup_crypto_ready(): void
{
    if (!function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')) {
        throw new RuntimeException('Encrypted backup is unavailable. Contact the hosting administrator.');
    }
}

function backup_write_all($stream, string $bytes): void
{
    for ($offset = 0, $length = strlen($bytes); $offset < $length;) {
        $written = fwrite($stream, substr($bytes, $offset));
        if ($written === false || $written === 0) throw new RuntimeException('Backup file write failed.');
        $offset += $written;
    }
}

function backup_read_exact($stream, int $length): string
{
    $bytes = '';
    while (strlen($bytes) < $length) {
        $part = fread($stream, $length - strlen($bytes));
        if ($part === false || $part === '') throw new RuntimeException('Invalid or incomplete encrypted backup.');
        $bytes .= $part;
    }
    return $bytes;
}

function backup_encrypt_stream($input, $output, string $key): void
{
    backup_crypto_ready();
    if (strlen($key) !== 32) throw new RuntimeException('Invalid backup key.');
    [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
    try {
        backup_write_all($output, "CVBACKUP2\n" . $header);
        while (!feof($input)) {
            $plain = fread($input, 65536);
            if ($plain === false) throw new RuntimeException('Backup file read failed.');
            if ($plain === '') {
                if (!feof($input)) throw new RuntimeException('Backup file read stalled.');
                break;
            }
            $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $plain, 'CoopVote-backup-v2');
            backup_write_all($output, pack('N', strlen($cipher)) . $cipher);
        }
        $final = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', 'CoopVote-backup-v2', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
        backup_write_all($output, pack('N', strlen($final)) . $final);
        if (!fflush($output)) throw new RuntimeException('Backup file flush failed.');
    } finally { sodium_memzero($state); }
}

/** Returns plaintext only after authenticating the entire archive and its final tag. */
function backup_decrypt_file($input, string $key)
{
    backup_crypto_ready();
    if (strlen($key) !== 32 || backup_read_exact($input, 10) !== "CVBACKUP2\n") throw new RuntimeException('Invalid encrypted backup or key.');
    $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull(backup_read_exact($input, 24), $key);
    $plain = tmpfile();
    if ($plain === false) throw new RuntimeException('Could not prepare private recovery storage.');
    try {
        while (true) {
            $length = unpack('N', backup_read_exact($input, 4))[1];
            if ($length < 17 || $length > 65553) throw new RuntimeException('Invalid encrypted backup record.');
            $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, backup_read_exact($input, $length), 'CoopVote-backup-v2');
            if ($result === false) throw new RuntimeException('Backup authentication failed: wrong key or modified file.');
            [$bytes, $tag] = $result;
            if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                if ($bytes !== '' || fread($input, 1) !== '' || !feof($input)) throw new RuntimeException('Invalid encrypted backup ending.');
                break;
            }
            if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE) throw new RuntimeException('Invalid encrypted backup tag.');
            backup_write_all($plain, $bytes);
        }
        rewind($plain);
        return $plain;
    } catch (Throwable $error) { fclose($plain); throw $error; }
    finally { sodium_memzero($state); }
}

/** Refuse overwrite and keep recovery artifacts outside the website in a private directory. */
function backup_private_output(string $path)
{
    $parent = realpath(dirname($path));
    $web = realpath(__DIR__ . '/..');
    if (!$parent || $parent === $web || str_starts_with($parent, $web . DIRECTORY_SEPARATOR)
        || (PHP_OS_FAMILY !== 'Windows' && (fileperms($parent) & 0077) !== 0)) {
        throw new RuntimeException('Use an existing private directory outside the website (0700).');
    }
    $mask = umask(0077);
    try { $file = @fopen($path, 'xb'); } finally { umask($mask); }
    if (!$file) throw new RuntimeException('Output already exists or cannot be created.');
    return $file;
}
