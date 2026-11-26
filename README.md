# QuestIA (tool_questia)

Plugin administrativo do Moodle que converte documentos **PDF** ou **DOCX** com questões de prova em questões no formato **GIFT**, usando o subsistema de IA do Moodle (provedor `aiprovider_openai`), e importa o resultado no banco de questões.

| Item | Valor |
|---|---|
| Componente | `tool_questia` |
| Tipo | Admin tool (`admin/tool/questia`) |
| Versão | 1.3.0 (`2026110400`) |
| Moodle mínimo | 4.5 (`2024100700`) |
| Dependência | `aiprovider_openai` |
| Maturidade | `MATURITY_STABLE` |
| Licença | GNU GPL v3 ou posterior |

## Como funciona

A tela principal (`index.php`) é um assistente em quatro etapas:

1. **Upload**: o usuário envia um PDF ou DOCX. O arquivo vai para a área de rascunho do usuário via `ajax_upload.php`, com validação de tipo MIME e tamanho.
2. **Processamento**: o plugin extrai o texto do documento, envia para a OpenAI pelo provedor de IA do Moodle (`aiprovider_openai`), com o prompt de conversão como mensagem de sistema, e recebe as questões em GIFT. O prompt pode ser ajustado nessa etapa, só para o documento atual.
3. **Revisão**: as questões aparecem em tabela com pré-visualização. Cada uma pode ser editada e marcada como **Aprovar**, **Rascunho** ou **Rejeitar**. A validação aponta erros de sintaxe GIFT, alternativas vazias, ausência de resposta correta, caracteres problemáticos e duplicatas (no lote e no banco de questões).
4. **Importação**: as questões não rejeitadas são importadas na categoria escolhida (é possível criar uma categoria nova). A importação usa o `qformat_gift` do core. Questões marcadas como Rascunho ficam com status `draft` em `question_versions`.

### Extração de texto

| Formato | Método |
|---|---|
| PDF | `pdftotext` (poppler-utils), primeiro com `-layout` e depois sem. PDFs escaneados (só imagem) ou protegidos por senha não são suportados. |
| DOCX | Leitura de `word/document.xml` com `ZipArchive`. Cabeçalhos e rodapés são ignorados. |

Imagens do documento não são importadas. O prompt padrão substitui cada uma pelo marcador `**Imagem X - substituir aqui**`, que deve ser trocado manualmente depois.

## Requisitos

- Moodle 4.5 ou superior.
- Extensões PHP `curl` e `zip`.
- `pdftotext` no servidor para processar PDF:
  ```bash
  apt install poppler-utils
  ```
  Sem ele, o upload de PDF falha no processamento com erro de dependência. DOCX funciona normalmente. As imagens Docker do repositório (`Dockerfile`, `Dockerfile-sec` e `moodle/docker/php/Dockerfile`) já instalam o pacote.
- Provedor de IA **OpenAI** do Moodle (`aiprovider_openai`) ativo e com chave da API preenchida. A ação **Gerar texto** não precisa estar habilitada.
- Saída HTTPS do servidor para o endpoint configurado no provedor (padrão `api.openai.com`).

## Instalação

1. Copie a pasta para `moodle/admin/tool/questia`.
2. Acesse **Administração do site > Notificações** para concluir a instalação (cria as tabelas `tool_questia_log` e `tool_questia_jobs`).
3. Configure o provedor OpenAI do Moodle (ver abaixo) e use o botão **Testar Conexão**.

## Configuração

### Provedor de IA (OpenAI)

Credenciais, modelo e endpoint **não** ficam no plugin. Eles vêm do provedor OpenAI do Moodle:

1. **Administração do site > Geral > IA > Provedores de IA**: ative o **Provedor de API OpenAI**.
2. Em **Configurações** do provedor (`/admin/settings.php?section=aiprovider_openai`), preencha a chave da API.

