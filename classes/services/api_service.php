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

use tool_questia\api\api_provider_interface;
use tool_questia\api\local_ai_provider;
use tool_questia\api\system_prompt_provider_interface;

/**
 * Service for processing documents with the local OpenAI provider.
 *
 * Supports dependency injection for isolated tests while using the local provider in production.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_service {

    /** @var api_provider_interface */
    private api_provider_interface $provider;

    /** @var config_service */
    private config_service $config;

    /** @var log_service */
    private log_service $logger;

    /**
     * Constructor.
     *
     * @param api_provider_interface|null $provider API provider (null for default).
     * @param config_service|null $config Configuration service.
     * @param log_service|null $logger Log service.
     */
    public function __construct(
        ?api_provider_interface $provider = null,
        ?config_service $config = null,
        ?log_service $logger = null
    ) {
        $this->config = $config ?? new config_service();
        $this->logger = $logger ?? new log_service();

        if ($provider !== null) {
            $this->provider = $provider;
        } else {
            $this->provider = new local_ai_provider($this->config);
        }
    }

    /**
     * Send a file for processing.
     *
     * @param string $filepath Local file path to send.
     * @param string $filename Original filename.
     * @param string|null $systemprompt Optional system prompt override for this document.
     * @return array Response from the API.
     * @throws \moodle_exception On API errors.
     */
    public function send_for_processing(
        string $filepath,
        string $filename,
        ?string $systemprompt = null
    ): array {
        $this->config->validate_configuration();

        $maxretries = $this->config->get_api_retries();
        $lastexception = null;

        for ($attempt = 1; $attempt <= $maxretries; $attempt++) {
            try {
                if ($this->provider instanceof system_prompt_provider_interface) {
                    $response = $this->provider->process_document($filepath, $filename, $systemprompt);
                } else {
                    $response = $this->provider->process_document($filepath, $filename);
                }

                if ($this->config->is_debug_mode()) {
                    $this->logger->log_debug('API response', $response);
                }

                return $this->parse_response($response);
            } catch (\Exception $e) {
                $lastexception = $e;
                if ($this->config->is_detailed_log_enabled()) {
                    $this->logger->log_debug("API attempt {$attempt} failed", ['error' => $e->getMessage()]);
                }

                if ($attempt < $maxretries) {
                    // Exponential backoff.
                    usleep(pow(2, $attempt) * 500000);
                }
            }
        }

        throw new \moodle_exception('processing_error', 'tool_questia', '', $lastexception->getMessage());
    }

    /**
     * Check the status of an async processing job.
     *
     * @param string $jobtoken Token identifying the job.
     * @return array Status information.
     */
    public function check_job_status(string $jobtoken): array {
        try {
            return $this->provider->check_status($jobtoken);
        } catch (\Exception $e) {
            throw new \moodle_exception('error_apiunavailable', 'tool_questia', '', $e->getMessage());
        }
    }

    /**
     * Cancel an async processing job.
     *
     * @param string $jobtoken Token identifying the job.
     * @return bool Success status.
     */
    public function cancel_job(string $jobtoken): bool {
        try {
            return $this->provider->cancel_job($jobtoken);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Parse and validate the API response.
     *
     * @param array $response Raw API response.
     * @return array Parsed response with questions.
     * @throws \moodle_exception On invalid response.
     */
    private function parse_response(array $response): array {
        // Check if async (job token returned).
        if (isset($response['job_token']) || isset($response['jobToken'])) {
            return [
                'async' => true,
                'job_token' => $response['job_token'] ?? $response['jobToken'],
                'status' => $response['status'] ?? 'processing',
            ];
        }

        // Format from GIFT Format Converter API: { "gift_content": "...", "stats": {...} }
        if (isset($response['gift_content'])) {
            $giftcontent = $response['gift_content'];
            if (empty(trim($giftcontent))) {
                throw new \moodle_exception('error_noquestions', 'tool_questia');
            }

            $questions = $this->parse_gift_content($giftcontent);

            if (empty($questions)) {
                throw new \moodle_exception('error_noquestions', 'tool_questia');
            }

            return [
                'async' => false,
                'status' => 'success',
                'questions' => $questions,
                'raw_gift_content' => $giftcontent,
                'stats' => $response['stats'] ?? null,
            ];
        }

        // Legacy format: { "status": "success", "questions": [...] }
        if (isset($response['status'])) {
            if ($response['status'] !== 'success') {
                $error = $response['error'] ?? $response['message'] ?? 'Unknown error';
                throw new \moodle_exception('processing_error', 'tool_questia', '', $error);
            }

            if (!isset($response['questions']) || !is_array($response['questions'])) {
                throw new \moodle_exception('error_noquestions', 'tool_questia');
            }

            // Normalize questions (accept both 'gft' and 'gift' fields).
            $questions = [];
            foreach ($response['questions'] as $index => $q) {
                $gift = $q['gft'] ?? $q['gift'] ?? $q['GIFT'] ?? $q['GFT'] ?? '';
                $questions[] = [
                    'index' => $index,
                    'title' => $q['title'] ?? 'Question ' . ($index + 1),
                    'gift' => $gift,
                    'gif' => $q['gif'] ?? '',
                    'preview' => $q['preview'] ?? '',
                ];
            }

            if (empty($questions)) {
                throw new \moodle_exception('error_noquestions', 'tool_questia');
            }

            return [
                'async' => false,
                'status' => 'success',
                'questions' => $questions,
            ];
        }

        throw new \moodle_exception('error_invalidjson', 'tool_questia');
    }

    /**
     * Parse a GIFT content string into individual questions.
     *
     * Handles multiple formats:
     * - Standard: questions separated by blank lines
     * - Compact: questions on single line separated by }:: pattern
     *
     * @param string $giftcontent Full GIFT content.
     * @return array Array of question data.
     */
    private function parse_gift_content(string $giftcontent): array {
        $questions = [];

        // Detect format: if no newlines between questions, use compact split.
        $blocks = [];

        // Try standard split by blank lines first.
        $stdblocks = preg_split('/\n\s*\n/', $giftcontent);
        $validstd = array_filter($stdblocks, function($b) {
            return !empty(trim($b)) && strpos($b, '{') !== false && strpos($b, '}') !== false;
        });

        if (count($validstd) > 1) {
            $blocks = $validstd;
        } else {
            // Compact format: split by }:: (end of one question, start of next).
            // Add } back to each block except the last, and :: to each except the first.
            $parts = explode('}::', $giftcontent);
            for ($i = 0; $i < count($parts); $i++) {
                $part = trim($parts[$i]);
                if (empty($part)) {
                    continue;
                }
                // Add back the closing } except for the last part (which already has it).
                if ($i < count($parts) - 1) {
                    $part .= '}';
                }
                // Add back the opening :: for all except the first.
                if ($i > 0) {
                    $part = '::' . $part;
                }
                $blocks[] = $part;
            }
        }

        $index = 0;
        foreach ($blocks as $block) {
            $block = trim($block);
            if (empty($block)) {
                continue;
            }

            // Skip category lines.
            if (preg_match('/^\$CATEGORY:/m', $block)) {
                continue;
            }

            // Skip pure comments.
            $lines = explode("\n", $block);
            $noncommentlines = array_filter($lines, function($line) {
                return !preg_match('/^\s*\/\//', $line);
            });
            if (empty($noncommentlines)) {
                continue;
            }

            // Must contain an answer block { } to be a valid question.
            if (strpos($block, '{') === false || strpos($block, '}') === false) {
                continue;
            }

            // Extract title from ::title:: pattern.
            $title = '';
            if (preg_match('/^::(.+?)::/', $block, $matches)) {
                $title = trim($matches[1]);
            }

            if (empty($title)) {
                $title = 'Questão ' . ($index + 1);
            }

            // Generate preview.
            $preview = $this->generate_preview($block);

            $questions[] = [
                'index' => $index,
                'title' => $title,
                'gift' => $block,
                'gif' => '',
                'preview' => $preview,
            ];

            $index++;
        }

        return $questions;
    }

    /**
     * Generate a human-readable preview from GIFT text.
     *
     * @param string $gift GIFT question text.
     * @return string Preview text.
     */
    private function generate_preview(string $gift): string {
        // Remove title.
        $text = preg_replace('/^::.*?::/', '', $gift);

        // Remove answer block.
        $pos = strpos($text, '{');
        if ($pos !== false) {
            $text = substr($text, 0, $pos);
        }

        // Remove comments.
        $text = preg_replace('/\/\/.*$/m', '', $text);

        // Clean up.
        $text = trim($text);
        if (strlen($text) > 150) {
            $text = substr($text, 0, 147) . '...';
        }

        return $text;
    }
}
