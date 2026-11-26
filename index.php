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
 * Main page for the question import tool.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('tool_questia');

$context = context_system::instance();
$configservice = new \tool_questia\services\config_service();

$PAGE->set_url(new moodle_url('/admin/tool/questia/index.php'));
$PAGE->set_title(get_string('pluginname', 'tool_questia'));
$PAGE->set_heading(get_string('pluginname', 'tool_questia'));

// Load AMD module.
$PAGE->requires->js_call_amd('tool_questia/main', 'init', [[
    'contextid' => $context->id,
    'sesskey' => sesskey(),
    'maxfilesize' => (int) (get_config('tool_questia', 'maxfilesize') ?: 10485760),
    'allowedtypes' => get_config('tool_questia', 'allowedtypes') ?:
        'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]]);

echo $OUTPUT->header();

$templatecontext = [
    'sesskey' => sesskey(),
    'contextid' => $context->id,
    'maxfilesize' => get_config('tool_questia', 'maxfilesize') ?: 10485760,
    'maxfilesizedisplay' => display_size(get_config('tool_questia', 'maxfilesize') ?: 10485760),
    'systemprompt' => $configservice->get_system_prompt(),
];

echo $OUTPUT->render_from_template('tool_questia/main', $templatecontext);

echo $OUTPUT->footer();
