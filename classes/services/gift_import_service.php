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
 * Service for importing GIFT format questions into the Moodle Question Bank.
 *
 * Uses official Moodle APIs - no direct DB inserts.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gift_import_service {

    /** @var log_service */
    private log_service $logger;

    /**
     * Constructor.
     *
     * @param log_service|null $logger Log service instance.
     */
    public function __construct(?log_service $logger = null) {
        $this->logger = $logger ?? new log_service();
    }

    /**
     * Import questions into the Moodle Question Bank.
     *
     * @param array $questions Array of question data with 'gift' and optional 'title', 'categoryid'.
     * @param int $categoryid Default target category ID.
     * @param int $contextid Context ID for the import.
     * @return array Import results.
     */
    public function import_questions(array $questions, int $categoryid, int $contextid): array {
        global $CFG;

        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');

        $results = [
            'total' => count($questions),
            'imported' => 0,
            'rejected' => 0,
            'errors' => [],
        ];

        $context = \context::instance_by_id($contextid);

        foreach ($questions as $index => $question) {
            try {
                $result = $this->import_single_question(
                    $question,
                    $question['categoryid'] ?? $categoryid,
                    $context
                );

                if ($result) {
                    $results['imported']++;
                } else {
                    $results['rejected']++;
                    $results['errors'][] = [
                        'index' => $index,
                        'title' => $question['title'] ?? 'Question ' . ($index + 1),
                        'error' => 'Import returned no result.',
                    ];
                }
            } catch (\Exception $e) {
                $results['rejected']++;
                $results['errors'][] = [
                    'index' => $index,
                    'title' => $question['title'] ?? 'Question ' . ($index + 1),
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Import a single GIFT question.
     *
     * @param array $question Question data.
     * @param int $categoryid Target category ID.
     * @param \context $context The context.
     * @return int|null The imported question ID or null.
     */
    private function import_single_question(array $question, int $categoryid, \context $context): ?int {
        global $DB, $USER, $CFG;

        $gift = $question['gift'] ?? '';
        if (empty(trim($gift))) {
            throw new \Exception('Texto GIFT vazio.');
        }

        // Get category.
        if (!$DB->record_exists('question_categories', ['id' => $categoryid])) {
            throw new \Exception("Categoria {$categoryid} não encontrada.");
        }
        $category = $DB->get_record('question_categories', ['id' => $categoryid]);

        // Get max question_versions ID before import.
        $maxidbefore = (int) $DB->get_field_sql("SELECT COALESCE(MAX(id), 0) FROM {question_versions}");

        // Write GIFT to temp file.
        $tempdir = make_temp_directory('tool_questia');
        $tempfile = $tempdir . '/gift_' . uniqid() . '.txt';
        file_put_contents($tempfile, $gift . "\n");

        // Use qformat_gift to import.
        $qformat = new \qformat_gift();
        $qformat->setCategory($category);
        $qformat->setContexts([$context]);
        $qformat->setCourse(get_site());
        $qformat->setFilename($tempfile);
        $qformat->setRealfilename('import.gift');
        $qformat->setMatchgrades('nearest');
        $qformat->setCatfromfile(false);
        $qformat->setContextfromfile(false);
        $qformat->setStoponerror(false);

        // Run the full import pipeline.
        ob_start();
        $result = $qformat->importpreprocess();
        if ($result) {
            $result = $qformat->importprocess();
        }
        ob_end_clean();

        @unlink($tempfile);

        if (!$result) {
            throw new \Exception('Falha ao importar questão GIFT. Verifique a sintaxe.');
        }

        // If status is 'draft', update ALL new question_versions records.
        $reviewstatus = $question['reviewStatus'] ?? 'approved';
        if ($reviewstatus === 'draft') {
            $DB->execute(
                "UPDATE {question_versions} SET status = 'draft' WHERE id > ? AND status = 'ready'",
                [$maxidbefore]
            );
        }

        return 1;
    }

    /**
     * Get available question categories for a context.
     *
     * @param int $contextid Context ID.
     * @return array Array of category objects.
     */
    public function get_categories(int $contextid): array {
        global $DB;

        $context = \context::instance_by_id($contextid);
        $contexts = $context->get_parent_context_ids(true);

        if (empty($contexts)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($contexts);
        $categories = $DB->get_records_select(
            'question_categories',
            "contextid $insql",
            $params,
            'sortorder, name',
            'id, name, contextid, parent, sortorder'
        );

        return array_values($categories);
    }
}
