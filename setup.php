<?php
declare(strict_types=1);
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
$db->commit();
echo "Demo clubs and kits ready.\n";
