<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace assignfeedback_aipdf\privacy;

use core_privacy\local\metadata\collection;

/**
 * Tests for the AI PDF Grader privacy provider metadata.
 *
 * @package    assignfeedback_aipdf
 * @category   test
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assignfeedback_aipdf\privacy\provider
 */
final class provider_test extends \advanced_testcase {
    /**
     * Every metadata item and field has a language string, and the LMS Labs service is declared.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('assignfeedback_aipdf'));
        $sm = get_string_manager();
        $names = [];
        foreach ($collection->get_collection() as $item) {
            $names[] = $item->get_name();
            $this->assertTrue($sm->string_exists($item->get_summary(), 'assignfeedback_aipdf'), $item->get_summary());
            foreach ($item->get_privacy_fields() as $identifier) {
                $this->assertTrue($sm->string_exists($identifier, 'assignfeedback_aipdf'), $identifier);
            }
        }
        $this->assertContains('lmslabs', $names);
        $this->assertContains('assignfeedback_aipdf_usage', $names);
    }
}
