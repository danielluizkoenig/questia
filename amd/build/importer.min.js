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
 * Importer module for executing the actual import and showing results.
 *
 * @module     tool_questia/importer
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax', 'core/notification'], function(Ajax, Notification) {

    let config = {};
    let startTime = 0;
    let importCategoryId = 0;

    /**
     * Initialize the importer module.
     *
     * @param {object} cfg Configuration with callbacks.
     */
    const init = function(cfg) {
        config = cfg;

        const restartBtn = document.getElementById('import-restart-btn');
        if (restartBtn) {
            restartBtn.addEventListener('click', function() {
                if (config.onRestart) {
                    config.onRestart();
                }
            });
        }
    };

    /**
     * Execute the import.
     *
     * @param {Array} questions Questions to import.
     * @param {number} categoryid Target category ID.
     * @param {number} contextid Context ID.
     * @param {number} logid Log record ID.
     */
    const execute = function(questions, categoryid, contextid, logid) {
        startTime = Date.now();
        importCategoryId = categoryid;
        showProgress();

        Ajax.call([{
            methodname: 'tool_questia_import_questions',
            args: {
                questions: JSON.stringify(questions),
                categoryid: categoryid,
                contextid: contextid,
                logid: logid
            }
        }])[0].then(function(result) {
            const elapsed = ((Date.now() - startTime) / 1000).toFixed(1);
            hideProgress();
            showReport(result, questions.length, elapsed);
        }).catch(function(error) {
            hideProgress();
            Notification.exception(error);
            showReport({
                success: false,
                imported: 0,
                rejected: questions.length,
                errors: JSON.stringify([{error: error.message || 'Unknown error'}]),
                message: error.message || 'Import failed.'
            }, questions.length, '0');
        });
    };

    /**
     * Show the progress indicator.
     */
    const showProgress = function() {
        const container = document.getElementById('import-progress-container');
        const report = document.getElementById('import-report');
        if (container) {
            container.classList.remove('d-none');
        }
        if (report) {
            report.classList.add('d-none');
        }
    };

    /**
     * Hide the progress indicator.
     */
    const hideProgress = function() {
        const container = document.getElementById('import-progress-container');
        if (container) {
            container.classList.add('d-none');
        }
    };

    /**
     * Show the import report.
     *
     * @param {object} result Import result.
     * @param {number} total Total questions attempted.
     * @param {string} elapsed Elapsed time in seconds.
     */
    const showReport = function(result, total, elapsed) {
        const report = document.getElementById('import-report');
        if (!report) {
            return;
        }
        report.classList.remove('d-none');

        // Status alert.
        const alert = document.getElementById('import-status-alert');
        if (alert) {
            alert.classList.remove('alert-success', 'alert-warning', 'alert-danger');
            if (result.success && result.rejected === 0) {
                alert.classList.add('alert-success');
            } else if (result.success && result.rejected > 0) {
                alert.classList.add('alert-warning');
            } else {
                alert.classList.add('alert-danger');
            }
            alert.textContent = result.message;
        }

        // Report numbers.
        setReportValue('report-total', total);
        setReportValue('report-imported', result.imported || 0);
        setReportValue('report-rejected', result.rejected || 0);
        setReportValue('report-time', elapsed + 's');

        // Question bank link.
        const linkEl = document.getElementById('import-questionbank-link');
        const linkContainer = document.getElementById('import-link-container');
        if (linkEl && importCategoryId) {
            const qbankUrl = M.cfg.wwwroot + '/question/edit.php?courseid=1&cat=' + importCategoryId + '%2C1';
            linkEl.href = qbankUrl;
            if (linkContainer) {
                linkContainer.classList.remove('d-none');
            }
        } else if (linkContainer && !importCategoryId) {
            linkContainer.classList.add('d-none');
        }

        // Errors list.
        const errorsContainer = document.getElementById('import-errors-container');
        const errorsList = document.getElementById('import-errors-list');
        if (errorsContainer && errorsList) {
            const errors = result.errors ? JSON.parse(result.errors) : [];
            if (errors.length > 0) {
                errorsContainer.classList.remove('d-none');
                errorsList.innerHTML = '';
                errors.forEach(function(err) {
                    const li = document.createElement('li');
                    li.className = 'list-group-item list-group-item-danger';
                    li.textContent = (err.title ? err.title + ': ' : '') + (err.error || 'Unknown error');
                    errorsList.appendChild(li);
                });
            } else {
                errorsContainer.classList.add('d-none');
            }
        }
    };

    /**
     * Set a report value.
     *
     * @param {string} elementId Element ID.
     * @param {*} value Value to display.
     */
    const setReportValue = function(elementId, value) {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = value;
        }
    };

    return {
        init: init,
        execute: execute
    };
});
