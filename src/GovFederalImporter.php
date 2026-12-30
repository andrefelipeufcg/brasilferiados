<?php
namespace GlpiPlugin\Brasilferiados;

if (!defined('GLPI_ROOT')) {
    die("Desculpe. Você não pode acessar este arquivo diretamente.");
}

class GovFederalImporter implements ApiProvider {

    private static array $mesesMap = [
        'janeiro' => '01', 'fevereiro' => '02', 'março' => '03', 'abril' => '04',
        'maio' => '05', 'junho' => '06', 'julho' => '07', 'agosto' => '08',
        'setembro' => '09', 'outubro' => '10', 'novembro' => '11', 'dezembro' => '12'
    ];

    public function fetchHolidays(int $year, array $config): array {
        $resultado = ['feriados' => [], 'remover' => [], 'erros' => []];
        // Texto copiado de PDF vem com quebras de linha no meio das frases.
        $texto = preg_replace('/\s+/u', ' ', $config['gov_federal_text'] ?? '');

        if (empty($texto)) {
            $resultado['erros'][] = __('Texto da portaria do Governo Federal não informado.', 'brasilferiados');
            return $resultado;
        }

        // Só o Art. 1º lista feriados; cada portaria de alteração colada junto traz o seu próprio Art. 1º.
        if (preg_match_all('/Art\.\s*1[º°o].*?(?=Art\.\s*2[º°o]|$)/su', $texto, $artigos)) {
            // Alterações são aplicadas por último, mesmo se coladas acima da original.
            usort($artigos[0], fn($x, $y) => preg_match('/passa a vigorar/iu', $x) <=> preg_match('/passa a vigorar/iu', $y));
            $texto = implode(';', $artigos[0]);
        }

        $dia = '(\d{1,2})[º°o]?';
        $mes = implode('|', array_keys(self::$mesesMap));
        $comemorado = "a\s+ser\s+comemorad[oa]\s+(?:em|(?:no\s+)?dia)\s+$dia(?:\s+de\s+($mes))?";
        // Data seguida de ano é data de lei ou de portaria, não de feriado.
        $data = "$dia\s+de\s+($mes)\b(?!\s+de\s+\d{4})";
        // Cada data abre um item novo (menos a da transferência); senão, uma data citada antes da lista engole o primeiro feriado.
        $texto = preg_replace("/(?<!\d|comemorad[oa] em |comemorad[oa] dia |comemorad[oa] no dia )(?=$data)/iu", ';', $texto);
        $pattern = "/(?<!\d)$data([^;]*?)\(((?:feriado|ponto facultativo|facultativo)[^)]*)\)(\s*,?\s*$comemorado)?/iu";

        if (!preg_match_all($pattern, $texto, $matches, PREG_SET_ORDER)) {
            $resultado['erros'][] = __('Nenhum feriado ou ponto facultativo encontrado. Verifique se o texto colado contém o formato padrão da portaria.', 'brasilferiados');
            return $resultado;
        }

        $feriados = [];
        $remover = [];
        foreach ($matches as $m) {
            $dataFeriado = $this->montarData($year, $m[2], $m[1]);
            $nome = trim(preg_replace("/$comemorado.*/isu", '', $m[3]), " \t\r\n,.-");
            $feriado = [
                'date' => $dataFeriado,
                'name' => strip_tags($nome) ?: __('Ponto Facultativo', 'brasilferiados'),
                // Paixão de Cristo é feriado nacional, mas a data muda todo ano.
                'is_perpetual' => stripos($m[4], 'feriado nacional') !== false && mb_stripos($nome, 'Paixão de Cristo') === false ? 1 : 0,
            ];

            // "a ser comemorado no dia DD de MÊS" pode vir antes ou depois do "(ponto facultativo)"; o mês pode ser omitido.
            $novaData = $dataFeriado;
            if (preg_match("/$comemorado/iu", $m[3] . ($m[5] ?? ''), $c)) {
                $novaData = $this->montarData($year, $c[2] ?? $m[2], $c[1]);
            }
            if ($novaData === $dataFeriado) {
                $feriados[$dataFeriado] = $feriado;
                continue;
            }

            // Uma portaria de alteração pode mudar de novo uma data que a original já havia transferido.
            $dataAnterior = $remover[$dataFeriado]['replaced_by'] ?? $novaData;
            foreach (array_unique([$dataFeriado, $dataAnterior]) as $antiga) {
                if ($antiga !== $novaData) {
                    unset($feriados[$antiga]);
                    $remover[$antiga] = ['date' => $antiga, 'name' => $feriado['name'], 'replaced_by' => $novaData];
                }
            }
            $feriados[$novaData] ??= ['date' => $novaData] + $feriado;
        }

        ksort($feriados);
        $resultado['feriados'] = array_values($feriados);
        $resultado['remover'] = array_values($remover);

        return $resultado;
    }

    /** Ano do calendário: "no ano de 2027" na portaria, "pontos facultativos em 2027" na notícia sobre ela. */
    public static function detectarAno(string $texto): ?int {
        return preg_match('/(?:no\s+ano\s+de|facultativos?\s+em)\s*(\d{4})/i', $texto, $m) ? (int)$m[1] : null;
    }

    private function montarData(int $year, string $mes, string $dia): string {
        return sprintf('%04d-%s-%02d', $year, self::$mesesMap[mb_strtolower($mes)], $dia);
    }

    public function getName(): string {
        return __('Importador Governo Federal', 'brasilferiados');
    }

    public function requiresToken(): bool {
        return false;
    }

    public function requiresLocation(): bool {
        return false;
    }

    public function getConfigFields(): array {
        return [
            [
                'name' => 'gov_federal_text',
                'type' => 'textarea',
                'label' => __('Texto da Portaria do Governo Federal', 'brasilferiados'),
                'required' => true,
                'placeholder' => __('Cole aqui todo o texto da Portaria do Governo Federal divulgada no Diário Oficial...', 'brasilferiados'),
                'help_text' => __('Copie o texto da portaria original do Diário Oficial da União e cole aqui. Se houver portarias de alteração, cole o texto delas logo abaixo. O importador identificará as datas automaticamente e detectará alterações (ex: mudança de data de ponto facultativo), marcando a data antiga para remoção e adicionando a nova data.', 'brasilferiados'),
                'height' => '300px'
            ]
        ];
    }

    public function validateConfig(array $input): string {
        $texto = trim($input['gov_federal_text'] ?? '');
        if (empty($texto)) {
            return __('Importador Governo Federal: O texto da portaria é obrigatório.', 'brasilferiados');
        }
        return '';
    }
}
