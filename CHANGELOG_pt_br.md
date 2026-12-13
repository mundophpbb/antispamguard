# Changelog

## 3.3.91 - Sinal de provedor de hospedagem, CSV corrigido e página de logs reorganizada

- Novo: sinal de provedor de hospedagem no motor de decisão. Quando o IP de quem envia pertence a um provedor de hospedagem ou datacenter (onde rodam bots, proxies e VPNs), pontos são somados à pontuação. Peso padrão 20: sozinho nunca chega ao limite de análise, só conta junto com outro sinal. IPs da whitelist são ignorados.
- O sinal usa uma base local de provedores: importe o CSV ou CSV.GZ gratuito DB-IP ASN Lite em **Estatísticas > Base local de provedores**. As consultas são locais e nada é enviado para fora. Enquanto o arquivo não for importado, o sinal fica inativo.
- A hospedagem é reconhecida pelo nome da organização da rede (lista interna de marcas de hospedagem e palavras genéricas; provedores de acesso, universidades e redes de retransmissão como a Cloudflare ficam de fora). Em **Configurações > Motor de decisão** ficam a chave, o peso e duas listas de ASN para corrigir: "Tratar também como hospedagem" e "Nunca tratar como hospedagem".
- Os logs registram a rede (número AS e nome) de cada envio avaliado e mostram o selo "IP de provedor de hospedagem". O painel de investigação de IP também mostra a rede, e o filtro por motivo passa a encontrar os sinais que só somam pontos, guardados em `matched_rules`.
- Corrigido: as exportações CSV deixavam sem duplicar a aspa que vem depois de uma barra invertida. Em `decision_details` (JSON), uma mensagem como `"O campo \"Confirmar\" deve ser preenchido."` encerrava o campo antes da hora e empurrava o `user_agent` para uma 19ª coluna no Excel e no LibreOffice. Todas as exportações CSV (logs gerais, logs do StopForumSpam, auditorias, reputação de IP, limite por IP, slow spam, inventário de configuração, histórico de entregas) agora seguem a RFC 4180: aspas internas duplicadas e fim de linha CRLF.
- Página de logs de bloqueio reorganizada: seis colunas em vez de nove (quem = usuário, e-mail e IP juntos; decisão como selo colorido com pontuação e ocorrências), cerca de metade da altura por linha e sem rolagem horizontal. Agente do usuário, rede, composição da pontuação e mensagens do phpBB foram para "Detalhes", recolhido em cada linha.
- Página de logs de bloqueio: filtro rápido por ação final (Todos / Bloqueado / Em análise / Simulação) com contagens, exportações ao lado, filtros recolhidos até serem usados, "Outras exportações" recolhido abaixo da tabela, ações de limpeza agrupadas e atalhos para os logs do StopForumSpam. As tabelas do StopForumSpam rolam para o lado em telas estreitas em vez de alargar a página.
- Adicionada a migração `v_3_3_91` e verificações de regressão para o escritor de CSV, o índice de provedores e o novo sinal.

> As versões 3.3.74 a 3.3.90 estão descritas em `CHANGELOG.md`.

## 3.3.73 - Agrupamento por identidade e diagnóstico de rejeições

- Tentativas repetidas passam a ser agrupadas mesmo quando pertencem a requisições diferentes e, portanto, possuem `submission_key` distinto.
- O agrupamento alternativo exige IP, formulário, username e e-mail completos e iguais dentro da janela configurada, evitando consolidar usuários diferentes que compartilham NAT ou proxy.
- Logs StopForumSpam usam a mesma correlação segura por identidade em uma janela curta de 60 segundos.
- `phpbb_rejected` permanece como resultado para filtros, mas deixa de ser apresentado como regra do AntiSpam Guard em `matched_rules`.
- Rejeições do phpBB passam a preencher `decision_details` com origem da decisão, quantidade de erros e até cinco mensagens sanitizadas para diagnóstico.
- Adicionada migração de versão `v_3_3_73` e ampliados os testes de regressão do agrupamento.

## 3.3.72 - Integridade dos logs e endurecimento do SFS

