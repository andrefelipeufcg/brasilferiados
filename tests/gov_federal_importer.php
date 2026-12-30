<?php
/**
 * Autoteste do importador de portarias. Uso: php tests/gov_federal_importer.php
 */

define('GLPI_ROOT', __DIR__);
function __($texto, $dominio = '') { return $texto; }

require __DIR__ . '/../src/ApiProvider.php';
require __DIR__ . '/../src/GovFederalImporter.php';

$falhas = 0;

/** Compara os feriados ('MM-DD' => nome) e as remoções ('MM-DD' => 'MM-DD') com o esperado. */
function verificar(string $caso, string $texto, int $ano, array $feriados, array $remover = []): array {
    global $falhas;

    $r = (new GlpiPlugin\Brasilferiados\GovFederalImporter())->fetchHolidays($ano, ['gov_federal_text' => $texto]);

    $obtidos = [];
    foreach ($r['feriados'] as $f) {
        $obtidos[] = substr($f['date'], 5) . ' ' . $f['name'];
    }
    $esperados = [];
    foreach ($feriados as $data => $nome) {
        $esperados[] = "$data $nome";
    }
    $removidos = [];
    foreach ($r['remover'] as $rem) {
        $removidos[substr($rem['date'], 5)] = substr($rem['replaced_by'], 5);
    }

    $ok = $obtidos === $esperados && $removidos === $remover;
    echo ($ok ? 'OK    ' : 'FALHA ') . $caso . "\n";
    if (!$ok) {
        $falhas++;
        print_r(['obtidos' => $obtidos, 'esperados' => $esperados, 'removidos' => $removidos, 'remover' => $remover]);
    }
    return $r;
}

// Portaria MGI nº 10.334/2026 como colada do Diário Oficial: tudo em uma única linha.
$portaria2027 = 'DIÁRIO OFICIAL DA UNIÃO Publicado em: 29/12/2026 | Edição: 244-A | Seção: 1 - Extra A | Página: 1 Órgão: Ministério da Gestão e da Inovação em Serviços Públicos/Gabinete da Ministra PORTARIA MGI Nº 10.334, DE 28 DE DEZEMBRO DE 2026 Divulga os dias de feriados nacionais e estabelece os dias de ponto facultativo no ano de 2027, para cumprimento pelos órgãos e entidades da Administração Pública Federal direta, autárquica e fundacional. A MINISTRA DE ESTADO DA GESTÃO E DA INOVAÇÃO EM SERVIÇOS PÚBLICOS, no uso das atribuições que lhe confere o art. 87, parágrafo único, incisos I e II, e tendo em vista o disposto no art. 82 da Constituição, no art. 32, caput, inciso V, da Lei nº 14.600, de 19 de junho de 2023, na Lei nº 662, de 6 de abril de 1949, na Lei nº 6.802, de 30 de junho de 1980, no art. 236 da Lei nº 8.112, de 11 de dezembro de 1990, na Lei nº 9.093, de 12 de setembro de 1995, e na Lei nº 14.759, de 21 de dezembro de 2023, e no processo 19975.029082/2026-22, resolve: Art. 1º Ficam divulgados os dias de feriados nacionais e estabelecidos os dias de ponto facultativo no ano de 2027, para cumprimento pelos órgãos e entidades da administração pública federal direta, autárquica e fundacional, sem prejuízo da prestação dos serviços considerados essenciais: I - 1º de janeiro, Confraternização Universal (feriado nacional); II - 4 de janeiro, preparação para Posse Presidencial, nas unidades administrativas dos órgãos e das entidades da Administração Pública federal localizadas na Esplanada dos Ministérios, em Brasília, Distrito Federal (ponto facultativo); III - 5 de janeiro, posse Presidencial, nas unidades administrativas dos órgãos e das entidades da administração pública federal localizadas em Brasília, Distrito Federal (ponto facultativo); IV - 8 de fevereiro, Carnaval (ponto facultativo); V - 9 de fevereiro, Carnaval (ponto facultativo); VI - 10 de fevereiro, Quarta-feira de Cinzas (ponto facultativo até as 14 horas); VII - 26 de março, Paixão de Cristo (feriado nacional); VIII - 21 de abril, Tiradentes (feriado nacional); IX - 1º de maio, Dia Mundial do Trabalho (feriado nacional); X - 27 de maio, Corpus Christi (ponto facultativo); XI - 28 de maio (ponto facultativo); XII - 7 de setembro, Independência do Brasil (feriado nacional); XIII - 12 de outubro, Nossa Senhora Aparecida (feriado nacional); XIV - 28 de outubro, Dia do Servidor Público federal (ponto facultativo), a ser comemorado no dia 01 de novembro; XV - 2 de novembro, Finados (feriado nacional); XVI - 15 de novembro, Proclamação da República (feriado nacional); XVII - 20 de novembro, Dia Nacional de Zumbi e da Consciência Negra (feriado nacional); XVIII - 24 de dezembro, Véspera do Natal (ponto facultativo após às 13 horas); XIX - 25 de dezembro, Natal (feriado nacional); eXX - 31 de dezembro, Véspera do Ano Novo (ponto facultativo após às 13 horas). Art. 2º Os feriados em comemoração à data magna do Estado, fixada em lei estadual, serão observados nas respectivas localidades. Art. 6º Esta Portaria entra em vigor em 1º de janeiro de 2027. ESTHER DWECK Este conteúdo não substitui o publicado na versão certificada.';

