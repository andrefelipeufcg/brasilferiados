<?php
/**
 * Autoteste dos provedores Brasil API e FeriadosAPI.
 *
 * php tests/provedores_api.php            usa respostas gravadas, sem acessar a internet
 * php tests/provedores_api.php --online   consulta os serviços de verdade
 *                                         (FeriadosAPI só com a variável de ambiente FERIADOSAPI_TOKEN)
 */

namespace {
    define('GLPI_ROOT', __DIR__);
    define('ONLINE', in_array('--online', $argv, true));
    function __($texto, $dominio = '') { return $texto; }

    class CommonGLPI {}
    class CommonDBTM extends CommonGLPI {}
    class GLPIKey { public function decrypt($valor) { return $valor; } }

    /** Resposta que o servidor simulado vai devolver e o pedido recebido. */
    $rede = ['http' => 200, 'corpo' => '', 'erro' => '', 'url' => null, 'opcoes' => []];
}

// O PHP procura primeiro as funções do namespace do plugin: estas substituem a rede sem mudar o código testado.
namespace GlpiPlugin\Brasilferiados {
    if (!ONLINE) {
        function curl_init($url) { $GLOBALS['rede']['url'] = $url; return true; }
        function curl_setopt_array($ch, $opcoes) { $GLOBALS['rede']['opcoes'] = $opcoes; return true; }
        function curl_exec($ch) { return $GLOBALS['rede']['corpo']; }
        function curl_getinfo($ch, $opcao) { return $GLOBALS['rede']['http']; }
        function curl_error($ch) { return $GLOBALS['rede']['erro']; }
        function curl_close($ch) {}
    }
}

namespace {
    foreach (['ApiProvider', 'BrasilApi', 'FeriadosApi', 'GovFederalImporter', 'Local', 'Sync'] as $classe) {
        require __DIR__ . "/../src/$classe.php";
    }
    use GlpiPlugin\Brasilferiados\BrasilApi;
    use GlpiPlugin\Brasilferiados\FeriadosApi;
    use GlpiPlugin\Brasilferiados\Sync;

    $falhas = 0;
    function conferir(string $caso, $obtido, $esperado): void {
        $ok = $obtido === $esperado;
        echo ($ok ? 'OK    ' : 'FALHA ') . $caso . "\n";
        if (!$ok) {
            $GLOBALS['falhas']++;
            echo '      obtido:   ' . json_encode($obtido, JSON_UNESCAPED_UNICODE) . "\n      esperado: " . json_encode($esperado, JSON_UNESCAPED_UNICODE) . "\n";
        }
    }
    function responder(int $http, $corpo, string $erro = ''): void {
        $GLOBALS['rede'] = ['http' => $http, 'corpo' => is_array($corpo) ? json_encode($corpo) : $corpo, 'erro' => $erro, 'url' => null, 'opcoes' => []];
    }
    /** 'AAAA-MM-DD recorrente nome' de cada feriado, como chega à tela e à sincronização. */
    function buscar(array $config, int $ano = 2027): array {
        $r = Sync::fetchFromProvider($ano, $config);
        return [array_map(fn($f) => "{$f['date']} {$f['is_perpetual']} {$f['name']}", $r['feriados']), $r['erros']];
    }

    $brasilapi = ['api_provider' => 'brasilapi'];
    $feriadosapi = ['api_provider' => 'feriadosapi', 'api_token' => 'token-de-teste', 'api_cidade_ibge' => '2507507'];

