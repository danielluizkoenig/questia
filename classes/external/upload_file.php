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
 * External function to handle file upload.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_file extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'draftitemid' => new external_value(PARAM_INT, 'Draft area item ID'),
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
        ]);
    }

    /**
     * Execute the upload.
     *
     * @param int $draftitemid Draft area item ID.
     * @param int $contextid Context ID.
     * @return array Result.
     */
    public static function execute(int $draftitemid, int $contextid): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'draftitemid' => $draftitemid,
            'contextid' => $contextid,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $uploadservice = new \tool_questia\services\upload_service();

        try {
            $file = $uploadservice->process_upload($params['draftitemid'], $params['contextid']);

            return [
                'success' => true,
                'filename' => $file->get_filename(),
                'filesize' => $file->get_filesize(),
                'mimetype' => $file->get_mimetype(),
                'itemid' => $params['draftitemid'],
                'message' => get_string('upload_success', 'tool_questia'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'filename' => '',
                'filesize' => 0,
                'mimetype' => '',
                'itemid' => 0,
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
            'success' => new external_value(PARAM_BOOL, 'Whether upload was successful'),
            'filename' => new external_value(PARAM_TEXT, 'Uploaded filename'),
            'filesize' => new external_value(PARAM_INT, 'File size in bytes'),
            'mimetype' => new external_value(PARAM_TEXT, 'MIME type'),
            'itemid' => new external_value(PARAM_INT, 'Item ID for the stored file'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
        ]);
    }
}
