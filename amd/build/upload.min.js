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
 * Upload module for the question import tool.
 *
 * @module     tool_questia/upload
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax', 'core/notification', 'core/str'], function(Ajax, Notification, Str) {

    let config = {};
    let selectedFile = null;
    let draftItemId = null;

    /**
     * Initialize upload handlers.
     *
     * @param {object} cfg Configuration.
     */
    const init = function(cfg) {
        config = cfg;

        const dropzone = document.getElementById('upload-dropzone');
        const fileInput = document.getElementById('upload-input');
        const processBtn = document.getElementById('upload-process-btn');

        if (!dropzone || !fileInput) {
            return;
        }

        // Click to select file.
        dropzone.addEventListener('click', function() {
            fileInput.click();
        });

        // Keyboard accessibility.
        dropzone.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        // File input change.
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                handleFileSelected(this.files[0]);
            }
        });

        // Drag and drop.
        dropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragleave', function() {
            dropzone.classList.remove('dragover');
        });

        dropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files.length > 0) {
                handleFileSelected(e.dataTransfer.files[0]);
            }
        });

        // Replace button - use event delegation to avoid timing issues.
        document.addEventListener('click', function(e) {
            if (e.target && (e.target.id === 'upload-replace-btn' || e.target.closest('#upload-replace-btn'))) {
                e.preventDefault();
                e.stopPropagation();
                fileInput.value = '';
                fileInput.click();
            }
        });

        // Process button.
        if (processBtn) {
            processBtn.addEventListener('click', function() {
                processDocument();
            });
        }
    };

    /**
     * Handle file selection.
     *
     * @param {File} file The selected file.
     */
    const handleFileSelected = function(file) {
        hideError();

        // Validate file type.
        const allowedTypesStr = config.allowedtypes || '';
        const allowedTypes = allowedTypesStr.split(',').map(t => t.trim());
        if (allowedTypesStr && !allowedTypes.includes(file.type)) {
            showError('Invalid file type. Supported: PDF, DOCX');
            return;
        }

        // Validate file size.
        const maxSize = parseInt(config.maxfilesize, 10) || 10485760;
        if (file.size > maxSize) {
            showError('File too large. Maximum: ' + formatBytes(maxSize));
            return;
        }

        if (selectedFile !== null) {
            resetSystemPrompt();
        }

        selectedFile = file;
        showFileInfo(file);
        uploadToDraft(file);
    };

    /**
     * Upload file to Moodle draft area via custom AJAX endpoint.
     *
     * @param {File} file The file to upload.
     */
    const uploadToDraft = function(file) {
        showProgress(0);

        const formData = new FormData();
        formData.append('file', file);
        formData.append('sesskey', M.cfg.sesskey);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', M.cfg.wwwroot + '/admin/tool/questia/ajax_upload.php?sesskey=' + M.cfg.sesskey);

        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                showProgress(percent);
            }
        });

        xhr.addEventListener('load', function() {
            hideProgress();
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        draftItemId = response.draftitemid;
                        enableProcessButton();
                    } else {
                        showError(response.message || 'Upload failed.');
                    }
                } catch (e) {
                    showError('Error parsing upload response.');
                }
            } else {
                try {
                    const errResponse = JSON.parse(xhr.responseText);
                    showError(errResponse.message || 'Upload failed (HTTP ' + xhr.status + ')');
                } catch (e) {
                    showError('Upload failed with status: ' + xhr.status);
                }
            }
        });

        xhr.addEventListener('error', function() {
            hideProgress();
            showError('Network error during upload.');
        });

        xhr.send(formData);
    };

    /**
     * Get the system prompt entered for the current document.
     *
     * @return string
     */
    const getSystemPrompt = function() {
        const prompt = document.getElementById('system-prompt');
        return prompt ? prompt.value : '';
    };

    /**
     * Restore the configured prompt before processing a different document.
     */
    const resetSystemPrompt = function() {
        const prompt = document.getElementById('system-prompt');
        if (prompt) {
            prompt.value = prompt.defaultValue;
        }
    };

    /**
     * Process the uploaded document via AJAX.
     */
    const processDocument = function() {
        if (!draftItemId) {
            showError('No file uploaded.');
            return;
        }

        disableProcessButton();
        showProgress(50);

        // First, store the file in plugin area.
        Ajax.call([{
            methodname: 'tool_questia_upload_file',
            args: {
                draftitemid: draftItemId,
                contextid: config.contextid
            }
        }])[0].then(function(uploadResult) {
            if (!uploadResult.success) {
                showError(uploadResult.message);
                enableProcessButton();
                hideProgress();
                return;
            }

            // Now process the document.
            return Ajax.call([{
                methodname: 'tool_questia_process_document',
                args: {
                    itemid: draftItemId,
                    contextid: config.contextid,
                    systemprompt: getSystemPrompt()
                }
            }])[0];
        }).then(function(result) {
            hideProgress();
            if (!result) {
                return;
            }

            if (!result.success) {
                showError(result.message);
                enableProcessButton();
                return;
            }

            const callbackData = {
                itemid: draftItemId,
                logid: result.logid,
                async: result.async,
            };

            if (result.async) {
                callbackData.jobtoken = result.jobtoken;
            } else {
                try {
                    const parsed = JSON.parse(result.questions);
                    callbackData.questions = Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    callbackData.questions = [];
                }
                callbackData.rawgift = result.rawgift || '';
            }

            if (config.onProcessStart) {
                config.onProcessStart(callbackData);
            }
        }).catch(function(error) {
            hideProgress();
            enableProcessButton();
            Notification.exception(error);
        });
    };

    /**
     * Show file information.
     *
     * @param {File} file The file.
     */
    const showFileInfo = function(file) {
        const infoEl = document.getElementById('upload-fileinfo');
        const nameEl = document.getElementById('upload-filename');
        const sizeEl = document.getElementById('upload-filesize');

        if (infoEl && nameEl && sizeEl) {
            nameEl.textContent = file.name;
            sizeEl.textContent = '(' + formatBytes(file.size) + ')';
            infoEl.style.display = 'flex';
        }
    };

    /**
     * Show progress bar.
     *
     * @param {number} percent Progress percentage.
     */
    const showProgress = function(percent) {
        const container = document.getElementById('upload-progress');
        const bar = container ? container.querySelector('.progress-bar') : null;
        if (container && bar) {
            container.classList.remove('d-none');
            bar.style.width = percent + '%';
            bar.setAttribute('aria-valuenow', percent);
        }
    };

    /**
     * Hide progress bar.
     */
    const hideProgress = function() {
        const container = document.getElementById('upload-progress');
        if (container) {
            container.classList.add('d-none');
        }
    };

    /**
     * Show error message.
     *
     * @param {string} message Error message.
     */
    const showError = function(message) {
        const el = document.getElementById('upload-error');
        if (el) {
            el.textContent = message;
            el.classList.remove('d-none');
        }
    };

    /**
     * Hide error message.
     */
    const hideError = function() {
        const el = document.getElementById('upload-error');
        if (el) {
            el.classList.add('d-none');
        }
    };

    /**
     * Enable the process button.
     */
    const enableProcessButton = function() {
        const btn = document.getElementById('upload-process-btn');
        if (btn) {
            btn.disabled = false;
        }
    };

    /**
     * Disable the process button.
     */
    const disableProcessButton = function() {
        const btn = document.getElementById('upload-process-btn');
        if (btn) {
            btn.disabled = true;
        }
    };

    /**
     * Reset the upload state.
     */
    const reset = function() {
        selectedFile = null;
        draftItemId = null;

        const fileInput = document.getElementById('upload-input');
        if (fileInput) {
            fileInput.value = '';
        }

        const infoEl = document.getElementById('upload-fileinfo');
        if (infoEl) {
            infoEl.style.display = 'none';
        }

        hideError();
        hideProgress();

        resetSystemPrompt();

        const btn = document.getElementById('upload-process-btn');
        if (btn) {
            btn.disabled = true;
        }
    };

    /**
     * Format bytes to human readable.
     *
     * @param {number} bytes Byte count.
     * @return {string} Formatted string.
     */
    const formatBytes = function(bytes) {
        if (bytes === 0) {
            return '0 B';
        }
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    };

    return {
        init: init,
        showError: showError,
        reset: reset
    };
});
