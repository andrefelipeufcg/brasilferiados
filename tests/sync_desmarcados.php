<?php
/**
 * Autoteste da sincronização manual com feriados desmarcados. Uso: php tests/sync_desmarcados.php
 * As classes do GLPI são substituídas por versões em memória; o código testado é o Sync do plugin.
 */

define('GLPI_ROOT', __DIR__);
function __($texto, $dominio = '') { return $texto; }

$tabelas = [];

/** Aplica os critérios de igualdade, lista, LIKE e OR usados pelo plugin. */
function atende(array $linha, array $criterios): bool {
    foreach ($criterios as $campo => $valor) {
        if ($campo === 'OR') {
            $ok = (bool)array_filter($valor, fn($c) => atende($linha, $c));
        } elseif (is_array($valor) && ($valor[0] ?? '') === 'LIKE') {
            $ok = fnmatch(str_replace('%', '*', $valor[1]), $linha[$campo]);
        } else {
            $ok = in_array((string)$linha[$campo], array_map('strval', (array)$valor), true);
        }
        if (!$ok) {
            return false;
        }
    }
    return true;
}

class CommonGLPI {}
class CommonDBTM extends CommonGLPI {
    public $fields = [];
    public $get_item_to_display_tab;
    public function __construct() {}
    public static function getTable($classname = '') { return static::TABELA; }
    public function find($criterios = []) {
        return array_filter($GLOBALS['tabelas'][static::getTable()], fn($l) => atende($l, $criterios));
    }
    public function add(array $dados) {
        $id = max([0, ...array_keys($GLOBALS['tabelas'][static::getTable()])]) + 1;
        $GLOBALS['tabelas'][static::getTable()][$id] = ['id' => $id] + $dados;
        return $id;
    }
    public function update(array $dados) {
        $GLOBALS['tabelas'][static::getTable()][$dados['id']] = $dados + $GLOBALS['tabelas'][static::getTable()][$dados['id']];
        return true;
    }
    public function delete(array $dados, $definitivo = false) {
        unset($GLOBALS['tabelas'][static::getTable()][$dados['id']]);
        return true;
    }
}
class Holiday extends CommonDBTM {
    const TABELA = 'glpi_holidays';
    public function delete(array $dados, $definitivo = false) {
        $vinculo = new Calendar_Holiday();
        foreach ($vinculo->find(['holidays_id' => $dados['id']]) as $v) {
            $vinculo->delete($v);
        }
        return parent::delete($dados);
    }
}
class Calendar_Holiday extends CommonDBTM { const TABELA = 'glpi_calendars_holidays'; }

$DB = new class {
    public function request(array $q) {
        return new ArrayIterator(array_values(array_filter($GLOBALS['tabelas'][$q['FROM']], fn($l) => atende($l, $q['WHERE'] ?? []))));
    }
};

foreach (['ApiProvider', 'BrasilApi', 'FeriadosApi', 'GovFederalImporter', 'Local', 'Sync'] as $classe) {
    require __DIR__ . "/../src/$classe.php";
}
use GlpiPlugin\Brasilferiados\Sync;

const NACIONAL = 1;
const CAMPINA  = 2;

/** Dois calendários com 2026 e 2027. Locais do plugin: 1 = 11/10 (Campina Grande) e 2 = 12/10 (outro campus). */
function preparar(): void {
    $feriados = [
        1 => ['2026-10-11', 1, 'Aniversário de Campina Grande'],
        2 => ['2027-10-11', 1, 'Aniversário de Campina Grande'],
        3 => ['2026-02-18', 0, 'Quarta-feira de Cinzas'],
        4 => ['2027-02-10', 0, 'Quarta-feira de Cinzas'],
        5 => ['2027-10-12', 1, 'Nossa Senhora Aparecida'],
        6 => ['2026-10-28', 0, 'Dia do Servidor Público federal'],
    ];
    $GLOBALS['tabelas'] = ['glpi_holidays' => [], 'glpi_calendars_holidays' => [], 'glpi_plugin_brasilferiados_locais' => [
        1 => ['id' => 1, 'dia' => 11, 'mes' => 10, 'nome' => 'Aniversário de Campina Grande', 'is_perpetual' => 1],
        2 => ['id' => 2, 'dia' => 12, 'mes' => 10, 'nome' => 'Aniversário de outro campus', 'is_perpetual' => 1],
    ]];
    foreach ($feriados as $id => [$data, $recorrente, $nome]) {
        $GLOBALS['tabelas']['glpi_holidays'][$id] = ['id' => $id, 'begin_date' => $data, 'end_date' => $data, 'is_perpetual' => $recorrente, 'name' => $nome];
        foreach ([NACIONAL, CAMPINA] as $calendario) {
            (new Calendar_Holiday())->add(['calendars_id' => $calendario, 'holidays_id' => $id]);
        }
    }
}

