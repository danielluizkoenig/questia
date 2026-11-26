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

/**
 * External services definitions for tool_questia.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'tool_questia_upload_file' => [
        'classname' => 'tool_questia\external\upload_file',
        'description' => 'Upload a file for question import processing',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_process_document' => [
        'classname' => 'tool_questia\external\process_document',
        'description' => 'Send uploaded file to the processing API',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_check_status' => [
        'classname' => 'tool_questia\external\check_status',
        'description' => 'Check processing status of a job',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_cancel_job' => [
        'classname' => 'tool_questia\external\cancel_job',
        'description' => 'Cancel a processing job',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_validate_questions' => [
        'classname' => 'tool_questia\external\validate_questions',
        'description' => 'Validate questions before import',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_import_questions' => [
        'classname' => 'tool_questia\external\import_questions',
        'description' => 'Import validated questions into the question bank',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_get_categories' => [
        'classname' => 'tool_questia\external\get_categories',
        'description' => 'Get available question categories',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
    'tool_questia_create_category' => [
        'classname' => 'tool_questia\external\create_category',
        'description' => 'Create a new question category',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/questia:use',
    ],
];
