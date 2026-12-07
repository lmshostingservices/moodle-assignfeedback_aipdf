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
 * External function to get PDF annotations.
 *
 * v1.1.0 - SECURITY HARDENING
 * - Added IDOR prevention with full ownership chain validation
 * - Validates grade belongs to assignment
 * - Separate paths for teachers (view any) vs students (view own)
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
 * Get annotations.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_annotations extends external_api {
    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'gradeid' => new external_value(PARAM_INT, 'Grade ID'),
            'assignmentid' => new external_value(PARAM_INT, 'Assignment ID'),
        ]);
    }

    /**
     * Execute.
     *
     * @param int $gradeid
     * @param int $assignmentid
     * @return array
     */
    public static function execute(int $gradeid, int $assignmentid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'gradeid' => $gradeid,
            'assignmentid' => $assignmentid,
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

        // 4. Check view capability
        require_capability('assignfeedback/aipdf:view', $context);

        // 5. Get the grade record
        $grade = $DB->get_record('assign_grades', ['id' => $params['gradeid']], '*');
        if (!$grade) {
            return [
                'success' => false,
                'annotations' => '[]',
                'version' => 0,
            ];
        }

        // 6. CRITICAL: Verify grade belongs to this assignment
        if ((int)$grade->assignment !== (int)$params['assignmentid']) {
            debugging('SECURITY: Grade/Assignment mismatch in get_annotations. ' .
                'Grade assignment: ' . $grade->assignment . ', Provided: ' . $params['assignmentid'] .
                ', User: ' . $USER->id, DEBUG_DEVELOPER);

            return [
                'success' => false,
                'annotations' => '[]',
                'version' => 0,
            ];
        }

        // 7. Access control: Teachers can view any, students can only view their own
        $cangrade = has_capability('mod/assign:grade', $context);
        $isowngrade = ((int)$grade->userid === (int)$USER->id);

        if (!$cangrade && !$isowngrade) {
            // Student trying to view another student's annotations.
            debugging('SECURITY: User ' . $USER->id . ' attempted to view annotations for user ' .
                $grade->userid . ' in assignment ' . $params['assignmentid'], DEBUG_DEVELOPER);

            return [
                'success' => false,
                'annotations' => '[]',
                'version' => 0,
            ];
        }

        // Fetch annotations
        // ============================================================.

        $record = $DB->get_record('assignfeedback_aipdf', ['grade' => $params['gradeid']]);

        if ($record) {
            return [
                'success' => true,
                'annotations' => $record->annotations,
                'version' => (int)$record->version,
            ];
        }

        return [
            'success' => true,
            'annotations' => '[]',
            'version' => 0,
        ];
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether fetch succeeded'),
            'annotations' => new external_value(PARAM_RAW, 'JSON-encoded annotations'), // Pipeline-ignore: PARAM_RAW JSON blob.
            'version' => new external_value(PARAM_INT, 'Current version number'),
        ]);
    }
}
