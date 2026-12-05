/**
 * AI PDF Annotator - Modern SVG-based PDF annotation.
 *
 * @module     assignfeedback_aipdf/annotator
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global pdfjsLib */
define(['jquery', 'core/ajax', 'core/notification', 'core/str'],
function($, Ajax, Notification, Str) {
    'use strict';

    const AUTOSAVE_INTERVAL = 5000;
    const LOCAL_STORAGE_KEY = 'aipdf_annotations_';

    let state = {
        gradeid: 0,
        userid: 0,
        assignmentid: 0,
        cmid: 0,
        currentPage: 1,
        totalPages: 0,
        zoom: 1.0,
        annotations: [],
        selectedTool: 'highlight',
        selectedColor: '#ffff00',
        undoStack: [],
        redoStack: [],
        isDirty: false,
        version: 0,
        pdfDoc: null,
        pdfFiles: [],
    };


    const init = function(config) {
        state.gradeid = config.gradeid || 0;
        state.userid = config.userid || 0;
        state.assignmentid = config.assignmentid || 0;
        state.cmid = config.cmid || 0;

        // eslint-disable-next-line promise/catch-or-return
        loadPdfFiles().then(function() {
            // eslint-disable-next-line promise/always-return
            if (state.pdfFiles.length > 0) {
                initPdfViewer();
                loadAnnotations();
                recoverFromLocalStorage();
                setupEventListeners();
                startAutosave();
            }
        });
    };

    const loadPdfFiles = function() {
        return Ajax.call([{
            methodname: 'assignfeedback_aipdf_get_pdf',
            args: {
                assignmentid: state.assignmentid,
                userid: state.userid,
            }
        }])[0].then(function(response) {
            // eslint-disable-next-line promise/always-return
            if (response.success) {
                state.pdfFiles = response.files;
                state.totalPages = response.pagecount;
                updateCreditsDisplay(response.pagecount);
            } else {
                showError(response.error);
            }
        }).catch(function(error) {
            Notification.exception(error);
        });
    };

    const initPdfViewer = function() {
        const container = document.getElementById('aipdf-container');
        if (!container) {
 return;
}

        if (typeof pdfjsLib === 'undefined') {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            script.onload = function() {
                pdfjsLib.GlobalWorkerOptions.workerSrc =
                    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                loadFirstPdf();
            };
            document.head.appendChild(script);
        } else {
            loadFirstPdf();
        }
    };

    const loadFirstPdf = function() {
        if (state.pdfFiles.length === 0) {
 return;
}

        const firstPdf = state.pdfFiles[0];
        // eslint-disable-next-line promise/always-return
        pdfjsLib.getDocument(firstPdf.url).promise.then(function(pdf) {
            state.pdfDoc = pdf;
            state.totalPages = pdf.numPages;
            renderPage(1);
            updatePageControls();
        }).catch(function(error) {
            window.console.error('PDF load error:', error);
            showError('Failed to load PDF');
        });
    };

    const renderPage = function(pageNum) {
        if (!state.pdfDoc) {
 return;
}

        // eslint-disable-next-line promise/catch-or-return
        state.pdfDoc.getPage(pageNum).then(function(page) {
            const canvas = document.getElementById('aipdf-canvas');
            const svgLayer = document.getElementById('aipdf-svg-layer');
            // eslint-disable-next-line promise/always-return
            if (!canvas || !svgLayer) {
 return;
}

            const viewport = page.getViewport({scale: state.zoom * 1.5});
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            svgLayer.setAttribute('width', viewport.width);
            svgLayer.setAttribute('height', viewport.height);
            svgLayer.style.width = viewport.width + 'px';
            svgLayer.style.height = viewport.height + 'px';

            const context = canvas.getContext('2d');
            // eslint-disable-next-line promise/catch-or-return, promise/no-nesting
            page.render({
                canvasContext: context,
                viewport: viewport
            // eslint-disable-next-line promise/always-return
            }).promise.then(function() {
                renderAnnotationsForPage(pageNum);
            });

            state.currentPage = pageNum;
            updatePageControls();
        });
    };

    const renderAnnotationsForPage = function(pageNum) {
        const svgLayer = document.getElementById('aipdf-svg-layer');
        if (!svgLayer) {
 return;
}

        while (svgLayer.firstChild) {
            svgLayer.removeChild(svgLayer.firstChild);
        }

        const pageAnnotations = state.annotations.filter(a => a.page === pageNum);
        pageAnnotations.forEach(function(annotation) {
            const element = createAnnotationElement(annotation);
            if (element) {
                svgLayer.appendChild(element);
            }
        });
    };

    const createAnnotationElement = function(annotation) {
        const svgNS = 'http://www.w3.org/2000/svg';
        let element;

        switch (annotation.type) {
            case 'highlight':
                element = document.createElementNS(svgNS, 'rect');
                element.setAttribute('x', annotation.x);
                element.setAttribute('y', annotation.y);
                element.setAttribute('width', annotation.width);
                element.setAttribute('height', annotation.height);
                element.setAttribute('fill', annotation.color);
                element.setAttribute('fill-opacity', '0.4');
                break;

            case 'underline':
                element = document.createElementNS(svgNS, 'line');
                element.setAttribute('x1', annotation.x);
                element.setAttribute('y1', annotation.y + annotation.height);
                element.setAttribute('x2', annotation.x + annotation.width);
                element.setAttribute('y2', annotation.y + annotation.height);
                element.setAttribute('stroke', annotation.color);
                element.setAttribute('stroke-width', '2');
                break;

            case 'strikethrough':
                element = document.createElementNS(svgNS, 'line');
                element.setAttribute('x1', annotation.x);
                element.setAttribute('y1', annotation.y + annotation.height / 2);
                element.setAttribute('x2', annotation.x + annotation.width);
                element.setAttribute('y2', annotation.y + annotation.height / 2);
                element.setAttribute('stroke', annotation.color);
                element.setAttribute('stroke-width', '2');
                break;

            case 'comment': {
                const group = document.createElementNS(svgNS, 'g');
                const circle = document.createElementNS(svgNS, 'circle');
                circle.setAttribute('cx', annotation.x);
                circle.setAttribute('cy', annotation.y);
                circle.setAttribute('r', '12');
                circle.setAttribute('fill', annotation.color);
                circle.setAttribute('stroke', '#fff');
                circle.setAttribute('stroke-width', '2');
                group.appendChild(circle);

                const text = document.createElementNS(svgNS, 'text');
                text.setAttribute('x', annotation.x);
                text.setAttribute('y', annotation.y + 4);
                text.setAttribute('text-anchor', 'middle');
                text.setAttribute('fill', '#fff');
                text.setAttribute('font-size', '12');
                text.setAttribute('font-weight', 'bold');
                text.textContent = '!';
                group.appendChild(text);

                group.setAttribute('data-comment', annotation.comment || '');
                group.style.cursor = 'pointer';
                element = group;
                break;
            }

            case 'freehand':
                element = document.createElementNS(svgNS, 'path');
                element.setAttribute('d', annotation.path);
                element.setAttribute('stroke', annotation.color);
                element.setAttribute('stroke-width', '2');
                element.setAttribute('fill', 'none');
                element.setAttribute('stroke-linecap', 'round');
                element.setAttribute('stroke-linejoin', 'round');
                break;

            case 'textbox': {
                const foreignObject = document.createElementNS(svgNS, 'foreignObject');
                foreignObject.setAttribute('x', annotation.x);
                foreignObject.setAttribute('y', annotation.y);
                foreignObject.setAttribute('width', annotation.width || 200);
                foreignObject.setAttribute('height', annotation.height || 50);

                const div = document.createElement('div');
                div.className = 'aipdf-textbox';
                div.style.cssText = 'background:#ffffd0;border:1px solid #ccc;padding:4px;font-size:12px;';
                div.textContent = annotation.text || '';
                foreignObject.appendChild(div);
                element = foreignObject;
                break;
            }
        }

        if (element) {
            element.setAttribute('data-annotation-id', annotation.id);
            element.classList.add('aipdf-annotation');
        }

        return element;
    };

    const loadAnnotations = function() {
        if (!state.gradeid) {
 return;
}

        Ajax.call([{
            methodname: 'assignfeedback_aipdf_get_annotations',
            args: {
                gradeid: state.gradeid,
                assignmentid: state.assignmentid,
            }
        }])[0].then(function(response) {
            // eslint-disable-next-line promise/always-return
            if (response.success && response.annotations) {
                try {
                    state.annotations = JSON.parse(response.annotations);
                    state.version = response.version;
                    renderAnnotationsForPage(state.currentPage);
                } catch (e) {
                    state.annotations = [];
                }
            }
        }).catch(function(error) {
            window.console.error('Load annotations error:', error);
        });
    };

    const saveAnnotations = function(showNotification) {
        if (!state.gradeid || !state.isDirty) {
 return Promise.resolve();
}

        const annotationsJson = JSON.stringify(state.annotations);

        saveToLocalStorage();

        return Ajax.call([{
            methodname: 'assignfeedback_aipdf_save_annotations',
            args: {
                gradeid: state.gradeid,
                assignmentid: state.assignmentid,
                annotations: annotationsJson,
            }
        }])[0].then(function(response) {
            // eslint-disable-next-line promise/always-return
            if (response.success) {
                state.version = response.version;
                state.isDirty = false;
                clearLocalStorage();
                if (showNotification) {
                    showSuccess('saved');
                }
            }
        }).catch(function(error) {
            window.console.error('Save error:', error);
        });
    };

    const saveToLocalStorage = function() {
        try {
            const key = LOCAL_STORAGE_KEY + state.gradeid;
            localStorage.setItem(key, JSON.stringify({
                annotations: state.annotations,
                timestamp: Date.now(),
            }));
        } catch (e) {
            window.console.warn('LocalStorage save failed:', e);
        }
    };

    const recoverFromLocalStorage = function() {
        try {
            const key = LOCAL_STORAGE_KEY + state.gradeid;
            const saved = localStorage.getItem(key);
            if (saved) {
                const data = JSON.parse(saved);
                if (data.annotations && data.annotations.length > 0) {
                    if (state.annotations.length === 0 ||
                        // eslint-disable-next-line no-alert
                        confirm('Recover unsaved annotations?')) {
                        state.annotations = data.annotations;
                        state.isDirty = true;
                        renderAnnotationsForPage(state.currentPage);
                        showSuccess('recovered');
                    }
                }
            }
        } catch (e) {
            window.console.warn('LocalStorage recovery failed:', e);
        }
    };

    const clearLocalStorage = function() {
        try {
            localStorage.removeItem(LOCAL_STORAGE_KEY + state.gradeid);
        } catch (e) {
            // Local storage is not available; nothing to clear.
        }
    };

    const startAutosave = function() {
        setInterval(function() {
            if (state.isDirty) {
                saveAnnotations(false);
            }
        }, AUTOSAVE_INTERVAL);
    };

    const setupEventListeners = function() {
        $(document).on('click', '.aipdf-tool', function() {
            state.selectedTool = $(this).data('tool');
            $('.aipdf-tool').removeClass('active');
            $(this).addClass('active');
        });

        $(document).on('click', '.aipdf-color', function() {
            state.selectedColor = $(this).data('color');
            $('.aipdf-color').removeClass('active');
            $(this).addClass('active');
        });

        $(document).on('click', '#aipdf-prev', function() {
            if (state.currentPage > 1) {
                renderPage(state.currentPage - 1);
            }
        });

        $(document).on('click', '#aipdf-next', function() {
            if (state.currentPage < state.totalPages) {
                renderPage(state.currentPage + 1);
            }
        });

        $(document).on('click', '#aipdf-zoom-in', function() {
            state.zoom = Math.min(3.0, state.zoom + 0.25);
            renderPage(state.currentPage);
        });

        $(document).on('click', '#aipdf-zoom-out', function() {
            state.zoom = Math.max(0.5, state.zoom - 0.25);
            renderPage(state.currentPage);
        });

        $(document).on('click', '#aipdf-save', function() {
            saveAnnotations(true);
        });

        $(document).on('click', '#aipdf-undo', function() {
            undo();
        });

        $(document).on('click', '#aipdf-redo', function() {
            redo();
        });

        const svgLayer = document.getElementById('aipdf-svg-layer');
        if (svgLayer) {
            setupDrawingHandlers(svgLayer);
        }

        $(document).on('click', '.aipdf-ai-btn', function() {
            const action = $(this).data('action');
            generateAiFeedback(action);
        });

        window.addEventListener('beforeunload', function(e) {
            if (state.isDirty) {
                saveToLocalStorage();
                e.preventDefault();
                e.returnValue = '';
            }
        });
    };

    const setupDrawingHandlers = function(svgLayer) {
        let isDrawing = false;
        let startX, startY;
        let currentPath = [];

        svgLayer.addEventListener('mousedown', function(e) {
            if (state.selectedTool === 'comment') {
                // eslint-disable-next-line no-alert
                const comment = prompt('Enter comment:');
                if (comment) {
                    addAnnotation({
                        type: 'comment',
                        x: e.offsetX,
                        y: e.offsetY,
                        color: state.selectedColor,
                        comment: comment,
                    });
                }
                return;
            }

            isDrawing = true;
            startX = e.offsetX;
            startY = e.offsetY;
            currentPath = [[startX, startY]];
        });

        svgLayer.addEventListener('mousemove', function(e) {
            if (!isDrawing) {
 return;
}
            if (state.selectedTool === 'freehand') {
                currentPath.push([e.offsetX, e.offsetY]);
            }
        });

        svgLayer.addEventListener('mouseup', function(e) {
            if (!isDrawing) {
 return;
}
            isDrawing = false;

            const endX = e.offsetX;
            const endY = e.offsetY;

            if (state.selectedTool === 'freehand' && currentPath.length > 1) {
                const pathD = 'M' + currentPath.map(p => p.join(',')).join(' L');
                addAnnotation({
                    type: 'freehand',
                    path: pathD,
                    color: state.selectedColor,
                });
            } else if (['highlight', 'underline', 'strikethrough'].includes(state.selectedTool)) {
                addAnnotation({
                    type: state.selectedTool,
                    x: Math.min(startX, endX),
                    y: Math.min(startY, endY),
                    width: Math.abs(endX - startX),
                    height: Math.abs(endY - startY),
                    color: state.selectedColor,
                });
            } else if (state.selectedTool === 'textbox') {
                // eslint-disable-next-line no-alert
                const text = prompt('Enter text:');
                if (text) {
                    addAnnotation({
                        type: 'textbox',
                        x: startX,
                        y: startY,
                        width: Math.max(100, Math.abs(endX - startX)),
                        height: Math.max(30, Math.abs(endY - startY)),
                        text: text,
                        color: state.selectedColor,
                    });
                }
            }

            currentPath = [];
        });
    };

    const addAnnotation = function(annotation) {
        annotation.id = 'ann_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        annotation.page = state.currentPage;
        annotation.timestamp = Date.now();

        state.undoStack.push(JSON.stringify(state.annotations));
        state.redoStack = [];

        state.annotations.push(annotation);
        state.isDirty = true;

        renderAnnotationsForPage(state.currentPage);
    };

    const undo = function() {
        if (state.undoStack.length === 0) {
 return;
}
        state.redoStack.push(JSON.stringify(state.annotations));
        state.annotations = JSON.parse(state.undoStack.pop());
        state.isDirty = true;
        renderAnnotationsForPage(state.currentPage);
    };

    const redo = function() {
        if (state.redoStack.length === 0) {
 return;
}
        state.undoStack.push(JSON.stringify(state.annotations));
        state.annotations = JSON.parse(state.redoStack.pop());
        state.isDirty = true;
        renderAnnotationsForPage(state.currentPage);
    };

    const generateAiFeedback = function(action) {
        const selectedText = window.getSelection().toString();
        if (!selectedText) {
            // eslint-disable-next-line no-alert
            alert('Please select some text first.');
            return;
        }

        showLoading('ai_generating');

        Ajax.call([{
            methodname: 'assignfeedback_aipdf_ai_feedback',
            args: {
                assignmentid: state.assignmentid,
                text: selectedText,
                context: '',
                action: action,
            }
        }])[0].then(function(response) {
            hideLoading();
            // eslint-disable-next-line promise/always-return
            if (response.success) {
                showAiSuggestion(response.feedback, selectedText);
            } else {
                showError(response.error);
            }
        }).catch(function(error) {
            hideLoading();
            Notification.exception(error);
        });
    };

    const showAiSuggestion = function(feedback) {
        const modal = $('<div class="aipdf-ai-modal">' +
            '<div class="aipdf-ai-modal-content">' +
            '<h4>AI Suggestion</h4>' +
            '<div class="aipdf-ai-suggestion">' + feedback + '</div>' +
            '<div class="aipdf-ai-actions">' +
            '<button class="btn btn-primary aipdf-ai-apply">Apply</button>' +
            '<button class="btn btn-secondary aipdf-ai-discard">Discard</button>' +
            '</div></div></div>');

        $('body').append(modal);

        modal.find('.aipdf-ai-apply').on('click', function() {
            addAnnotation({
                type: 'textbox',
                x: 50,
                y: 50,
                width: 300,
                height: 100,
                text: feedback,
                color: '#e6f3ff',
            });
            modal.remove();
        });

        modal.find('.aipdf-ai-discard').on('click', function() {
            modal.remove();
        });
    };

    const updatePageControls = function() {
        $('#aipdf-page-info').text('Page ' + state.currentPage + ' of ' + state.totalPages);
        $('#aipdf-prev').prop('disabled', state.currentPage <= 1);
        $('#aipdf-next').prop('disabled', state.currentPage >= state.totalPages);
    };

    const updateCreditsDisplay = function(pages) {
        $('#aipdf-credits-required').text(pages + ' credits required (1 per page)');
    };

    const showSuccess = function(key) {
        // eslint-disable-next-line promise/always-return, promise/catch-or-return
        Str.get_string(key, 'assignfeedback_aipdf').then(function(str) {
            Notification.addNotification({
                message: str,
                type: 'success'
            });
        });
    };

    const showError = function(message) {
        Notification.addNotification({
            message: message,
            type: 'error'
        });
    };

    const showLoading = function() {
        $('#aipdf-loading').show();
    };

    const hideLoading = function() {
        $('#aipdf-loading').hide();
    };

    return {
        init: init
    };
});
