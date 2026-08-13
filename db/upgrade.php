<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_assignfeedback_aipdf_upgrade($oldversion) {
    if ($oldversion < 2026072300) {
        upgrade_plugin_savepoint(true, 2026072300, 'assignfeedback', 'aipdf');
    }
    return true;
}
