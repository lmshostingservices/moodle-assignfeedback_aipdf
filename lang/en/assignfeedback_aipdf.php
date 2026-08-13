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
 * Language strings for AI PDF Assignment Grader.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'AI PDF Grader';
$string['enabled'] = 'AI PDF Grader';
$string['enabled_help'] = 'Enable AI-powered PDF annotation for assignment feedback. When enabled, teachers can open a student\'s submitted PDF in the AI PDF Annotator directly from the grading interface.

The annotator provides seven annotation tools: Highlight (colour-coded text highlighting), Underline, Strikethrough, Comment (pinned text notes), Freehand draw, Text box (floating text overlays), and Stamp (Correct, Incorrect, Excellent, Needs Work stamps). All annotations support undo/redo and are auto-saved while editing.

AI assistance tools let teachers select any annotation and request: Improve clarity (rewrites the comment in clearer language), Align to criteria (rewrites the comment to reference the assignment rubric), Summarise feedback (condenses long comments), or Student-friendly (rewrites the comment in accessible plain language). Each AI suggestion is shown as a preview that teachers can apply or discard.

The annotated PDF can be exported as a downloadable file with all annotations rendered directly onto the pages — ready to share with students or store for compliance. Credit cost: 1 credit per PDF page processed.';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If enabled, this feedback method will be enabled for all new assignments.';

$string['nopdfsubmission'] = 'No PDF files found in this submission. AI PDF Grader works with PDF submissions only.';
$string['annotator_title'] = 'AI PDF Annotator';
$string['loading'] = 'Loading PDF...';
$string['saving'] = 'Saving annotations...';
$string['saved'] = 'Annotations saved';
$string['autosave'] = 'Auto-saving...';
$string['recovered'] = 'Recovered unsaved annotations';

$string['credits_required'] = 'Credits required: {$a}';
$string['credits_remaining'] = 'Credits remaining: {$a}';
$string['credits_consumed'] = 'Credits consumed: {$a}';
$string['insufficient_credits'] = 'Insufficient credits. You need {$a->required} credits but only have {$a->available}.';
$string['credit_per_page'] = '1 credit per PDF page';

$string['highlight'] = 'Highlight';
$string['underline'] = 'Underline';
$string['strikethrough'] = 'Strikethrough';
$string['comment'] = 'Comment';
$string['freehand'] = 'Freehand draw';
$string['textbox'] = 'Text box';
$string['stamp'] = 'Stamp';

$string['ai_improve'] = 'Improve clarity';
$string['ai_align'] = 'Align to criteria';
$string['ai_summarize'] = 'Summarize feedback';
$string['ai_student'] = 'Student-friendly';
$string['ai_generating'] = 'Generating AI feedback...';
$string['ai_suggestion'] = 'AI Suggestion';
$string['ai_apply'] = 'Apply suggestion';
$string['ai_discard'] = 'Discard';

$string['page'] = 'Page';
$string['of'] = 'of';
$string['zoom_in'] = 'Zoom in';
$string['zoom_out'] = 'Zoom out';
$string['zoom_fit'] = 'Fit to width';
$string['rotate'] = 'Rotate';

$string['delete_annotation'] = 'Delete annotation';
$string['edit_annotation'] = 'Edit annotation';
$string['annotation_deleted'] = 'Annotation deleted';

$string['export_pdf'] = 'Export annotated PDF';
$string['exporting'] = 'Generating annotated PDF...';
$string['export_complete'] = 'Annotated PDF ready for download';

$string['color_red'] = 'Red';
$string['color_yellow'] = 'Yellow';
$string['color_green'] = 'Green';
$string['color_blue'] = 'Blue';

$string['stamp_correct'] = 'Correct';
$string['stamp_incorrect'] = 'Incorrect';
$string['stamp_excellent'] = 'Excellent';
$string['stamp_needswork'] = 'Needs work';

$string['undo'] = 'Undo';
$string['redo'] = 'Redo';
$string['clear_all'] = 'Clear all annotations';
$string['clear_confirm'] = 'Are you sure you want to clear all annotations? This cannot be undone.';

$string['privacy:metadata:assignfeedback_aipdf'] = 'Stores PDF annotations made by teachers for feedback.';
$string['privacy:metadata:assignfeedback_aipdf:annotations'] = 'The annotation data in JSON format.';
$string['privacy:metadata:assignfeedback_aipdf_usage'] = 'Tracks credit usage for PDF grading.';
$string['privacy:metadata:assignfeedback_aipdf_usage:userid'] = 'The user who consumed credits.';
$string['privacy:metadata:assignfeedback_aipdf_usage:credits'] = 'The number of credits consumed.';

$string['settings_siteid'] = 'Site ID';
$string['settings_siteid_desc'] = 'Your AI Grader Site ID from lms-labs.com (leave empty to use Central Config).';
$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'Your AI Grader API Key from lms-labs.com (leave empty to use Central Config).';

$string['aipdf:use'] = 'Use AI PDF Grader for annotations';
$string['aipdf:useai'] = 'Use AI assistance features';
$string['aipdf:view'] = 'View AI PDF annotations';

$string['error:notconfigured'] = 'AI PDF Grader is not configured. Please set up your Site ID and API Key.';
$string['error:nopdf'] = 'No PDF file found in this submission.';
$string['error:savefailed'] = 'Failed to save annotations. Please try again.';
$string['error:aiservicefailed'] = 'AI service temporarily unavailable. Please try again.';
