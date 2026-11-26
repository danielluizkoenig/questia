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
 * Processing module for async API polling.
 *
 * @module     tool_questia/processing
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax', 'core/notification'], function(Ajax, Notification) {

    let pollingTimer = null;
    let pollingAttempts = 0;
    const MAX_ATTEMPTS = 120; // 120 * 5s = 10 minutes max.
    const POLLING_INTERVAL = 5000; // 5 seconds.

    /**
     * Start polling for job status.
     *
     * @param {string} jobtoken The job token.
     * @param {object} callbacks Callback functions.
     */
    const startPolling = function(jobtoken, callbacks) {
        pollingAttempts = 0;

        // Set up cancel button.
        const cancelBtn = document.getElementById('processing-cancel-btn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                stopPolling();
                cancelJob(jobtoken, callbacks);
            });
        }

        poll(jobtoken, callbacks);
    };

    /**
     * Perform a single poll.
     *
     * @param {string} jobtoken The job token.
     * @param {object} callbacks Callback functions.
     */
    const poll = function(jobtoken, callbacks) {
        pollingAttempts++;

        if (pollingAttempts > MAX_ATTEMPTS) {
            stopPolling();
            if (callbacks.onError) {
                callbacks.onError('Processing timed out. Please try again.');
            }
            return;
        }

        Ajax.call([{
            methodname: 'tool_questia_check_status',
            args: {jobtoken: jobtoken}
        }])[0].then(function(result) {
            updateProgressBar(result.progress);
            updateStatusText(result.message || 'Processing...');

            if (result.status === 'success' || result.status === 'completed') {
                stopPolling();
                const questions = result.questions ? JSON.parse(result.questions) : [];
                if (callbacks.onComplete) {
                    callbacks.onComplete(questions);
                }
            } else if (result.status === 'error' || result.status === 'failed') {
                stopPolling();
                if (callbacks.onError) {
                    callbacks.onError(result.message || 'Processing failed.');
                }
            } else {
                // Still processing - poll again.
                pollingTimer = setTimeout(function() {
                    poll(jobtoken, callbacks);
                }, POLLING_INTERVAL);
            }
        }).catch(function(error) {
            // Network error - retry if under max.
            if (pollingAttempts < MAX_ATTEMPTS) {
                pollingTimer = setTimeout(function() {
                    poll(jobtoken, callbacks);
                }, POLLING_INTERVAL * 2);
            } else {
                stopPolling();
                Notification.exception(error);
            }
        });
    };

    /**
     * Stop polling.
     */
    const stopPolling = function() {
        if (pollingTimer) {
            clearTimeout(pollingTimer);
            pollingTimer = null;
        }
    };

    /**
     * Cancel a job.
     *
     * @param {string} jobtoken The job token.
     * @param {object} callbacks Callback functions.
     */
    const cancelJob = function(jobtoken, callbacks) {
        Ajax.call([{
            methodname: 'tool_questia_cancel_job',
            args: {jobtoken: jobtoken}
        }])[0].then(function() {
            if (callbacks.onCancel) {
                callbacks.onCancel();
            }
        }).catch(function() {
            if (callbacks.onCancel) {
                callbacks.onCancel();
            }
        });
    };

    /**
     * Update the progress bar.
     *
     * @param {number} progress Progress percentage.
     */
    const updateProgressBar = function(progress) {
        const bar = document.getElementById('processing-progress-bar');
        if (bar) {
            bar.style.width = progress + '%';
            bar.setAttribute('aria-valuenow', progress);
            bar.textContent = progress + '%';
        }
    };

    /**
     * Update the status text.
     *
     * @param {string} text Status text.
     */
    const updateStatusText = function(text) {
        const el = document.getElementById('processing-status-text');
        if (el) {
            el.textContent = text;
        }
    };

    /**
     * Show an error on the processing screen.
     *
     * @param {string} message Error message.
     */
    const showError = function(message) {
        const el = document.getElementById('processing-status-text');
        if (el) {
            el.textContent = message;
            el.classList.add('text-danger');
        }
    };

    return {
        startPolling: startPolling,
        showError: showError
    };
});