As ações do provedor (**Gerar texto**, **Gerar imagem**, **Resumir texto**) podem ficar desabilitadas. Elas controlam só os recursos de IA do próprio Moodle, como o assistente do editor. O QuestIA chama o processador do `aiprovider_openai` diretamente, sem passar pelo `core_ai\manager`, que exigiria a ação habilitada.

| Configuração do provedor | Chave (`aiprovider_openai`) | Uso no QuestIA |
|---|---|---|
| Chave da API | `apikey` | Autenticação. Obrigatória. |
| ID da organização | `orgid` | Enviado no cabeçalho `OpenAI-Organization`, se preenchido. |
| Limite global/por usuário | `enableglobalratelimit`, `globalratelimit`, `enableuserratelimit`, `userratelimit` | Cada documento processado conta como uma requisição. |
| Gerar texto: modelo | `action_generate_text_model` | Modelo da conversão. Se vazio, `gpt-4o`. |
| Gerar texto: endpoint | `action_generate_text_endpoint` | URL de chat completions. Se vazio, `https://api.openai.com/v1/chat/completions`. |

O modelo e o endpoint são lidos das configurações da ação **Gerar texto** mesmo com ela desabilitada. A instrução de sistema da ação **não** é usada: o QuestIA envia o próprio prompt de conversão como mensagem `system` e o texto do documento como mensagem `user`.

Exemplo via CLI:

```bash
php admin/cli/cfg.php --component=aiprovider_openai --name=apikey --set=sk-...
php admin/cli/cfg.php --component=aiprovider_openai --name=action_generate_text_model --set=gpt-4o-mini
```

Cada chamada é registrada nos logs de IA do Moodle (`ai_action_register` e `ai_action_generate_text`), como o `core_ai\manager` faria. O texto completo do documento fica gravado no campo `prompt`.

### Configurações do plugin

Caminho: **Administração do site > Plugins > Plugins do banco de questões > QuestIA - Configurações**. A ferramenta em si fica na mesma seção, no link **QuestIA** (`/admin/tool/questia/index.php`).

| Configuração | Chave | Padrão | Descrição |
|---|---|---|---|
| Prompt de conversão | `systemprompt` | Prompt interno | Instruções de conversão para GIFT, enviadas como mensagem de sistema. Se vazio, usa `config_service::get_default_system_prompt()`. |
| Tentativas | `apiretries` | `3` | Número de tentativas em caso de falha na chamada. |
| Tamanho máximo | `maxfilesize` | `10485760` (10 MB) | Em bytes. |
| Tipos permitidos | `allowedtypes` | PDF e DOCX | Lista de MIME types separados por vírgula. |
| Log detalhado | `enabledetailedlog` | Ativado | Registra falhas de cada tentativa. |
| Modo debug | `debugmode` | Desativado | Registra a resposta bruta da API. |
| Intervalo de polling | `pollinginterval` | `5` | Só se aplica a provedores assíncronos. |
| Máx. tentativas de polling | `pollingmaxattempts` | `60` | Só se aplica a provedores assíncronos. |

As antigas configurações `apikey`, `openaimodel` e `apitimeout` do plugin não são mais usadas.

### Testar Conexão

O botão chama `test_connection.php` e verifica:

1. Se o `aiprovider_openai` está instalado, ativo e com chave.
2. Autenticação na OpenAI com a chave do provedor (`GET /v1/models`, derivado do endpoint configurado).
3. Disponibilidade do modelo usado na conversão.
4. Presença do `pdftotext` no servidor.

O teste não faz uma chamada de geração, então não consome tokens.

## Permissões

| Capability | Contexto | Padrão | Uso |
|---|---|---|---|
| `tool/questia:use` | Sistema | Gerente | Acessar a ferramenta, processar e importar. |
| `tool/questia:managecategories` | Sistema | Gerente | Gerenciar categorias de questões. |

## Web services (AJAX)

Definidos em `db/services.php`. Todos exigem `tool/questia:use`.

