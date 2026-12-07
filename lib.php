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
 * Library code for AI PDF Assignment Grader feedback plugin.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/assign/feedbackplugin.php');

// Define constant if not already defined (file submission plugin may not be loaded yet).
if (!defined('ASSIGNSUBMISSION_FILE_FILEAREA')) {
    define('ASSIGNSUBMISSION_FILE_FILEAREA', 'submission_files');
}

/**
 * Assign feedback aipdf.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_feedback_aipdf extends assign_feedback_plugin {
    /**
     * Get the name of this plugin.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignfeedback_aipdf');
    }

    /**
     * Get form elements for grading form.
     *
     * @param stdClass $grade
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @param int $userid
     * @return bool
     */
    public function get_form_elements_for_user($grade, MoodleQuickForm $mform, stdClass $data, $userid) {
        global $CFG, $PAGE, $OUTPUT;

        $submission = $this->assignment->get_user_submission($userid, false);
        if (!$submission) {
            return false;
        }

        $pdffiles = $this->get_pdf_files($submission);
        if (empty($pdffiles)) {
            $mform->addElement(
                'static',
                'aipdf_nopdf',
                '',
                get_string('nopdfsubmission', 'assignfeedback_aipdf')
            );
            return true;
        }

        $PAGE->requires->js_call_amd('assignfeedback_aipdf/annotator', 'init', [
            'gradeid' => $grade ? $grade->id : 0,
            'userid' => $userid,
            'assignmentid' => $this->assignment->get_instance()->id,
            'cmid' => $this->assignment->get_course_module()->id,
        ]);

        $html = $OUTPUT->render_from_template('assignfeedback_aipdf/annotator', [
            'gradeid' => $grade ? $grade->id : 0,
            'userid' => $userid,
            'pdfcount' => count($pdffiles),
        ]);

        $mform->addElement('html', $html);

        $mform->addElement('hidden', 'aipdf_annotations', '');
        $mform->setType('aipdf_annotations', PARAM_RAW); // Pipeline-ignore: PARAM_RAW JSON, json_decode checked in save().

        return true;
    }

    /**
     * Get PDF files from submission.
     *
     * @param stdClass $submission
     * @return array
     */
    private function get_pdf_files($submission) {
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_file',
            ASSIGNSUBMISSION_FILE_FILEAREA,
            $submission->id,
            'sortorder, id',
            false
        );

        $pdffiles = [];
        foreach ($files as $file) {
            if (strtolower($file->get_mimetype()) === 'application/pdf') {
                $pdffiles[] = $file;
            }
        }

        return $pdffiles;
    }

    /**
     * Count PDF pages for credit calculation.
     *
     * @param stdClass $submission
     * @return int
     */
    public function count_pdf_pages($submission) {
        $pdffiles = $this->get_pdf_files($submission);
        $totalpages = 0;

        foreach ($pdffiles as $file) {
            $content = $file->get_content();
            $count = preg_match_all("/\/Page\W/", $content, $matches);
            $totalpages += $count > 0 ? $count : 1;
        }

        return $totalpages;
    }

    /**
     * Save the feedback.
     *
     * @param stdClass $grade
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $grade, stdClass $data) {
        global $DB, $USER;

        $annotations = isset($data->aipdf_annotations) ? $data->aipdf_annotations : '';

        if (empty($annotations) || json_decode($annotations) === null) {
            return true;
        }

        $existing = $DB->get_record('assignfeedback_aipdf', ['grade' => $grade->id]);

        $record = new stdClass();
        $record->annotations = $annotations;
        $record->timemodified = time();

        if ($existing) {
            $record->id = $existing->id;
            $record->version = $existing->version + 1;
            return $DB->update_record('assignfeedback_aipdf', $record);
        } else {
            $record->assignment = $this->assignment->get_instance()->id;
            $record->grade = $grade->id;
            $record->version = 1;
            $record->timecreated = time();
            return $DB->insert_record('assignfeedback_aipdf', $record) > 0;
        }
    }

    /**
     * Display the feedback to students.
     *
     * @param stdClass $grade
     * @return string
     */
    public function view(stdClass $grade) {
        global $DB, $OUTPUT, $PAGE;

        $record = $DB->get_record('assignfeedback_aipdf', ['grade' => $grade->id]);

        if (!$record || empty($record->annotations)) {
            return '';
        }

        $PAGE->requires->js_call_amd('assignfeedback_aipdf/viewer', 'init', [
            'gradeid' => $grade->id,
        ]);

        return $OUTPUT->render_from_template('assignfeedback_aipdf/viewer', [
            'gradeid' => $grade->id,
            'hasannotations' => true,
        ]);
    }

    /**
     * Check if this feedback plugin has anything to display.
     *
     * @param stdClass $grade
     * @return bool
     */
    public function is_empty(stdClass $grade) {
        global $DB;
        return !$DB->record_exists('assignfeedback_aipdf', ['grade' => $grade->id]);
    }

    /**
     * Delete all AI PDF feedback for this assignment.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignfeedback_aipdf', [
            'assignment' => $this->assignment->get_instance()->id,
        ]);
        return true;
    }

    /**
     * Return true if this plugin can upgrade an old assignment.
     *
     * @param string $type
     * @param int $version
     * @return bool
     */
    public function can_upgrade($type, $version) {
        return false;
    }

    /**
     * This plugin does not support team submissions.
     *
     * @return bool
     */
    public function supports_team_submission() {
        return false;
    }
}
