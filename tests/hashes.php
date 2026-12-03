<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/database.php';

$db = database();
$query = $db->prepare('SELECT password_hash FROM users WHERE email = ?');

foreach ([
    'carlos@example.test' => 'SEED_EMPLOYEE_PASSWORD',
    'mariana@example.test' => 'SEED_EMPLOYEE_PASSWORD',
    'roberto@example.test' => 'SEED_ADMIN_PASSWORD',
] as $email => $variable) {
    $query->execute([$email]);
    $password = getenv($variable);
    $hash = $query->fetchColumn();
    if (!$password || !$hash || $hash === $password || !password_verify($password, $hash)) {
        fwrite(STDERR, "A verificação do hash falhou para $email.\n");
        exit(1);
    }
}

echo "03 | hashes das três contas de demonstração verificados.\n";