- Os logs principais passam a correlacionar eventos antecipados e tardios do phpBB com `submission_key` por requisição, preservando primeiro/último horário, quantidade de ocorrências, ações observadas e ação final aplicada.
- A telemetria antecipada de cadastro é registrada somente para revisão e só muda para bloqueio quando a validação posterior realmente aplica o bloqueio.
- O score armazenado passa a usar o resultado do motor de decisão quando aplicável e inclui metadados da decisão para auditoria.
- O autoban só é executado após um bloqueio final confirmado, valida o IP, respeita whitelists e usa `user_ban()` do phpBB quando disponível.
- Denúncias ao StopForumSpam não são mais repetidas automaticamente, exigem confirmação explícita de sucesso e são deduplicadas pela identidade normalizada.
- A ação **Permitir** do SFS agora adiciona IP, e-mail e usuário às whitelists correspondentes; a denúncia direta exige todos os campos obrigatórios.
- As exportações CSV de logs principais e SFS são processadas em lotes, usam timestamps UTC explícitos e não possuem mais o limite silencioso de 1.000 linhas.
- As estatísticas contam separadamente cada motivo combinado, wildcards de IP são normalizados de forma consistente, a importação/exportação cobre as opções atuais e valores booleanos são interpretados estritamente.
- Registros de diagnóstico são removidos depois do autoteste, duplicatas `.sql` foram retiradas do pacote e o reparo de esquema restaura colunas e índices ausentes.

## 3.3.71 - Telemetria antecipada e autoteste do log

- O POST de cadastro passa a ser observado no evento antecipado `core.ucp_register_requests_after`, com prioridade alta, antes que validadores do phpBB ou de terceiros possam interromper o evento tardio.
- Falhas locais de HoneyPot ou token/timestamp são registradas imediatamente, mantendo a validação completa e o bloqueio no evento `core.ucp_register_data_after`.
- A auditoria agrupada agora separa o início da submissão do resultado final, evitando perda ou duplicação do contador de formulários enviados.
- Adicionado autoteste do log principal em **Sobre / Diagnóstico**, com confirmação do ID realmente persistido no banco.
- Adicionada migração de reparo `v_3_3_71` para restaurar tabelas, colunas, configurações, módulos e permissões ausentes em instalações atualizadas.
- Normalizados versão do pacote, documentação, User-Agent e exemplos auxiliares para 3.3.71.

## 3.3.69 - Compatibilidade, remoção limpa e correções do ACP

- Corrigido o bloqueio de cadastro com o evento `core.ucp_register_data_after`, que disponibiliza a matriz de erros do registro.
- Substituídas a verificação de tabela exclusiva do MySQL e a conversão SQL legada por operações portáveis do DBAL do phpBB.
- Adicionada reversão explícita das configurações, módulos ACP e permissões históricos; removida também a configuração obsoleta de versão.
- Expostos no ACP os ajustes ativos de autoban e do motor de decisão, conectada a lista de alertas críticos e removido o recurso inativo de shadowban.
- Protegidas as exportações CSV contra fórmulas de planilha e gerado o User-Agent do StopForumSpam a partir dos metadados do pacote.
- Adicionados campos renderizados no servidor para contato e mensagens privadas, com fallback seguro quando JavaScript está desativado.
- Removidas entradas de rota e idioma sem uso e normalizada a indentação PHP com tabulações do padrão phpBB.
- Substituída a função global obsoleta `add_log()` pelo serviço de log do phpBB e empacotados os exemplos auxiliares com nomes de texto reconhecidos pelo validador.

## 3.3.68 - Diagnóstico e logs StopForumSpam

- Falhas de transporte, respostas inválidas, resultados ausentes e circuit breaker agora aparecem como erro no teste do ACP, em vez de serem apresentados como consulta limpa.
- Erros técnicos do SFS passam a ser gravados no log dedicado quando o log SFS está ativo, inclusive no modo que restringe registros a bloqueios.
- O cache de erros preserva o status técnico original para facilitar o diagnóstico de consultas repetidas.
- O debug SFS passa a executar o trace quando uma regra local definitiva pula a consulta normal, sem duplicar consultas já realizadas.
- O teste simples informa explicitamente que valida API/cache sem gerar log; o teste manual com log continua forçando uma linha de auditoria.
- Adicionados testes de regressão para falha remota, cache de erro, consulta limpa, log de todas as consultas e gravação manual forçada.

## 3.3.67 - Auditoria agrupada do cadastro

