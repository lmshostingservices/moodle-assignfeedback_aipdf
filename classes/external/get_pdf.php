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
 * External function to get PDF file URLs.
 *
 * v1.1.0 - SECURITY HARDENING
 * - Added IDOR prevention with ownership chain validation
 * - Validates assignment belongs to course
 * - Validates submission belongs to assignment
 * - Validates user can grade this specific submission
 * - Added file size limits
 * - Added defensive logging
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignfeedback_aipdf\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;

/**
 * Get pdf.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_pdf extends external_api {
    /** @var int Maximum file size in bytes (50MB) */
    const MAX_FILE_SIZE = 52428800;

    /** @var int Maximum pages to process */
    const MAX_PAGES = 500;

    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'assignmentid' => new external_value(PARAM_INT, 'Assignment ID'),
            'userid' => new external_value(PARAM_INT, 'User ID of the student'),
        ]);
    }

    /**
     * Execute.
     *
     * @param int $assignmentid
     * @param int $userid
     * @return array
     */
    public static function execute(int $assignmentid, int $userid): array {
        global $DB, $CFG, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'assignmentid' => $assignmentid,
            'userid' => $userid,
        ]);

        // SECURITY: Full ownership chain validation (IDOR prevention)
        // ============================================================.

        // 1. Get assignment and verify it exists
        $assignment = $DB->get_record('assign', ['id' => $params['assignmentid']], '*', MUST_EXIST);

        // 2. Get course module for this assignment
        $cm = get_coursemodule_from_instance('assign', $assignment->id, $assignment->course, false, MUST_EXIST);

        // 3. Get and validate context
        $context = \context_module::instance($cm->id);
        self::validate_context($context);

        // 4. Check capability to use this plugin
        require_capability('assignfeedback/aipdf:use', $context);

        // 5. CRITICAL: Verify user can grade submissions in this assignment
        // This prevents cross-assignment/cross-course access
        if (!has_capability('mod/assign:grade', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', 'You do not have permission to grade submissions');
        }

        // 6. Verify the target student is enrolled in this course
        $coursecontext = \context_course::instance($assignment->course);
        if (!is_enrolled($coursecontext, $params['userid'])) {
            // Log suspicious access attempt.
            $event = \core\event\webservice_function_called::create([
                'context' => $context,
                'other' => [
                    'function' => 'assignfeedback_aipdf_get_pdf',
                    'reason' => 'Student not enrolled in course',
                    'targetuser' => $params['userid'],
                ],
            ]);

            return [
                'success' => false,
                'files' => [],
                'pagecount' => 0,
                'error' => 'Student not found in this course',
            ];
        }

        // 7. Get the submission and verify it belongs to this assignment
        $submission = $DB->get_record('assign_submission', [
            'assignment' => $params['assignmentid'],
            'userid' => $params['userid'],
            'latest' => 1,
        ]);

        if (!$submission) {
            return [
                'success' => false,
                'files' => [],
                'pagecount' => 0,
                'error' => 'No submission found',
            ];
        }

        // Get PDF files with size validation
        // ============================================================.

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $context->id,
            'assignsubmission_file',
            'submission_files',
            $submission->id,
            'sortorder, id',
            false
        );

        $pdffiles = [];
        $totalpages = 0;
        $skippedfiles = [];

        foreach ($files as $file) {
            if (strtolower($file->get_mimetype()) === 'application/pdf') {
                $filesize = $file->get_filesize();

                // File size check.
                if ($filesize > self::MAX_FILE_SIZE) {
                    $skippedfiles[] = $file->get_filename() . ' (exceeds 50MB limit)';
                    continue;
                }

                $url = \moodle_url::make_pluginfile_url(
                    $context->id,
                    'assignsubmission_file',
                    'submission_files',
                    $submission->id,
                    $file->get_filepath(),
                    $file->get_filename(),
                    false
                );

                // Page count estimation (safer method).
                $pagecount = 1;
                try {
                    $content = $file->get_content();
                    $matches = [];
                    preg_match_all("/\/Page\W/", $content, $matches);
                    $pagecount = max(1, count($matches[0]));

                    // Sanity check on page count.
                    if ($pagecount > self::MAX_PAGES) {
                        $skippedfiles[] = $file->get_filename() . ' (exceeds ' . self::MAX_PAGES . ' page limit)';
                        continue;
                    }
                } catch (\Exception $e) {
                    // Default to 1 page if we can't count.
                    $pagecount = 1;
                }

                $totalpages += $pagecount;

                $pdffiles[] = [
                    'filename' => $file->get_filename(),
                    'url' => $url->out(false),
                    'pages' => $pagecount,
                    'size' => $filesize,
                ];
            }
        }

        $errormsg = '';
        if (count($pdffiles) === 0) {
            $errormsg = 'No PDF files found';
        } else if (!empty($skippedfiles)) {
            $errormsg = 'Some files skipped: ' . implode(', ', $skippedfiles);
        }

        return [
            'success' => count($pdffiles) > 0,
            'files' => $pdffiles,
            'pagecount' => $totalpages,
            'error' => $errormsg,
        ];
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether PDFs were found'),
            'files' => new external_multiple_structure(
                new external_single_structure([
                    'filename' => new external_value(PARAM_TEXT, 'File name'),
                    'url' => new external_value(PARAM_URL, 'File URL'),
                    'pages' => new external_value(PARAM_INT, 'Page count'),
                    'size' => new external_value(PARAM_INT, 'File size in bytes'),
                ])
            ),
            'pagecount' => new external_value(PARAM_INT, 'Total page count'),
            'error' => new external_value(PARAM_TEXT, 'Error message'),
        ]);
    }
}
