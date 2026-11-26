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
 * Review module for question validation and editing.
 *
 * @module     tool_questia/review
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax', 'core/notification', 'core/modal_factory', 'core/str'], function(Ajax, Notification, ModalFactory, Str) {

    let config = {};
    let questions = [];
    let categories = [];
    let validationResults = [];
    let rawGiftContent = '';
    // Guards to bind DOM listeners only once (render() runs on every import).
    let categoryAutocompleteBound = false;
    let newCategoryHandlersBound = false;

    /**
     * Initialize the review module.
     *
     * @param {object} cfg Configuration.
     */
    const init = function(cfg) {
        config = cfg;

        // Back button.
        const backBtn = document.getElementById('review-back-btn');
        if (backBtn) {
            backBtn.addEventListener('click', function() {
                if (config.onBack) {
                    config.onBack();
                }
            });
        }

        // Approve selected button.
        const approveSelectedBtn = document.getElementById('review-approve-selected-btn');
        if (approveSelectedBtn) {
            approveSelectedBtn.addEventListener('click', function() {
                document.querySelectorAll('.question-checkbox:checked').forEach(function(cb) {
                    const idx = parseInt(cb.dataset.index);
                    if (questions[idx]) {
                        questions[idx].reviewStatus = 'approved';
                    }
                });
                renderTable();
                updateSelectionInfo();
            });
        }

        // Header checkbox - select/deselect all.
        document.addEventListener('change', function(e) {
            if (e.target && e.target.id === 'review-check-all') {
                const checked = e.target.checked;
                document.querySelectorAll('.question-checkbox').forEach(function(cb) {
                    cb.checked = checked;
                });
                updateSelectionInfo();
            }
        });

        // Import button.
        const importBtn = document.getElementById('review-import-btn');
        if (importBtn) {
            importBtn.addEventListener('click', function() {
                importSelectedQuestions();
            });
        }

        // Edit modal save.
        const saveBtn = document.getElementById('edit-question-save-btn');
        if (saveBtn) {
            saveBtn.addEventListener('click', saveEditedQuestion);
        }

        // Download GIFT button.
        const downloadBtn = document.getElementById('review-download-gift-btn');
        if (downloadBtn) {
            downloadBtn.addEventListener('click', downloadGiftFile);
        }

        // View raw button.
        const viewRawBtn = document.getElementById('review-view-raw-btn');
        if (viewRawBtn) {
            viewRawBtn.addEventListener('click', showRawGiftModal);
        }

        // Raw gift modal buttons.
        document.addEventListener('click', function(e) {
            if (e.target && (e.target.id === 'raw-gift-copy-btn' || e.target.closest('#raw-gift-copy-btn'))) {
                copyRawGift();
            }
            if (e.target && (e.target.id === 'raw-gift-download-btn' || e.target.closest('#raw-gift-download-btn'))) {
                downloadGiftFile();
            }
        });

        // Preview modal: status buttons.
        document.addEventListener('click', function(e) {
            const statusBtn = e.target.closest('.preview-status-btn');
            if (statusBtn) {
                const status = statusBtn.dataset.status;
                if (questions[currentPreviewIndex]) {
                    questions[currentPreviewIndex].reviewStatus = status;
                    // Update button states.
                    document.querySelectorAll('.preview-status-btn').forEach(function(btn) {
                        btn.classList.remove('active', 'btn-success', 'btn-warning', 'btn-danger');
                        btn.classList.add('btn-outline-' + getStatusColor(btn.dataset.status));
                    });
                    statusBtn.classList.remove('btn-outline-' + getStatusColor(status));
                    statusBtn.classList.add('active', 'btn-' + getStatusColor(status));
                    // Update table row.
                    renderTable();
                    updateSelectionInfo();
                }
            }
        });

        // Preview modal: navigation buttons.
        const prevBtn = document.getElementById('preview-prev-btn');
        const nextBtn = document.getElementById('preview-next-btn');
        if (prevBtn) {
            prevBtn.addEventListener('click', function() {
                if (currentPreviewIndex > 0) {
                    openPreviewModal(currentPreviewIndex - 1);
                }
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function() {
                if (currentPreviewIndex < questions.length - 1) {
                    openPreviewModal(currentPreviewIndex + 1);
                }
            });
        }

        // Preview modal: toggle GIFT code visibility.
        document.addEventListener('click', function(e) {
            if (e.target && (e.target.id === 'preview-toggle-gift-btn' || e.target.closest('#preview-toggle-gift-btn'))) {
                const container = document.getElementById('preview-gift-container');
                if (container) {
                    container.style.display = container.style.display === 'none' ? 'block' : 'none';
                }
            }
        });
    };

    /**
     * Render the questions table.
     *
     * @param {Array} questionsData Array of question objects.
     * @param {number} contextid Context ID.
     * @param {string} rawgift Raw GIFT content from API.
     */
    const render = function(questionsData, contextid, rawgift) {
        questions = Array.isArray(questionsData) ? questionsData : [];
        rawGiftContent = rawgift || '';
        loadCategories(contextid);
        renderTable();
        updateSelectionInfo();
    };

    /**
     * Load question categories.
     *
     * @param {number} contextid Context ID.
     */
    const loadCategories = function(contextid) {
        Ajax.call([{
            methodname: 'tool_questia_get_categories',
            args: {contextid: contextid}
        }])[0].then(function(result) {
            categories = result.categories || [];
            populateCategorySelects();
            setupNewCategoryHandlers();
        }).catch(Notification.exception);
    };

    /**
     * Populate category selects with hierarchy (for edit modal and new category parent).
     * The main selector now uses autocomplete search.
     */
    const populateCategorySelects = function() {
        // Populate the edit modal and new category parent selects.
        const selects = document.querySelectorAll('#edit-question-category, #new-category-parent');
        selects.forEach(function(select) {
            while (select.options.length > 1) {
                select.remove(1);
            }
            categories.forEach(function(cat) {
                const option = document.createElement('option');
                option.value = cat.id;
                option.textContent = cat.name;
                select.appendChild(option);
            });
        });

        // Setup autocomplete for main category input.
        setupCategoryAutocomplete();
    };

    /**
     * Setup category autocomplete search.
     */
    const setupCategoryAutocomplete = function() {
        const input = document.getElementById('review-category-input');
        const hidden = document.getElementById('review-category-select');
        const dropdown = document.getElementById('review-category-dropdown');

        if (!input || !dropdown || !hidden || categoryAutocompleteBound) {
            return;
        }
        categoryAutocompleteBound = true;

        // On input, filter and show dropdown.
        input.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            hidden.value = ''; // Clear selection while typing.

            if (query.length < 1) {
                dropdown.style.display = 'none';
                return;
            }

            const filtered = categories.filter(function(cat) {
                return cat.rawname.toLowerCase().includes(query) ||
                       cat.name.toLowerCase().includes(query);
            }).slice(0, 30); // Limit to 30 results.

            if (filtered.length === 0) {
                dropdown.innerHTML = '<div class="list-group-item text-muted small">Nenhuma categoria encontrada</div>';
                dropdown.style.display = 'block';
                return;
            }

            dropdown.innerHTML = '';
            filtered.forEach(function(cat) {
                const item = document.createElement('a');
                item.href = '#';
                item.className = 'list-group-item list-group-item-action py-1 px-3 small';
                item.dataset.id = cat.id;
                item.textContent = cat.name;
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    input.value = cat.rawname;
                    hidden.value = cat.id;
                    dropdown.style.display = 'none';
                });
                dropdown.appendChild(item);
            });
            dropdown.style.display = 'block';
        });

        // On focus, show all if input has value.
        input.addEventListener('focus', function() {
            if (this.value.length >= 1) {
                input.dispatchEvent(new Event('input'));
            }
        });

        // Close dropdown when clicking outside.
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });

        // Keyboard navigation.
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdown.style.display = 'none';
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstItem = dropdown.querySelector('.list-group-item-action');
                if (firstItem) {
                    firstItem.click();
                }
            }
        });
    };

    /**
     * Setup new category form handlers.
     */
    const setupNewCategoryHandlers = function() {
        const newBtn = document.getElementById('review-new-category-btn');
        const form = document.getElementById('new-category-form');
        const saveBtn = document.getElementById('new-category-save-btn');
        const cancelBtn = document.getElementById('new-category-cancel-btn');

        // Reset the inline form state for each new import.
        if (form) {
            form.style.display = 'none';
        }
        const nameInput = document.getElementById('new-category-name');
        if (nameInput) {
            nameInput.value = '';
        }

        if (newCategoryHandlersBound) {
            return;
        }
        newCategoryHandlersBound = true;

        if (newBtn && form) {
            newBtn.addEventListener('click', function() {
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
                if (form.style.display === 'block') {
                    document.getElementById('new-category-name').focus();
                }
            });
        }

        if (cancelBtn && form) {
            cancelBtn.addEventListener('click', function() {
                form.style.display = 'none';
                document.getElementById('new-category-name').value = '';
            });
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', createNewCategory);
        }
    };

    /**
     * Create a new category via AJAX.
     */
    const createNewCategory = function() {
        const nameInput = document.getElementById('new-category-name');
        const parentSelect = document.getElementById('new-category-parent');
        const name = nameInput ? nameInput.value.trim() : '';
        const parentid = parentSelect ? parseInt(parentSelect.value) || 0 : 0;

        if (!name) {
            Notification.alert('Erro', 'Informe o nome da categoria.');
            return;
        }

        const saveBtn = document.getElementById('new-category-save-btn');
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Criando...';
        }

        Ajax.call([{
            methodname: 'tool_questia_create_category',
            args: {
                name: name,
                parentid: parentid,
                contextid: config.contextid,
                info: ''
            }
        }])[0].then(function(result) {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Criar';
            }

            if (result.success) {
                // Hide form and clear input.
                document.getElementById('new-category-form').style.display = 'none';
                document.getElementById('new-category-name').value = '';

                // Reload categories and select the new one.
                Ajax.call([{
                    methodname: 'tool_questia_get_categories',
                    args: {contextid: config.contextid}
                }])[0].then(function(catResult) {
                    categories = catResult.categories || [];
                    populateCategorySelects();

                    // Auto-select the new category in autocomplete.
                    const input = document.getElementById('review-category-input');
                    const hidden = document.getElementById('review-category-select');
                    if (input && hidden) {
                        input.value = name;
                        hidden.value = result.categoryid;
                    }
                }).catch(Notification.exception);
            } else {
                Notification.alert('Erro', result.message);
            }
        }).catch(function(error) {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Criar';
            }
            Notification.exception(error);
        });
    };

    /**
     * Render the questions table body.
     */
    const renderTable = function() {
        const tbody = document.getElementById('review-questions-body');
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '';

        questions.forEach(function(q, index) {
            const row = document.createElement('tr');
            row.setAttribute('data-index', index);
            row.style.cursor = 'pointer';

            // Row color based on review status.
            if (q.reviewStatus === 'approved') {
                row.classList.add('table-success');
            } else if (q.reviewStatus === 'draft') {
                row.classList.add('table-warning');
            } else if (q.reviewStatus === 'rejected') {
                row.classList.add('table-danger');
            }

            const isChecked = q.reviewStatus !== 'rejected';

            row.innerHTML = `
                <td>
                    <input type="checkbox" class="question-checkbox" data-index="${index}"
                           aria-label="Select question ${index + 1}" ${isChecked ? 'checked' : ''} />
                </td>
                <td class="question-row-clickable" data-index="${index}">
                    <strong>${escapeHtml(q.title || 'Questão ' + (index + 1))}</strong>
                </td>
                <td class="question-row-clickable text-truncate" style="max-width: 250px;" data-index="${index}">
                    ${escapeHtml(q.preview || q.gift.substring(0, 100))}
                </td>
                <td class="question-row-clickable" data-index="${index}">
                    <code class="d-block text-truncate" style="max-width: 200px;" title="${escapeHtml(q.gift)}">
                        ${escapeHtml(q.gift.substring(0, 60))}${q.gift.length > 60 ? '...' : ''}
                    </code>
                </td>
                <td>
                    ${getStatusBadge(index)}
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info btn-preview" data-index="${index}" title="Revisar">
                            <i class="fa fa-eye"></i>
                        </button>
                        <button class="btn btn-outline-primary btn-edit" data-index="${index}" title="Editar GIFT">
                            <i class="fa fa-pencil"></i>
                        </button>
                    </div>
                </td>
            `;

            tbody.appendChild(row);
        });

        // Attach event listeners.
        attachTableListeners(tbody);
    };

    /**
     * Attach event listeners to table buttons.
     *
     * @param {HTMLElement} tbody Table body element.
     */
    const attachTableListeners = function(tbody) {
        // Click on row (title, preview, gift columns) opens review modal.
        tbody.querySelectorAll('.question-row-clickable').forEach(function(cell) {
            cell.addEventListener('click', function() {
                openPreviewModal(parseInt(this.dataset.index));
            });
        });

        // Edit buttons.
        tbody.querySelectorAll('.btn-edit').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                openEditModal(parseInt(this.dataset.index));
            });
        });

        // Preview/Review buttons.
        tbody.querySelectorAll('.btn-preview').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                openPreviewModal(parseInt(this.dataset.index));
            });
        });

        // Checkboxes.
        tbody.querySelectorAll('.question-checkbox').forEach(function(cb) {
            cb.addEventListener('change', updateSelectionInfo);
        });
    };

    /**
     * Get status badge HTML for a question.
     *
     * @param {number} index Question index.
     * @return {string} Badge HTML.
     */
    const getStatusBadge = function(index) {
        const q = questions[index];
        const reviewStatus = q ? q.reviewStatus : null;

        if (reviewStatus === 'approved') {
            return '<span class="badge badge-success">Aprovar</span>';
        }
        if (reviewStatus === 'draft') {
            return '<span class="badge badge-warning">Rascunho</span>';
        }
        if (reviewStatus === 'rejected') {
            return '<span class="badge badge-danger">Rejeitar</span>';
        }

        // Validation status fallback.
        const validation = validationResults[index];
        if (validation) {
            if (validation.valid) {
                return '<span class="badge badge-info">Válida</span>';
            }
            return '<span class="badge badge-danger" title="' +
                escapeHtml(validation.errors.join('; ')) + '">Inválida</span>';
        }

        return '<span class="badge badge-secondary">Pendente</span>';
    };

    /**
     * Toggle all checkboxes.
     *
     * @param {boolean} checked Whether to check or uncheck.
     */
    const toggleAllCheckboxes = function(checked) {
        document.querySelectorAll('.question-checkbox').forEach(function(cb) {
            cb.checked = checked;
        });
        const checkAll = document.getElementById('review-check-all');
        if (checkAll) {
            checkAll.checked = checked;
        }
        updateSelectionInfo();
    };

    /**
     * Update selection info display based on review statuses.
     */
    const updateSelectionInfo = function() {
        const approved = questions.filter(q => q.reviewStatus === 'approved').length;
        const draft = questions.filter(q => q.reviewStatus === 'draft').length;
        const rejected = questions.filter(q => q.reviewStatus === 'rejected').length;
        const pending = questions.length - approved - draft - rejected;
        const total = questions.length;

        const info = document.getElementById('review-selection-info');
        if (info) {
            let parts = [];
            if (approved) parts.push(approved + ' aprovadas');
            if (draft) parts.push(draft + ' rascunho');
            if (rejected) parts.push(rejected + ' rejeitadas');
            if (pending) parts.push(pending + ' pendentes');
            info.textContent = total + ' questões | ' + parts.join(' · ');
        }

        // Enable import button if at least one question is not rejected.
        const importBtn = document.getElementById('review-import-btn');
        if (importBtn) {
            importBtn.disabled = (approved + draft + pending) === 0;
        }

        const deleteBtn = document.getElementById('review-delete-selected-btn');
        if (deleteBtn) {
            deleteBtn.disabled = rejected === 0;
        }
    };

    /**
     * Validate selected questions.
     */
    const validateSelectedQuestions = function() {
        const categorySelect = document.getElementById('review-category-select');
        const categoryid = categorySelect ? parseInt(categorySelect.value) || 0 : 0;

        Ajax.call([{
            methodname: 'tool_questia_validate_questions',
            args: {
                questions: JSON.stringify(questions),
                categoryid: categoryid
            }
        }])[0].then(function(result) {
            validationResults = JSON.parse(result.results);
            renderTable();
            updateSelectionInfo();

            const summary = document.getElementById('review-validation-summary');
            if (summary) {
                summary.textContent = result.message;
                summary.classList.remove('d-none', 'alert-success', 'alert-warning');
                summary.classList.add(result.invalidcount > 0 ? 'alert-warning' : 'alert-success');
            }
        }).catch(Notification.exception);
    };

    /**
     * Open the edit modal for a question.
     *
     * @param {number} index Question index.
     */
    const openEditModal = function(index) {
        const q = questions[index];
        document.getElementById('edit-question-index').value = index;
        document.getElementById('edit-question-title').value = q.title || '';
        document.getElementById('edit-question-gift').value = q.gift || '';

        // Show modal.
        const modal = document.getElementById('edit-question-modal');
        if (modal && typeof jQuery !== 'undefined') {
            jQuery(modal).modal('show');
        }
    };

    /**
     * Save edited question.
     */
    const saveEditedQuestion = function() {
        const index = parseInt(document.getElementById('edit-question-index').value);
        const title = document.getElementById('edit-question-title').value.trim();
        let gift = document.getElementById('edit-question-gift').value.trim();
        const category = document.getElementById('edit-question-category').value;
        const q = questions[index];
        if (!q) {
            return;
        }

        // The import only uses the GIFT text, so keep the title and the GIFT ::title:: in sync.
        // A changed title field wins; otherwise the title follows the GIFT.
        if (title !== '' && title !== (q.title || '')) {
            gift = setGiftTitle(gift, title);
        }
        const gifttitle = getGiftTitle(gift);

        q.title = gifttitle !== null ? gifttitle : title;
        q.gift = gift;
        markQuestionChanged(q);
        if (category) {
            q.categoryid = parseInt(category);
        }

        // Clear validation for this question.
        if (validationResults[index]) {
            validationResults[index] = null;
        }

        renderTable();
        updateSelectionInfo();

        // Close modal.
        const modal = document.getElementById('edit-question-modal');
        if (modal && typeof jQuery !== 'undefined') {
            jQuery(modal).modal('hide');
        }
    };

    /** @var {RegExp} GIFT title at the start of a question: ::title:: (escaped colons allowed). */
    const GIFT_TITLE_REGEX = /^\s*::((?:\\.|(?!::)[^\\])*)::/;

    /**
     * Get the title of a GIFT question, unescaped.
     *
     * @param {string} gift GIFT text.
     * @return {string|null} Title, or null when the GIFT has no title.
     */
    const getGiftTitle = function(gift) {
        const match = (gift || '').match(GIFT_TITLE_REGEX);
        if (!match) {
            return null;
        }
        return match[1].replace(/\\(.)/g, '$1').trim();
    };

    /**
     * Set (or add) the title of a GIFT question.
     *
     * @param {string} gift GIFT text.
     * @param {string} title New title.
     * @return {string} GIFT text with the new title.
     */
    const setGiftTitle = function(gift, title) {
        const escaped = title.replace(/([~=#{}:])/g, '\\$1');
        const body = (gift || '').replace(GIFT_TITLE_REGEX, '').replace(/^\s+/, '');
        return '::' + escaped + ':: ' + body;
    };

    /**
     * Mark a question as edited in the browser.
     *
     * Drops the server-side preview (built from the original GIFT) so the table shows the current text,
     * and the original AI output so "view/download GIFT" uses the edited questions.
     *
     * @param {object} q Question.
     */
    const markQuestionChanged = function(q) {
        const text = (q.gift || '')
            .replace(GIFT_TITLE_REGEX, '')
            .split('{')[0]
            .replace(/<[^>]*>/g, '')
            .replace(/\\(.)/g, '$1')
            .trim();
        q.preview = text.length > 150 ? text.substring(0, 147) + '...' : text;
        rawGiftContent = '';
    };

    /**
     * Open the preview/review modal for a question.
     *
     * @param {number} index Question index.
     */
    const openPreviewModal = function(index) {
        currentPreviewIndex = index;
        const q = questions[index];
        if (!q) return;

        // Title.
        const titleEl = document.getElementById('preview-question-title');
        if (titleEl) {
            titleEl.textContent = (index + 1) + '. ' + (q.title || 'Questão ' + (index + 1));
        }

        // Rendered preview - parse GIFT into readable format.
        const renderedEl = document.getElementById('preview-question-rendered');
        if (renderedEl) {
            renderedEl.innerHTML = renderGiftPreview(q.gift, index);

            // Attach radio button change listeners.
            renderedEl.querySelectorAll('.correct-answer-radio').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    changeCorrectAnswer(index, parseInt(this.dataset.answerIndex));
                });
            });
        }

        // GIFT source code.
        const giftCodeEl = document.getElementById('preview-question-gift-code');
        if (giftCodeEl) {
            giftCodeEl.textContent = q.gift;
        }

        // GIF.
        const gifEl = document.getElementById('preview-question-gif');
        if (gifEl) {
            gifEl.innerHTML = q.gif
                ? '<img src="' + escapeHtml(q.gif) + '" class="img-fluid border" alt="GIF da questão" />'
                : '';
        }

        // Status buttons - highlight current status.
        const statusBtns = document.querySelectorAll('.preview-status-btn');
        statusBtns.forEach(function(btn) {
            btn.classList.remove('active', 'btn-success', 'btn-warning', 'btn-danger');
            btn.classList.add('btn-outline-' + getStatusColor(btn.dataset.status));
            if (q.reviewStatus === btn.dataset.status) {
                btn.classList.remove('btn-outline-' + getStatusColor(btn.dataset.status));
                btn.classList.add('active', 'btn-' + getStatusColor(btn.dataset.status));
            }
        });

        // Nav buttons state.
        const prevBtn = document.getElementById('preview-prev-btn');
        const nextBtn = document.getElementById('preview-next-btn');
        if (prevBtn) prevBtn.disabled = index === 0;
        if (nextBtn) nextBtn.disabled = index >= questions.length - 1;

        // Show modal.
        const modal = document.getElementById('preview-question-modal');
        if (modal && typeof jQuery !== 'undefined') {
            jQuery(modal).modal('show');
        }
    };

    /**
     * Render GIFT text into a human-readable HTML preview with editable correct answer.
     *
     * @param {string} gift GIFT text.
     * @param {number} index Question index.
     * @return {string} HTML preview.
     */
    const renderGiftPreview = function(gift, index) {
        if (!gift) return '<em>Sem conteúdo</em>';

        // Extract title.
        let text = gift.replace(/^::.*?::/, '');

        // Extract question text (before {).
        let questionText = text;
        let answerBlock = '';
        const bracePos = text.indexOf('{');
        if (bracePos !== -1) {
            questionText = text.substring(0, bracePos).trim();
            // Find matching closing brace.
            let depth = 0, end = -1;
            for (let i = bracePos; i < text.length; i++) {
                if (text[i] === '{') depth++;
                if (text[i] === '}') { depth--; if (depth === 0) { end = i; break; } }
            }
            if (end > bracePos) {
                answerBlock = text.substring(bracePos + 1, end);
            }
        }

        let html = '<div class="mb-3"><p class="lead">' + escapeHtml(questionText) + '</p></div>';

        // Parse answers.
        if (answerBlock) {
            const answers = answerBlock.split(/(?=[=~])/).filter(a => a.trim());
            if (answers.length > 0) {
                html += '<div class="list-group" id="preview-answers-list">';
                answers.forEach(function(ans, i) {
                    const isCorrect = ans.trim().startsWith('=');
                    let ansText = ans.trim().substring(1); // Remove = or ~

                    // Split answer from feedback.
                    let feedback = '';
                    const hashPos = ansText.indexOf('#');
                    if (hashPos !== -1) {
                        feedback = ansText.substring(hashPos + 1).trim();
                        ansText = ansText.substring(0, hashPos).trim();
                    }

                    // Remove trailing period if present.
                    ansText = ansText.replace(/\.$/, '');
                    feedback = feedback.replace(/\.$/, '');

                    const letter = String.fromCharCode(65 + i); // A, B, C, D...
                    const bgClass = isCorrect ? 'list-group-item-success' : '';
                    const radioId = 'answer-radio-' + index + '-' + i;

                    html += '<div class="list-group-item ' + bgClass + ' answer-item" data-answer-index="' + i + '">';
                    html += '<div class="d-flex align-items-start">';
                    html += '<div class="mr-3 pt-1">';
                    html += '<input type="radio" name="correct-answer-' + index + '" id="' + radioId + '" ';
                    html += 'class="correct-answer-radio" data-answer-index="' + i + '" ';
                    html += (isCorrect ? 'checked' : '') + ' />';
                    html += '</div>';
                    html += '<label for="' + radioId + '" class="flex-grow-1 mb-0" style="cursor: pointer;">';
                    html += '<span class="badge badge-' + (isCorrect ? 'success' : 'secondary') + ' mr-2">' + letter + '</span>';
                    html += '<span>' + escapeHtml(ansText) + '</span>';
                    if (feedback) {
                        html += '<small class="text-muted d-block mt-1"><i class="fa fa-comment-o"></i> ' + escapeHtml(feedback) + '</small>';
                    }
                    html += '</label>';
                    html += '</div></div>';
                });
                html += '</div>';
                html += '<p class="text-muted small mt-2"><i class="fa fa-info-circle"></i> Clique no radio para alterar a resposta correta.</p>';
            }
        }

        return html;
    };

    /**
     * Change the correct answer for a question by rebuilding the GIFT text.
     *
     * @param {number} questionIndex The question index.
     * @param {number} correctAnswerIndex The answer index that should be correct.
     */
    const changeCorrectAnswer = function(questionIndex, correctAnswerIndex) {
        const q = questions[questionIndex];
        if (!q) return;

        const gift = q.gift;

        // Extract parts: title + question text + answer block.
        let prefix = '';
        let answerBlock = '';
        const braceStart = gift.indexOf('{');
        const braceEnd = gift.lastIndexOf('}');

        if (braceStart === -1 || braceEnd === -1) return;

        prefix = gift.substring(0, braceStart);
        answerBlock = gift.substring(braceStart + 1, braceEnd);

        // Split answers.
        const answers = answerBlock.split(/(?=[=~])/).filter(a => a.trim());

        // Rebuild with new correct answer.
        const newAnswers = answers.map(function(ans, i) {
            const trimmed = ans.trim();
            const content = trimmed.substring(1); // Remove existing = or ~
            if (i === correctAnswerIndex) {
                return '=' + content;
            } else {
                return '~' + content;
            }
        });

        // Rebuild GIFT.
        const newGift = prefix + '{' + newAnswers.join('') + '}';
        questions[questionIndex].gift = newGift;
        markQuestionChanged(questions[questionIndex]);
        renderTable();

        // Re-render the preview to reflect the change.
        const renderedEl = document.getElementById('preview-question-rendered');
        if (renderedEl) {
            renderedEl.innerHTML = renderGiftPreview(newGift, questionIndex);
            // Re-attach radio listeners.
            renderedEl.querySelectorAll('.correct-answer-radio').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    changeCorrectAnswer(questionIndex, parseInt(this.dataset.answerIndex));
                });
            });
        }

        // Update GIFT code display.
        const giftCodeEl = document.getElementById('preview-question-gift-code');
        if (giftCodeEl) {
            giftCodeEl.textContent = newGift;
        }

        // Update table.
        renderTable();
    };

    /**
     * Get color class for a review status.
     *
     * @param {string} status Status identifier.
     * @return {string} Bootstrap color.
     */
    const getStatusColor = function(status) {
        switch (status) {
            case 'approved': return 'success';
            case 'draft': return 'warning';
            case 'rejected': return 'danger';
            default: return 'secondary';
        }
    };

    /** @var {number} Current preview modal index. */
    let currentPreviewIndex = 0;

    /**
     * Delete a single question.
     *
     * @param {number} index Question index.
     */
    const deleteQuestion = function(index) {
        questions.splice(index, 1);
        validationResults.splice(index, 1);
        renderTable();
        updateSelectionInfo();
    };

    /**
     * Delete all selected questions.
     */
    const deleteSelectedQuestions = function() {
        const checkboxes = document.querySelectorAll('.question-checkbox:checked');
        const indices = [];
        checkboxes.forEach(function(cb) {
            indices.push(parseInt(cb.dataset.index));
        });

        // Remove from highest index to lowest to avoid shifting issues.
        indices.sort(function(a, b) { return b - a; });
        indices.forEach(function(i) {
            questions.splice(i, 1);
            validationResults.splice(i, 1);
        });
        if (indices.length > 0) {
            // The original AI output no longer matches the list.
            rawGiftContent = '';
        }

        renderTable();
        updateSelectionInfo();
    };

    /**
     * Import selected questions (respecting review status).
     */
    const importSelectedQuestions = function() {
        const categoryHidden = document.getElementById('review-category-select');
        const categoryid = categoryHidden ? parseInt(categoryHidden.value) : 0;

        if (!categoryid) {
            Notification.alert('Erro', 'Selecione uma categoria de destino.');
            return;
        }

        // Collect approved and draft questions (not rejected).
        const selectedQuestions = [];
        questions.forEach(function(q) {
            if (q.reviewStatus !== 'rejected') {
                selectedQuestions.push(q);
            }
        });

        if (selectedQuestions.length === 0) {
            Notification.alert('Erro', 'Nenhuma questão aprovada ou em rascunho para importar.');
            return;
        }

        const rejectedCount = questions.length - selectedQuestions.length;
        const msg = 'Importar ' + selectedQuestions.length + ' questões' +
            (rejectedCount > 0 ? ' (' + rejectedCount + ' rejeitadas serão ignoradas)' : '') + '?';

        if (!confirm(msg)) {
            return;
        }

        if (config.onImport) {
            config.onImport(selectedQuestions, categoryid);
        }
    };

    /**
     * Escape HTML entities.
     *
     * @param {string} text Text to escape.
     * @return {string} Escaped text.
     */
    const escapeHtml = function(text) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(text || ''));
        return div.innerHTML;
    };

    /**
     * Download the raw GIFT content as a .txt file.
     */
    const downloadGiftFile = function() {
        const content = rawGiftContent || questions.map(q => q.gift).join('\n\n');
        const blob = new Blob([content], {type: 'text/plain;charset=utf-8'});
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'questoes_gift_' + new Date().toISOString().slice(0, 10) + '.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    };

    /**
     * Show the raw GIFT content in a modal.
     */
    const showRawGiftModal = function() {
        const content = rawGiftContent || questions.map(q => q.gift).join('\n\n');
        const el = document.getElementById('raw-gift-content');
        if (el) {
            el.textContent = content;
        }
        const modal = document.getElementById('raw-gift-modal');
        if (modal && typeof jQuery !== 'undefined') {
            jQuery(modal).modal('show');
        }
    };

    /**
     * Copy raw GIFT content to clipboard.
     */
    const copyRawGift = function() {
        const content = rawGiftContent || questions.map(q => q.gift).join('\n\n');
        if (navigator.clipboard) {
            navigator.clipboard.writeText(content).then(function() {
                const btn = document.getElementById('raw-gift-copy-btn');
                if (btn) {
                    const original = btn.innerHTML;
                    btn.innerHTML = '<i class="fa fa-check"></i> Copiado!';
                    setTimeout(function() { btn.innerHTML = original; }, 2000);
                }
            });
        }
    };

    return {
        init: init,
        render: render
    };
});