| Função | Tipo | Descrição |
|---|---|---|
| `tool_questia_upload_file` | write | Registra o arquivo enviado. |
| `tool_questia_process_document` | write | Extrai o texto e converte em GIFT via provedor OpenAI do Moodle. |
| `tool_questia_check_status` | read | Consulta status de job assíncrono. |
| `tool_questia_cancel_job` | write | Cancela job assíncrono. |
| `tool_questia_validate_questions` | read | Valida as questões antes da importação. |
| `tool_questia_import_questions` | write | Importa as questões no banco de questões. |
| `tool_questia_get_categories` | read | Lista categorias em árvore. |
| `tool_questia_create_category` | write | Cria uma categoria de questões. |

## Banco de dados

| Tabela | Conteúdo |
|---|---|
| `tool_questia_log` | Uma linha por documento processado: usuário, arquivo, status, totais de questões recebidas/importadas/rejeitadas, tempo de processamento, resposta da API e erros. |
| `tool_questia_jobs` | Controle de jobs assíncronos (token, status, progresso, resultado). |

O provedor de privacidade (`classes/privacy/provider.php`) declara esses dados e implementa exportação e exclusão por usuário.

## Estrutura

```
questia/
├── index.php                  # Página principal (assistente)
├── ajax_upload.php            # Upload multipart para a área de rascunho
├── test_connection.php        # Diagnóstico do provedor de IA e do pdftotext
├── settings.php               # Configurações administrativas
├── lib.php                    # pluginfile
├── amd/src/                   # main, upload, processing, review, importer
├── templates/                 # main + um template por etapa
├── classes/
│   ├── ai/                    # Processador OpenAI (estende aiprovider_openai\process_generate_text)
│   ├── api/                   # Interfaces de provedor e local_ai_provider
│   ├── external/              # Web services
│   ├── services/              # upload, api, validação, preview, importação, log, config
│   └── privacy/
├── db/                        # access, services, install.xml, upgrade
└── lang/                      # en, pt_br
```

### Provedores de processamento

O processamento segue o padrão Strategy. `api_provider_interface` define o contrato (`process_document`, `check_status`, `cancel_job`, `supports_async`) e `system_prompt_provider_interface` acrescenta o prompt por documento. O único provedor atual é `local_ai_provider`, que é síncrono e usa `tool_questia\ai\process_generate_text` (subclasse do processador do `aiprovider_openai`), sem serviço externo. Para adicionar outro provedor, implemente uma dessas interfaces e injete-o no `api_service`.

## Desenvolvimento

Depois de alterar arquivos em `amd/src`, recompile os módulos:

```bash
npx grunt amd --root=admin/tool/questia
```

Ao alterar o esquema do banco, atualize `db/install.xml`, adicione o passo em `db/upgrade.php` e incremente `$plugin->version` em `version.php`. Ao alterar strings, templates ou JS, limpe os caches (`php admin/cli/purge_caches.php`).

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| "Dependência obrigatória não encontrada: pdftotext" | `poppler-utils` não instalado no servidor. |
| "Não foi possível extrair texto do PDF" | PDF escaneado ou protegido por senha. Converta para DOCX ou aplique OCR antes. |
| "O provedor OpenAI do Moodle (aiprovider_openai) não está disponível" | Provedor OpenAI desativado ou sem chave. |
| "Erro do provedor de IA do Moodle (código 401)" | Chave inválida ou revogada no `aiprovider_openai`. |
| "Erro do provedor de IA do Moodle (código 429)" | Limite de requisições do provedor Moodle (global/por usuário) ou cota da conta OpenAI atingidos. |
| Timeout no processamento | Documento grande. Verifique o `max_execution_time` do PHP e os timeouts do proxy/servidor web. |
| Resposta correta errada nas questões | O prompt usa o texto de feedback ("Resposta correta"/"Resposta incorreta") para identificar a alternativa certa. Revise o documento de origem ou ajuste o prompt. |
