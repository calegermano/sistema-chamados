<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/database.php';

$password = getenv('SEED_ADMIN_PASSWORD');
$demo = in_array('--demo', $argv, true);
$demoPassword = getenv('SEED_EMPLOYEE_PASSWORD');

function validSeedPassword(string|false $password): bool
{
    return $password !== false && strlen($password) >= 12 && strlen($password) <= 72
        && !str_contains($password, "\0");
}

if (!validSeedPassword($password) || ($demo && !validSeedPassword($demoPassword))) {
    fwrite(STDERR, "Defina as senhas de inicialização com 12 a 72 bytes.\n");
    exit(1);
}

$db = database();
try {
    $db->beginTransaction();
    $insert = $db->prepare('INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, ?)');
    $insert->execute(['Roberto', 'roberto@example.test', password_hash($password, PASSWORD_DEFAULT), 'admin']);
    if ($demo) {
        $ticket = $db->prepare('INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade) VALUES (?, ?, ?, ?, ?)');
        foreach ([
            ['Carlos', 'carlos@example.test', 'Impressora indisponível', 'A impressora do setor deixou de responder.', 'hardware', 'alta'],
            ['Mariana', 'mariana@example.test', 'Falha na conexão', 'A rede cai durante as reuniões.', 'rede', 'media'],
        ] as [$name, $email, $title, $description, $category, $priority]) {
            $insert->execute([$name, $email, password_hash($demoPassword, PASSWORD_DEFAULT), 'funcionario']);
            $ticket->execute([$db->lastInsertId(), $title, $description, $category, $priority]);
        }
    }
    $db->commit();
    echo "Inicialização concluída.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Inicialização cancelada. Confira a configuração e se os e-mails já existem.\n");
    exit(1);
}
