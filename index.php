<?php
session_start();
define("TOTAL_AULAS", 40); // Base para cálculo de frequência
if (!isset($_SESSION['alunos'])) {
    $_SESSION['alunos'] = [];
}
function calcularResultado($aluno) {
    $media = ($aluno['nota1'] + $aluno['nota2']) / 2;
    $presenca = ((TOTAL_AULAS - $aluno['faltas']) / TOTAL_AULAS) * 100;
    
    // Regra: Média >= 7 E Presença >= 75%
    $situacao = ($media >= 7 && $presenca >= 75) ? "Aprovado" : "Reprovado";
    
    return [
        'media' => $media,
        'presenca' => $presenca,
        'situacao' => $situacao
    ];
}
function buscarIndexPorMatricula($mat) {
    $mat = trim($mat);
    foreach ($_SESSION['alunos'] as $index => $aluno) {
        if ($aluno['matricula'] === $mat) {
            return $index;
        }
    }
    return -1;
}
$acao = $_POST['acao'] ?? 'listar';
$mensagem = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ação: Cadastrar
    if ($acao === 'cadastrar_final') {
        $mat = trim($_POST['matricula']);
        if (buscarIndexPorMatricula($mat) !== -1) {
            $mensagem = "ERRO: Matrícula $mat já existe!";
            $acao = 'tela_cadastro';
        } else {
            $_SESSION['alunos'][] = [
                'matricula' => $mat,
                'nome' => trim($_POST['nome']),
                'nota1' => (float)$_POST['nota1'],
                'nota2' => (float)$_POST['nota2'],
                'faltas' => (int)$_POST['faltas']
            ];
            $mensagem = "Aluno cadastrado com sucesso!";
            $acao = 'listar';
        }
    }
    if ($acao === 'salvar_edicao') {
        $idx = buscarIndexPorMatricula($_POST['matricula']);
        if ($idx !== -1) {
            $_SESSION['alunos'][$idx]['nome'] = trim($_POST['nome']);
            $_SESSION['alunos'][$idx]['nota1'] = (float)$_POST['nota1'];
            $_SESSION['alunos'][$idx]['nota2'] = (float)$_POST['nota2'];
            $_SESSION['alunos'][$idx]['faltas'] = (int)$_POST['faltas'];
            $mensagem = "Dados atualizados!";
        }
        $acao = 'listar';
    }
    if ($acao === 'excluir') {
        $idx = buscarIndexPorMatricula($_POST['mat_alvo']);
        if ($idx !== -1) {
            array_splice($_SESSION['alunos'], $idx, 1);
            $mensagem = "Aluno excluído com sucesso!";
        }
        $acao = 'listar';
    }
    if ($acao === 'sair') {
        session_unset();
        session_destroy();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gerenciamento de Alunos - Final</title>
</head>
<body>

    <h1>Sistema de Gerenciamento de Alunos</h1>

    <?php if ($mensagem): ?>
        <p><strong><?= $mensagem ?></strong></p>
    <?php endif; ?>

    <nav>
        <form method="post">
            <button name="acao" value="tela_cadastro">Cadastrar Aluno</button>
            <button name="acao" value="listar">Listar Todos</button>
            <button name="acao" value="aprovados">Listar Aprovados</button>
            <button name="acao" value="reprovados">Listar Reprovados</button>
            <button name="acao" value="tela_busca">Buscar/Alterar</button>
            <button name="acao" value="estatisticas">Estatísticas da Turma</button>
            <button name="acao" value="sair">Sair/Limpar Tudo</button>
        </form>
    </nav>
    <hr>

    <main>
        <?php
        if ($acao === 'tela_cadastro'): ?>
            <h3>Cadastrar Aluno</h3>
            <form method="post">
                <input type="hidden" name="acao" value="cadastrar_final">
                Matrícula: <input type="text" name="matricula" required><br><br>
                Nome: <input type="text" name="nome" required><br><br>
                Nota 1: <input type="number" name="nota1" step="0.1" min="0" max="10" required>
                Nota 2: <input type="number" name="nota2" step="0.1" min="0" max="10" required><br><br>
                Faltas: <input type="number" name="faltas" min="0" max="40" required><br><br>
                <button type="submit">Salvar Aluno</button>
            </form>

        <?php 
        elseif ($acao === 'tela_busca' || $acao === 'realizar_busca'): ?>
            <h3>Buscar Aluno</h3>
            <form method="post">
                Matrícula: <input type="text" name="mat_busca" required>
                <button name="acao" value="realizar_busca">Procurar</button>
            </form>
            <?php if ($acao === 'realizar_busca'): 
                $idx = buscarIndexPorMatricula($_POST['mat_busca']);
                if ($idx !== -1): 
                    $al = $_SESSION['alunos'][$idx]; ?>
                    <h4>Editar Aluno</h4>
                    <form method="post">
                        <input type="hidden" name="acao" value="salvar_edicao">
                        <input type="hidden" name="matricula" value="<?= htmlspecialchars($al['matricula']) ?>">
                        Matrícula: <?= htmlspecialchars($al['matricula']) ?><br><br>
                        Nome: <input type="text" name="nome" value="<?= htmlspecialchars($al['nome']) ?>"><br><br>
                        Nota 1: <input type="number" name="nota1" step="0.1" value="<?= $al['nota1'] ?>">
                        Nota 2: <input type="number" name="nota2" step="0.1" value="<?= $al['nota2'] ?>"><br><br>
                        Faltas: <input type="number" name="faltas" value="<?= $al['faltas'] ?>"><br><br>
                        <button type="submit">Atualizar Dados</button>
                    </form>
                <?php else: echo "<p>Aluno não encontrado.</p>"; endif; ?>
            <?php endif; ?>

        <?php 
        elseif ($acao === 'estatisticas'): 
            $total = count($_SESSION['alunos']);
            if ($total > 0):
                $somaMedias = 0;
                $maiorM = -1; $menorM = 11;
                $alunoMaior = ""; $alunoMenor = "";

                foreach ($_SESSION['alunos'] as $a) {
                    $res = calcularResultado($a);
                    $somaMedias += $res['media'];
                    if ($res['media'] > $maiorM) { $maiorM = $res['media']; $alunoMaior = $a['nome']; }
                    if ($res['media'] < $menorM) { $menorM = $res['media']; $alunoMenor = $a['nome']; }
                }
                echo "<h3>Estatísticas</h3>";
                echo "Total de Alunos: $total<br>";
                echo "Média Geral da Turma: " . number_format($somaMedias / $total, 2) . "<br>";
                echo "Maior Média: " . number_format($maiorM, 1) . " (Aluno: ".htmlspecialchars($alunoMaior).")<br>";
                echo "Menor Média: " . number_format($menorM, 1) . " (Aluno: ".htmlspecialchars($alunoMenor).")<br>";
            else: echo "<p>Nenhum aluno cadastrado.</p>"; endif; ?>

        <?php 
        else: ?>
            <h3>Lista de Alunos (<?= ucfirst($acao) ?>)</h3>
            <?php if (count($_SESSION['alunos']) > 0): ?>
                <table border="1" cellpadding="10">
                    <tr>
                        <th>Matrícula</th><th>Nome</th><th>Média</th><th>Frequência</th><th>Situação</th><th>Ações</th>
                    </tr>
                    <?php foreach ($_SESSION['alunos'] as $aluno): 
                        $res = calcularResultado($aluno);
                        if ($acao === 'aprovados' && $res['situacao'] === 'Reprovado') continue;
                        if ($acao === 'reprovados' && $res['situacao'] === 'Aprovado') continue;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($aluno['matricula']) ?></td>
                        <td><?= htmlspecialchars($aluno['nome']) ?></td>
                        <td><?= number_format($res['media'], 1) ?></td>
                        <td><?= number_format($res['presenca'], 0) ?>%</td>
                        <td><?= $res['situacao'] ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Tem certeza que deseja excluir?')">
                                <input type="hidden" name="mat_alvo" value="<?= htmlspecialchars($aluno['matricula']) ?>">
                                <button name="acao" value="excluir">Excluir</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <p>Total de alunos listados: <?= count($_SESSION['alunos']) ?></p>
            <?php else: echo "<p>Nenhum aluno encontrado.</p>"; endif; ?>
        <?php endif; ?>
    </main>

</body>
</html>