    if (ONLINE) {
        [$feriados, $erros] = buscar($brasilapi);
        conferir('Brasil API ao vivo: sem erros', $erros, []);
        conferir('Brasil API ao vivo: Natal recorrente', in_array('2027-12-25 1 Natal', $feriados, true), true);
        conferir('Brasil API ao vivo: Carnaval não recorrente', in_array('2027-02-09 0 Carnaval', $feriados, true), true);

        [, $erros] = buscar(['api_token' => 'token-invalido'] + $feriadosapi);
        conferir('FeriadosAPI ao vivo: token inválido é recusado com HTTP 401', count($erros) === 1 && str_contains($erros[0], '(HTTP 401)'), true);

        $token = getenv('FERIADOSAPI_TOKEN');
        if ($token) {
            [$feriados, $erros] = buscar(['api_token' => $token] + $feriadosapi);
            conferir('FeriadosAPI ao vivo (João Pessoa): sem erros', $erros, []);
            conferir('FeriadosAPI ao vivo (João Pessoa): Natal recorrente', in_array('2027-12-25 1 Natal', $feriados, true), true);
        } else {
            echo "--    FeriadosAPI ao vivo com token: não testada (defina FERIADOSAPI_TOKEN)\n";
        }
    } else {
        // Brasil API
        responder(200, [
            ['date' => '2027-01-01', 'name' => 'Confraternização mundial', 'type' => 'national'],
            ['date' => '2027-02-09', 'name' => 'Carnaval', 'type' => 'national'],
            ['date' => '2027-03-26', 'name' => 'Sexta-feira Santa', 'type' => 'national'],
            ['date' => '2027-03-28', 'name' => 'Páscoa', 'type' => 'national'],
            ['date' => '2027-05-27', 'name' => 'Corpus Christi', 'type' => 'national'],
            ['date' => '2027-12-25', 'name' => '<b>Natal</b>', 'type' => 'national'],
            ['date' => '', 'name' => 'Sem data'],
            ['date' => '2027-06-01'],
        ]);
        conferir('Brasil API: datas, nomes sem HTML e móveis não recorrentes', buscar($brasilapi), [[
            '2027-01-01 1 Confraternização mundial', '2027-02-09 0 Carnaval', '2027-03-26 0 Sexta-feira Santa',
            '2027-03-28 0 Páscoa', '2027-05-27 0 Corpus Christi', '2027-12-25 1 Natal',
        ], []]);
        conferir('Brasil API: consulta o ano pedido', $rede['url'], 'https://brasilapi.com.br/api/feriados/v1/2027');

        responder(500, '');
        conferir('Brasil API: erro do servidor vira aviso', buscar($brasilapi), [[], ['Falha na requisição à Brasil API (HTTP 500): resposta vazia']]);
        responder(0, false, 'Could not resolve host');
        conferir('Brasil API: sem internet vira aviso', buscar($brasilapi), [[], ['Falha na requisição à Brasil API (HTTP 0): Could not resolve host']]);
        responder(200, '<html>manutenção</html>');
        conferir('Brasil API: resposta que não é JSON vira aviso', buscar($brasilapi), [[], ['JSON inválido retornado pela Brasil API.']]);

        // FeriadosAPI, no formato documentado em https://feriadosapi.com/docs
        $resposta = ['cidade' => ['ibge' => 2507507, 'nome' => 'João Pessoa', 'uf' => 'PB'], 'ano' => '2027', 'feriados' => [
            ['id' => 'a', 'data' => '09/02/2027', 'nome' => 'Carnaval', 'tipo' => 'NACIONAL'],
            ['id' => 'b', 'data' => '05/08/2027', 'nome' => 'Fundação do Estado da Paraíba', 'tipo' => 'ESTADUAL'],
            ['id' => 'c', 'data' => '2027-12-25', 'nome' => '<i>Natal</i>', 'tipo' => 'NACIONAL'],
            ['id' => 'd', 'data' => '', 'nome' => 'Sem data'],
        ], 'meta' => ['total' => 4, 'page' => 1, 'per_page' => 50, 'total_pages' => 1]];
        responder(200, $resposta);
        conferir('FeriadosAPI: datas DD/MM/AAAA e AAAA-MM-DD, móvel não recorrente', buscar($feriadosapi), [[
            '2027-02-09 0 Carnaval', '2027-08-05 1 Fundação do Estado da Paraíba', '2027-12-25 1 Natal',
        ], []]);
        conferir('FeriadosAPI: consulta a cidade e o ano pedidos', $rede['url'], 'https://feriadosapi.com/api/v1/feriados/cidade/2507507?ano=2027');
        conferir('FeriadosAPI: envia o token', in_array('Authorization: Bearer token-de-teste', $rede['opcoes'][CURLOPT_HTTPHEADER], true), true);

        responder(200, ['feriados' => [['data' => '5 de agosto', 'nome' => 'Fundação'], ['data' => '25/12/2027', 'nome' => 'Natal']]]);
        conferir('FeriadosAPI: data em outro formato avisa e mantém os demais', buscar($feriadosapi), [
            ['2027-12-25 1 Natal'], ['FeriadosAPI: data inválida "5 de agosto" para o feriado "Fundação".'],
        ]);
        responder(401, ['error' => 'Chave inválida']);
        conferir('FeriadosAPI: token recusado mostra o motivo', buscar($feriadosapi), [[], ['FeriadosAPI: Chave inválida (HTTP 401). Verifique seu token e plano no painel.']]);
        responder(429, ['error' => 'limite']);
        conferir('FeriadosAPI: limite de uso vira aviso', str_contains(buscar($feriadosapi)[1][0] ?? '', 'HTTP 429'), true);
        responder(200, ['mensagem' => 'outro formato']);
        conferir('FeriadosAPI: resposta sem a lista vira aviso', buscar($feriadosapi), [[], ['JSON inválido ou formato inesperado da FeriadosAPI.']]);

        responder(200, $resposta);
        conferir('FeriadosAPI: sem token avisa', buscar(['api_token' => ''] + $feriadosapi), [[], ['Token da FeriadosAPI não configurado. Acesse a configuração do plugin.']]);
        conferir('FeriadosAPI: sem cidade avisa', buscar(['api_cidade_ibge' => ''] + $feriadosapi), [[], ['Cidade (código IBGE) não configurada para a FeriadosAPI.']]);
        conferir('  e nenhum dos dois chega a consultar o serviço', $rede['url'], null);

        // Validação ao salvar o provedor
        $form = ['api_token' => 'token-de-teste', 'api_uf' => 'PB', 'api_cidade_ibge' => '2507507'];
        conferir('FeriadosAPI: configuração válida é aceita', (new FeriadosApi())->validateConfig($form), '');
        conferir('FeriadosAPI: campos vazios são recusados', (new FeriadosApi())->validateConfig(['api_uf' => ''] + $form), 'Feriados API selecionada: Os campos Token, Estado e Cidade são obrigatórios.');
        responder(403, ['message' => 'Cidade fora do plano']);
        conferir('FeriadosAPI: plano sem a cidade é recusado ao salvar', (new FeriadosApi())->validateConfig($form), 'FeriadosAPI: Cidade fora do plano (HTTP 403). Verifique seu token e plano no painel.');
        conferir('Brasil API: não exige configuração', [(new BrasilApi())->getConfigFields(), (new BrasilApi())->validateConfig([])], [[], '']);
    }

    echo $falhas ? "\n$falhas falha(s)\n" : "\nTudo certo\n";
    exit($falhas ? 1 : 0);
}
