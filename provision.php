<?php
declare(strict_types=1);

$path = getenv('DB_DATABASE');
if (!$path || !is_file($path)) {
    fwrite(STDERR, "Set DB_DATABASE to the pilot database created by php setup.php --pilot.\n");
    exit(2);
}
$db = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec('PRAGMA busy_timeout=5000');
if ($db->query('SELECT mode FROM installation WHERE id=1')->fetchColumn() !== 'pilot') {
    throw new RuntimeException('Member provisioning requires a pilot database.');
}
function validName(string $value): bool
{
    return trim($value) !== '' && mb_strlen($value) <= 80 && !preg_match('/[[:cntrl:]]/u', $value);
}

$command = $argv[1] ?? '';
if ($command === 'create-club' && count($argv) === 3 && validName($argv[2])) {
    $db->prepare('INSERT INTO clubs (name) VALUES (?)')->execute([trim($argv[2])]);
    echo "Created club ".$db->lastInsertId()."\n";
    exit;
}
if ($command === 'add-member' && count($argv) === 6) {
    [,,$club,$role,$name,$username] = $argv;
    if (ctype_digit($club) && in_array($role, ['custodian','borrower'], true)
        && validName($name) && preg_match('/^[a-zA-Z0-9._-]{3,48}$/D', $username)) {
        // Generate a credential locally and disclose it once after the membership and hash commit together.
        $password = bin2hex(random_bytes(16));
        $db->beginTransaction();
        $db->prepare('INSERT INTO members (club_id,name,role) VALUES (?,?,?)')->execute([$club, trim($name), $role]);
        $id = $db->lastInsertId();
        $db->prepare('INSERT INTO credentials VALUES (?,?,?)')->execute([$id, strtolower($username), password_hash($password, PASSWORD_DEFAULT)]);
        $db->commit();
        echo "Username: ".strtolower($username)."\nPassword: ".$password."\n";
        exit;
    }
}
fwrite(STDERR, "Usage:\n  php provision.php create-club 'Club name'\n  php provision.php add-member CLUB_ID custodian|borrower 'Display name' USERNAME\n");
exit(2);
