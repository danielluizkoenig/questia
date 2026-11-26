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
use external_multiple_structure;

/**
 * External function to process an uploaded document.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_document extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'itemid' => new external_value(PARAM_INT, 'File item ID'),
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
            'systemprompt' => new external_value(
                PARAM_RAW,
                'Optional system prompt override for this document',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Execute document processing.
     *
     * @param int $itemid File item ID.
     * @param int $contextid Context ID.
     * @param string $systemprompt Optional system prompt override for this document.
     * @return array Processing result.
     */
    public static function execute(int $itemid, int $contextid, string $systemprompt = ''): array {
        global $CFG;

        $params = self::validate_parameters(self::execute_parameters(), [
            'itemid' => $itemid,
            'contextid' => $contextid,
            'systemprompt' => $systemprompt,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $uploadservice = new \tool_questia\services\upload_service();
        $apiservice = new \tool_questia\services\api_service();
        $logservice = new \tool_questia\services\log_service();

        try {
            // Get the stored file.
            $file = $uploadservice->get_file($params['itemid'], $params['contextid']);
            if (!$file) {
                throw new \moodle_exception('error_filenotfound', 'tool_questia');
            }

            // Create log entry.
            $logid = $logservice->log_upload(
                $file->get_filename(),
                $file->get_filesize(),
                $file->get_mimetype()
            );

            $logservice->log_processing_start($logid);

            // Get temp file path for API submission.
            $temppath = $uploadservice->get_file_path($file);

            // Send to API.
            $result = $apiservice->send_for_processing(
                $temppath,
                $file->get_filename(),
                $params['systemprompt']
            );

            // Clean up temp file.
            @unlink($temppath);

            if (!empty($result['async'])) {
                // Async processing - create job tracker.
                $jobtoken = $result['job_token'];
                $logservice->create_job($logid, $jobtoken);

                return [
                    'success' => true,
                    'async' => true,
                    'jobtoken' => $jobtoken,
                    'questions' => '[]',
                    'totalquestions' => 0,
                    'logid' => $logid,
                    'rawgift' => '',
                    'message' => get_string('processing_description', 'tool_questia'),
                ];
            }

            // Synchronous result.
            $questions = $result['questions'] ?? [];
            $logservice->log_processing_complete($logid, count($questions));

            // Build the raw GIFT content from all questions for download.
            $rawgift = '';
            if (!empty($result['raw_gift_content'])) {
                $rawgift = $result['raw_gift_content'];
            } else {
                $rawgift = implode("\n\n", array_map(fn($q) => $q['gift'] ?? '', $questions));
            }

            $questionsjson = json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($questionsjson === false) {
                // Fallback: strip problematic content.
                foreach ($questions as &$q) {
                    $q['gift'] = mb_convert_encoding($q['gift'] ?? '', 'UTF-8', 'UTF-8');
                    $q['preview'] = mb_convert_encoding($q['preview'] ?? '', 'UTF-8', 'UTF-8');
                    $q['title'] = mb_convert_encoding($q['title'] ?? '', 'UTF-8', 'UTF-8');
                }
                unset($q);
                $questionsjson = json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]';
            }

            return [
                'success' => true,
                'async' => false,
                'jobtoken' => '',
                'questions' => $questionsjson,
                'totalquestions' => count($questions),
                'logid' => $logid,
                'rawgift' => $rawgift,
                'message' => get_string('processing_complete', 'tool_questia', count($questions)),
            ];
        } catch (\Exception $e) {
            if (isset($logid)) {
                $logservice->log_error($logid, $e->getMessage());
            }

            return [
                'success' => false,
                'async' => false,
                'jobtoken' => '',
                'questions' => '[]',
                'totalquestions' => 0,
                'logid' => $logid ?? 0,
                'rawgift' => '',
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
            'success' => new external_value(PARAM_BOOL, 'Whether processing was successful'),
            'async' => new external_value(PARAM_BOOL, 'Whether processing is async'),
            'jobtoken' => new external_value(PARAM_TEXT, 'Job token for async processing'),
            'questions' => new external_value(PARAM_RAW, 'JSON encoded questions array'),
            'totalquestions' => new external_value(PARAM_INT, 'Total questions found'),
            'logid' => new external_value(PARAM_INT, 'Log record ID'),
            'rawgift' => new external_value(PARAM_RAW, 'Raw GIFT content from API'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
        ]);
    }
}
