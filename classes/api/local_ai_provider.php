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

namespace tool_questia\api;

use tool_questia\services\config_service;

/**
 * Local AI provider that processes documents within Moodle using the core AI subsystem.
 *
 * This eliminates the need for an external Python service — the plugin handles:
 * 1. Document text extraction (PDF via shell, DOCX via ZipArchive)
 * 2. OpenAI call through the aiprovider_openai processor (credentials and rate limits from the provider)
 * 3. GIFT post-processing (fix prefixes, format options, validate)
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_ai_provider implements system_prompt_provider_interface {

    /** @var config_service */
    private config_service $config;

    /** @var string The system prompt for the AI. */
    private string $systemprompt;

    /**
     * Constructor.
     *
     * @param config_service $config Configuration service.
     */
    public function __construct(config_service $config) {
        $this->config = $config;
        $this->systemprompt = $this->config->get_system_prompt();
    }

    /**
     * {@inheritdoc}
     */
    public function process_document(string $filepath, string $filename, ?string $systemprompt = null): array {
        $starttime = microtime(true);
        $prompt = $systemprompt !== null && trim($systemprompt) !== ''
            ? $systemprompt
            : $this->systemprompt;

        // Step 1: Extract text from document.
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $extractedtext = $this->extract_text($filepath, $extension);
        $extractiontime = microtime(true) - $starttime;

        // Sanitize extracted text for JSON compatibility.
        $extractedtext = $this->sanitize_text($extractedtext);

        if (empty(trim($extractedtext))) {
            throw new \Exception('Nenhum texto legível foi encontrado no documento enviado.');
        }

        // Step 2: Send to OpenAI.
        $aistart = microtime(true);
        $airesult = $this->call_ai($extractedtext, $prompt);
        $aitime = microtime(true) - $aistart;

        $gifttext = $airesult['content'] ?? '';

        // Step 3: Validate.
        if (!$this->validate_gift_format($gifttext)) {
            throw new \Exception('A conversão produziu um resultado inválido. Tente novamente.');
        }

        // Step 4: Post-process.
        $gifttext = $this->fix_answer_prefixes($gifttext);
        $gifttext = $this->format_gift_options($gifttext);

        $totaltime = microtime(true) - $starttime;

        return [
            'gift_content' => $gifttext,
            'stats' => [
                'filename' => $filename,
                'file_size_bytes' => filesize($filepath),
                'file_extension' => '.' . $extension,
                'extracted_chars' => strlen($extractedtext),
                'extraction_time_s' => round($extractiontime, 2),
                'ai_model' => $this->config->get_ai_model(),
                'ai_time_s' => round($aitime, 2),
                'prompt_tokens' => $airesult['prompt_tokens'] ?? null,
                'completion_tokens' => $airesult['completion_tokens'] ?? null,
                'total_tokens' => $airesult['total_tokens'] ?? null,
                'total_time_s' => round($totaltime, 2),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function check_status(string $jobtoken): array {
        // Local provider is synchronous — no async support.
        return ['status' => 'completed', 'progress' => 100];
    }

    /**
     * {@inheritdoc}
     */
    public function cancel_job(string $jobtoken): bool {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function get_name(): string {
        return 'local_ai';
    }

    /**
     * {@inheritdoc}
     */
    public function supports_async(): bool {
        return false;
    }

    // ========================================================================
    // Document Text Extraction
    // ========================================================================

    /**
     * Extract text from a document file.
     *
     * @param string $filepath Path to the file.
     * @param string $extension File extension (pdf, docx).
     * @return string Extracted text.
     */
    private function extract_text(string $filepath, string $extension): string {
        switch ($extension) {
            case 'pdf':
                return $this->extract_pdf($filepath);
            case 'docx':
            case 'doc':
                return $this->extract_docx($filepath);
            default:
                throw new \Exception("Tipo de arquivo não suportado: .{$extension}");
        }
    }

    /**
     * Extract text from a PDF file using pdftotext (poppler-utils) — REQUIRED.
     *
     * @param string $filepath Path to PDF file.
     * @return string Extracted text.
     */
    private function extract_pdf(string $filepath): string {
        // Verify pdftotext is available — mandatory dependency.
        $whichoutput = [];
        $whichreturn = 0;
        exec('which pdftotext 2>/dev/null', $whichoutput, $whichreturn);

        if ($whichreturn !== 0 || empty($whichoutput)) {
            throw new \Exception(
                'Dependência obrigatória não encontrada: pdftotext (poppler-utils). ' .
                'Para processar arquivos PDF, instale no servidor: apt install poppler-utils'
            );
        }

        $escapedpath = escapeshellarg($filepath);

        // Try with -layout flag first (preserves table structure).
        $output = [];
        $returnvar = 0;
        exec("pdftotext -layout {$escapedpath} - 2>/dev/null", $output, $returnvar);

        if ($returnvar === 0 && !empty($output)) {
            $text = implode("\n", $output);
            if (strlen(trim($text)) > 50) {
                return $text;
            }
        }

        // Try without -layout flag.
        $output = [];
        exec("pdftotext {$escapedpath} - 2>/dev/null", $output, $returnvar);

        if ($returnvar === 0 && !empty($output)) {
            $text = implode("\n", $output);
            if (strlen(trim($text)) > 50) {
                return $text;
            }
        }

        throw new \Exception(
            'Não foi possível extrair texto do PDF. ' .
            'O arquivo pode ser uma imagem escaneada (sem texto selecionável) ou estar protegido por senha.'
        );
    }

    /**
     * Extract text from a DOCX file using ZipArchive.
     *
     * @param string $filepath Path to DOCX file.
     * @return string Extracted text.
     */
    private function extract_docx(string $filepath): string {
        $zip = new \ZipArchive();
        if ($zip->open($filepath) !== true) {
            throw new \Exception('Falha ao abrir o arquivo DOCX. O arquivo pode estar corrompido.');
        }

        $text = '';

        // Extract from word/document.xml (main content).
        $documentxml = $zip->getFromName('word/document.xml');
        if ($documentxml !== false) {
            $text .= $this->strip_docx_xml($documentxml);
        }

        // Also extract from tables if present.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('/^word\/header|word\/footer/', $name)) {
                continue; // Skip headers/footers.
            }
        }

        $zip->close();

        if (empty(trim($text))) {
            throw new \Exception('Nenhum texto legível foi encontrado no documento DOCX.');
        }

        return $text;
    }

    /**
     * Strip XML tags from DOCX XML content, preserving paragraph structure.
     *
     * @param string $xml Raw XML content.
     * @return string Plain text.
     */
    private function strip_docx_xml(string $xml): string {
        // Replace paragraph and table row markers with newlines.
        $xml = preg_replace('/<\/w:p>/', "\n", $xml);
        $xml = preg_replace('/<\/w:tr>/', "\n", $xml);
        $xml = preg_replace('/<w:tab\/>/', "\t", $xml);

        // Remove all XML tags.
        $text = strip_tags($xml);

        // Clean up whitespace.
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Sanitize text for safe JSON encoding and OpenAI API submission.
     *
     * Removes null bytes, control characters, and ensures valid UTF-8.
     *
     * @param string $text Raw extracted text.
     * @return string Sanitized text.
     */
    private function sanitize_text(string $text): string {
        // Remove null bytes.
        $text = str_replace("\0", '', $text);

        // Remove other control characters except \n, \r, \t.
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        // Ensure valid UTF-8.
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        // Replace invalid UTF-8 sequences.
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Remove any remaining characters that would break JSON.
        $text = preg_replace('/[^\P{C}\n\r\t]/u', '', $text);

        return $text;
    }

    // ========================================================================
    // Moodle AI subsystem call
    // ========================================================================

    /**
     * Send the document text to OpenAI through the Moodle OpenAI provider (aiprovider_openai).
     *
     * The request uses the provider credentials, organisation and rate limits, but does not
     * require the "Generate text" action to be enabled: the processor is called directly
     * instead of going through core_ai\manager. The conversion prompt is sent as the system
     * message and the document text as the user message. The result is recorded in the
     * Moodle AI action log, as core_ai\manager would do.
     *
     * @param string $text Extracted document text.
     * @param string $systemprompt Conversion instructions for this document.
     * @return array Response with 'content' and token stats.
     */
    private function call_ai(string $text, string $systemprompt): array {
        global $USER;

        if (!$this->config->is_ai_available()) {
            throw new \moodle_exception('error_noconfig', 'tool_questia');
        }

        $provider = new \aiprovider_openai\provider();

        $action = new \core_ai\aiactions\generate_text(
            contextid: \context_system::instance()->id,
            userid: $USER->id,
            prompttext: $text,
        );

        $processor = new \tool_questia\ai\process_generate_text($provider, $action, $systemprompt);
        $response = $processor->process();
        $this->store_ai_result($provider, $action, $response);

        if (!$response->get_success()) {
            $code = $response->get_errorcode();
            $message = $response->get_errormessage();
            throw new \Exception("Erro do provedor de IA do Moodle (código {$code}): {$message}");
        }

        $data = $response->get_response_data();
        $content = $data['generatedcontent'] ?? '';

        if ($content === null || trim($content) === '') {
            throw new \Exception('O provedor de IA do Moodle retornou uma resposta vazia.');
        }

        $prompttokens = $data['prompttokens'] ?? null;
        $completiontokens = $data['completiontokens'] ?? null;

        return [
            'content' => $content,
            'prompt_tokens' => $prompttokens,
            'completion_tokens' => $completiontokens,
            'total_tokens' => ($prompttokens !== null && $completiontokens !== null)
                ? $prompttokens + $completiontokens
                : null,
        ];
    }

    /**
     * Record the AI action result in the Moodle AI log (ai_action_register and ai_action_generate_text).
     *
     * Mirrors core_ai\manager::store_action_result(), which is private.
     *
     * @param \core_ai\provider $provider Provider that processed the action.
     * @param \core_ai\aiactions\base $action The processed action.
     * @param \core_ai\aiactions\responses\response_base $response The action result.
     */
    private function store_ai_result(
        \core_ai\provider $provider,
        \core_ai\aiactions\base $action,
        \core_ai\aiactions\responses\response_base $response,
    ): void {
        global $DB;

        $record = (object) [
            'actionname' => $action->get_basename(),
            'success' => $response->get_success(),
            'userid' => $action->get_configuration('userid'),
            'contextid' => $action->get_configuration('contextid'),
            'provider' => $provider->get_name(),
            'errorcode' => $response->get_errorcode(),
            'errormessage' => $response->get_errormessage(),
            'timecreated' => $action->get_configuration('timecreated'),
            'timecompleted' => $response->get_timecreated(),
        ];

        $transaction = $DB->start_delegated_transaction();
        try {
            $record->actionid = $action->store($response);
            $DB->insert_record('ai_action_register', $record);
            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
        }
    }

    // ========================================================================
    // GIFT Post-Processing
    // ========================================================================

    /**
     * Validate that the text contains at least one valid GIFT question.
     *
     * @param string $gifttext GIFT text to validate.
     * @return bool True if valid.
     */
    private function validate_gift_format(string $gifttext): bool {
        if (empty(trim($gifttext))) {
            return false;
        }

        $patterns = [
            '/\{\s*\}/',                           // Essay: {}
            '/\{\s*(?:TRUE|FALSE|T|F)\b[^}]*\}/', // True/False
            '/\{\s*#[^}]+\}/',                     // Numerical: {#value}
            '/\{[^}]*[=~][^}]*\}/',               // Multiple choice / short answer
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $gifttext)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fix incorrect = and ~ prefixes based on feedback text.
     *
     * If feedback says "Resposta correta" but prefix is ~, fix to =.
     * If feedback says "Resposta incorreta" but prefix is =, fix to ~.
     *
     * @param string $gifttext GIFT text.
     * @return string Corrected GIFT text.
     */
    private function fix_answer_prefixes(string $gifttext): string {
        return preg_replace_callback(
            '/([=~])(%?\d*\.?\d*%?)((?:(?![=~]\S).)+)/s',
            function ($match) {
                $prefix = $match[1];
                $weight = $match[2];
                $content = $match[3];

                // If there's a weight (partial credit), don't modify.
                if (!empty($weight)) {
                    return $match[0];
                }

                // No feedback marker — keep original.
                if (strpos($content, '#') === false) {
                    return $match[0];
                }

                $parts = explode('#', $content, 2);
                $feedback = $parts[1] ?? '';

                if (preg_match('/resposta\s+correta/i', $feedback)) {
                    return '=' . $content;
                }
                if (preg_match('/resposta\s+incorreta/i', $feedback)) {
                    return '~' . $content;
                }

                return $match[0];
            },
            $gifttext
        );
    }

    /**
     * Format compact single-line answers into readable multi-line format.
     *
     * @param string $gifttext GIFT text.
     * @return string Formatted GIFT text.
     */
    private function format_gift_options(string $gifttext): string {
        return preg_replace_callback(
            '/(::.*?::.*?)\{(.+?)\}/s',
            function ($match) {
                $prefix = $match[1];
                $block = $match[2];

                // Insert newline before each ~ or = that starts an option.
                $expanded = preg_replace('/(?<=[^{])([~=])/', "\n$1", $block);

                return $prefix . "{\n" . trim($expanded) . "\n}";
            },
            $gifttext
        );
    }

}
