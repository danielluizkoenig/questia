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

namespace tool_questia\services;

/**
 * Configuration service for managing plugin settings.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config_service {

    /** @var string Plugin component name. */
    private const COMPONENT = 'tool_questia';

    /** @var string Moodle AI provider whose settings are used. */
    public const AI_PROVIDER = 'aiprovider_openai';

    /**
     * Get the model used for the conversion (provider "Generate text" model setting, or the default).
     *
     * @return string
     */
    public function get_ai_model(): string {
        return \tool_questia\ai\process_generate_text::get_configured_model();
    }

    /**
     * Check whether the Moodle OpenAI provider is installed, enabled and has an API key.
     *
     * The "Generate text" action does not need to be enabled in the provider.
     *
     * @return bool
     */
    public function is_ai_available(): bool {
        $plugininfo = \core_plugin_manager::instance()->get_plugin_info(self::AI_PROVIDER);
        if (!$plugininfo || !$plugininfo->is_enabled()) {
            return false;
        }
        return !empty(get_config(self::AI_PROVIDER, 'apikey'));
    }

    /**
     * Get the configured system prompt, falling back to the built-in default.
     *
     * @return string
     */
    public function get_system_prompt(): string {
        $prompt = get_config(self::COMPONENT, 'systemprompt');

        if ($prompt !== false && trim($prompt) !== '') {
            return $prompt;
        }

        return self::get_default_system_prompt();
    }

    /**
     * Get the built-in system prompt used when no custom prompt is configured.
     *
     * @return string
     */
    public static function get_default_system_prompt(): string {
        return <<<'PROMPT'
You are an expert at converting quiz/exam content extracted from DOC/PDF documents into Moodle's GIFT format. Your primary goal is a FAITHFUL TRANSCRIPTION — preserve the original order, numbering, and full text without omitting, summarizing, or paraphrasing any content.

## GIFT Format Rules

1. Each question MUST have a title wrapped in double colons using the original numbering: ::Q01::, ::Q02::, ::Q10::, etc.
2. Each question's answer block is enclosed in curly braces { }.
3. The CORRECT answer is prefixed with = (equals sign). All INCORRECT answers are prefixed with ~ (tilde).
4. Per-answer feedback is placed after # immediately following each answer text (with NO space between the answer text and the #).
5. Questions are separated by a blank line.
6. Multiple correct answers can have partial credit weights like %50%.
7. Special characters (~, =, #, {, }, :) appearing in question or answer text must be escaped with a backslash.

## Exact Output Format (MANDATORY)

Each question MUST follow this exact structure — everything on ONE single line, no line breaks between { and }:

::TITLE:: Question text {~wrong answer.#feedback for wrong.~wrong answer2.#feedback for wrong2.=correct answer.#feedback for correct.~wrong answer3.#feedback for wrong3.}

### Labels to REMOVE (CRITICAL):
1. Alternative labels: Remove "A.", "B.", "C.", "D.", "E.", "a.", "b.", etc. Also "A)", "B)", "1.", "2." and similar prefixes.
2. Feedback labels: Remove ALL "Feedback A", "Feedback B", "Feedback C", "Feedback D", "Feedback E", "Feedback:", etc.

### Correct answer identification (CRITICAL):
Use FEEDBACK TEXT as the primary source of truth:
- If feedback contains "Resposta correta" or "Correto" → use = prefix
- If feedback contains "Resposta incorreta" or "Incorreto" → use ~ prefix
- NEVER assign = to an alternative whose feedback says "Resposta incorreta"

### Formatting:
If the source text contains bold or italic, use GIFT HTML: <strong>bold</strong>, <em>italic</em>.

### No corrections:
Do NOT fix errors in source content. Transcribe literally.

## Image Handling
When you encounter an image reference, replace it with: **Imagem X - substituir aqui** (X = sequential number starting at 1).

## Other Question Types
- True/False: ::Q3:: Text {TRUE #feedback. FALSE #feedback.}
- Short Answer: ::Q4:: Text {=answer1 =answer2}
- Matching: ::Q5:: Text {=Item1 -> Match1 =Item2 -> Match2}
- Numerical: ::Q6:: Text {#value:tolerance}
- Essay: ::Q7:: Text {}

## Output Instructions
- Output ONLY valid GIFT text. No explanations, no markdown, no commentary.
- Each question on a single line (title + stem + answers all in one line).
- Separate questions with ONE blank line.
- ALWAYS include feedback after # when the source has feedback content.
PROMPT;
    }

    /**
     * Get the maximum number of API retries.
     *
     * @return int
     */
    public function get_api_retries(): int {
        return (int) (get_config(self::COMPONENT, 'apiretries') ?: 3);
    }

    /**
     * Get maximum file size in bytes.
     *
     * @return int
     */
    public function get_max_file_size(): int {
        return (int) (get_config(self::COMPONENT, 'maxfilesize') ?: 10485760);
    }

    /**
     * Get allowed MIME types as an array.
     *
     * @return array
     */
    public function get_allowed_types(): array {
        $types = get_config(self::COMPONENT, 'allowedtypes')
            ?: 'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        return array_map('trim', explode(',', $types));
    }

    /**
     * Check if detailed logging is enabled.
     *
     * @return bool
     */
    public function is_detailed_log_enabled(): bool {
        return (bool) get_config(self::COMPONENT, 'enabledetailedlog');
    }

    /**
     * Check if debug mode is enabled.
     *
     * @return bool
     */
    public function is_debug_mode(): bool {
        return (bool) get_config(self::COMPONENT, 'debugmode');
    }

    /**
     * Get polling interval in seconds.
     *
     * @return int
     */
    public function get_polling_interval(): int {
        return (int) (get_config(self::COMPONENT, 'pollinginterval') ?: 5);
    }

    /**
     * Get maximum polling attempts.
     *
     * @return int
     */
    public function get_polling_max_attempts(): int {
        return (int) (get_config(self::COMPONENT, 'pollingmaxattempts') ?: 60);
    }

    /**
     * Validate that the plugin is properly configured.
     *
     * @return bool
     * @throws \moodle_exception If configuration is incomplete.
     */
    public function validate_configuration(): bool {
        if (!$this->is_ai_available()) {
            throw new \moodle_exception('error_noconfig', self::COMPONENT);
        }
        return true;
    }
}
