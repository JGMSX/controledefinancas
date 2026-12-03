<?php
require_once 'auth.php';
require_once 'config.php';
exigirLogin();
$pdo = db();

$tiposConta = [
    'corrente' => 'Conta corrente', 'poupanca' => 'Poupança', 'cartao' => 'Cartão',
    'dinheiro' => 'Dinheiro', 'investimento' => 'Investimento',
];

// ---------- Ações (cadastrar e excluir) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $acao = $_POST['acao'] ?? '';
    // Aceita "1.234,56" (formato BR) e "10.5"
    $num  = fn($v) => (float) (str_contains($v ?? '', ',')
        ? str_replace(',', '.', str_replace('.', '', $v))
        : ($v ?: '0'));

    if ($acao === 'nova_conta' && trim($_POST['nome'] ?? '') !== '') {
        $tipo = array_key_exists($_POST['tipo'] ?? '', $tiposConta) ? $_POST['tipo'] : 'corrente';
        $pdo->prepare('INSERT INTO contas (nome, tipo, saldo_inicial) VALUES (?, ?, ?)')
            ->execute([trim($_POST['nome']), $tipo, $num($_POST['saldo'] ?? '0')]);
    }

    if ($acao === 'excluir_conta') {
        $pdo->prepare('DELETE FROM contas WHERE id = ?')->execute([(int) $_POST['id']]);
    }

    if ($acao === 'novo_lancamento' && trim($_POST['descricao'] ?? '') !== '' && $num($_POST['valor'] ?? '0') > 0) {
        $tipo = ($_POST['tipo'] ?? '') === 'receita' ? 'receita' : 'despesa';
        $pdo->prepare('INSERT INTO lancamentos (conta_id, descricao, categoria, tipo, valor, data) VALUES (?,?,?,?,?,?)')
            ->execute([
                (int) $_POST['conta_id'], trim($_POST['descricao']),
                trim($_POST['categoria'] ?? '') ?: 'Outros', $tipo,
                $num($_POST['valor']), $_POST['data'] ?: date('Y-m-d'),
            ]);
    }

    if ($acao === 'excluir_lancamento') {
        $pdo->prepare('DELETE FROM lancamentos WHERE id = ?')->execute([(int) $_POST['id']]);
    }

    header('Location: index.php' . (isset($_GET['conta']) ? '?conta=' . (int) $_GET['conta'] : ''));
    exit;
}

// ---------- Dados da tela ----------
$contas = $pdo->query(
    "SELECT c.*, c.saldo_inicial + COALESCE(SUM(IF(l.tipo='receita', l.valor, -l.valor)), 0) AS saldo
     FROM contas c LEFT JOIN lancamentos l ON l.conta_id = c.id
     GROUP BY c.id ORDER BY c.nome"
)->fetchAll();

$saldoTotal = array_sum(array_column($contas, 'saldo'));

