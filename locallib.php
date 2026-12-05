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
 * Helper functions for AI PDF Assignment Grader.
 *
 * @package    assignfeedback_aipdf
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The assignment module loads plugin classes from locallib.php; the class lives in lib.php.
require_once(__DIR__ . '/lib.php');

/**
 * Get AI configuration (Site ID and API Key).
 *
 * @return array ['siteid' => string, 'apikey' => string]
 */
function assignfeedback_aipdf_get_config() {
    global $CFG;

    // Explicitly include aiconfig lib.php if available.
    $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
    if (file_exists($aiconfiglib)) {
        require_once($aiconfiglib);
    }

    // Priority 1: Central Config (recommended for multi-plugin setups).
    $siteid = '';
    $apikey = '';
    if (function_exists('local_aiconfig_get_siteid')) {
        $siteid = trim(local_aiconfig_get_siteid() ?? '');
    }
    if (function_exists('local_aiconfig_get_apikey')) {
        $apikey = trim(local_aiconfig_get_apikey() ?? '');
    }

    // Priority 2: Plugin settings as fallback.
    if (empty($siteid)) {
        $siteid = trim(get_config('assignfeedback_aipdf', 'siteid') ?? '');
    }
    if (empty($apikey)) {
        $apikey = trim(get_config('assignfeedback_aipdf', 'apikey') ?? '');
    }

    return [
        'siteid' => $siteid,
        'apikey' => $apikey,
    ];
}

/**
 * Consume credits for PDF grading.
 *
 * @param int $pages Number of pages to consume credits for
 * @param array $metadata Additional metadata for the transaction
 * @return object Result with ok, credits, error fields
 */
function assignfeedback_aipdf_consume_credits($pages, $metadata = []) {
    global $USER;

    $config = assignfeedback_aipdf_get_config();

    if (empty($config['siteid']) || empty($config['apikey'])) {
        return (object)[
            'ok' => false,
            'error' => 'Plugin not configured',
            'credits' => 0,
        ];
    }

    $apiurl = 'https://lms-labs.com/api/consume-credit';

    $postdata = json_encode([
        'siteId' => $config['siteid'],
        'apiKey' => $config['apikey'],
        'amount' => $pages,
        'usageType' => 'pdf_grade',
        'metadata' => array_merge([
            'feature' => 'aipdf_grader',
            'pages' => $pages,
            'userid' => $USER->id,
            'username' => $USER->username,
        ], $metadata),
    ]);

    \core\session\manager::write_close();
    $curl = new \curl();
    $curl->setopt(['CURLOPT_TIMEOUT' => 15]);
    $curl->setHeader(['Content-Type: application/json']);
    $response = $curl->post($apiurl, $postdata);
    $httpcode = $curl->info['http_code'];

    if ($httpcode === 200) {
        $data = json_decode($response);
        if (!empty($data->ok)) {
            return (object)[
                'ok' => true,
                'credits' => $data->credits ?? 0,
                'error' => null,
            ];
        } else {
            return (object)[
                'ok' => false,
                'credits' => $data->credits ?? 0,
                'error' => $data->error ?? 'Failed to consume credits',
            ];
        }
    }

    return (object)[
        'ok' => false,
        'credits' => 0,
        'error' => 'API connection failed',
    ];
}

/**
 * Fetch current credit balance.
 *
 * @return object Result with ok, credits, error fields
 */
function assignfeedback_aipdf_fetch_credits() {
    $config = assignfeedback_aipdf_get_config();

    if (empty($config['siteid']) || empty($config['apikey'])) {
        return (object)[
            'ok' => false,
            'error' => 'Plugin not configured',
            'credits' => 0,
        ];
    }

    $curl = new curl();
    $resp = $curl->get('https://lms-labs.com/api/credits', [
        'siteId' => $config['siteid'],
        'apiKey' => $config['apikey'],
    ]);

    if ($resp === false) {
        return (object)['ok' => false, 'error' => 'Connection failed', 'credits' => 0];
    }

    $json = json_decode($resp);

    if ($json === null) {
        return (object)['ok' => false, 'error' => 'Invalid response', 'credits' => 0];
    }

    $credits = $json->credits ?? $json->balance ?? $json->creditsRemaining ?? 0;

    return (object)[
        'ok' => true,
        'credits' => $credits,
        'error' => null,
    ];
}

/**
 * Call AI API to generate feedback for highlighted text.
 *
 * @param string $text The highlighted text
 * @param string $context Additional context (rubric, criteria)
 * @param string $action The AI action (improve, align, summarize)
 * @return object Result with ok, feedback, error fields
 */
function assignfeedback_aipdf_ai_feedback($text, $context = '', $action = 'improve') {
    $config = assignfeedback_aipdf_get_config();

    if (empty($config['siteid']) || empty($config['apikey'])) {
        return (object)[
            'ok' => false,
            'error' => 'Plugin not configured',
            'feedback' => '',
        ];
    }

    $prompts = [
        'improve' => 'Improve this feedback comment to be clearer and more actionable for the student: ',
        'align' => 'Align this feedback to the assessment criteria and provide specific improvement suggestions: ',
        'summarize' => 'Summarize the key feedback points and suggest next learning steps: ',
        'student' => 'Rewrite this feedback in student-friendly, encouraging language: ',
    ];

    $prompt = ($prompts[$action] ?? $prompts['improve']) . $text;
    if (!empty($context)) {
        $prompt .= "\n\nContext/Criteria: " . $context;
    }

    $postdata = json_encode([
        'siteId' => $config['siteid'],
        'apiKey' => $config['apikey'],
        'prompt' => $prompt,
        'feature' => 'aipdf_feedback',
        'maxTokens' => 500,
    ]);

    \core\session\manager::write_close();
    $curl = new \curl();
    $curl->setopt(['CURLOPT_TIMEOUT' => 30]);
    $curl->setHeader(['Content-Type: application/json']);
    $response = $curl->post('https://lms-labs.com/api/ai/complete', $postdata);
    $httpcode = $curl->info['http_code'];

    if ($httpcode === 200) {
        $data = json_decode($response);
        if (!empty($data->ok) && !empty($data->text)) {
            return (object)[
                'ok' => true,
                'feedback' => $data->text,
                'error' => null,
            ];
        }
    }

    return (object)[
        'ok' => false,
        'feedback' => '',
        'error' => 'AI feedback generation failed',
    ];
}
