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
 * Test the Moodle AI provider (aiprovider_openai) and local document extraction dependencies.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

$context = context_system::instance();
require_login();
require_capability('tool/questia:use', $context);
require_sesskey();

header('Content-Type: application/json; charset=utf-8');

$providercomponent = \tool_questia\services\config_service::AI_PROVIDER;

$apikey = (string) get_config($providercomponent, 'apikey');
$orgid = (string) get_config($providercomponent, 'orgid');
$model = \tool_questia\ai\process_generate_text::get_configured_model();
$endpoint = \tool_questia\ai\process_generate_text::get_configured_endpoint();
$results = ['tests' => []];

// Test 1: Moodle AI provider (aiprovider_openai) state.
$providerresult = [
    'name' => 'Provedor de IA do Moodle (OpenAI)',
    'description' => 'Verifica se o aiprovider_openai está ativo e com chave da API',
    'status' => 'error',
    'message' => '',
    'details' => 'Configuração em Administração do site > Geral > IA > Provedores de IA',
];

$plugininfo = \core_plugin_manager::instance()->get_plugin_info($providercomponent);

if (!$plugininfo) {
    $providerresult['message'] = 'O plugin aiprovider_openai não está instalado.';
} else if (!$plugininfo->is_enabled()) {
    $providerresult['message'] = 'O provedor OpenAI está desativado nos provedores de IA do Moodle.';
} else if (empty($apikey)) {
    $providerresult['message'] = 'A chave da API não está preenchida nas configurações do provedor OpenAI.';
} else {
    $providerresult['message'] = 'Provedor OpenAI ativo e com chave configurada.';
    $providerresult['status'] = 'success';
}
$results['tests'][] = $providerresult;

// Test 2: Authentication against the API using the provider key.
$authresult = [
    'name' => 'Autenticação OpenAI',
    'description' => 'Verifica se a chave do provedor OpenAI é válida (GET /v1/models)',
    'status' => 'error',
    'message' => '',
    'details' => '',
];

// Derive the models URL from the chat completions endpoint.
$modelsurl = 'https://api.openai.com/v1/models';
if (preg_match('#^(.*)/chat/completions/?$#', $endpoint, $matches)) {
    $modelsurl = $matches[1] . '/models';
}

$httpcode = 0;
$response = '';
if (empty($apikey)) {
    $authresult['message'] = 'Chave da API não configurada no provedor OpenAI.';
} else {
    $curl = new curl();
    $curl->setopt([
        'CURLOPT_TIMEOUT' => 10,
        'CURLOPT_CONNECTTIMEOUT' => 5,
    ]);
    $headers = [
        'Authorization: Bearer ' . $apikey,
        'Content-Type: application/json',
    ];
    if (!empty($orgid)) {
        $headers[] = 'OpenAI-Organization: ' . $orgid;
    }
    $curl->setHeader($headers);

    $response = $curl->get($modelsurl);
    $info = $curl->get_info();
    $errno = $curl->get_errno();

    if ($errno) {
        $authresult['message'] = 'Erro de conexão com a OpenAI: ' . $curl->error;
    } else {
        $httpcode = (int) ($info['http_code'] ?? 0);
        $authresult['details'] = "HTTP {$httpcode} | {$modelsurl}";

        if ($httpcode === 200) {
            $authresult['message'] = 'Chave válida. Conexão OK.';
            $authresult['status'] = 'success';
        } else if ($httpcode === 401) {
            $decoded = json_decode($response, true);
            $errmsg = $decoded['error']['message'] ?? 'Chave inválida';
            $authresult['message'] = "Chave inválida: {$errmsg}";
        } else if ($httpcode === 429) {
            $authresult['message'] = 'Chave válida, mas o limite de requisições foi atingido.';
            $authresult['status'] = 'warning';
        } else {
            $authresult['message'] = "Resposta inesperada da OpenAI: HTTP {$httpcode}";
            $authresult['details'] .= ' | ' . substr($response, 0, 200);
        }
    }
}
$results['tests'][] = $authresult;

// Test 3: Model used for the conversion.
$modelresult = [
    'name' => 'Modelo (' . $model . ')',
    'description' => 'Verifica se o modelo usado na conversão está disponível',
    'status' => 'error',
    'message' => '',
    'details' => 'Modelo: ' . $model,
];

if ($httpcode === 200) {
    $decoded = json_decode($response, true);
    $models = $decoded['data'] ?? [];
    $modelfound = false;
    foreach ($models as $availablemodel) {
        if (isset($availablemodel['id']) && $availablemodel['id'] === $model) {
            $modelfound = true;
            break;
        }
    }

    if ($modelfound) {
        $modelresult['message'] = "Modelo '{$model}' disponível e acessível.";
        $modelresult['status'] = 'success';
    } else {
        $modelresult['message'] = "Modelo '{$model}' não encontrado. O acesso pode ser restrito ou o nome pode estar incorreto.";
        $modelresult['status'] = 'warning';
    }
} else {
    $modelresult['message'] = 'Não foi possível verificar porque a autenticação falhou.';
}
$results['tests'][] = $modelresult;

// Test 4: Check pdftotext availability.
$pdftoolresult = [
    'name' => 'pdftotext (extração de PDF)',
    'description' => 'Verifica se poppler-utils está instalado para extração de texto de PDFs',
    'status' => 'error',
    'message' => '',
    'details' => '',
];
$output = [];
$returncode = 0;
exec('command -v pdftotext 2>/dev/null', $output, $returncode);

if ($returncode === 0 && !empty($output)) {
    $pdftoolresult['message'] = 'pdftotext disponível em: ' . $output[0];
    $pdftoolresult['status'] = 'success';
    $pdftoolresult['details'] = $output[0];
} else {
    $pdftoolresult['message'] = 'pdftotext não encontrado. Instale o pacote poppler-utils.';
    $pdftoolresult['status'] = 'warning';
    $pdftoolresult['details'] = 'Arquivos PDF não poderão ser processados. DOCX continuará funcionando normalmente.';
}
$results['tests'][] = $pdftoolresult;

$allsuccess = true;
$anyerror = false;
foreach ($results['tests'] as $test) {
    if ($test['status'] !== 'success') {
        $allsuccess = false;
    }
    if ($test['status'] === 'error') {
        $anyerror = true;
    }
}
$results['overall'] = $anyerror ? 'error' : ($allsuccess ? 'success' : 'warning');

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
