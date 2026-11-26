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

use stored_file;

/**
 * Service for handling file uploads.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_service {

    /** @var config_service */
    private config_service $config;

    /**
     * Constructor.
     *
     * @param config_service|null $config Configuration service instance.
     */
    public function __construct(?config_service $config = null) {
        $this->config = $config ?? new config_service();
    }

    /**
     * Process file upload from draft area.
     *
     * @param int $draftitemid Draft area item ID.
     * @param int $contextid Context ID.
     * @return stored_file The stored file.
     * @throws \moodle_exception If upload validation fails.
     */
    public function process_upload(int $draftitemid, int $contextid): stored_file {
        global $USER;

        $fs = get_file_storage();

        // Get files from draft area.
        $usercontext = \context_user::instance($USER->id);
        $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id DESC', false);

        if (empty($draftfiles)) {
            throw new \moodle_exception('upload_nofile', 'tool_questia');
        }

        $draftfile = reset($draftfiles);

        // Validate file.
        $this->validate_file($draftfile);

        // Save to plugin area.
        $filerecord = [
            'contextid' => $contextid,
            'component' => 'tool_questia',
            'filearea' => 'uploadedfile',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => $draftfile->get_filename(),
        ];

        // Remove any existing file with same itemid.
        $existingfiles = $fs->get_area_files($contextid, 'tool_questia', 'uploadedfile', $draftitemid, '', false);
        foreach ($existingfiles as $existingfile) {
            $existingfile->delete();
        }

        $storedfile = $fs->create_file_from_storedfile($filerecord, $draftfile);

        return $storedfile;
    }

    /**
     * Validate a file against configured restrictions.
     *
     * @param stored_file $file The file to validate.
     * @throws \moodle_exception If validation fails.
     */
    public function validate_file(stored_file $file): void {
        // Check file size.
        $maxsize = $this->config->get_max_file_size();
        if ($file->get_filesize() > $maxsize) {
            throw new \moodle_exception('upload_toolarge', 'tool_questia', '', display_size($maxsize));
        }

        // Check MIME type.
        $allowedtypes = $this->config->get_allowed_types();
        $mimetype = $file->get_mimetype();
        if (!in_array($mimetype, $allowedtypes)) {
            throw new \moodle_exception('upload_invalidtype', 'tool_questia');
        }
    }

    /**
     * Get a stored file by item ID.
     *
     * @param int $itemid Item ID.
     * @param int $contextid Context ID.
     * @return stored_file|null
     */
    public function get_file(int $itemid, int $contextid): ?stored_file {
        $fs = get_file_storage();
        $files = $fs->get_area_files($contextid, 'tool_questia', 'uploadedfile', $itemid, 'id DESC', false);

        if (empty($files)) {
            return null;
        }

        return reset($files);
    }

    /**
     * Delete a stored file by item ID.
     *
     * @param int $itemid Item ID.
     * @param int $contextid Context ID.
     */
    public function delete_file(int $itemid, int $contextid): void {
        $fs = get_file_storage();
        $files = $fs->get_area_files($contextid, 'tool_questia', 'uploadedfile', $itemid, '', false);
        foreach ($files as $file) {
            $file->delete();
        }
    }

    /**
     * Get the local path for a stored file (for API submission).
     *
     * @param stored_file $file The stored file.
     * @return string Local file path.
     */
    public function get_file_path(stored_file $file): string {
        return $file->copy_content_to_temp('tool_questia');
    }
}
