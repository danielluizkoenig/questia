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
 * Contract for providers that support overriding the system prompt per document.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface system_prompt_provider_interface extends api_provider_interface {

    /**
     * Send a document for processing with an optional system prompt override.
     *
     * @param string $filepath Local path to the file.
     * @param string $filename Original filename.
     * @param string|null $systemprompt Optional system prompt override for this document.
     * @return array API response as associative array.
     * @throws \moodle_exception On communication failure.
     */
    public function process_document(string $filepath, string $filename, ?string $systemprompt = null): array;
}
