# Sincronização manual com um calendário geral e um do campus

Este guia mostra como manter **dois calendários permanentes** no GLPI e atualizá-los a cada ano pelo plugin Brasil Feriados, sem criar um calendário novo por ano.

| Calendário | Quem usa | Feriados |
|---|---|---|
| **Geral** (nos prints, "Calendário UFCG") | Todas as entidades, por herança | Nacionais e pontos facultativos |
| **Do campus** (nos prints, "Calendário UFCG - Campus Campina Grande") | Só as entidades do campus | Os mesmos do geral, mais os locais (estaduais e municipais) |

As partes 1 e 3 são feitas só na primeira vez. **Todo ano, repita apenas a [parte 2](#parte-2-sincronizar-o-ano-todo-ano).**

## Antes de começar

- Use um perfil com permissão para alterar a configuração do GLPI.
- O plugin fica em **Configurar > Plugins**, no ícone de configuração do **Brasil Feriados**.
- Tenha em mãos o texto da portaria de feriados do ano, publicada no Diário Oficial da União.
- Faça um backup do banco de dados.

> **Versão do plugin:** até a v1.4.0, desmarcar um feriado só evita que ele entre no calendário. Nas versões seguintes, o feriado desmarcado também **sai** do calendário, se já estiver nele.

---

## Parte 1: preparar (só na primeira vez)

### Passo 1. Crie os dois calendários

Em **Configurar > Listas suspensas > Calendários**, deixe um calendário geral e um do campus, **sem o ano no nome**. Se já existir um calendário em uso, basta mudar o nome dele.

Para criar o segundo, selecione o primeiro na lista e use **Ações > Clonar**. O clone já vem com os horários.

![Lista de calendários com o geral e o do campus](png/sync-manual-01-calendarios.png)

Abra cada calendário e confira a aba **Intervalos de tempo**. Um calendário criado do zero vem sem horários, e sem eles o SLA conta 24 horas por dia.

![Horários de atendimento na aba Intervalos de tempo](png/sync-manual-02-horarios.png)

### Passo 2. Desative a sincronização automática

No plugin, abra a aba **Sincronização Automática**, desligue a opção e salve. Ela cria um calendário separado para cada ano ("Calendário 2027", por exemplo), o que não serve para este modelo.

![Sincronização automática desligada](png/sync-manual-03-automatica.png)

### Passo 3. Cadastre os feriados locais

Na aba **Sincronização Manual**, use **Adicionar Feriado Local** para cadastrar os feriados estaduais e municipais. Marque **Repetir todo ano** nos que têm data fixa.

Eles entram só no calendário do campus. Em Campina Grande, por exemplo, são o São João, o Aniversário da Paraíba, o Aniversário de Campina Grande e a Padroeira de Campina Grande.

![Lista de feriados locais](png/sync-manual-04-feriados-locais.png)

---

## Parte 2: sincronizar o ano (todo ano)

Os prints usam 2027 como exemplo.

### Passo 4. Salve a portaria do ano

Na aba **Provedor**:

1. Escolha **Importador Governo Federal**.
2. Apague o texto anterior e cole o da portaria do ano. Se houver portaria de alteração, cole o texto dela logo abaixo.
3. Clique em **Salvar configurações de provedor**.

![Texto da portaria na aba Provedor](png/sync-manual-05-portaria.png)

O plugin abre a **Sincronização Manual** com os feriados do ano já carregados.

### Passo 5. Sincronize o calendário geral

O calendário geral recebe só os feriados nacionais e os pontos facultativos da portaria.

1. Na lista de feriados do ano, desmarque os que não valem para a sua localidade. Em 2027, por exemplo, 04/01 e 05/01 valem só para Brasília.

   ![Feriados que valem só para Brasília desmarcados](png/sync-manual-06-desmarcar-nacionais.png)

2. Em **Feriados Locais**, **desmarque todos**. A caixa do cabeçalho desmarca a lista inteira de uma vez.
3. Em **Calendário Principal de Atendimento**, escolha o calendário **geral**.
4. Clique em **Sincronizar Agora** e confirme.

   ![Seleção para o calendário geral](png/sync-manual-07-geral.png)

O GLPI mostra o resultado:

![Mensagem com o total de feriados inseridos](png/sync-manual-08-resultado.png)

### Passo 6. Carregue os feriados de novo

Depois de cada sincronização, a lista é limpa e **tudo volta a ficar marcado**. Clique em **Carregar Feriados**.

O campo pode mostrar o ano atual. Não é preciso mudar: ao carregar, o plugin usa o ano que está no texto da portaria.

![Botão Carregar Feriados](png/sync-manual-09-carregar.png)

### Passo 7. Sincronize o calendário do campus

1. Desmarque de novo os feriados do ano que não valem para a sua localidade (em 2027, 04/01 e 05/01).
2. Em **Feriados Locais**, deixe marcados **todos os do campus**, estaduais e municipais.
3. Escolha o calendário **do campus**.
4. Clique em **Sincronizar Agora** e confirme.

![Seleção para o calendário do campus](png/sync-manual-10-campus.png)

É normal aparecerem muitos **"Ignorados (duplicados)"** aqui. São feriados que já existem no GLPI por causa do calendário geral, e eles entram no calendário do campus mesmo assim.

### Passo 8. Confira os dois calendários

Em **Configurar > Listas suspensas > Calendários**, abra cada um e veja a aba **Feriados**. As datas dos anos anteriores devem continuar lá.

Calendário geral:

![Feriados do calendário geral](png/sync-manual-11-conferir-geral.png)

Calendário do campus:

![Feriados do calendário do campus](png/sync-manual-12-conferir-campus.png)

No exemplo dos prints, os totais por ano são:

| Calendário | 2025 | 2026 | 2027 | Total |
|---|---|---|---|---|
| Geral | 18 | 19 | 18 | 55 |
| Do campus | 22 | 23 | 22 | 67 |

---

## Parte 3: usar os calendários no SLA (só na primeira vez)

### Passo 9. Ligue cada calendário à sua entidade

Em **Administração > Entidades**, abra a entidade e a aba **Assistência**. No campo **Calendário**:

- **Entidade principal:** escolha o calendário **geral**.
- **Entidades do campus:** escolha o calendário **do campus**.
- **Demais entidades:** deixe em **Herança da entidade pai**.

![Calendário do campus na aba Assistência da entidade](png/sync-manual-13-entidade.png)

### Passo 10. Faça o SLA seguir a entidade

Em **Configurar > Níveis de serviços**, abra o nível de serviço, escolha **Calendário do chamado** e salve. O prazo passa a usar o calendário da entidade em que o chamado foi aberto.

![Nível de serviço com Calendário do chamado](png/sync-manual-14-sla.png)

> **Atenção:** com "Calendário do chamado", uma entidade sem calendário ("24/7") conta o prazo 24 horas por dia, inclusive nos fins de semana e feriados. Faça o passo 9 antes deste.

Para testar, abra um chamado perto de um feriado e veja se o prazo pula esse dia. Os chamados que já estavam abertos não são recalculados.

---

## Situações comuns

| Situação | O que fazer |
|---|---|
| **Saiu uma portaria de alteração no meio do ano** | Cole o texto dela abaixo da portaria original, salve e repita os passos 5 a 7. A data antiga sai de todos os calendários, mas a nova só entra nos que você sincronizar. |
| **Um feriado local entrou no calendário geral** | Clique em **Carregar Feriados** e repita o passo 5, com todos os locais desmarcados. Ele sai só do calendário geral e continua no do campus. |
| **Um feriado local mudou de nome** | Edite o nome e repita os passos 6 e 7. O plugin reconhece o feriado pela data e troca o nome no ano sincronizado; os outros anos mantêm o nome antigo. |
| **Um feriado local mudou de data ou deixou de existir** | Primeiro repita os passos 6 e 7 com ele desmarcado, para cada campus que o usa. Só depois altere ou exclua o cadastro. |
| **Quero incluir outro campus** | Clone o calendário geral, cadastre os feriados locais do novo campus e repita o passo 7 com o calendário dele, desmarcando os feriados que são só dos outros campi. |

### O que significa "Recorrente"

- **Sim:** o GLPI ignora o ano, e a data vale todos os anos. É o caso do Natal.
- **Não:** a data vale só naquele ano. É o caso do Carnaval e dos pontos facultativos.

Por isso, a sincronização anual continua necessária: sem ela, as datas que mudam contam como dias úteis. Um feriado recorrente desmarcado sai de **todos os anos** do calendário escolhido.
