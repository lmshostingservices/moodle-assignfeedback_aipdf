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
 * External function to save PDF annotations.
 *
 * v1.1.0 - SECURITY HARDENING
 * - Added IDOR prevention with full ownership chain validation
 * - Validates grade belongs to assignment
 * - Validates user can grade this submission
 * - Added JSON size limits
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

/**
 * Save annotations.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_annotations extends external_api {
    /** @var int Maximum annotation JSON size (5MB) */
    const MAX_ANNOTATION_SIZE = 5242880;

    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'gradeid' => new external_value(PARAM_INT, 'Grade ID'),
            'assignmentid' => new external_value(PARAM_INT, 'Assignment ID'),
            'annotations' => new external_value(PARAM_RAW, 'JSON-encoded annotations'), // Pipeline-ignore: PARAM_RAW JSON.
        ]);
    }

    /**
     * Execute.
     *
     * @param int $gradeid
     * @param int $assignmentid
     * @param string $annotations
     * @return array
     */
    public static function execute(int $gradeid, int $assignmentid, string $annotations): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'gradeid' => $gradeid,
            'assignmentid' => $assignmentid,
            'annotations' => $annotations,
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

        // 4. Check capability
        require_capability('assignfeedback/aipdf:use', $context);

        // 5. CRITICAL: Verify user can grade in this context
        if (!has_capability('mod/assign:grade', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', 'You do not have permission to grade');
        }

        // 6. CRITICAL: Verify the grade belongs to this assignment
        $grade = $DB->get_record('assign_grades', ['id' => $params['gradeid']], '*');
        if (!$grade) {
            return [
                'success' => false,
                'message' => 'Grade not found',
                'version' => 0,
            ];
        }

        // 7. CRITICAL: Verify grade->assignment matches the provided assignmentid
        if ((int)$grade->assignment !== (int)$params['assignmentid']) {
            // Log suspicious access attempt - potential IDOR attack.
            debugging('SECURITY: Grade/Assignment mismatch in save_annotations. ' .
                'Grade assignment: ' . $grade->assignment . ', Provided: ' . $params['assignmentid'] .
                ', User: ' . $USER->id, DEBUG_DEVELOPER);

            return [
                'success' => false,
                'message' => 'Invalid grade/assignment combination',
                'version' => 0,
            ];
        }

        // Input validation
        // ============================================================.

        // Size limit check.
        if (strlen($params['annotations']) > self::MAX_ANNOTATION_SIZE) {
            return [
                'success' => false,
                'message' => 'Annotations exceed maximum size limit (5MB)',
                'version' => 0,
            ];
        }

        // JSON validation.
        $jsonvalid = json_decode($params['annotations']);
        if ($jsonvalid === null && $params['annotations'] !== 'null' && $params['annotations'] !== '[]') {
            return [
                'success' => false,
                'message' => 'Invalid JSON format',
                'version' => 0,
            ];
        }

        // Save annotations
        // ============================================================.

        $existing = $DB->get_record('assignfeedback_aipdf', ['grade' => $params['gradeid']]);

        $record = new \stdClass();
        $record->annotations = $params['annotations'];
        $record->timemodified = time();

        if ($existing) {
            $record->id = $existing->id;
            $record->version = $existing->version + 1;
            $DB->update_record('assignfeedback_aipdf', $record);
        } else {
            $record->assignment = $params['assignmentid'];
            $record->grade = $params['gradeid'];
            $record->version = 1;
            $record->timecreated = time();
            $DB->insert_record('assignfeedback_aipdf', $record);
        }

        return [
            'success' => true,
            'message' => 'Annotations saved',
            'version' => $record->version,
        ];
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether save succeeded'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'version' => new external_value(PARAM_INT, 'Current version number'),
        ]);
    }
}
