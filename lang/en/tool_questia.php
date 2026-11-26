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
 * English language strings for tool_questia.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// General.
$string['pluginname'] = 'QuestIA';
$string['plugindescription'] = 'Import questions from PDF or DOCX files using an AI-powered API.';
$string['questia:use'] = 'Use the question import tool';
$string['questia:managecategories'] = 'Manage question import categories';

// AI settings.
$string['apisettings'] = 'AI Settings';
$string['apisettings_desc'] = 'The conversion uses the API key, organisation and rate limits of the <a href="{$a->providerurl}">OpenAI provider</a>, which must be enabled in <a href="{$a->providersurl}">AI providers</a>. The "Generate text" action does not need to be enabled. The model and endpoint of that action are used when set (default: gpt-4o).';
$string['systemprompt'] = 'Default conversion prompt';
$string['systemprompt_desc'] = 'GIFT conversion instructions sent as the system message to the AI provider. Users can edit this default before processing each document.';
$string['apiretries'] = 'Max retries';
$string['apiretries_desc'] = 'Number of retry attempts if a request to the AI provider fails.';
$string['testconnection'] = 'Test AI connection';
$string['testconnection_desc'] = 'Test the Moodle OpenAI provider, its key, the configured model and local PDF extraction support.';

$string['uploadsettings'] = 'Upload Settings';
$string['uploadsettings_desc'] = 'Configure file upload restrictions.';
$string['maxfilesize'] = 'Maximum file size (bytes)';
$string['maxfilesize_desc'] = 'Maximum allowed file size in bytes. Default: 10MB (10485760).';
$string['allowedtypes'] = 'Allowed MIME types';
$string['allowedtypes_desc'] = 'Comma-separated list of allowed MIME types.';

$string['logsettings'] = 'Logging Settings';
$string['logsettings_desc'] = 'Configure logging behavior.';
$string['enabledetailedlog'] = 'Enable detailed logging';
$string['enabledetailedlog_desc'] = 'Log detailed information about each import operation.';
$string['debugmode'] = 'Debug mode';
$string['debugmode_desc'] = 'Enable debug mode for extended logging (not recommended for production).';

$string['pollingsettings'] = 'Polling Settings';
$string['pollingsettings_desc'] = 'Configure async processing polling behavior.';
$string['pollinginterval'] = 'Polling interval (seconds)';
$string['pollinginterval_desc'] = 'Interval between status checks when processing is async.';
$string['pollingmaxattempts'] = 'Max polling attempts';
$string['pollingmaxattempts_desc'] = 'Maximum number of polling attempts before timeout.';

// Upload step.
$string['step_upload'] = 'Upload Document';
$string['step_processing'] = 'Processing';
$string['step_review'] = 'Review Questions';
$string['step_import'] = 'Import';
$string['upload_title'] = 'Upload Document';
$string['upload_description'] = 'Select a PDF or DOCX file containing the questions you want to import.';
$string['upload_dragdrop'] = 'Drag and drop a file here, or click to select';
$string['upload_supported'] = 'Supported formats: PDF, DOCX';
$string['upload_maxsize'] = 'Maximum file size: {$a}';
$string['upload_replace'] = 'Replace file';
$string['upload_process'] = 'Process Document';
$string['upload_systemprompt'] = 'System prompt for this document';
$string['upload_systemprompt_desc'] = 'Review or edit the instructions that will be sent to the Local AI provider. Leaving this field empty uses the default prompt configured for the plugin.';
$string['upload_nofile'] = 'Please select a file first.';
$string['upload_invalidtype'] = 'Invalid file type. Allowed types: PDF, DOCX.';
$string['upload_toolarge'] = 'File is too large. Maximum size: {$a}.';
$string['upload_success'] = 'File uploaded successfully.';
$string['upload_error'] = 'Error uploading file: {$a}';

// Processing step.
$string['processing_title'] = 'Processing Document';
$string['processing_description'] = 'The document is being processed by the AI. Please wait...';
$string['processing_progress'] = 'Processing: {$a}%';
$string['processing_cancel'] = 'Cancel Processing';
$string['processing_cancelled'] = 'Processing cancelled.';
$string['processing_complete'] = 'Processing complete! {$a} questions found.';
$string['processing_error'] = 'Error processing document: {$a}';
$string['processing_timeout'] = 'Processing timed out. Please try again.';

