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

namespace tool_questia\api;

/**
 * Interface for API providers (Strategy Pattern).
 *
 * Implement this interface to integrate new AI/processing providers
 * without modifying the rest of the plugin.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface api_provider_interface {

    /**
     * Send a document for processing.
     *
     * @param string $filepath Local path to the file.
     * @param string $filename Original filename.
     * @return array API response as associative array.
     * @throws \moodle_exception On communication failure.
     */
    public function process_document(string $filepath, string $filename): array;

    /**
     * Check the status of an async processing job.
     *
     * @param string $jobtoken Token identifying the job.
     * @return array Status information including 'status', 'progress', and optionally 'questions'.
     * @throws \moodle_exception On communication failure.
     */
    public function check_status(string $jobtoken): array;

    /**
     * Cancel an async processing job.
     *
     * @param string $jobtoken Token identifying the job.
     * @return bool True if cancellation was successful.
     */
    public function cancel_job(string $jobtoken): bool;

    /**
     * Get the name of this provider.
     *
     * @return string Provider identifier.
     */
    public function get_name(): string;

    /**
     * Check if the provider supports async processing.
     *
     * @return bool True if async is supported.
     */
    public function supports_async(): bool;
}
