import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';

const base = new URL(process.env.TEST_BASE_URL ?? 'http://127.0.0.1:8000/');
if (!['127.0.0.1', 'localhost'].includes(base.hostname)) {
    throw new Error('Use um servidor local com dados de demonstração.');
}
const { SEED_ADMIN_PASSWORD: adminPassword, SEED_EMPLOYEE_PASSWORD: employeePassword } = process.env;
assert.ok(adminPassword && employeePassword, 'Defina as senhas usadas na inicialização de demonstração.');

function browser() {
    let cookie = '';
    let csrf = '';
    async function request(page, fields) {
        const response = await fetch(new URL('?' + page, base), {
            method: fields ? 'POST' : 'GET',
            headers: cookie ? { Cookie: cookie } : {},
            body: fields ? new URLSearchParams({ csrf, ...fields }) : undefined,
            redirect: 'manual',
        });
        const updated = response.headers.get('set-cookie');
        if (updated) cookie = updated.split(';', 1)[0];
        const html = await response.text();
        csrf = html.match(/name="csrf" value="([a-f0-9]+)"/)?.[1] ?? csrf;
        return { status: response.status, location: response.headers.get('location'), html };
    }
    return { request, get cookie() { return cookie; } };
}

async function signIn(client, email, password) {
    assert.equal((await client.request('page=login')).status, 200);
    const previous = client.cookie;
    const result = await client.request('page=login', { email, senha: password });
    assert.equal(result.location, '?page=painel');
    assert.notEqual(client.cookie, previous);
}

function ticketId(html, title) {
    const links = [...html.matchAll(/href="\?page=chamado&amp;id=(\d+)">([^<]+)<\/a>/g)];
    const link = links.find(([, , name]) => name === title);
    assert.ok(link, 'Chamado esperado no painel: ' + title);
    return link[1];
}

const carlos = browser();
const mariana = browser();
const admin = browser();
const visitor = browser();

assert.equal((await visitor.request('page=painel')).location, '?page=login');
await visitor.request('page=login');
assert.equal((await visitor.request('page=login', { email: 'carlos@example.test', senha: randomUUID() })).status, 422);
console.log('01–02 | acesso privado e credenciais inválidas');

await signIn(carlos, 'carlos@example.test', employeePassword);
await signIn(mariana, 'mariana@example.test', employeePassword);
await signIn(admin, 'roberto@example.test', adminPassword);

const ownPanel = await carlos.request('page=painel');
assert.match(ownPanel.html, /<strong>1<\/strong>/);
assert.doesNotMatch(ownPanel.html, /Falha na conexão/);
const otherPanel = await mariana.request('page=painel');
const otherId = ticketId(otherPanel.html, 'Falha na conexão');
const adminPanel = await admin.request('page=painel');
assert.match(adminPanel.html, /<strong>2<\/strong>/);
assert.match(adminPanel.html, /Carlos/);
assert.match(adminPanel.html, /Mariana/);
assert.equal((await carlos.request('page=chamado&id=' + otherId)).status, 404);
assert.equal((await carlos.request('page=editar&id=' + otherId)).status, 404);
assert.equal((await carlos.request('page=excluir&id=' + otherId, {})).status, 404);
console.log('04 | escopo de leitura e escrita por autor');

await visitor.request('page=cadastro');
const email = 'teste-' + randomUUID() + '@example.test';
const password = randomUUID();
const registration = { nome: "D'Ávila", email, senha: password, confirmacao: password, perfil: 'admin' };
assert.equal((await visitor.request('page=cadastro', registration)).location, '?page=login');
await visitor.request('page=cadastro');
assert.equal((await visitor.request('page=cadastro', registration)).status, 422);
await signIn(visitor, email, password);
assert.match((await visitor.request('page=painel')).html, /Funcionário/);
assert.equal((await visitor.request('page=atender&id=' + otherId, { status: 'resolvido' })).status, 403);
console.log('05–07 | papel padrão, rota administrativa e status');

await carlos.request('page=novo');
const fields = {
    titulo: "Revisão d'Ávila",
    descricao: 'Comparação visual: <manual> & instruções.',
    categoria: 'software',
    prioridade: 'media',
};
assert.equal((await carlos.request('page=novo', { ...fields, csrf: '' })).status, 403);
assert.equal((await carlos.request('page=novo', { ...fields, titulo: 'a' })).status, 422);
const created = await carlos.request('page=novo', fields);
assert.match(created.location, /^\?page=chamado&id=\d+$/);
const path = created.location.slice(1);
const id = path.split('=')[2];
const detail = await carlos.request(path);
assert.match(detail.html, /Revisão d&#039;Ávila/);
assert.match(detail.html, /&lt;manual&gt; &amp; instruções/);
assert.match(detail.html, />Pendente</);
console.log('08–10 | apóstrofo como texto, escape HTML e validação CSRF');

await carlos.request('page=editar&id=' + id);
assert.equal((await carlos.request('page=editar&id=' + id, { ...fields, titulo: 'Instalação revisada' })).status, 303);
assert.match((await carlos.request(path)).html, /Instalação revisada/);

await admin.request(path);
assert.equal((await admin.request('page=atender&id=' + id, { status: 'resolvido', resposta: '' })).status, 422);
assert.equal((await admin.request('page=atender&id=' + id, { status: 'em_atendimento', resposta: 'Atendimento iniciado.' })).status, 303);
assert.equal((await carlos.request('page=editar&id=' + id, fields)).status, 403);
assert.equal((await carlos.request('page=excluir&id=' + id, {})).status, 403);
assert.match((await carlos.request(path)).html, /Atendimento iniciado\./);

await admin.request(path);
assert.equal((await admin.request('page=atender&id=' + id, { status: 'resolvido', resposta: 'Verificação concluída.' })).status, 303);
assert.match((await carlos.request(path)).html, />Resolvido</);
assert.equal((await admin.request('page=excluir&id=' + id, {})).status, 303);
assert.equal((await carlos.request(path)).status, 404);
const draft = await carlos.request('page=novo', fields);
const draftId = draft.location.split('=')[2];
assert.equal((await carlos.request('page=excluir&id=' + draftId, {})).status, 303);
console.log('11 | CRUD, transições, resposta e exclusão pelos perfis autorizados');

assert.equal((await carlos.request('page=sair', {})).location, '?page=login');
assert.equal((await carlos.request('page=painel')).location, '?page=login');
console.log('12 | encerramento da sessão');
