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
 * Privacy Subsystem implementation for AI PDF Assignment Grader.
 *
 * v1.1.0 - COMPLETE GDPR IMPLEMENTATION
 * Implements all required privacy provider interfaces:
 * - get_contexts_for_userid
 * - export_user_data
 * - delete_data_for_user
 * - delete_data_for_all_users_in_context
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignfeedback_aipdf\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use mod_assign\privacy\assign_plugin_request_data;
use mod_assign\privacy\useridlist;

/**
 * Provider.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \mod_assign\privacy\assignfeedback_provider,
    \mod_assign\privacy\assignfeedback_user_provider {
    /**
     * Returns metadata about user data stored by this plugin.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('assignfeedback_aipdf', [
            'assignment' => 'privacy:metadata:assignfeedback_aipdf:assignment',
            'grade' => 'privacy:metadata:assignfeedback_aipdf:grade',
            'annotations' => 'privacy:metadata:assignfeedback_aipdf:annotations',
            'version' => 'privacy:metadata:assignfeedback_aipdf:version',
            'timecreated' => 'privacy:metadata:assignfeedback_aipdf:timecreated',
            'timemodified' => 'privacy:metadata:assignfeedback_aipdf:timemodified',
        ], 'privacy:metadata:assignfeedback_aipdf');

        $collection->add_database_table('assignfeedback_aipdf_usage', [
            'assignment' => 'privacy:metadata:assignfeedback_aipdf_usage:assignment',
            'grade' => 'privacy:metadata:assignfeedback_aipdf_usage:grade',
            'userid' => 'privacy:metadata:assignfeedback_aipdf_usage:userid',
            'pages' => 'privacy:metadata:assignfeedback_aipdf_usage:pages',
            'credits' => 'privacy:metadata:assignfeedback_aipdf_usage:credits',
            'aiactions' => 'privacy:metadata:assignfeedback_aipdf_usage:aiactions',
            'timecreated' => 'privacy:metadata:assignfeedback_aipdf_usage:timecreated',
        ], 'privacy:metadata:assignfeedback_aipdf_usage');

        $collection->add_external_location_link('lmslabs', [
            'userid' => 'privacy:metadata:lmslabs:userid',
            'username' => 'privacy:metadata:lmslabs:username',
            'pages' => 'privacy:metadata:lmslabs:pages',
            'prompt' => 'privacy:metadata:lmslabs:prompt',
        ], 'privacy:metadata:lmslabs');

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist The contextlist containing the list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Users who have usage records (graders).
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                  JOIN {assign} a ON a.id = cm.instance
                  JOIN {assignfeedback_aipdf_usage} u ON u.assignment = a.id
                 WHERE u.userid = :userid";

        $params = [
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ];

        $contextlist->add_from_sql($sql, $params);

        // Users who have received feedback (students via assign_grades).
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                  JOIN {assign} a ON a.id = cm.instance
                  JOIN {assign_grades} g ON g.assignment = a.id
                  JOIN {assignfeedback_aipdf} f ON f.grade = g.id
                 WHERE g.userid = :userid";

        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        // Get users who have usage records (graders).
        $sql = "SELECT u.userid
                  FROM {assignfeedback_aipdf_usage} u
                  JOIN {assign} a ON a.id = u.assignment
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                 WHERE cm.id = :cmid";

        $params = ['cmid' => $context->instanceid];
        $userlist->add_from_sql('userid', $sql, $params);

        // Get users who have received feedback (students).
        $sql = "SELECT g.userid
                  FROM {assignfeedback_aipdf} f
                  JOIN {assign_grades} g ON g.id = f.grade
                  JOIN {assign} a ON a.id = g.assignment
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, $params);
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('assign', $context->instanceid, 0, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }

            // Export usage data (for graders).
            $usagerecords = $DB->get_records('assignfeedback_aipdf_usage', [
                'assignment' => $cm->instance,
                'userid' => $user->id,
            ]);

            if ($usagerecords) {
                $usagedata = [];
                foreach ($usagerecords as $record) {
                    $usagedata[] = [
                        'pages' => $record->pages,
                        'credits' => $record->credits,
                        'aiactions' => $record->aiactions,
                        'timecreated' => transform::datetime($record->timecreated),
                    ];
                }
                writer::with_context($context)->export_data(
                    ['AI PDF Grader', 'Usage'],
                    (object)['usage' => $usagedata]
                );
            }

            // Export feedback data (for students who received feedback).
            $sql = "SELECT f.*, g.userid as studentid
                      FROM {assignfeedback_aipdf} f
                      JOIN {assign_grades} g ON g.id = f.grade
                     WHERE f.assignment = :assignment AND g.userid = :userid";

            $feedbackrecords = $DB->get_records_sql($sql, [
                'assignment' => $cm->instance,
                'userid' => $user->id,
            ]);

            if ($feedbackrecords) {
                foreach ($feedbackrecords as $record) {
                    $feedbackdata = [
                        'annotations' => $record->annotations,
                        'version' => $record->version,
                        'timecreated' => transform::datetime($record->timecreated),
                        'timemodified' => transform::datetime($record->timemodified),
                    ];
                    writer::with_context($context)->export_data(
                        ['AI PDF Grader', 'Feedback', 'Grade ' . $record->grade],
                        (object)$feedbackdata
                    );
                }
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('assign', $context->instanceid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }

        // Delete all usage records for this assignment.
        $DB->delete_records('assignfeedback_aipdf_usage', ['assignment' => $cm->instance]);

        // Delete all feedback records for this assignment.
        $DB->delete_records('assignfeedback_aipdf', ['assignment' => $cm->instance]);
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user information to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('assign', $context->instanceid, 0, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }

            // Delete usage records for this user.
            $DB->delete_records('assignfeedback_aipdf_usage', [
                'assignment' => $cm->instance,
                'userid' => $user->id,
            ]);

            // Delete feedback records for grades belonging to this user.
            $sql = "DELETE FROM {assignfeedback_aipdf}
                     WHERE grade IN (
                         SELECT g.id FROM {assign_grades} g
                          WHERE g.assignment = :assignment AND g.userid = :userid
                     )";
            $DB->execute($sql, [
                'assignment' => $cm->instance,
                'userid' => $user->id,
            ]);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();

        if ($context->contextlevel !== CONTEXT_MODULE || empty($userids)) {
            return;
        }

        $cm = get_coursemodule_from_id('assign', $context->instanceid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }

        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        // Delete usage records.
        $params = ['assignment' => $cm->instance] + $userparams;
        $DB->delete_records_select(
            'assignfeedback_aipdf_usage',
            "assignment = :assignment AND userid $usersql",
            $params
        );

        // Delete feedback records for grades belonging to these users.
        $sql = "DELETE FROM {assignfeedback_aipdf}
                 WHERE grade IN (
                     SELECT g.id FROM {assign_grades} g
                      WHERE g.assignment = :assignment AND g.userid $usersql
                 )";
        $DB->execute($sql, $params);
    }

    // Mod_assign assignfeedback_provider methods
    // ========================================.

    /**
     * Export feedback data for a specific grade.
     *
     * @param assign_plugin_request_data $exportdata Data used to determine what to export.
     */
    public static function export_feedback_user_data(assign_plugin_request_data $exportdata) {
        global $DB;

        $grade = $exportdata->get_pluginobject();
        $record = $DB->get_record('assignfeedback_aipdf', ['grade' => $grade->id]);

        if ($record) {
            $data = (object)[
                'annotations' => $record->annotations,
                'version' => $record->version,
                'timecreated' => transform::datetime($record->timecreated),
                'timemodified' => transform::datetime($record->timemodified),
            ];

            writer::with_context($exportdata->get_context())
                ->export_data(['AI PDF Feedback'], $data);
        }
    }

    /**
     * Delete all feedback for the specified context.
     *
     * @param assign_plugin_request_data $deletedata Data to determine what to delete.
     */
    public static function delete_feedback_for_context(assign_plugin_request_data $deletedata) {
        global $DB;

        $assignid = $deletedata->get_assign()->get_instance()->id;
        $DB->delete_records('assignfeedback_aipdf', ['assignment' => $assignid]);
        $DB->delete_records('assignfeedback_aipdf_usage', ['assignment' => $assignid]);
    }

    /**
     * Delete all feedback for a specific grade.
     *
     * @param assign_plugin_request_data $deletedata Data to determine what to delete.
     */
    public static function delete_feedback_for_grade(assign_plugin_request_data $deletedata) {
        global $DB;

        $grade = $deletedata->get_pluginobject();
        $DB->delete_records('assignfeedback_aipdf', ['grade' => $grade->id]);
    }

    /**
     * Delete feedback for multiple grades.
     *
     * @param assign_plugin_request_data $deletedata Data to determine what to delete.
     */
    public static function delete_feedback_for_grades(assign_plugin_request_data $deletedata) {
        global $DB;

        $grades = $deletedata->get_grades();
        foreach ($grades as $grade) {
            $DB->delete_records('assignfeedback_aipdf', ['grade' => $grade->id]);
        }
    }

    /**
     * Get user IDs from context for assignfeedback.
     *
     * @param userlist $userlist The userlist to add users to.
     */
    public static function get_userids_from_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof \context_module) {
            return;
        }

        // Get graders who have usage records.
        $sql = "SELECT u.userid
                  FROM {assignfeedback_aipdf_usage} u
                  JOIN {assign} a ON a.id = u.assignment
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, ['cmid' => $context->instanceid]);
    }

    /**
     * Add the assignment contexts where this user used AI PDF Grader as a grader.
     *
     * Students' feedback is found by mod_assign through assign_grades, so only graders are added here.
     *
     * @param int $userid The user ID.
     * @param contextlist $contextlist The context list to add to.
     */
    public static function get_context_for_userid_within_feedback(int $userid, contextlist $contextlist) {
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                  JOIN {assignfeedback_aipdf_usage} u ON u.assignment = cm.instance
                 WHERE u.userid = :userid";
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_MODULE, 'userid' => $userid]);
    }

    /**
     * Students are linked to feedback through assign_grades, which mod_assign already handles.
     *
     * @param useridlist $useridlist The user ID list.
     */
    public static function get_student_user_ids(useridlist $useridlist) {
        // Nothing to add: annotations are keyed by grade, not by student.
    }
}
