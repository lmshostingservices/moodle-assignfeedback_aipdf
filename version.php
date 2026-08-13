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
 * Version information for AI PDF Assignment Grader.
 * 
 * v1.1.3: Central Config priority fix - CRITICAL: Fixed class not found error
 * - ASSIGNSUBMISSION_FILE_FILEAREA constant now defined locally if not available
 * - Fixes fatal error when file submission plugin not loaded first
 *
 * v1.1.1 - Folder name fix for Moodle installation
 * - ZIP now contains 'aipdf' folder (not 'assignfeedback_aipdf')
 * - Moodle feedback plugins must be installed to /mod/assign/feedback/{pluginname}/
 *
 * v1.1.0 - ChatGPT Security Audit Implementation
 * - Full GDPR Privacy Provider (get_contexts_for_userid, export_user_data, delete_data)
 * - IDOR Prevention on all external API endpoints
 * - File size limits (50MB max)
 * - Rate limiting on credit consumption
 * - Idempotency protection against double-charging
 * - Input validation and size limits
 * - Upgrade scaffolding for future changes
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'assignfeedback_aipdf';
$plugin->version   = 2026072300;
$plugin->requires  = 2022041900;   // Moodle 4.0+ (tested)
$plugin->supported = [400, 405];   // Moodle 4.0 to 4.5 (verified compatible)
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.1.12'; // FIX-CURL-BATCH: locallib.php switched from raw curl_init() to Moodle \curl wrapper + write_close(). No DB schema changes. Savepoint 2026051200503.