/** Datas ligadas ao calendário, em ordem. */
function datas(int $calendario): array {
    $datas = [];
    foreach ((new Calendar_Holiday())->find(['calendars_id' => $calendario]) as $v) {
        $datas[] = $GLOBALS['tabelas']['glpi_holidays'][$v['holidays_id']]['begin_date'];
    }
    sort($datas);
    return $datas;
}

$falhas = 0;
function conferir(string $caso, $obtido, $esperado): void {
    $ok = $obtido === $esperado;
    echo ($ok ? 'OK    ' : 'FALHA ') . $caso . "\n";
    if (!$ok) {
        $GLOBALS['falhas']++;
        echo '      obtido:   ' . json_encode($obtido) . "\n      esperado: " . json_encode($esperado) . "\n";
    }
}

$cinzas    = ['date' => '2027-02-10', 'name' => 'Quarta-feira de Cinzas', 'is_perpetual' => 0];
$aparecida = ['date' => '2027-10-12', 'name' => 'Nossa Senhora Aparecida', 'is_perpetual' => 1];
$todas     = ['2026-02-18', '2026-10-11', '2026-10-28', '2027-02-10', '2027-10-11', '2027-10-12'];
$marcado   = ['selected' => 1];
$desmarcado = ['selected' => 0];

preparar();
$r = Sync::sincronizarFeriados(2027, [$cinzas, $aparecida], false, NACIONAL, [1 => $desmarcado, 2 => $desmarcado]);
conferir('local recorrente desmarcado sai de todos os anos', datas(NACIONAL), ['2026-02-18', '2026-10-28', '2027-02-10', '2027-10-12']);
conferir('  e continua no outro calendário', datas(CAMPINA), $todas);
conferir('  e conta como removido', $r['removidos'], 2);

preparar();
Sync::sincronizarFeriados(2027, [$cinzas + $desmarcado, $aparecida + $marcado], false, NACIONAL, [1 => $marcado, 2 => $desmarcado]);
conferir('nacional não recorrente desmarcado sai só daquele ano', datas(NACIONAL), array_values(array_diff($todas, ['2027-02-10'])));

preparar();
Sync::sincronizarFeriados(2027, [$cinzas, $aparecida], false, NACIONAL, [1 => $marcado, 2 => $desmarcado]);
conferir('data desmarcada fica se outro feriado marcado cai no mesmo dia', datas(NACIONAL), $todas);

preparar();
Sync::sincronizarFeriados(2027, [$cinzas, $aparecida], false, NACIONAL, [1 => $marcado]);
conferir('local que não estava na tela não é retirado', datas(NACIONAL), $todas);

preparar();
Sync::sincronizarFeriados(2027, [['date' => '', 'name' => 'x', 'selected' => 0], ['date' => '%', 'name' => 'x', 'selected' => 0]], false, NACIONAL, []);
conferir('data inválida não retira nada', datas(NACIONAL), $todas);

preparar();
Sync::sincronizarFeriados(2026, [['date' => '2026-10-30', 'name' => 'Dia do Servidor Público federal', 'is_perpetual' => 0]], false, NACIONAL, [], [['date' => '2026-10-28']]);
conferir('data alterada por portaria troca só no ano dela', datas(NACIONAL), ['2026-02-18', '2026-10-11', '2026-10-30', '2027-02-10', '2027-10-11', '2027-10-12']);

echo $falhas ? "\n$falhas falha(s)\n" : "\nTudo certo\n";
exit($falhas ? 1 : 0);