- Adicionada telemetria compacta de cadastro, agrupada por IP e janela configurável, com limpeza automática por retenção.
- Adicionados contadores no ACP para acessos agrupados à página de cadastro, formulários enviados, rejeições do phpBB, rejeições por regras locais e decisões SFS avaliadas nas últimas 24 horas.
- Envios já rejeitados pelo phpBB agora são registrados localmente como revisão, incluindo evidências disponíveis de campo invisível/timestamp, sem consultar StopForumSpam nem reputação de IP.
- Logs idênticos e repetidos de rejeição do phpBB são deduplicados durante a janela configurada e deixam de executar atualização desnecessária quando os dados não mudaram.
- Adicionados controles no ACP para ativar a auditoria, contar acessos agrupados, definir a janela e configurar a retenção.

## 3.3.66 - Compatibilidade do cliente HTTP

- Removida a dependência do serviço inexistente `http_client`, que impedia a compilação do container em algumas instalações phpBB 3.3.
- O cliente StopForumSpam agora cria o Guzzle sob demanda e reutiliza a instância, sem retornar ao transporte direto por `file_get_contents`.
- Adicionado teste de regressão para a inicialização sem injeção do serviço HTTP e validação estática do `services.yml`.

## 3.3.65 - Borda, confirmação por e-mail e transporte HTTP

- Chamadas HTTP diretas substituídas pelo cliente compartilhado do phpBB, sem redirecionamentos e com limite de resposta remota.
- Status, parâmetros e restauração manual do circuit breaker StopForumSpam adicionados ao ACP.
- Ação protegida no ACP para ativar confirmação de conta por e-mail; a extensão impede a ativação enquanto o envio de e-mail estiver desligado.
- Modelos conservadores de rate limit para Cloudflare, Nginx e Apache/ModSecurity, com observação antes do bloqueio.
- Testes ampliados para transporte HTTP, repetição, status inválido e resposta excessiva.

## 3.3.64 - Decisão SFS segura e gravações atômicas

- Ocorrência isolada de IP ou username no StopForumSpam passa a ser registrada para revisão, sem bloqueio direto.
- Bloqueio SFS exige e-mail fortemente listado ou a combinação forte de username + IP.
- Adicionadas chaves únicas ao rate limit, reputação local e cache SFS.
- Contadores deixam de usar leitura/exclusão/inserção sujeita a corrida e passam a usar inserção condicional e atualização atômica.
- Migração consolida com segurança registros duplicados antigos antes de instalar os índices únicos.
- Testes ampliados para 27 verificações, incluindo gravações reais em SQLite.

## 3.3.63 - Proteção de cadastro e redução de tráfego

- Honeypot e token ausentes ou inválidos agora bloqueiam antes de consultas externas.
- IP, e-mail e usuário são consultados no StopForumSpam em uma única requisição, com cache de erro curto e circuit breaker.
- Ocorrência forte da identidade enviada bloqueia; ocorrência isolada do IP fica para revisão no cadastro tolerante.
- Corrigidos os modos de ação por pontuação/somente log, whitelist por campo, subnet IPv6 /64 e valores padrão divergentes.
- Paginação SFS passa a ocorrer no banco e consultas repetidas do ACP foram removidas.
- Limpezas automáticas continuam removendo dados antigos mesmo quando uma proteção é desativada.

## 3.3.26 - Janela ampliada para mesclagem do log principal

- Reforça a detecção de quase duplicados nos Logs de bloqueio.
- Usa uma janela curta de 60 segundos para caminhos de validação repetidos da mesma submissão.
- Compara campos estáveis da tentativa e mescla conjuntos de motivos diferentes em vez de criar uma segunda linha visível.
- Adiciona a migration `v_3_3_26` para mesclar duplicados existentes que escapavam da regra mais restrita da 3.3.25.

## 3.3.25 - Mesclagem de quase duplicados no log principal

- Melhora a deduplicação dos Logs de bloqueio.
- A deduplicação agora considera a identidade da tentativa, sem exigir que o texto do motivo seja idêntico.
- Mescla os motivos quando a mesma tentativa é gravada duas vezes com uma heurística adicional, como `slow_spam`.
- Adiciona a migration `v_3_3_25` para mesclar e limpar linhas quase duplicadas já existentes em `antispamguard_log`.
- Não requer alterações de template ou idioma.

# Changelog do AntiSpam Guard

## 3.3.24 - Refinamento visual do botão de denúncia StopForumSpam