// Review step.
$string['review_title'] = 'Review Questions';
$string['review_description'] = 'Review and edit questions before importing them to the question bank.';
$string['review_selectall'] = 'Select all';
$string['review_deselectall'] = 'Deselect all';
$string['review_selected'] = '{$a->selected} of {$a->total} questions selected';
$string['review_edit'] = 'Edit';
$string['review_delete'] = 'Delete';
$string['review_preview'] = 'Preview';
$string['review_viewgif'] = 'View GIF';
$string['review_category'] = 'Category';
$string['review_validate'] = 'Validate Selected';
$string['review_import'] = 'Import Selected';
$string['review_back'] = 'Back to Upload';
$string['review_title_col'] = 'Title';
$string['review_preview_col'] = 'Preview';
$string['review_gift_col'] = 'GIFT Text';
$string['review_status_col'] = 'Status';
$string['review_actions_col'] = 'Actions';

// Validation.
$string['validation_valid'] = 'Valid';
$string['validation_invalid'] = 'Invalid';
$string['validation_error_syntax'] = 'GIFT syntax error: {$a}';
$string['validation_error_duplicate'] = 'Duplicate question detected.';
$string['validation_error_noanswer'] = 'No valid answer found.';
$string['validation_error_emptyoptions'] = 'Empty answer options.';
$string['validation_error_nocategory'] = 'Selected category does not exist.';
$string['validation_error_invalidimage'] = 'Referenced image is invalid or inaccessible.';
$string['validation_error_gif'] = 'GIF is inaccessible: {$a}';
$string['validation_error_specialchars'] = 'Contains problematic special characters.';
$string['validation_running'] = 'Validating questions...';
$string['validation_complete'] = 'Validation complete. {$a->valid} valid, {$a->invalid} invalid.';

// Import step.
$string['import_title'] = 'Import Results';
$string['import_success'] = 'Successfully imported {$a} questions.';
$string['import_partial'] = 'Imported {$a->imported} of {$a->total} questions. {$a->errors} errors.';
$string['import_error'] = 'Import failed: {$a}';
$string['import_category'] = 'Target category';
$string['import_context'] = 'Context';
$string['import_report'] = 'Import Report';
$string['import_report_total'] = 'Total questions found';
$string['import_report_imported'] = 'Successfully imported';
$string['import_report_rejected'] = 'Rejected';
$string['import_report_edited'] = 'Edited before import';
$string['import_report_time'] = 'Total processing time';
$string['import_confirm'] = 'Are you sure you want to import {$a} questions?';
$string['import_inprogress'] = 'Importing questions...';

// Errors.
$string['error_noconfig'] = 'The Moodle OpenAI provider (aiprovider_openai) is not available. Enable it and set the API key in Site administration > General > AI > AI providers.';
$string['error_nopermission'] = 'You do not have permission to use this tool.';
$string['error_apiunavailable'] = 'The processing API is currently unavailable. Please try again later.';
$string['error_invalidjson'] = 'The API returned an invalid response.';
$string['error_filenotfound'] = 'The uploaded file could not be found.';
$string['error_corruptedfile'] = 'The file appears to be corrupted or unreadable.';
$string['error_partialresponse'] = 'The API returned a partial response. Some questions may be missing.';
$string['error_noquestions'] = 'No questions were found in the document.';

// Log.
$string['log_uploaded'] = 'File uploaded: {$a}';
$string['log_processing'] = 'Processing started for file: {$a}';
$string['log_processed'] = 'Processing complete. {$a} questions received.';
$string['log_imported'] = 'Import complete. {$a->imported} of {$a->total} questions imported.';
$string['log_error'] = 'Error: {$a}';

// Privacy.
$string['privacy:metadata:tool_questia_log'] = 'Stores logs of question import operations.';
$string['privacy:metadata:tool_questia_log:userid'] = 'The user who performed the import.';
$string['privacy:metadata:tool_questia_log:filename'] = 'The name of the uploaded file.';
$string['privacy:metadata:tool_questia_log:timecreated'] = 'When the import was performed.';
