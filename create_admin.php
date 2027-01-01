<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/config.php';
$name=$argv[1] ?? 'Administrator'; $email=strtolower(trim($argv[2] ?? 'admin@petmart.local')); $password=$argv[3] ?? '';
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12) {
    fwrite(STDERR,"Usage: php create_admin.php \"Admin Name\" admin@example.com \"LongPassword12!\"\nPassword must contain at least 12 characters.\n"); exit(1);
}
try {
    db()->prepare('INSERT INTO users(role_id,name,email,phone,password) SELECT id,?,?,?,? FROM roles WHERE name=\'admin\'')->execute([$name,$email,'',password_hash($password,PASSWORD_DEFAULT)]);
    fwrite(STDOUT,"Admin account created for {$email}.\n");
} catch (PDOException $e) { fwrite(STDERR,"Could not create admin. Check the database connection and ensure the email is unused.\n"); exit(1); }
