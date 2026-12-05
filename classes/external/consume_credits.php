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
 * External function to consume credits for PDF grading.
 *
 * v1.1.0 - SECURITY HARDENING
 * - Added IDOR prevention with full ownership chain validation
 * - Added idempotency check to prevent double-charging
 * - Added rate limiting per user
 * - Added page count validation
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignfeedback_aipdf\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/mod/assign/feedback/aipdf/locallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

/**
 * Consume credits.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class consume_credits extends external_api {
    /** @var int Maximum pages per request */
    const MAX_PAGES = 500;

    /** @var int Rate limit: max requests per minute per user */
    const RATE_LIMIT_PER_MINUTE = 10;

    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'assignmentid' => new external_value(PARAM_INT, 'Assignment ID'),
            'gradeid' => new external_value(PARAM_INT, 'Grade ID'),
            'pages' => new external_value(PARAM_INT, 'Number of PDF pages'),
        ]);
    }

    /**
     * Execute.
     *
     * @param int $assignmentid
     * @param int $gradeid
     * @param int $pages
     * @return array
     */
    public static function execute(int $assignmentid, int $gradeid, int $pages): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'assignmentid' => $assignmentid,
            'gradeid' => $gradeid,
            'pages' => $pages,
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

        // 6. Verify grade exists and belongs to this assignment
        $grade = $DB->get_record('assign_grades', ['id' => $params['gradeid']], '*');
        if (!$grade || (int)$grade->assignment !== (int)$params['assignmentid']) {
            return [
                'success' => false,
                'message' => 'Invalid grade/assignment combination',
                'credits_remaining' => 0,
                'credits_consumed' => 0,
            ];
        }

        // Input validation
        // ============================================================.

        // Page count validation.
        if ($params['pages'] < 1) {
            return [
                'success' => false,
                'message' => 'Invalid page count',
                'credits_remaining' => 0,
                'credits_consumed' => 0,
            ];
        }

        if ($params['pages'] > self::MAX_PAGES) {
            return [
                'success' => false,
                'message' => 'Page count exceeds maximum (' . self::MAX_PAGES . ')',
                'credits_remaining' => 0,
                'credits_consumed' => 0,
            ];
        }

        // Rate limiting
        // ============================================================.

        $oneminuteago = time() - 60;
        $recentrequests = $DB->count_records_select(
            'assignfeedback_aipdf_usage',
            'userid = :userid AND timecreated > :since',
            ['userid' => $USER->id, 'since' => $oneminuteago]
        );

        if ($recentrequests >= self::RATE_LIMIT_PER_MINUTE) {
            return [
                'success' => false,
                'message' => 'Rate limit exceeded. Please wait before trying again.',
                'credits_remaining' => 0,
                'credits_consumed' => 0,
            ];
        }

        // Idempotency check - prevent double charging
        // ============================================================.

        $existingusage = $DB->get_record('assignfeedback_aipdf_usage', [
            'grade' => $params['gradeid'],
            'userid' => $USER->id,
        ]);

        if ($existingusage) {
            // Already charged for this grade - return success without re-charging.
            return [
                'success' => true,
                'message' => 'Already processed (idempotent)',
                'credits_remaining' => 0, // Would need to fetch from API.
                'credits_consumed' => $existingusage->credits,
            ];
        }

        // SESSION LOCK: Release before the external credit-consumption API call.
        \core\session\manager::write_close();

        // Consume credits
        // ============================================================.

        $credits = max(1, $params['pages']);

        $result = assignfeedback_aipdf_consume_credits($credits, [
            'assignmentid' => $params['assignmentid'],
            'gradeid' => $params['gradeid'],
            'pages' => $params['pages'],
        ]);

        if ($result->ok) {
            // Record usage.
            $usage = new \stdClass();
            $usage->assignment = $params['assignmentid'];
            $usage->grade = $params['gradeid'];
            $usage->userid = $USER->id;
            $usage->pages = $params['pages'];
            $usage->credits = $credits;
            $usage->aiactions = 0;
            $usage->timecreated = time();

            try {
                $DB->insert_record('assignfeedback_aipdf_usage', $usage);
            } catch (\dml_exception $e) {
                // Log but don't fail - credits already consumed.
                debugging('Failed to record usage: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return [
            'success' => $result->ok,
            'message' => $result->ok ? 'Credits consumed' : ($result->error ?? 'Failed to consume credits'),
            'credits_remaining' => $result->credits ?? 0,
            'credits_consumed' => $credits,
        ];
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether consumption succeeded'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'credits_remaining' => new external_value(PARAM_INT, 'Remaining credits'),
            'credits_consumed' => new external_value(PARAM_INT, 'Credits consumed'),
        ]);
    }
}
