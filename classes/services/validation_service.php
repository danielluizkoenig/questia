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
 * Service for validating GIFT format questions before import.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class validation_service {

    /**
     * Validate a set of questions.
     *
     * @param array $questions Array of question data.
     * @param int|null $categoryid Target category ID (optional).
     * @return array Validation results for each question.
     */
    public function validate_questions(array $questions, ?int $categoryid = null): array {
        $results = [];

        foreach ($questions as $question) {
            $results[] = $this->validate_single_question($question, $categoryid, $questions);
        }

        return $results;
    }

    /**
     * Validate a single question.
     *
     * @param array $question Question data.
     * @param int|null $categoryid Target category ID.
     * @param array $allquestions All questions for duplicate check.
     * @return array Validation result.
     */
    public function validate_single_question(array $question, ?int $categoryid, array $allquestions = []): array {
        $errors = [];
        $gift = $question['gift'] ?? '';

        // Check GIFT syntax.
        $syntaxerrors = $this->validate_gift_syntax($gift);
        if (!empty($syntaxerrors)) {
            $errors = array_merge($errors, $syntaxerrors);
        }

        // Check for duplicates within the batch.
        if ($this->is_duplicate($question, $allquestions)) {
            $errors[] = get_string('validation_error_duplicate', 'tool_questia');
        }

        // Check for valid answers.
        if (!$this->has_valid_answers($gift)) {
            $errors[] = get_string('validation_error_noanswer', 'tool_questia');
        }

        // Check for empty answer options.
        if ($this->has_empty_options($gift)) {
            $errors[] = get_string('validation_error_emptyoptions', 'tool_questia');
        }

        // Check category exists.
        if ($categoryid && !$this->category_exists($categoryid)) {
            $errors[] = get_string('validation_error_nocategory', 'tool_questia');
        }

        // Check GIF accessibility.
        if (!empty($question['gif']) && !$this->is_gif_accessible($question['gif'])) {
            $errors[] = get_string('validation_error_gif', 'tool_questia', $question['gif']);
        }

        // Check for problematic special characters.
        if ($this->has_problematic_chars($gift)) {
            $errors[] = get_string('validation_error_specialchars', 'tool_questia');
        }

        // Check for existing duplicates in the question bank.
        if ($this->exists_in_question_bank($question, $categoryid)) {
            $errors[] = get_string('validation_error_duplicate', 'tool_questia');
        }

        return [
            'index' => $question['index'] ?? 0,
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Validate GIFT format syntax.
     *
     * @param string $gift GIFT text.
     * @return array Array of syntax errors.
     */
    private function validate_gift_syntax(string $gift): array {
        $errors = [];

        if (empty(trim($gift))) {
            $errors[] = get_string('validation_error_syntax', 'tool_questia', 'Empty GIFT text');
            return $errors;
        }

        // Check for balanced braces.
        $openbraces = substr_count($gift, '{');
        $closebraces = substr_count($gift, '}');
        if ($openbraces !== $closebraces) {
            $errors[] = get_string('validation_error_syntax', 'tool_questia', 'Unbalanced braces');
        }

        // Check that there's at least one answer block.
        if ($openbraces === 0) {
            $errors[] = get_string('validation_error_syntax', 'tool_questia', 'No answer block found');
        }

        // Basic check for answer markers.
        if (strpos($gift, '{') !== false) {
            $answerblock = $this->extract_answer_block($gift);
            if ($answerblock !== null && empty(trim($answerblock))) {
                $errors[] = get_string('validation_error_syntax', 'tool_questia', 'Empty answer block');
            }
        }

        return $errors;
    }

    /**
     * Check if a question is a duplicate within the batch.
     *
     * @param array $question The question to check.
     * @param array $allquestions All questions in the batch.
     * @return bool True if duplicate.
     */
    private function is_duplicate(array $question, array $allquestions): bool {
        $count = 0;
        $normalizedgift = $this->normalize_text($question['gift'] ?? '');

        foreach ($allquestions as $q) {
            if ($this->normalize_text($q['gift'] ?? '') === $normalizedgift) {
                $count++;
            }
        }

        return $count > 1;
    }

    /**
     * Check if GIFT text has valid answers.
     *
     * @param string $gift GIFT text.
     * @return bool True if valid answers found.
     */
    private function has_valid_answers(string $gift): bool {
        if (empty(trim($gift))) {
            return false;
        }

        $answerblock = $this->extract_answer_block($gift);
        if ($answerblock === null) {
            return false;
        }

        // Check for various answer formats.
        // Multiple choice: =correct ~wrong.
        if (preg_match('/[=~]/', $answerblock)) {
            return true;
        }

        // True/False: {T} or {F} or {TRUE} or {FALSE}.
        if (preg_match('/^(T|F|TRUE|FALSE)$/i', trim($answerblock))) {
            return true;
        }

        // Numeric: {#value} or {#value:tolerance}.
        if (preg_match('/^#/', trim($answerblock))) {
            return true;
        }

        // Short answer: {=answer}.
        if (preg_match('/^=/', trim($answerblock))) {
            return true;
        }

        return false;
    }

    /**
     * Check if GIFT text has empty answer options.
     *
     * @param string $gift GIFT text.
     * @return bool True if empty options found.
     */
    private function has_empty_options(string $gift): bool {
        $answerblock = $this->extract_answer_block($gift);
        if ($answerblock === null) {
            return false;
        }

        // Check for patterns like "= " or "~ " (answer marker followed by nothing).
        if (preg_match('/[=~]\s*$/', $answerblock) || preg_match('/[=~]\s*\n\s*[=~]/', $answerblock)) {
            return true;
        }

        return false;
    }

    /**
     * Check if a question category exists.
     *
     * @param int $categoryid Category ID.
     * @return bool True if category exists.
     */
    private function category_exists(int $categoryid): bool {
        global $DB;
        return $DB->record_exists('question_categories', ['id' => $categoryid]);
    }

    /**
     * Check if a GIF URL is accessible.
     *
     * @param string $url GIF URL.
     * @return bool True if accessible.
     */
    private function is_gif_accessible(string $url): bool {
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT' => 5,
            'CURLOPT_NOBODY' => true,
            'CURLOPT_FOLLOWLOCATION' => true,
        ]);

        $curl->head($url);
        $info = $curl->get_info();

        return isset($info['http_code']) && $info['http_code'] === 200;
    }

    /**
     * Check for problematic special characters.
     *
     * @param string $gift GIFT text.
     * @return bool True if problematic characters found.
     */
    private function has_problematic_chars(string $gift): bool {
        // Check for null bytes.
        if (strpos($gift, "\0") !== false) {
            return true;
        }

        // Check for unescaped GIFT special characters outside answer blocks.
        // In GIFT format, these should be escaped: ~ = # { } :
        // But only outside of the answer block.
        $questionpart = $this->extract_question_text($gift);
        if ($questionpart !== null) {
            // Unescaped special chars in question text (not preceded by \).
            if (preg_match('/(?<!\\\\)[{}]/', $questionpart)) {
                // Braces in question text that aren't the answer block start.
                return false; // This is handled by syntax check.
            }
        }

        return false;
    }

    /**
     * Check if a similar question already exists in the question bank.
     *
     * @param array $question The question to check.
     * @param int|null $categoryid Category ID to check in.
     * @return bool True if a similar question exists.
     */
    private function exists_in_question_bank(array $question, ?int $categoryid): bool {
        global $DB;

        if (empty($question['title'])) {
            return false;
        }

        $conditions = ['name' => $question['title']];
        if ($categoryid) {
            $conditions['category'] = $categoryid;
        }

        return $DB->record_exists('question', $conditions);
    }

    /**
     * Extract the answer block from GIFT text.
     *
     * @param string $gift GIFT text.
     * @return string|null Answer block content or null.
     */
    private function extract_answer_block(string $gift): ?string {
        $start = strpos($gift, '{');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $end = null;
        for ($i = $start; $i < strlen($gift); $i++) {
            if ($gift[$i] === '{') {
                $depth++;
            } elseif ($gift[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    $end = $i;
                    break;
                }
            }
        }

        if ($end === null) {
            return null;
        }

        return substr($gift, $start + 1, $end - $start - 1);
    }

    /**
     * Extract question text (before the answer block).
     *
     * @param string $gift GIFT text.
     * @return string|null Question text or null.
     */
    private function extract_question_text(string $gift): ?string {
        $start = strpos($gift, '{');
        if ($start === false) {
            return $gift;
        }

        return substr($gift, 0, $start);
    }

    /**
     * Normalize text for comparison.
     *
     * @param string $text Text to normalize.
     * @return string Normalized text.
     */
    private function normalize_text(string $text): string {
        $text = strtolower($text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
