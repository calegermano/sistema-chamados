<?php
declare(strict_types=1);

const CATEGORIES = ['hardware' => 'Hardware', 'software' => 'Software', 'rede' => 'Rede', 'outros' => 'Outros'];
const PRIORITIES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];
const STATUSES = ['pendente' => 'Pendente', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];
const NEXT_STATUS = ['pendente' => 'em_atendimento', 'em_atendimento' => 'resolvido'];

function findTicket(PDO $db, int $id, array $user): array
{
    $sql = 'SELECT t.*, u.nome AS autor, u.email AS autor_email FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = ?';
    $params = [$id];
    if ($user['perfil'] !== 'admin') {
        $sql .= ' AND t.user_id = ?';
        $params[] = $user['id'];
    }
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetch() ?: abortRequest(404, 'Chamado não encontrado.');
}

function dashboard(PDO $db, array $user): array
{
    $sql = 'SELECT t.*, u.nome AS autor FROM tickets t JOIN users u ON u.id = t.user_id';
    $params = [];
    if ($user['perfil'] !== 'admin') {
        $sql .= ' WHERE t.user_id = ?';
        $params[] = $user['id'];
    }
    $query = $db->prepare($sql . ' ORDER BY t.created_at DESC, t.id DESC');
    $query->execute($params);
    $tickets = $query->fetchAll();
    $counts = array_fill_keys(array_keys(STATUSES), 0);
    foreach ($tickets as $ticket) {
        ++$counts[$ticket['status']];
    }
    return [$tickets, $counts];
}
