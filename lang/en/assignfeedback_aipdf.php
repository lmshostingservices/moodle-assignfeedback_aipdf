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

$string['ai_align'] = 'Align to criteria';
$string['ai_apply'] = 'Apply suggestion';
$string['ai_discard'] = 'Discard';
$string['ai_generating'] = 'Generating AI feedback...';
$string['ai_improve'] = 'Improve clarity';
$string['ai_student'] = 'Student-friendly';
$string['ai_suggestion'] = 'AI Suggestion';
$string['ai_summarize'] = 'Summarize feedback';
$string['aipdf:use'] = 'Use AI PDF Grader for annotations';
$string['aipdf:useai'] = 'Use AI assistance features';
$string['aipdf:view'] = 'View AI PDF annotations';
$string['annotation_deleted'] = 'Annotation deleted';
$string['annotator_title'] = 'AI PDF Annotator';
$string['autosave'] = 'Auto-saving...';
$string['clear_all'] = 'Clear all annotations';
$string['clear_confirm'] = 'Are you sure you want to clear all annotations? This cannot be undone.';
$string['color_blue'] = 'Blue';
$string['color_green'] = 'Green';
$string['color_red'] = 'Red';
$string['color_yellow'] = 'Yellow';
$string['comment'] = 'Comment';
$string['credit_per_page'] = '1 credit per PDF page';
$string['credits_consumed'] = 'Credits consumed: {$a}';
$string['credits_remaining'] = 'Credits remaining: {$a}';
$string['credits_required'] = 'Credits required: {$a}';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If enabled, this feedback method will be enabled for all new assignments.';
$string['delete_annotation'] = 'Delete annotation';
$string['edit_annotation'] = 'Edit annotation';
$string['enabled'] = 'AI PDF Grader';
$string['enabled_help'] = 'Enable AI-powered PDF annotation for assignment feedback. When enabled, teachers can open a student\'s submitted PDF in the AI PDF Annotator directly from the grading interface.

The annotator provides seven annotation tools: Highlight (colour-coded text highlighting), Underline, Strikethrough, Comment (pinned text notes), Freehand draw, Text box (floating text overlays), and Stamp (Correct, Incorrect, Excellent, Needs Work stamps). All annotations support undo/redo and are auto-saved while editing.

AI assistance tools let teachers select any annotation and request: Improve clarity (rewrites the comment in clearer language), Align to criteria (rewrites the comment to reference the assignment rubric), Summarise feedback (condenses long comments), or Student-friendly (rewrites the comment in accessible plain language). Each AI suggestion is shown as a preview that teachers can apply or discard.

The annotated PDF can be exported as a downloadable file with all annotations rendered directly onto the pages — ready to share with students or store for compliance. Credit cost: 1 credit per PDF page processed.';
$string['error:aiservicefailed'] = 'AI service temporarily unavailable. Please try again.';
$string['error:nopdf'] = 'No PDF file found in this submission.';
$string['error:notconfigured'] = 'AI PDF Grader is not configured. Please set up your Site ID and API Key.';
$string['error:savefailed'] = 'Failed to save annotations. Please try again.';
$string['export_complete'] = 'Annotated PDF ready for download';
$string['export_pdf'] = 'Export annotated PDF';
$string['exporting'] = 'Generating annotated PDF...';
$string['freehand'] = 'Freehand draw';
$string['highlight'] = 'Highlight';
$string['insufficient_credits'] = 'Insufficient credits. You need {$a->required} credits but only have {$a->available}.';
$string['loading'] = 'Loading PDF...';
$string['nopdfsubmission'] = 'No PDF files found in this submission. AI PDF Grader works with PDF submissions only.';
$string['of'] = 'of';
$string['page'] = 'Page';
$string['pluginname'] = 'AI PDF Grader';

$string['privacy:metadata:assignfeedback_aipdf'] = 'Stores PDF annotations made by teachers for feedback.';
$string['privacy:metadata:assignfeedback_aipdf:annotations'] = 'The annotation data in JSON format.';
$string['privacy:metadata:assignfeedback_aipdf:assignment'] = 'The assignment the annotations belong to.';
$string['privacy:metadata:assignfeedback_aipdf:grade'] = 'The grade record (student submission) the annotations belong to.';
$string['privacy:metadata:assignfeedback_aipdf:timecreated'] = 'When the annotations were first saved.';
$string['privacy:metadata:assignfeedback_aipdf:timemodified'] = 'When the annotations were last changed.';
$string['privacy:metadata:assignfeedback_aipdf:version'] = 'The annotation save version, used to detect conflicting edits.';
$string['privacy:metadata:assignfeedback_aipdf_usage'] = 'Tracks credit usage for PDF grading.';
$string['privacy:metadata:assignfeedback_aipdf_usage:aiactions'] = 'The number of AI feedback requests made.';
$string['privacy:metadata:assignfeedback_aipdf_usage:assignment'] = 'The assignment the credits were used on.';
$string['privacy:metadata:assignfeedback_aipdf_usage:credits'] = 'The number of credits consumed.';
$string['privacy:metadata:assignfeedback_aipdf_usage:grade'] = 'The grade record (student submission) the credits were used on.';
$string['privacy:metadata:assignfeedback_aipdf_usage:pages'] = 'The number of PDF pages graded.';
$string['privacy:metadata:assignfeedback_aipdf_usage:timecreated'] = 'When the credits were used.';
$string['privacy:metadata:assignfeedback_aipdf_usage:userid'] = 'The user who consumed credits.';
$string['privacy:metadata:lmslabs'] = 'To charge credits and generate AI feedback, the plugin sends data to the LMS Labs service (lms-labs.com), which passes AI requests to its AI provider.';
$string['privacy:metadata:lmslabs:pages'] = 'The number of PDF pages graded, used to charge credits.';
$string['privacy:metadata:lmslabs:prompt'] = 'The feedback text the teacher highlighted or wrote, with any assessment criteria, sent to generate AI feedback.';
$string['privacy:metadata:lmslabs:userid'] = 'The ID of the teacher who graded, sent with each credit charge.';
$string['privacy:metadata:lmslabs:username'] = 'The username of the teacher who graded, sent with each credit charge.';
$string['recovered'] = 'Recovered unsaved annotations';
$string['redo'] = 'Redo';
$string['rotate'] = 'Rotate';
$string['saved'] = 'Annotations saved';
$string['saving'] = 'Saving annotations...';


$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'Your AI Grader API Key from lms-labs.com (leave empty to use Central Config).';
$string['settings_siteid'] = 'Site ID';
$string['settings_siteid_desc'] = 'Your AI Grader Site ID from lms-labs.com (leave empty to use Central Config).';
$string['stamp'] = 'Stamp';
$string['stamp_correct'] = 'Correct';
$string['stamp_excellent'] = 'Excellent';
$string['stamp_incorrect'] = 'Incorrect';
$string['stamp_needswork'] = 'Needs work';
$string['strikethrough'] = 'Strikethrough';
$string['textbox'] = 'Text box';
$string['underline'] = 'Underline';


$string['undo'] = 'Undo';
$string['zoom_fit'] = 'Fit to width';
$string['zoom_in'] = 'Zoom in';
$string['zoom_out'] = 'Zoom out';
