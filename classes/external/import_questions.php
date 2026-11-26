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

namespace tool_questia\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

/**
 * External function to import validated questions.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_questions extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'questions' => new external_value(PARAM_RAW, 'JSON encoded questions to import'),
            'categoryid' => new external_value(PARAM_INT, 'Target category ID'),
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
            'logid' => new external_value(PARAM_INT, 'Log record ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Import questions.
     *
     * @param string $questions JSON encoded questions.
     * @param int $categoryid Target category ID.
     * @param int $contextid Context ID.
     * @param int $logid Log record ID.
     * @return array Import results.
     */
    public static function execute(string $questions, int $categoryid, int $contextid, int $logid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'questions' => $questions,
            'categoryid' => $categoryid,
            'contextid' => $contextid,
            'logid' => $logid,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $questionsdata = json_decode($params['questions'], true);
        if ($questionsdata === null || empty($questionsdata)) {
            return [
                'success' => false,
                'imported' => 0,
                'rejected' => 0,
                'errors' => '[]',
                'message' => get_string('error_noquestions', 'tool_questia'),
            ];
        }

        $starttime = microtime(true);

        $importservice = new \tool_questia\services\gift_import_service();
        $logservice = new \tool_questia\services\log_service();

        try {
            $results = $importservice->import_questions(
                $questionsdata,
                $params['categoryid'],
                $params['contextid']
            );

            $processingtime = microtime(true) - $starttime;

            // Update log.
            if ($params['logid'] > 0) {
                $logservice->log_import_complete(
                    $params['logid'],
                    $results['imported'],
                    $results['rejected'],
                    $processingtime
                );
            }

            $message = $results['rejected'] > 0
                ? get_string('import_partial', 'tool_questia', (object) [
                    'imported' => $results['imported'],
                    'total' => $results['total'],
                    'errors' => $results['rejected'],
                ])
                : get_string('import_success', 'tool_questia', $results['imported']);

            return [
                'success' => true,
                'imported' => $results['imported'],
                'rejected' => $results['rejected'],
                'errors' => json_encode($results['errors']),
                'message' => $message,
            ];
        } catch (\Exception $e) {
            if ($params['logid'] > 0) {
                $logservice->log_error($params['logid'], $e->getMessage());
            }

            return [
                'success' => false,
                'imported' => 0,
                'rejected' => count($questionsdata),
                'errors' => json_encode([['error' => $e->getMessage()]]),
                'message' => get_string('import_error', 'tool_questia', $e->getMessage()),
            ];
        }
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether import was successful'),
            'imported' => new external_value(PARAM_INT, 'Number of questions imported'),
            'rejected' => new external_value(PARAM_INT, 'Number of questions rejected'),
            'errors' => new external_value(PARAM_RAW, 'JSON encoded errors'),
            'message' => new external_value(PARAM_TEXT, 'Result message'),
        ]);
    }
}
