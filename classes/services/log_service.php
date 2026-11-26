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

/**
 * Service for logging import operations.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class log_service {

    /**
     * Create a new log entry for an upload.
     *
     * @param string $filename Uploaded filename.
     * @param int $filesize File size in bytes.
     * @param string $mimetype MIME type.
     * @return int The log record ID.
     */
    public function log_upload(string $filename, int $filesize, string $mimetype): int {
        global $DB, $USER;

        $record = new \stdClass();
        $record->userid = $USER->id;
        $record->filename = $filename;
        $record->filesize = $filesize;
        $record->mimetype = $mimetype;
        $record->apiendpoint = 'https://api.openai.com/v1/chat/completions';
        $record->status = 'uploaded';
        $record->questionsreceived = 0;
        $record->questionsimported = 0;
        $record->questionsrejected = 0;
        $record->timecreated = time();
        $record->timemodified = time();

        return $DB->insert_record('tool_questia_log', $record);
    }

    /**
     * Update log with processing start.
     *
     * @param int $logid Log record ID.
     */
    public function log_processing_start(int $logid): void {
        global $DB;

        $DB->update_record('tool_questia_log', (object) [
            'id' => $logid,
            'status' => 'processing',
            'timemodified' => time(),
        ]);
    }

    /**
     * Update log with processing result.
     *
     * @param int $logid Log record ID.
     * @param int $questionsreceived Number of questions received.
     * @param string|null $apiresponse Raw API response (for debugging).
     */
    public function log_processing_complete(int $logid, int $questionsreceived, ?string $apiresponse = null): void {
        global $DB;

        $update = [
            'id' => $logid,
            'status' => 'processed',
            'questionsreceived' => $questionsreceived,
            'timemodified' => time(),
        ];

        if ($apiresponse !== null && get_config('tool_questia', 'enabledetailedlog')) {
            $update['apiresponse'] = $apiresponse;
        }

        $DB->update_record('tool_questia_log', (object) $update);
    }

    /**
     * Update log with import results.
     *
     * @param int $logid Log record ID.
     * @param int $imported Number of questions imported.
     * @param int $rejected Number of questions rejected.
     * @param float $processingtime Total processing time in seconds.
     */
    public function log_import_complete(int $logid, int $imported, int $rejected, float $processingtime): void {
        global $DB;

        $DB->update_record('tool_questia_log', (object) [
            'id' => $logid,
            'status' => 'completed',
            'questionsimported' => $imported,
            'questionsrejected' => $rejected,
            'processingtime' => $processingtime,
            'timemodified' => time(),
        ]);
    }

    /**
     * Log an error.
     *
     * @param int $logid Log record ID.
     * @param string $error Error message.
     */
    public function log_error(int $logid, string $error): void {
        global $DB;

        $record = $DB->get_record('tool_questia_log', ['id' => $logid]);
        $errors = !empty($record->errors) ? json_decode($record->errors, true) : [];
        $errors[] = [
            'message' => $error,
            'time' => time(),
        ];

        $DB->update_record('tool_questia_log', (object) [
            'id' => $logid,
            'status' => 'error',
            'errors' => json_encode($errors),
            'timemodified' => time(),
        ]);
    }

    /**
     * Log debug information.
     *
     * @param string $message Debug message.
     * @param mixed $data Additional data.
     */
    public function log_debug(string $message, $data = null): void {
        if (!get_config('tool_questia', 'debugmode')) {
            return;
        }

        $logdata = ['message' => $message, 'time' => time()];
        if ($data !== null) {
            $logdata['data'] = $data;
        }

        debugging('[tool_questia] ' . $message . ': ' . json_encode($data), DEBUG_DEVELOPER);
    }

    /**
     * Create a job tracking record.
     *
     * @param int $logid Related log record ID.
     * @param string $jobtoken Token from the API.
     * @return int The job record ID.
     */
    public function create_job(int $logid, string $jobtoken): int {
        global $DB, $USER;

        $record = new \stdClass();
        $record->userid = $USER->id;
        $record->logid = $logid;
        $record->jobtoken = $jobtoken;
        $record->status = 'pending';
        $record->progress = 0;
        $record->timecreated = time();
        $record->timemodified = time();

        return $DB->insert_record('tool_questia_jobs', $record);
    }

    /**
     * Update job status.
     *
     * @param string $jobtoken Job token.
     * @param string $status New status.
     * @param int $progress Progress percentage.
     * @param string|null $resultjson Result JSON.
     * @param string|null $error Error message.
     */
    public function update_job(
        string $jobtoken,
        string $status,
        int $progress = 0,
        ?string $resultjson = null,
        ?string $error = null
    ): void {
        global $DB;

        $record = $DB->get_record('tool_questia_jobs', ['jobtoken' => $jobtoken]);
        if (!$record) {
            return;
        }

        $update = [
            'id' => $record->id,
            'status' => $status,
            'progress' => $progress,
            'timemodified' => time(),
        ];

        if ($resultjson !== null) {
            $update['resultjson'] = $resultjson;
        }
        if ($error !== null) {
            $update['errormessage'] = $error;
        }

        $DB->update_record('tool_questia_jobs', (object) $update);
    }

    /**
     * Get job by token.
     *
     * @param string $jobtoken Job token.
     * @return \stdClass|null Job record.
     */
    public function get_job(string $jobtoken): ?\stdClass {
        global $DB;
        return $DB->get_record('tool_questia_jobs', ['jobtoken' => $jobtoken]) ?: null;
    }
}
