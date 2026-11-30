<?php
declare(strict_types=1);
$pilot = ($argv[1] ?? '') === '--pilot';
if (count($argv) > ($pilot ? 2 : 1) || ($pilot && !getenv('DB_DATABASE'))) {
    fwrite(STDERR, "Use php setup.php for demo data or set DB_DATABASE and run php setup.php --pilot.\n");
    exit(2);
}

foreach (['storage/framework/sessions','storage/framework/views','storage/framework/cache/data','storage/logs','bootstrap/cache'] as $path) {
    $directory = __DIR__.'/'.$path;
    if (!is_dir($directory)) mkdir($directory, 0700, true);
}
if (!file_exists(__DIR__.'/.env')) {
    $key = base64_encode(random_bytes(32));
    file_put_contents(__DIR__.'/.env', "APP_NAME=Handover\nAPP_ENV=local\nAPP_KEY=base64:$key\nAPP_DEBUG=false\nCACHE_STORE=file\nSESSION_DRIVER=file\nSESSION_COOKIE=kit_handover\n");
    chmod(__DIR__.'/.env', 0600);
}
$db = new PDO('sqlite:'.(getenv('DB_DATABASE') ?: __DIR__.'/database/database.sqlite'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys=ON');
$db->beginTransaction();
$db->exec(file_get_contents(__DIR__.'/database/schema.sql'));
$mode = $pilot ? 'pilot' : 'demo';
$existing = $db->query('SELECT mode FROM installation WHERE id=1')->fetchColumn();
if (!$existing && $pilot && $db->query('SELECT EXISTS(SELECT 1 FROM clubs)')->fetchColumn()) {
    throw new RuntimeException('Use a new database for a pilot. This database contains existing club data.');
}
if ($existing && $existing !== $mode) {
    throw new RuntimeException('This database belongs to a different installation mode.');
}
if (!$existing) {
    $db->prepare('INSERT INTO installation VALUES (1,?,?)')->execute([$mode, bin2hex(random_bytes(16))]);
}
if (!$pilot) $db->exec(file_get_contents(__DIR__.'/database/demo.sql'));
$db->commit();
echo ucfirst($mode)." database ready.\n";
