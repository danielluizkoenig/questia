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
 * Service for generating question previews from GIFT format.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class question_preview_service {

    /**
     * Generate an HTML preview from GIFT format text.
     *
     * @param string $gift GIFT format text.
     * @return string HTML preview.
     */
    public function generate_preview(string $gift): string {
        if (empty(trim($gift))) {
            return '<em>No content</em>';
        }

        $type = $this->detect_question_type($gift);
        $questiontext = $this->extract_question_text_for_preview($gift);
        $answers = $this->extract_answers($gift);

        $html = '<div class="question-preview">';
        $html .= '<div class="question-text">' . htmlspecialchars($questiontext) . '</div>';

        switch ($type) {
            case 'multichoice':
                $html .= $this->render_multichoice($answers);
                break;
            case 'truefalse':
                $html .= $this->render_truefalse($answers);
                break;
            case 'shortanswer':
                $html .= $this->render_shortanswer($answers);
                break;
            case 'numerical':
                $html .= $this->render_numerical($answers);
                break;
            case 'essay':
                $html .= '<div class="answer-type"><em>Essay / Open-ended question</em></div>';
                break;
            default:
                $html .= '<div class="answer-type"><em>Unknown question type</em></div>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Detect the question type from GIFT format.
     *
     * @param string $gift GIFT text.
     * @return string Question type identifier.
     */
    public function detect_question_type(string $gift): string {
        $answerblock = $this->get_answer_block($gift);

        if ($answerblock === null) {
            return 'essay';
        }

        $trimmed = trim($answerblock);

        // True/False.
        if (preg_match('/^(T|F|TRUE|FALSE)$/i', $trimmed)) {
            return 'truefalse';
        }

        // Numerical.
        if (preg_match('/^#/', $trimmed)) {
            return 'numerical';
        }

        // Multiple choice (has ~ wrong answers).
        if (strpos($answerblock, '~') !== false) {
            return 'multichoice';
        }

        // Short answer (only = answers).
        if (preg_match('/^=/', $trimmed)) {
            return 'shortanswer';
        }

        // Empty block - essay.
        if (empty($trimmed)) {
            return 'essay';
        }

        return 'unknown';
    }

    /**
     * Extract question text for preview.
     *
     * @param string $gift GIFT text.
     * @return string Question text.
     */
    private function extract_question_text_for_preview(string $gift): string {
        // Remove title (::title::).
        $text = preg_replace('/^::.*?::/', '', $gift);

        // Get text before answer block.
        $pos = strpos($text, '{');
        if ($pos !== false) {
            $text = substr($text, 0, $pos);
        }

        return trim($text);
    }

    /**
     * Get the answer block content.
     *
     * @param string $gift GIFT text.
     * @return string|null Answer block or null.
     */
    private function get_answer_block(string $gift): ?string {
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
     * Extract answers from the answer block.
     *
     * @param string $gift GIFT text.
     * @return array Array of answer data.
     */
    private function extract_answers(string $gift): array {
        $block = $this->get_answer_block($gift);
        if ($block === null) {
            return [];
        }

        $answers = [];
        $parts = preg_split('/(?=[=~])/', $block);

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) {
                continue;
            }

            $correct = $part[0] === '=';
            $text = substr($part, 1);

            // Remove feedback.
            $feedbackpos = strpos($text, '#');
            if ($feedbackpos !== false) {
                $text = substr($text, 0, $feedbackpos);
            }

            // Remove weight.
            $text = preg_replace('/^%\d+%/', '', $text);

            $answers[] = [
                'text' => trim($text),
                'correct' => $correct,
            ];
        }

        return $answers;
    }

    /**
     * Render multichoice answers as HTML.
     *
     * @param array $answers Answer data.
     * @return string HTML.
     */
    private function render_multichoice(array $answers): string {
        $html = '<ul class="answer-list list-unstyled mt-2">';
        foreach ($answers as $answer) {
            $icon = $answer['correct'] ? '✓' : '✗';
            $class = $answer['correct'] ? 'text-success' : 'text-muted';
            $html .= '<li class="' . $class . '">' . $icon . ' ' . htmlspecialchars($answer['text']) . '</li>';
        }
        $html .= '</ul>';
        return $html;
    }

    /**
     * Render true/false as HTML.
     *
     * @param array $answers Answer data.
     * @return string HTML.
     */
    private function render_truefalse(array $answers): string {
        $block = $this->get_answer_block('');
        return '<div class="mt-2"><em>True / False</em></div>';
    }

    /**
     * Render short answer as HTML.
     *
     * @param array $answers Answer data.
     * @return string HTML.
     */
    private function render_shortanswer(array $answers): string {
        $html = '<div class="mt-2"><em>Short answer. Accepted answers:</em><ul>';
        foreach ($answers as $answer) {
            $html .= '<li>' . htmlspecialchars($answer['text']) . '</li>';
        }
        $html .= '</ul></div>';
        return $html;
    }

    /**
     * Render numerical answer as HTML.
     *
     * @param array $answers Answer data.
     * @return string HTML.
     */
    private function render_numerical(array $answers): string {
        return '<div class="mt-2"><em>Numerical answer</em></div>';
    }
}
