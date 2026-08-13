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
 * Settings for AI PDF Assignment Grader.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$settings->add(new admin_setting_configcheckbox(
    'assignfeedback_aipdf/default',
    new lang_string('default', 'assignfeedback_aipdf'),
    new lang_string('default_help', 'assignfeedback_aipdf'),
    0
));

$centralConfigAvailable = function_exists('local_aiconfig_get_siteid');
$centralConfigNote = $centralConfigAvailable 
    ? '<div class="alert alert-info">Using Central Config (local_aiconfig). Leave fields empty to use shared credentials.</div>'
    : '<div class="alert alert-warning">Install AI Grader Central Config (local_aiconfig) for shared credential management.</div>';

$settings->add(new admin_setting_heading(
    'assignfeedback_aipdf/apiheading',
    'API Configuration',
    $centralConfigNote
));

$settings->add(new admin_setting_configtext(
    'assignfeedback_aipdf/siteid',
    new lang_string('settings_siteid', 'assignfeedback_aipdf'),
    new lang_string('settings_siteid_desc', 'assignfeedback_aipdf'),
    '',
    PARAM_TEXT
));

$settings->add(new admin_setting_configpasswordunmask(
    'assignfeedback_aipdf/apikey',
    new lang_string('settings_apikey', 'assignfeedback_aipdf'),
    new lang_string('settings_apikey_desc', 'assignfeedback_aipdf'),
    ''
));