$feriados2027 = [
    '01-01' => 'Confraternização Universal',
    '01-04' => 'preparação para Posse Presidencial, nas unidades administrativas dos órgãos e das entidades da Administração Pública federal localizadas na Esplanada dos Ministérios, em Brasília, Distrito Federal',
    '01-05' => 'posse Presidencial, nas unidades administrativas dos órgãos e das entidades da administração pública federal localizadas em Brasília, Distrito Federal',
    '02-08' => 'Carnaval',
    '02-09' => 'Carnaval',
    '02-10' => 'Quarta-feira de Cinzas',
    '03-26' => 'Paixão de Cristo',
    '04-21' => 'Tiradentes',
    '05-01' => 'Dia Mundial do Trabalho',
    '05-27' => 'Corpus Christi',
    '05-28' => 'Ponto Facultativo',
    '09-07' => 'Independência do Brasil',
    '10-12' => 'Nossa Senhora Aparecida',
    '11-01' => 'Dia do Servidor Público federal',
    '11-02' => 'Finados',
    '11-15' => 'Proclamação da República',
    '11-20' => 'Dia Nacional de Zumbi e da Consciência Negra',
    '12-24' => 'Véspera do Natal',
    '12-25' => 'Natal',
    '12-31' => 'Véspera do Ano Novo',
];

$r = verificar('portaria de 2027 em uma linha', $portaria2027, 2027, $feriados2027, ['10-28' => '11-01']);
$recorrente = array_column($r['feriados'], 'is_perpetual', 'date');
if ($recorrente['2027-01-01'] !== 1 || $recorrente['2027-03-26'] !== 0) {
    $falhas++;
    echo "FALHA 01/01 deveria ser recorrente e a Paixão de Cristo (data móvel) não\n";
}

verificar('mesma portaria com uma linha por inciso', str_replace('; ', ";\n", $portaria2027), 2027, $feriados2027, ['10-28' => '11-01']);

$alteracao = ' Portaria MGI Nº 1, DE 5 DE outubro DE 2027 Altera a Portaria MGI Nº 10.334, de 28 de dezembro de 2026, resolve: Art. 1º A Portaria MGI Nº 10.334, de 28 de dezembro de 2026, passa a vigorar com as seguintes alterações: "Art. 1º ........ X-A - 11 de outubro (ponto facultativo); XIV - 28 de outubro, Dia do Servidor Público federal, a ser comemorado no dia 29 de outubro (ponto facultativo); ........ "(NR) Art. 2º Esta Portaria entra em vigor na data de sua publicação.';
$alterados = $feriados2027;
unset($alterados['11-01']);
$alterados += ['10-11' => 'Ponto Facultativo', '10-29' => 'Dia do Servidor Público federal'];
ksort($alterados);
verificar('portaria de alteração muda a data já transferida', $portaria2027 . $alteracao, 2027, $alterados, ['10-28' => '10-29', '11-01' => '10-29']);
verificar('alteração colada acima da original', $alteracao . $portaria2027, 2027, $alterados, ['10-28' => '10-29', '11-01' => '10-29']);
verificar('texto de PDF, com linhas quebradas no meio das frases', wordwrap($portaria2027 . $alteracao, 60), 2027, $alterados, ['10-28' => '10-29', '11-01' => '10-29']);

verificar(
    'transferência sem mês e lei citada no nome (2025 e 2021)',
    'Art. 1º Ficam divulgados: XI - 28 de outubro, Dia do Servidor Público (ponto facultativo), a ser comemorado dia 27; XII - 8 de dezembro, Dia da Justiça - Lei nº 1.408, de 9 de agosto de 1951, a ser comemorado no dia 07 de dezembro (ponto facultativo). Art. 2º Fim.',
    2025,
    ['10-27' => 'Dia do Servidor Público', '12-07' => 'Dia da Justiça - Lei nº 1.408, de 9 de agosto de 1951'],
    ['10-28' => '10-27', '12-08' => '12-07']
);

verificar(
    'lista simples sem Art. 1º continua funcionando',
    "1º de janeiro, Confraternização Universal (feriado nacional)\n25 de dezembro - Natal (feriado nacional)",
    2027,
    ['01-01' => 'Confraternização Universal', '12-25' => 'Natal']
);

verificar('texto qualquer não gera feriados', 'Reunião em 10 de março de 2027 sobre o orçamento.', 2027, []);

// Notícia do MGI sobre a portaria: não tem Art. 1º e cita outras datas em texto corrido antes da lista.
$noticia = 'Confira o calendário oficial de feriados nacionais e pontos facultativos em 2027 Publicado em 29/12/2026 16h59 '
    . 'Em 2027, o ponto facultativo em comemoração ao Dia do Servidor Público Federal, celebrado em 28 de outubro, será transferido para o dia 1º de novembro (segunda-feira). '
    . 'Neste ano, a portaria também estabelece ponto facultativo nos dias 4 e 5 de janeiro em Brasília, em razão da posse do presidente da República, prevista para 5 de janeiro. '
    . 'Confira o calendário: ' . strstr(strstr($portaria2027, '1º de janeiro'), 'Art. 2º', true);
verificar('notícia com datas em texto corrido antes da lista', $noticia, 2027, $feriados2027, ['10-28' => '11-01']);

foreach (['portaria' => [$portaria2027, 2027], 'notícia' => [$noticia, 2027], 'sem ano' => ['25 de dezembro, Natal (feriado nacional)', null]] as $caso => [$texto, $ano]) {
    $obtido = GlpiPlugin\Brasilferiados\GovFederalImporter::detectarAno($texto);
    echo ($obtido === $ano ? 'OK    ' : 'FALHA ') . "ano detectado: $caso\n";
    $falhas += $obtido === $ano ? 0 : 1;
}

exit($falhas ? 1 : 0);
