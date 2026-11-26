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
 * External function to validate questions before import.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class validate_questions extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'questions' => new external_value(PARAM_RAW, 'JSON encoded questions array'),
            'categoryid' => new external_value(PARAM_INT, 'Target category ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Validate questions.
     *
     * @param string $questions JSON encoded questions.
     * @param int $categoryid Target category ID.
     * @return array Validation results.
     */
    public static function execute(string $questions, int $categoryid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'questions' => $questions,
            'categoryid' => $categoryid,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $questionsdata = json_decode($params['questions'], true);
        if ($questionsdata === null) {
            return [
                'results' => '[]',
                'validcount' => 0,
                'invalidcount' => 0,
                'message' => get_string('error_invalidjson', 'tool_questia'),
            ];
        }

        $validationservice = new \tool_questia\services\validation_service();
        $catid = $params['categoryid'] > 0 ? $params['categoryid'] : null;
        $results = $validationservice->validate_questions($questionsdata, $catid);

        $validcount = count(array_filter($results, fn($r) => $r['valid']));
        $invalidcount = count($results) - $validcount;

        return [
            'results' => json_encode($results),
            'validcount' => $validcount,
            'invalidcount' => $invalidcount,
            'message' => get_string('validation_complete', 'tool_questia', (object) [
                'valid' => $validcount,
                'invalid' => $invalidcount,
            ]),
        ];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'results' => new external_value(PARAM_RAW, 'JSON encoded validation results'),
            'validcount' => new external_value(PARAM_INT, 'Number of valid questions'),
            'invalidcount' => new external_value(PARAM_INT, 'Number of invalid questions'),
            'message' => new external_value(PARAM_TEXT, 'Summary message'),
        ]);
    }
}
