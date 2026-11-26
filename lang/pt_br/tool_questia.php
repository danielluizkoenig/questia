<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings em Português do Brasil para tool_questia.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Geral.
$string['pluginname'] = 'QuestIA';
$string['plugindescription'] = 'Importe questões a partir de arquivos PDF ou DOCX utilizando uma API de processamento por IA.';
$string['questia:use'] = 'Utilizar a ferramenta de importação de questões';
$string['questia:managecategories'] = 'Gerenciar categorias de importação de questões';

// Configurações de IA.
$string['apisettings'] = 'Configurações de IA';
$string['apisettings_desc'] = 'A conversão usa a chave da API, a organização e os limites de requisição do <a href="{$a->providerurl}">provedor OpenAI</a>, que precisa estar ativo em <a href="{$a->providersurl}">Provedores de IA</a>. A ação "Gerar texto" não precisa estar habilitada. O modelo e o endpoint dessa ação são usados quando preenchidos (padrão: gpt-4o).';
$string['systemprompt'] = 'Prompt de conversão padrão';
$string['systemprompt_desc'] = 'Instruções de conversão para GIFT enviadas como mensagem de sistema ao provedor de IA. O usuário pode editar esse padrão antes de processar cada documento.';
$string['apiretries'] = 'Máximo de tentativas';
$string['apiretries_desc'] = 'Número de tentativas de reenvio quando uma requisição ao provedor de IA falhar.';
$string['testconnection'] = 'Testar conexão com a IA';
$string['testconnection_desc'] = 'Testa o provedor OpenAI do Moodle, a chave, o modelo configurado e o suporte local à extração de PDF.';

$string['uploadsettings'] = 'Configurações de Upload';
$string['uploadsettings_desc'] = 'Configure as restrições de upload de arquivos.';
$string['maxfilesize'] = 'Tamanho máximo do arquivo (bytes)';
$string['maxfilesize_desc'] = 'Tamanho máximo permitido em bytes. Padrão: 10MB (10485760).';
$string['allowedtypes'] = 'Tipos MIME permitidos';
$string['allowedtypes_desc'] = 'Lista de tipos MIME permitidos separados por vírgula.';

$string['logsettings'] = 'Configurações de Log';
$string['logsettings_desc'] = 'Configure o comportamento de registro.';
$string['enabledetailedlog'] = 'Habilitar log detalhado';
$string['enabledetailedlog_desc'] = 'Registrar informações detalhadas sobre cada operação de importação.';
$string['debugmode'] = 'Modo debug';
$string['debugmode_desc'] = 'Habilitar modo debug para log estendido (não recomendado para produção).';

$string['pollingsettings'] = 'Configurações de Polling';
$string['pollingsettings_desc'] = 'Configure o comportamento de verificação de processamento assíncrono.';
$string['pollinginterval'] = 'Intervalo de polling (segundos)';
$string['pollinginterval_desc'] = 'Intervalo entre verificações de status quando o processamento é assíncrono.';
$string['pollingmaxattempts'] = 'Máximo de tentativas de polling';
$string['pollingmaxattempts_desc'] = 'Número máximo de tentativas de verificação antes do timeout.';

// Etapa de Upload.
$string['step_upload'] = 'Upload';
$string['step_processing'] = 'Processamento';
$string['step_review'] = 'Revisão';
$string['step_import'] = 'Importação';
$string['upload_title'] = 'Upload do Documento';
$string['upload_description'] = 'Selecione um arquivo PDF ou DOCX contendo as questões que deseja importar.';
$string['upload_dragdrop'] = 'Arraste e solte um arquivo aqui, ou clique para selecionar';
$string['upload_supported'] = 'Formatos suportados: PDF, DOCX';
$string['upload_maxsize'] = 'Tamanho máximo: {$a}';
$string['upload_replace'] = 'Substituir arquivo';
$string['upload_process'] = 'Processar Documento';
$string['upload_systemprompt'] = 'Prompt de sistema para este documento';
$string['upload_systemprompt_desc'] = 'Revise ou edite as instruções que serão enviadas ao provedor de IA Local. Se o campo ficar vazio, será usado o prompt padrão configurado no plugin.';
$string['upload_nofile'] = 'Por favor, selecione um arquivo primeiro.';
$string['upload_invalidtype'] = 'Tipo de arquivo inválido. Tipos permitidos: PDF, DOCX.';
$string['upload_toolarge'] = 'Arquivo muito grande. Tamanho máximo: {$a}.';
$string['upload_success'] = 'Arquivo enviado com sucesso.';
$string['upload_error'] = 'Erro ao enviar arquivo: {$a}';

