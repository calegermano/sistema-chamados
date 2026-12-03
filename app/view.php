<?php
$admin = ($user['perfil'] ?? '') === 'admin';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Central de chamados</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<header class="top"><nav class="wrap">
    <a class="brand" href="?page=painel">Central de chamados</a>
    <?php if (!empty($user)): ?>
        <span class="profile"><?= escape($user['nome']) ?> · <?= $admin ? 'Administrador' : 'Funcionário' ?></span>
        <form method="post" action="?page=sair"><?php csrfField(); ?><button class="quiet">Sair</button></form>
    <?php endif; ?>
</nav></header>
<main class="wrap">
<?php if (!empty($flash)): ?><p class="notice" role="status"><?= escape($flash) ?></p><?php endif; ?>
<?php if (!empty($error)): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?>

<?php if ($page === 'login' || $page === 'cadastro'): ?>
    <section class="card access">
        <h1><?= $page === 'login' ? 'Acesse sua conta' : 'Crie sua conta' ?></h1>
        <form method="post" action="?page=<?= escape($page) ?>" class="stack">
            <?php csrfField(); ?>
            <?php if ($page === 'cadastro'): ?>
                <label>Nome <input name="nome" autocomplete="name" required minlength="2" maxlength="100" value="<?= escape($form['nome'] ?? '') ?>"></label>
            <?php endif; ?>
            <label>E-mail <input name="email" type="email" autocomplete="email" required maxlength="254" value="<?= escape($form['email'] ?? '') ?>"></label>
            <label>Senha <input name="senha" type="password" required autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>"></label>
            <?php if ($page === 'cadastro'): ?>
                <small>Use de 12 a 72 bytes (12 a 72 caracteres ASCII).</small>
                <label>Confirme a senha <input name="confirmacao" type="password" required autocomplete="new-password"></label>
            <?php endif; ?>
            <button><?= $page === 'login' ? 'Entrar' : 'Cadastrar' ?></button>
        </form>
        <p><a href="<?= $page === 'login' ? '?page=cadastro' : '?page=login' ?>"><?= $page === 'login' ? 'Criar conta de funcionário' : 'Voltar ao login' ?></a></p>
    </section>

<?php elseif ($page === 'painel'): ?>
    <div class="heading">
        <h1><?= $admin ? 'Painel de atendimento' : 'Meus chamados' ?></h1>
        <?php if (!$admin): ?><a class="button" href="?page=novo">Abrir chamado</a><?php endif; ?>
    </div>
    <div class="stats">
        <?php foreach (['pendente' => 'Pendentes', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvidos'] as $key => $label): ?>
            <div class="card"><span><?= escape($label) ?></span><strong><?= escape($counts[$key]) ?></strong></div>
        <?php endforeach; ?>
    </div>
    <section class="card table" aria-label="Lista de chamados">
        <?php if (!$tickets): ?><p>Nenhum chamado por aqui ainda.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Chamado</th><?php if ($admin): ?><th>Autor</th><?php endif; ?><th>Prioridade</th><th>Status</th><th>Abertura</th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $item): ?>
                <tr>
                    <td><a href="?page=chamado&amp;id=<?= escape($item['id']) ?>"><?= escape($item['titulo']) ?></a></td>
                    <?php if ($admin): ?><td><?= escape($item['autor']) ?></td><?php endif; ?>
                    <td><?= escape(PRIORITIES[$item['prioridade']]) ?></td>
                    <td><span class="badge <?= escape($item['status']) ?>"><?= escape(STATUSES[$item['status']]) ?></span></td>
                    <td><?= escape($item['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'novo' || $page === 'editar'): ?>
    <a class="back" href="<?= $page === 'editar' ? '?page=chamado&amp;id=' . escape($id) : '?page=painel' ?>">← Voltar</a>
    <section class="card editor">
        <h1><?= $page === 'novo' ? 'Abrir chamado' : 'Editar chamado' ?></h1>
        <form method="post" class="stack">
            <?php csrfField(); ?>
            <label>Título <input name="titulo" required minlength="3" maxlength="150" value="<?= escape($form['titulo'] ?? '') ?>"></label>
            <label>Descrição <textarea name="descricao" rows="6" required minlength="10" maxlength="5000"><?= escape($form['descricao'] ?? '') ?></textarea></label>
            <div class="fields">
                <label>Categoria <select name="categoria" required><option value="">Selecione</option><?php options(CATEGORIES, $form['categoria'] ?? ''); ?></select></label>
                <label>Prioridade <select name="prioridade" required><option value="">Selecione</option><?php options(PRIORITIES, $form['prioridade'] ?? ''); ?></select></label>
            </div>
            <button>Salvar chamado</button>
        </form>
    </section>

<?php elseif ($page === 'chamado'): ?>
    <a class="back" href="?page=painel">← Voltar ao painel</a>
    <article class="card editor">
        <span class="badge <?= escape($ticket['status']) ?>"><?= escape(STATUSES[$ticket['status']]) ?></span>
        <h1><?= escape($ticket['titulo']) ?></h1>
        <dl class="details">
            <div><dt>Categoria</dt><dd><?= escape(CATEGORIES[$ticket['categoria']]) ?></dd></div>
            <div><dt>Prioridade</dt><dd><?= escape(PRIORITIES[$ticket['prioridade']]) ?></dd></div>
            <div><dt>Abertura</dt><dd><?= escape($ticket['created_at']) ?></dd></div>
            <?php if ($admin): ?><div><dt>Autor</dt><dd><?= escape($ticket['autor']) ?> · <?= escape($ticket['autor_email']) ?></dd></div><?php endif; ?>
        </dl>
        <h2>Descrição</h2>
        <p class="multiline"><?= escape($ticket['descricao']) ?></p>
        <?php if ($admin): ?>
            <h2>Atendimento</h2>
            <form method="post" action="?page=atender&amp;id=<?= escape($id) ?>" class="stack">
                <?php csrfField(); ?>
                <label>Status <select name="status"><?php
                    $status = $ticket['status'];
                    $choices = [$status => STATUSES[$status]];
                    if (isset(NEXT_STATUS[$status])) {
                        $next = NEXT_STATUS[$status];
                        $choices[$next] = STATUSES[$next];
                    }
                    options($choices, $status);
                ?></select></label>
                <label>Resposta <textarea name="resposta" rows="4" maxlength="5000"><?= escape($ticket['resposta']) ?></textarea></label>
                <button>Salvar atendimento</button>
            </form>
        <?php else: ?>
            <h2>Resposta do suporte</h2>
            <p class="multiline"><?= escape($ticket['resposta'] ?? 'Nenhuma resposta registrada.') ?></p>
        <?php endif; ?>
        <?php if ($admin || $ticket['status'] === 'pendente'): ?>
            <div class="actions">
                <?php if (!$admin): ?><a class="button quiet" href="?page=editar&amp;id=<?= escape($id) ?>">Editar</a><?php endif; ?>
                <form method="post" action="?page=excluir&amp;id=<?= escape($id) ?>"><?php csrfField(); ?><button class="danger">Excluir chamado</button></form>
            </div>
        <?php endif; ?>
    </article>
<?php else: ?>
    <a class="back" href="?page=painel">← Voltar</a>
<?php endif; ?>
</main>
</body>
</html>