- Encurtado o texto do botão de denúncia SFS nas tabelas de log.
- Adicionado tooltip com a descrição completa da ação.
- Adicionado estilo compacto sem quebra de linha e alinhamento central na coluna de denúncia.

Todas as alterações relevantes do AntiSpam Guard estão documentadas aqui.

## 3.3.23

### Corrigido
- Corrigido o atalho de denúncia StopForumSpam nas linhas dos logs SFS.
- A ação **Usar em denúncia SFS** agora aparece quando o log StopForumSpam contém pelo menos um dado útil: IP, e-mail ou nome de usuário.
- Antes, o atalho exigia IP, e-mail e nome de usuário ao mesmo tempo, o que escondia o botão em envios pelo formulário de contato ou em registros SFS parciais.

### Alterado
- O formulário manual de envio ao StopForumSpam continua validando a submissão final antes de enviar os dados.
- Campos obrigatórios ausentes ainda devem ser completados manualmente pelo administrador.

### Migration
- Não requer migration.

## 3.3.22

### Adicionado
- Adicionado envio manual de spammers confirmados ao StopForumSpam pelo ACP.
- Adicionado suporte à chave API do StopForumSpam para fluxos de denúncia/envio.
- Adicionada tabela interna de auditoria para envios ao StopForumSpam: `antispamguard_sfs_submit_log`.
- Adicionado registro de auditoria para denúncias manuais ao StopForumSpam, incluindo:
  - administrador responsável pelo envio;
  - IP, e-mail e nome de usuário enviados;
  - origem da denúncia;
  - ID do log SFS de origem, quando disponível;
  - status/resposta do StopForumSpam.
- Adicionado painel manual de envio StopForumSpam no ACP.
- Adicionado preenchimento automático do formulário de denúncia a partir dos logs SFS.
- Adicionada confirmação antes do envio ao StopForumSpam.
- Adicionadas strings de idioma no ACP em inglês, português e francês.

### Migration
- Adiciona a tabela de auditoria de envios ao StopForumSpam.

## 3.3.21

### Alterado
- Refinado o layout visual da paginação dos logs no ACP.
- Substituída a paginação compacta com separadores por uma estrutura visual mais limpa.
- Separados visualmente os totais, totais filtrados, informação da página atual e links de navegação.
- Adicionados botões de página, destaque da página atual, links anterior/próxima e reticências para muitas páginas.
- Aplicado o mesmo estilo de paginação em:
  - logs gerais de bloqueio;
  - logs StopForumSpam;
  - painel StopForumSpam dentro de Logs de bloqueio;
  - página própria do StopForumSpam.

### Migration
- Não requer migration.

## 3.3.20

### Corrigido
- Adicionada proteção contra duplicação na tabela própria de logs StopForumSpam.
- Reaproveita um registro SFS existente quando a mesma decisão StopForumSpam é gravada novamente em até 5 segundos.
- Evita estatísticas infladas e registros SFS repetidos causados por gravações duplicadas.

### Migration
- Adiciona a migration `v_3_3_20` para remover duplicados exatos já existentes em `antispamguard_sfs_log`.

## 3.3.19

### Corrigido
- Evita linhas duplicadas no log geral de bloqueio quando o phpBB aciona o logger duas vezes no mesmo envio.
- Adicionado bloqueio de duplicidade por 5 segundos com base em IP, nome de usuário, e-mail, tipo de formulário, motivo e user agent.

### Adicionado
- Adicionada paginação independente para logs StopForumSpam usando o parâmetro `sfs_start`.
- A paginação StopForumSpam fica separada da paginação dos logs gerais.

### Migration
- Adiciona a migration `v_3_3_19` para remover duplicados exatos já existentes em `antispamguard_log`.

## 3.3.18

### Corrigido
- Reparada a categoria/aba ACP de Extensões após ciclos de excluir dados e reinstalar.
- Garante que a categoria ACP do AntiSpam Guard fique corretamente abaixo da categoria global de Extensões do phpBB.
- Reconstrói os valores nested-set do ACP quando necessário.

## Observações para administradores

- Após atualizar de uma versão antiga, limpe o cache do phpBB.
- Se a atualização incluir migrations, execute o processo normal de atualização do banco da extensão no phpBB.
- As consultas ao StopForumSpam funcionam sem chave API.
- A chave API do StopForumSpam é usada para enviar/denunciar spammers confirmados.
- A denúncia manual deve ser usada apenas para spam confirmado, evitando falsos reportes.
