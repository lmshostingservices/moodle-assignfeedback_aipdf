# Changelog

## 1.1.13 - 2026-12-05

- First release on the LMS Labs store. Now supported on Moodle 4.5 to 5.3 (was 4.0 to 4.5).
- Fixed: any assignment with this plugin installed failed to open with "Class assign_feedback_aipdf not found". Moodle loads assignment feedback plugins from locallib.php, which now loads the class.
- Moodle's code checker and PHPDoc checker now pass with no errors or warnings: comments, docblocks and variable names tidied, long lines wrapped. No change to what teachers or students see.
- Added Moodle Plugin CI on GitHub, run on Moodle 4.5, 5.2 and 5.3 with PostgreSQL and MariaDB.
- Tested on Moodle 4.5, 5.2 and 5.3. Nothing to do after upgrading.

