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
 * External services definitions for AI PDF Assignment Grader.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'assignfeedback_aipdf_save_annotations' => [
        'classname' => 'assignfeedback_aipdf\external\save_annotations',
        'methodname' => 'execute',
        'description' => 'Save PDF annotations',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/aipdf:use',
    ],
    'assignfeedback_aipdf_get_annotations' => [
        'classname' => 'assignfeedback_aipdf\external\get_annotations',
        'methodname' => 'execute',
        'description' => 'Get PDF annotations',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'assignfeedback/aipdf:view',
    ],
    'assignfeedback_aipdf_ai_feedback' => [
        'classname' => 'assignfeedback_aipdf\external\ai_feedback',
        'methodname' => 'execute',
        'description' => 'Generate AI feedback for selected text',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/aipdf:useai',
    ],
    'assignfeedback_aipdf_get_pdf' => [
        'classname' => 'assignfeedback_aipdf\external\get_pdf',
        'methodname' => 'execute',
        'description' => 'Get PDF file URL for viewing',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'assignfeedback/aipdf:use',
    ],
    'assignfeedback_aipdf_consume_credits' => [
        'classname' => 'assignfeedback_aipdf\external\consume_credits',
        'methodname' => 'execute',
        'description' => 'Consume credits for PDF grading',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/aipdf:use',
    ],
];
