/**
 * AI PDF Viewer - Read-only annotation viewer for students.
 *
 * @module     assignfeedback_aipdf/viewer
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax'], function($, Ajax) {
    'use strict';

    const init = function(config) {
        const gradeid = config.gradeid || 0;

        // eslint-disable-next-line promise/catch-or-return
        Ajax.call([{
            methodname: 'assignfeedback_aipdf_get_annotations',
            args: {
                gradeid: gradeid,
                assignmentid: 0,
            }
        }])[0].then(function(response) {
            // eslint-disable-next-line promise/always-return
            if (response.success && response.annotations) {
                displayAnnotationsSummary(JSON.parse(response.annotations));
            }
        });
    };

    const displayAnnotationsSummary = function(annotations) {
        const container = $('#aipdf-viewer-container');
        if (!container.length) {
 return;
}

        let html = '<div class="aipdf-feedback-summary">';
        html += '<h4>Feedback Annotations</h4>';
        html += '<ul class="aipdf-annotation-list">';

        annotations.forEach(function(ann) {
            let content = '';
            if (ann.comment) {
                content = ann.comment;
            } else if (ann.text) {
                content = ann.text;
            } else {
                content = ann.type + ' annotation';
            }
            html += '<li class="aipdf-annotation-item">';
            html += '<span class="aipdf-ann-page">Page ' + ann.page + '</span>';
            html += '<span class="aipdf-ann-content">' + content + '</span>';
            html += '</li>';
        });

        html += '</ul></div>';
        container.html(html);
    };

    return {
        init: init
    };
});
