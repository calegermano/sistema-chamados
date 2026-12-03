<?php
declare(strict_types=1);

require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/http.php';
require __DIR__ . '/../app/tickets.php';

header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('chamados_session');
session_set_cookie_params([
    'path' => '/',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('SESSION_SECURE') === '1',
    'httponly' => true,
    'samesite' => 'Lax',
]);
try {
    if (!session_start()) {
        throw new RuntimeException('Falha ao abrir sessão.');
    }
    $db = database();
    $user = null;
    if (isset($_SESSION['user_id'])) {
        $query = $db->prepare('SELECT id, nome, perfil FROM users WHERE id = ?');
        $query->execute([$_SESSION['user_id']]);
        $user = $query->fetch() ?: null;
    }

    $page = $_GET['page'] ?? ($user ? 'painel' : 'login');
    $routes = [
        'login' => ['GET', 'POST'], 'cadastro' => ['GET', 'POST'], 'sair' => ['POST'],
        'painel' => ['GET'], 'novo' => ['GET', 'POST'], 'chamado' => ['GET'],
        'editar' => ['GET', 'POST'], 'excluir' => ['POST'], 'atender' => ['POST'],
    ];
    if (!is_string($page) || !isset($routes[$page])) {
        abortRequest(404, 'Página não encontrada.');
    }
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $routes[$page], true)) {
        header('Allow: ' . implode(', ', $routes[$page]));
        abortRequest(405, 'Método indisponível para esta página.');
    }
    $public = in_array($page, ['login', 'cadastro'], true);
    if (!$public && !$user) {
        redirect('?page=login');
    }
    if ($public && $user) {
        redirect('?page=painel');
    }
    $admin = $user && $user['perfil'] === 'admin';
    if (($page === 'atender' && !$admin) || (in_array($page, ['novo', 'editar'], true) && $admin)) {
        abortRequest(403, 'Seu perfil não tem permissão para esta operação.');
    }
    $isPost = $method === 'POST';
    if ($isPost && !hash_equals(csrfToken(), input('csrf'))) {
        abortRequest(403, 'Formulário expirado ou inválido. Volte à página e tente de novo.');
    }

    $error = null;
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $form = [];

    if ($page === 'sair') {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $cookie['path'], 'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'], 'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
        redirect('?page=login');
    }

    if ($public && $isPost) {
        $email = strtolower(trim(input('email')));
        $password = input('senha');
        $form = ['email' => $email, 'nome' => trim(input('nome'))];
        if ($page === 'login') {
            $query = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $query->execute([$email]);
            $account = $query->fetch();
            if ($account && strlen($password) <= 72 && !str_contains($password, "\0")
                && password_verify($password, $account['password_hash'])) {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Falha ao regenerar sessão.');
                }
                $_SESSION = ['user_id' => $account['id']];
                redirect('?page=painel');
            }
            $error = 'E-mail ou senha inválidos.';
        } elseif (!textLength($form['nome'], 2, 100) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Informe um nome de 2 a 100 caracteres e um e-mail válido.';
        } elseif (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'A senha deve ter de 12 a 72 bytes.';
        } elseif ($password !== input('confirmacao')) {
            $error = 'A confirmação precisa corresponder à senha.';
        } else {
            try {
                $query = $db->prepare("INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, 'funcionario')");
                $query->execute([$form['nome'], $email, password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['flash'] = 'Conta criada. Entre com seu e-mail e senha.';
                redirect('?page=login');
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                    throw $exception;
                }
                $error = 'Já existe uma conta com esse e-mail.';
            }
        }
    }

    if (in_array($page, ['chamado', 'editar', 'excluir', 'atender'], true)) {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            abortRequest(404, 'Chamado não encontrado.');
        }
        $ticket = findTicket($db, $id, $user);
        if (!$admin && in_array($page, ['editar', 'excluir'], true) && $ticket['status'] !== 'pendente') {
            abortRequest(403, 'Somente chamados pendentes podem ser editados ou excluídos pelo autor.');
        }
    }

    if ($page === 'novo' || $page === 'editar') {
        $form = $ticket ?? [];
        if ($isPost) {
            $form = [
                'titulo' => trim(input('titulo')), 'descricao' => trim(input('descricao')),
                'categoria' => input('categoria'), 'prioridade' => input('prioridade'),
            ];
            if (!textLength($form['titulo'], 3, 150) || !textLength($form['descricao'], 10, 5000)
                || !isset(CATEGORIES[$form['categoria']], PRIORITIES[$form['prioridade']])) {
                $error = 'Preencha o título (3 a 150 caracteres), a descrição (10 a 5.000), a categoria e a prioridade.';
            } elseif ($page === 'novo') {
                $query = $db->prepare('INSERT INTO tickets (titulo, descricao, categoria, prioridade, user_id) VALUES (?, ?, ?, ?, ?)');
                $query->execute([...array_values($form), $user['id']]);
                $_SESSION['flash'] = 'Chamado aberto.';
                redirect('?page=chamado&id=' . $db->lastInsertId());
            } else {
                $query = $db->prepare("UPDATE tickets SET titulo = ?, descricao = ?, categoria = ?, prioridade = ? WHERE id = ? AND user_id = ? AND status = 'pendente'");
                $query->execute([...array_values($form), $id, $user['id']]);
                if ($query->rowCount() === 0 && findTicket($db, $id, $user)['status'] !== 'pendente') {
                    abortRequest(409, 'O chamado já mudou de status.');
                }
                $_SESSION['flash'] = 'Chamado atualizado.';
                redirect('?page=chamado&id=' . $id);
            }
        }
    }

    if ($page === 'excluir') {
        $sql = 'DELETE FROM tickets WHERE id = ?';
        $params = [$id];
        if (!$admin) {
            $sql .= " AND user_id = ? AND status = 'pendente'";
            $params[] = $user['id'];
        }
        $query = $db->prepare($sql);
        $query->execute($params);
        if ($query->rowCount() !== 1) {
            abortRequest(409, 'O chamado já foi alterado ou excluído.');
        }
        $_SESSION['flash'] = 'Chamado excluído.';
        redirect('?page=painel');
    }

    if ($page === 'atender') {
        $requested = input('status');
        $response = trim(input('resposta'));
        $current = $ticket['status'];
        $next = NEXT_STATUS[$current] ?? $current;
        if (($requested !== $current && $requested !== $next)
            || ($response !== '' && !textLength($response, 1, 5000))) {
            abortRequest(422, 'Confirme a etapa atual ou avance uma etapa. A resposta pode ter até 5.000 caracteres.');
        }
        $query = $db->prepare('UPDATE tickets SET status = ?, resposta = ? WHERE id = ? AND status = ? AND resposta <=> ?');
        $query->execute([$requested, $response === '' ? null : $response, $id, $current, $ticket['resposta']]);
        if ($query->rowCount() === 0) {
            $latest = findTicket($db, $id, $user);
            if ($latest['status'] !== $requested || ($latest['resposta'] ?? '') !== $response) {
                abortRequest(409, 'O chamado já foi atualizado. Reabra-o antes de salvar.');
            }
        }
        $_SESSION['flash'] = 'Atendimento atualizado.';
        redirect('?page=chamado&id=' . $id);
    }

    if ($page === 'painel') {
        [$tickets, $counts] = dashboard($db, $user);
    }
    if ($error !== null) {
        http_response_code(422);
    }
    require __DIR__ . '/../app/view.php';
} catch (Throwable $exception) {
    error_log('Sistema de chamados: ' . get_class($exception) . ' (' . $exception->getCode() . ')');
    abortRequest(500, 'O sistema não conseguiu concluir a operação.');
}
