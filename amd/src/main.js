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
 * Main module for the question import tool.
 *
 * @module     tool_questia/main
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'tool_questia/upload',
    'tool_questia/processing',
    'tool_questia/review',
    'tool_questia/importer'
], function(Upload, Processing, Review, Importer) {

    /**
     * State management for the tool.
     */
    const State = {
        currentStep: 'upload',
        contextid: 0,
        sesskey: '',
        maxfilesize: 0,
        allowedtypes: '',
        itemid: 0,
        logid: 0,
        questions: [],
        categories: [],
        rawgift: '',
    };

    /**
     * Navigate to a specific step.
     *
     * @param {string} step Step name.
     */
    const goToStep = function(step) {
        // Hide all steps.
        document.querySelectorAll('.step-content').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.step-content').forEach(el => el.classList.remove('active'));

        // Show target step.
        const target = document.getElementById('step-' + step);
        if (target) {
            target.classList.remove('d-none');
            target.classList.add('active');
        }

        // Update step indicators.
        const steps = ['upload', 'processing', 'review', 'import'];
        const currentIndex = steps.indexOf(step);
        document.querySelectorAll('#step-indicator .step').forEach((el, index) => {
            el.classList.remove('active', 'completed');
            if (index < currentIndex) {
                el.classList.add('completed');
            } else if (index === currentIndex) {
                el.classList.add('active');
            }
        });

        State.currentStep = step;
    };

    /**
     * Initialize the module.
     *
     * @param {object} config Configuration from PHP.
     */
    const init = function(config) {
        State.contextid = config.contextid;
        State.sesskey = config.sesskey;
        State.maxfilesize = config.maxfilesize;
        State.allowedtypes = config.allowedtypes;

        // Initialize upload module.
        Upload.init({
            contextid: State.contextid,
            sesskey: State.sesskey,
            maxfilesize: State.maxfilesize,
            allowedtypes: State.allowedtypes,
            onProcessStart: function(result) {
                State.itemid = result.itemid;
                State.logid = result.logid;

                if (result.async) {
                    // Go to processing step.
                    goToStep('processing');
                    Processing.startPolling(result.jobtoken, {
                        onComplete: function(questions) {
                            State.questions = questions;
                            goToStep('review');
                            Review.render(State.questions, State.contextid, '');
                        },
                        onError: function(message) {
                            Processing.showError(message);
                        },
                        onCancel: function() {
                            goToStep('upload');
                        }
                    });
                } else {
                    // Direct result - go to review.
                    State.questions = result.questions;
                    State.rawgift = result.rawgift || '';
                    goToStep('review');
                    Review.render(State.questions, State.contextid, State.rawgift);
                }
            },
            onError: function(message) {
                Upload.showError(message);
            }
        });

        // Initialize review module.
        Review.init({
            contextid: State.contextid,
            onImport: function(selectedQuestions, categoryid) {
                goToStep('import');
                Importer.execute(selectedQuestions, categoryid, State.contextid, State.logid);
            },
            onBack: function() {
                goToStep('upload');
            }
        });

        // Initialize importer module.
        Importer.init({
            onRestart: function() {
                State.questions = [];
                State.itemid = 0;
                State.logid = 0;
                goToStep('upload');
                Upload.reset();
            }
        });
    };

    return {
        init: init
    };
});
