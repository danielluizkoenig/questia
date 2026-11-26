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
 * AJAX upload handler for tool_questia.
 *
 * Receives a file via multipart/form-data and stores it in the user's draft area.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

$context = context_system::instance();
require_login();
require_capability('tool/questia:use', $context);
require_sesskey();

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new moodle_exception('error', 'tool_questia', '', 'POST method required');
    }

    if (empty($_FILES['file'])) {
        throw new moodle_exception('upload_nofile', 'tool_questia');
    }

    $uploadedfile = $_FILES['file'];

    if ($uploadedfile['error'] !== UPLOAD_ERR_OK) {
        throw new moodle_exception('upload_error', 'tool_questia', '', 'Upload error code: ' . $uploadedfile['error']);
    }

    // Validate MIME type.
    $allowedtypes = get_config('tool_questia', 'allowedtypes')
        ?: 'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    $allowedarray = array_map('trim', explode(',', $allowedtypes));
    $mimetype = mime_content_type($uploadedfile['tmp_name']);

    // Also check the declared type for docx (mime_content_type sometimes gives application/zip).
    $extension = pathinfo($uploadedfile['name'], PATHINFO_EXTENSION);
    $extensionmime = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    $effectivemime = $extensionmime[strtolower($extension)] ?? $mimetype;

    if (!in_array($effectivemime, $allowedarray) && !in_array($mimetype, $allowedarray)) {
        throw new moodle_exception('upload_invalidtype', 'tool_questia');
    }

    // Validate file size.
    $maxsize = (int) (get_config('tool_questia', 'maxfilesize') ?: 10485760);
    if ($uploadedfile['size'] > $maxsize) {
        throw new moodle_exception('upload_toolarge', 'tool_questia', '', display_size($maxsize));
    }

    // Store in draft area.
    $fs = get_file_storage();
    $usercontext = context_user::instance($USER->id);
    $draftitemid = file_get_unused_draft_itemid();

    $filerecord = [
        'contextid' => $usercontext->id,
        'component' => 'user',
        'filearea' => 'draft',
        'itemid' => $draftitemid,
        'filepath' => '/',
        'filename' => clean_param($uploadedfile['name'], PARAM_FILE),
    ];

    $storedfile = $fs->create_file_from_pathname($filerecord, $uploadedfile['tmp_name']);

    echo json_encode([
        'success' => true,
        'draftitemid' => $draftitemid,
        'filename' => $storedfile->get_filename(),
        'filesize' => $storedfile->get_filesize(),
        'mimetype' => $effectivemime,
        'message' => get_string('upload_success', 'tool_questia'),
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
