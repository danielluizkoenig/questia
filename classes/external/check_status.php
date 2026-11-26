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
 * External function to check async job status.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_status extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'jobtoken' => new external_value(PARAM_ALPHANUMEXT, 'Job token'),
        ]);
    }

    /**
     * Check job status.
     *
     * @param string $jobtoken Job token.
     * @return array Status information.
     */
    public static function execute(string $jobtoken): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'jobtoken' => $jobtoken,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $apiservice = new \tool_questia\services\api_service();
        $logservice = new \tool_questia\services\log_service();

        try {
            $result = $apiservice->check_job_status($params['jobtoken']);

            $status = $result['status'] ?? 'unknown';
            $progress = $result['progress'] ?? 0;
            $questions = '';
            $totalquestions = 0;

            if ($status === 'success' || $status === 'completed') {
                // Normalize questions.
                $rawquestions = $result['questions'] ?? [];
                $normalized = [];
                foreach ($rawquestions as $index => $q) {
                    $gift = $q['gft'] ?? $q['gift'] ?? $q['GIFT'] ?? $q['GFT'] ?? '';
                    $normalized[] = [
                        'index' => $index,
                        'title' => $q['title'] ?? 'Question ' . ($index + 1),
                        'gift' => $gift,
                        'gif' => $q['gif'] ?? '',
                        'preview' => $q['preview'] ?? '',
                    ];
                }
                $questions = json_encode($normalized);
                $totalquestions = count($normalized);

                // Update job record.
                $logservice->update_job($params['jobtoken'], 'completed', 100, $questions);

                // Update log.
                $job = $logservice->get_job($params['jobtoken']);
                if ($job) {
                    $logservice->log_processing_complete($job->logid, $totalquestions);
                }
            } else {
                $logservice->update_job($params['jobtoken'], $status, $progress);
            }

            return [
                'status' => $status,
                'progress' => $progress,
                'questions' => $questions,
                'totalquestions' => $totalquestions,
                'message' => $result['message'] ?? '',
            ];
        } catch (\Exception $e) {
            $logservice->update_job($params['jobtoken'], 'error', 0, null, $e->getMessage());

            return [
                'status' => 'error',
                'progress' => 0,
                'questions' => '',
                'totalquestions' => 0,
                'message' => $e->getMessage(),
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
            'status' => new external_value(PARAM_TEXT, 'Job status'),
            'progress' => new external_value(PARAM_INT, 'Progress percentage'),
            'questions' => new external_value(PARAM_RAW, 'JSON encoded questions (when complete)'),
            'totalquestions' => new external_value(PARAM_INT, 'Total questions found'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
        ]);
    }
}