// Etapa de Processamento.
$string['processing_title'] = 'Processando Documento';
$string['processing_description'] = 'O documento está sendo processado pela IA. Por favor, aguarde...';
$string['processing_progress'] = 'Processando: {$a}%';
$string['processing_cancel'] = 'Cancelar Processamento';
$string['processing_cancelled'] = 'Processamento cancelado.';
$string['processing_complete'] = 'Processamento concluído! {$a} questões encontradas.';
$string['processing_error'] = 'Erro ao processar documento: {$a}';
$string['processing_timeout'] = 'O processamento excedeu o tempo limite. Por favor, tente novamente.';

// Etapa de Revisão.
$string['review_title'] = 'Revisão de Questões';
$string['review_description'] = 'Revise e edite as questões antes de importá-las para o banco de questões.';
$string['review_selectall'] = 'Selecionar todas';
$string['review_deselectall'] = 'Desmarcar todas';
$string['review_selected'] = '{$a->selected} de {$a->total} questões selecionadas';
$string['review_edit'] = 'Editar';
$string['review_delete'] = 'Excluir';
$string['review_preview'] = 'Visualizar';
$string['review_viewgif'] = 'Ver GIF';
$string['review_category'] = 'Categoria';
$string['review_validate'] = 'Validar Selecionadas';
$string['review_import'] = 'Importar Selecionadas';
$string['review_back'] = 'Voltar ao Upload';
$string['review_title_col'] = 'Título';
$string['review_preview_col'] = 'Prévia';
$string['review_gift_col'] = 'Texto GIFT';
$string['review_status_col'] = 'Status';
$string['review_actions_col'] = 'Ações';

// Validação.
$string['validation_valid'] = 'Válida';
$string['validation_invalid'] = 'Inválida';
$string['validation_error_syntax'] = 'Erro de sintaxe GIFT: {$a}';
$string['validation_error_duplicate'] = 'Questão duplicada detectada.';
$string['validation_error_noanswer'] = 'Nenhuma resposta válida encontrada.';
$string['validation_error_emptyoptions'] = 'Alternativas de resposta vazias.';
$string['validation_error_nocategory'] = 'A categoria selecionada não existe.';
$string['validation_error_invalidimage'] = 'Imagem referenciada é inválida ou inacessível.';
$string['validation_error_gif'] = 'GIF inacessível: {$a}';
$string['validation_error_specialchars'] = 'Contém caracteres especiais problemáticos.';
$string['validation_running'] = 'Validando questões...';
$string['validation_complete'] = 'Validação concluída. {$a->valid} válidas, {$a->invalid} inválidas.';

// Etapa de Importação.
$string['import_title'] = 'Resultado da Importação';
$string['import_success'] = '{$a} questões importadas com sucesso.';
$string['import_partial'] = 'Importadas {$a->imported} de {$a->total} questões. {$a->errors} erros.';
$string['import_error'] = 'Falha na importação: {$a}';
$string['import_category'] = 'Categoria destino';
$string['import_context'] = 'Contexto';
$string['import_report'] = 'Relatório de Importação';
$string['import_report_total'] = 'Total de questões encontradas';
$string['import_report_imported'] = 'Importadas com sucesso';
$string['import_report_rejected'] = 'Rejeitadas';
$string['import_report_edited'] = 'Editadas antes da importação';
$string['import_report_time'] = 'Tempo total de processamento';
$string['import_confirm'] = 'Tem certeza que deseja importar {$a} questões?';
$string['import_inprogress'] = 'Importando questões...';

// Erros.
$string['error_noconfig'] = 'O provedor OpenAI do Moodle (aiprovider_openai) não está disponível. Ative-o e preencha a chave da API em Administração do site > Geral > IA > Provedores de IA.';
$string['error_nopermission'] = 'Você não tem permissão para usar esta ferramenta.';
$string['error_apiunavailable'] = 'A API de processamento está indisponível. Tente novamente mais tarde.';
$string['error_invalidjson'] = 'A API retornou uma resposta inválida.';
$string['error_filenotfound'] = 'O arquivo enviado não foi encontrado.';
$string['error_corruptedfile'] = 'O arquivo parece estar corrompido ou ilegível.';
$string['error_partialresponse'] = 'A API retornou uma resposta parcial. Algumas questões podem estar faltando.';
$string['error_noquestions'] = 'Nenhuma questão foi encontrada no documento.';

// Log.
$string['log_uploaded'] = 'Arquivo enviado: {$a}';
$string['log_processing'] = 'Processamento iniciado para: {$a}';
$string['log_processed'] = 'Processamento concluído. {$a} questões recebidas.';
$string['log_imported'] = 'Importação concluída. {$a->imported} de {$a->total} questões importadas.';
$string['log_error'] = 'Erro: {$a}';

// Privacidade.
$string['privacy:metadata:tool_questia_log'] = 'Armazena logs de operações de importação de questões.';
$string['privacy:metadata:tool_questia_log:userid'] = 'O usuário que realizou a importação.';
$string['privacy:metadata:tool_questia_log:filename'] = 'O nome do arquivo enviado.';
$string['privacy:metadata:tool_questia_log:timecreated'] = 'Quando a importação foi realizada.';