$mes = $pdo->query(
    "SELECT tipo, SUM(valor) FROM lancamentos
     WHERE DATE_FORMAT(data, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') GROUP BY tipo"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$receitas = (float) ($mes['receita'] ?? 0);
$despesas = (float) ($mes['despesa'] ?? 0);
$pctReceita = ($receitas + $despesas) > 0 ? round($receitas / ($receitas + $despesas) * 100) : 50;

$filtro = (int) ($_GET['conta'] ?? 0);
$sql = 'SELECT l.*, c.nome AS conta FROM lancamentos l JOIN contas c ON c.id = l.conta_id'
     . ($filtro ? ' WHERE l.conta_id = ?' : '') . ' ORDER BY l.data DESC, l.id DESC LIMIT 50';
$stmt = $pdo->prepare($sql);
$stmt->execute($filtro ? [$filtro] : []);
$lancamentos = $stmt->fetchAll();

// Totais por categoria no mês atual (respeita o filtro de conta)
function porCategoria(PDO $pdo, string $tipo, int $conta): array
{
    $s = $pdo->prepare(
        "SELECT categoria, SUM(valor) AS total FROM lancamentos
         WHERE tipo = ? AND DATE_FORMAT(data, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
           AND (? = 0 OR conta_id = ?)
         GROUP BY categoria ORDER BY total DESC LIMIT 6"
    );
    $s->execute([$tipo, $conta, $conta]);
    return $s->fetchAll();
}

// Gráfico de barras horizontais em HTML/CSS puro
function grafico(string $titulo, array $dados, string $cor): void
{
    echo '<div class="grafico"><h3>' . e($titulo) . '</h3>';
    if (!$dados) {
        echo '<p class="vazio">Sem lançamentos neste mês.</p></div>';
        return;
    }
    $max  = max(array_column($dados, 'total'));
    $soma = array_sum(array_column($dados, 'total'));
    foreach ($dados as $d) {
        $larg = round($d['total'] / $max * 100);
        $pct  = round($d['total'] / $soma * 100);
        echo '<div class="item"><span>' . e($d['categoria']) . '</span>'
           . '<div class="trilho"><i class="' . $cor . '" style="width:' . $larg . '%"></i></div>'
           . '<b>' . brl($d['total']) . ' <small>' . $pct . '%</small></b></div>';
    }
    echo '</div>';
}

$gDespesas = porCategoria($pdo, 'despesa', $filtro);
$gReceitas = porCategoria($pdo, 'receita', $filtro);
?>
<!DOCTYPE html>
<html lang="pt-br" data-tema="claro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Minhas contas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="style.css">
    <script>document.documentElement.dataset.tema = localStorage.getItem('tema') || 'claro';</script>
</head>
<body>
<header class="topo">
    <h1>Minhas contas</h1>
    <div class="acoes">
    <label class="tema">Tema
        <select id="tema" onchange="trocarTema(this.value)">
            <option value="claro">Fluxo (claro)</option>
            <option value="escuro">Noite</option>
            <option value="bolso">Bolso</option>
        </select>
    </label>
    <form method="post" action="logout.php"><?= campoCsrf() ?><button class="icone">Sair</button></form>
    </div>
</header>

<main>
    <!-- Resumo -->
    <section class="resumo">
        <p class="rotulo">Saldo total</p>
        <p class="saldo <?= $saldoTotal < 0 ? 'neg' : '' ?>"><?= brl($saldoTotal) ?></p>
        <div class="barra" title="Receitas x despesas do mês">
            <span style="width: <?= $pctReceita ?>%"></span>
        </div>
        <p class="mes">
            <span class="pos">Entrou no mês <?= brl($receitas) ?></span>
            <span class="neg">Saiu no mês <?= brl($despesas) ?></span>
        </p>
    </section>

    <section class="graficos">
        <?php grafico('Despesas por categoria (mês)', $gDespesas, 'neg'); ?>
        <?php grafico('Receitas por categoria (mês)', $gReceitas, 'pos'); ?>
    </section>

    <div class="colunas">
        <!-- Contas -->
        <section>
            <h2>Contas</h2>
            <?php if (!$contas): ?>
                <p class="vazio">Nenhuma conta ainda. Cadastre a primeira abaixo.</p>
            <?php endif; ?>
            <ul class="contas">
                <?php foreach ($contas as $c): ?>
                    <li class="<?= $filtro === (int) $c['id'] ? 'ativa' : '' ?>">
                        <a href="?conta=<?= $c['id'] ?>">
                            <strong><?= e($c['nome']) ?></strong>
                            <small><?= e($tiposConta[$c['tipo']]) ?></small>
                        </a>
                        <span class="valor <?= $c['saldo'] < 0 ? 'neg' : '' ?>"><?= brl($c['saldo']) ?></span>
                        <form method="post" onsubmit="return confirm('Excluir a conta <?= e(addslashes($c['nome'])) ?> e todos os seus lançamentos?')">
                            <input type="hidden" name="acao" value="excluir_conta">
<?= campoCsrf() ?>
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button class="icone" aria-label="Excluir conta <?= e($c['nome']) ?>">Excluir</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($filtro): ?><p><a href="index.php">Ver todas as contas</a></p><?php endif; ?>

            <form method="post" class="form">
                <h3>Nova conta</h3>
                <input type="hidden" name="acao" value="nova_conta">
<?= campoCsrf() ?>
                <input name="nome" placeholder="Nome (ex.: Nubank)" required maxlength="80">
                <select name="tipo">
                    <?php foreach ($tiposConta as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?>
                </select>
                <input name="saldo" inputmode="decimal" placeholder="Saldo inicial (0,00)">
                <button class="primario">Cadastrar conta</button>
            </form>
        </section>

        <!-- Lançamentos -->
        <section>
            <h2>Lançamentos</h2>
            <?php if ($contas): ?>
            <form method="post" class="form linha">
                <input type="hidden" name="acao" value="novo_lancamento">
<?= campoCsrf() ?>
                <input name="descricao" placeholder="Descrição" required maxlength="120">
                <input name="valor" inputmode="decimal" placeholder="Valor" required>
                <select name="tipo"><option value="despesa">Despesa</option><option value="receita">Receita</option></select>
                <select name="conta_id">
                    <?php foreach ($contas as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filtro === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="categoria" list="categorias" placeholder="Categoria">
                <datalist id="categorias">
                    <option>Moradia</option><option>Mercado</option><option>Transporte</option>
                    <option>Lazer</option><option>Saúde</option><option>Salário</option>
                </datalist>
                <input type="date" name="data" value="<?= date('Y-m-d') ?>">
                <button class="primario">Registrar</button>
            </form>
            <?php endif; ?>

            <?php if (!$lancamentos): ?>
                <p class="vazio">Nenhum lançamento por aqui. Registre uma receita ou despesa acima.</p>
            <?php else: ?>
            <div class="rolagem">
            <table>
                <tr><th>Data</th><th>Descrição</th><th>Conta</th><th class="dir">Valor</th><th></th></tr>
                <?php foreach ($lancamentos as $l): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($l['data'])) ?></td>
                        <td><?= e($l['descricao']) ?><small><?= e($l['categoria']) ?></small></td>
                        <td><?= e($l['conta']) ?></td>
                        <td class="dir <?= $l['tipo'] === 'receita' ? 'pos' : 'neg' ?>">
                            <?= $l['tipo'] === 'receita' ? '+' : '−' ?> <?= brl($l['valor']) ?>
                        </td>
                        <td>
                            <form method="post" onsubmit="return confirm('Excluir este lançamento?')">
                                <input type="hidden" name="acao" value="excluir_lancamento">
<?= campoCsrf() ?>
                                <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                <button class="icone">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
    const sel = document.getElementById('tema');
    sel.value = localStorage.getItem('tema') || 'claro';
    function trocarTema(t) { document.documentElement.dataset.tema = t; localStorage.setItem('tema', t); }
</script>
</body>
</html>
