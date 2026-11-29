<?php
/** Offline authenticated recovery; never imports SQL or overwrites an existing file. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/backup-crypto.php';
$args = getopt('', ['mode:', 'key:', 'input:', 'output:']);
$input = $plain = $output = null;
$created = false;
try {
    $mode = $args['mode'] ?? '';
    if (!in_array($mode, ['keygen', 'encrypt', 'verify', 'decrypt'], true)) throw new RuntimeException('Use --mode=keygen|encrypt|verify|decrypt --key=/private/key [--input=archive --output=file].');
    backup_crypto_ready();
    if ($mode === 'keygen') {
        $output = backup_private_output($args['key'] ?? '');
        $created = true;
        backup_write_all($output, bin2hex(random_bytes(32)) . "\n");
        if (!fflush($output)) throw new RuntimeException('Recovery key write failed.');
        echo "Recovery key created privately. Retain a protected independent copy; never bundle it with the archive.\n";
    } else {
        if (isset($args['key'])) putenv('COOPVOTE_BACKUP_KEY_FILE=' . $args['key']);
        $key = backup_key();
        $input = @fopen($args['input'] ?? '', 'rb');
        if (!$input) throw new RuntimeException('Input file is unavailable.');
        if ($mode !== 'encrypt') $plain = backup_decrypt_file($input, $key);
        if ($mode !== 'verify') {
            $output = backup_private_output($args['output'] ?? '');
            $created = true;
            if ($mode === 'encrypt') backup_encrypt_stream($input, $output, $key);
            elseif (stream_copy_to_stream($plain, $output) === false) throw new RuntimeException('Recovery file write failed.');
            if (!fflush($output)) throw new RuntimeException('Recovery file flush failed.');
        }
        sodium_memzero($key);
        echo $mode === 'verify' ? "Archive fully authenticated. No database changes made.\n" : ($mode === 'encrypt' ? "Encrypted archive created; source retained.\n" : "Archive fully authenticated and decrypted into a private file. No database import performed.\n");
    }
} catch (Throwable $error) {
    if (is_resource($output)) { fclose($output); $output = null; }
    if ($created) @unlink($mode === 'keygen' ? ($args['key'] ?? '') : ($args['output'] ?? ''));
    fwrite(STDERR, 'Backup operation failed: ' . ($error instanceof RuntimeException ? $error->getMessage() : 'Check the operation and private file paths.') . PHP_EOL);
    exit(1);
} finally {
    foreach ([$input, $plain, $output] as $file) if (is_resource($file)) fclose($file);
}
