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
 * External function to generate AI feedback.
 *
 * v1.1.0 - SECURITY HARDENING
 * - Added input size limits
 * - Added timeout handling
 * - Added rate limiting
 * - Improved error handling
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
 * Ai feedback.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_feedback extends external_api {
    /** @var int Maximum text length for AI processing */
    const MAX_TEXT_LENGTH = 50000;

    /** @var int Maximum context length */
    const MAX_CONTEXT_LENGTH = 10000;

    /** @var int Rate limit: max AI requests per minute per user */
    const RATE_LIMIT_PER_MINUTE = 20;

    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'assignmentid' => new external_value(PARAM_INT, 'Assignment ID'),
            'text' => new external_value(PARAM_TEXT, 'Selected text or comment'),
            'context' => new external_value(PARAM_TEXT, 'Additional context (rubric, criteria)', VALUE_DEFAULT, ''),
            'action' => new external_value(PARAM_ALPHA, 'AI action type', VALUE_DEFAULT, 'improve'),
        ]);
    }

    /**
     * Execute.
     *
     * @param int $assignmentid
     * @param string $text
     * @param string $context
     * @param string $action
     * @return array
     */
    public static function execute(int $assignmentid, string $text, string $context = '', string $action = 'improve'): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'assignmentid' => $assignmentid,
            'text' => $text,
            'context' => $context,
            'action' => $action,
        ]);

        // SECURITY: Context validation
        // ============================================================.

        // 1. Get assignment and verify it exists
        $assignment = $DB->get_record('assign', ['id' => $params['assignmentid']], '*', MUST_EXIST);

        // 2. Get course module for this assignment
        $cm = get_coursemodule_from_instance('assign', $assignment->id, $assignment->course, false, MUST_EXIST);

        // 3. Get and validate context
        $modulecontext = \context_module::instance($cm->id);
        self::validate_context($modulecontext);

        // 4. Check AI capability
        require_capability('assignfeedback/aipdf:useai', $modulecontext);

        // Input validation
        // ============================================================.

        // Text length validation.
        if (strlen($params['text']) > self::MAX_TEXT_LENGTH) {
            return [
                'success' => false,
                'feedback' => '',
                'error' => 'Text exceeds maximum length (' . self::MAX_TEXT_LENGTH . ' characters)',
            ];
        }

        if (strlen($params['context']) > self::MAX_CONTEXT_LENGTH) {
            return [
                'success' => false,
                'feedback' => '',
                'error' => 'Context exceeds maximum length (' . self::MAX_CONTEXT_LENGTH . ' characters)',
            ];
        }

        // Empty text check.
        if (empty(trim($params['text']))) {
            return [
                'success' => false,
                'feedback' => '',
                'error' => 'Text cannot be empty',
            ];
        }

        // Action validation.
        $validactions = ['improve', 'align', 'summarize', 'student'];
        $action = in_array($params['action'], $validactions) ? $params['action'] : 'improve';

        // Rate limiting (simple in-memory tracking)
        // ============================================================.

        // Use cache for rate limiting if available.
        $cache = \cache::make('assignfeedback_aipdf', 'ratelimit');
        if ($cache) {
            $cachekey = 'ai_requests_' . $USER->id;
            $requests = $cache->get($cachekey);

            if ($requests === false) {
                $requests = ['count' => 0, 'reset' => time() + 60];
            }

            // Reset if minute has passed.
            if (time() > $requests['reset']) {
                $requests = ['count' => 0, 'reset' => time() + 60];
            }

            if ($requests['count'] >= self::RATE_LIMIT_PER_MINUTE) {
                return [
                    'success' => false,
                    'feedback' => '',
                    'error' => 'Rate limit exceeded. Please wait before trying again.',
                ];
            }

            $requests['count']++;
            $cache->set($cachekey, $requests);
        }

        // SESSION LOCK: Release before the OpenAI API call (can take several seconds).
        \core\session\manager::write_close();

        // Call AI service
        // ============================================================.

        try {
            $result = assignfeedback_aipdf_ai_feedback($params['text'], $params['context'], $action);

            return [
                'success' => $result->ok,
                'feedback' => $result->feedback ?? '',
                'error' => $result->error ?? '',
            ];
        } catch (\Exception $e) {
            // Log the error for debugging.
            debugging('AI Feedback error: ' . $e->getMessage(), DEBUG_DEVELOPER);

            return [
                'success' => false,
                'feedback' => '',
                'error' => 'AI service temporarily unavailable. Please try again.',
            ];
        }
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether AI generation succeeded'),
            'feedback' => new external_value(PARAM_TEXT, 'Generated feedback text'),
            'error' => new external_value(PARAM_TEXT, 'Error message if failed'),
        ]);
    }
}
