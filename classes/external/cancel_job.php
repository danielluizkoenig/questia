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
 * External function to cancel a processing job.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cancel_job extends external_api {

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
     * Cancel a job.
     *
     * @param string $jobtoken Job token.
     * @return array Result.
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

        $cancelled = $apiservice->cancel_job($params['jobtoken']);
        $logservice->update_job($params['jobtoken'], 'cancelled');

        return [
            'success' => $cancelled,
            'message' => $cancelled
                ? get_string('processing_cancelled', 'tool_questia')
                : get_string('processing_error', 'tool_questia', 'Could not cancel job'),
        ];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether cancellation was successful'),
            'message' => new external_value(PARAM_TEXT, 'Result message'),
        ]);
    }
}
