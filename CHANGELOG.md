# Changelog

## 1.1.16 - 2026-12-07

- Security: AI suggestions are now returned as plain text, so markup in an AI reply can no longer run in the teacher's browser. The selected text and rubric context sent for a suggestion are read as plain text too.
- Annotations that are not valid JSON are no longer saved with the grade.
- Nothing to do after upgrading.

## 1.1.15 - 2026-12-07

- README now describes the plugin, its requirements and installation, as the lms-labs.com store requires. No change to how the plugin works.

## 1.1.14 - 2026-12-05

- Privacy: the plugin now declares in Moodle's privacy registry that it sends the grading teacher's user ID and username, page counts and the feedback text used for AI requests to the LMS Labs service (lms-labs.com).
- Privacy: added the missing descriptions for every stored field, so Site administration > Users > Privacy and policies > Plugin privacy registry no longer shows missing-string errors for this plugin.
- Fixed: the privacy provider was missing two methods Moodle requires, so any data request or deletion that reached this plugin stopped with a fatal error.
- Added a PHPUnit test for the privacy metadata. Nothing to do after upgrading.

## 1.1.13 - 2026-12-05

- First release on the LMS Labs store. Now supported on Moodle 4.5 to 5.3 (was 4.0 to 4.5).
- Fixed: any assignment with this plugin installed failed to open with "Class assign_feedback_aipdf not found". Moodle loads assignment feedback plugins from locallib.php, which now loads the class.
- Moodle's code checker and PHPDoc checker now pass with no errors or warnings: comments, docblocks and variable names tidied, long lines wrapped. No change to what teachers or students see.
- Added Moodle Plugin CI on GitHub, run on Moodle 4.5, 5.2 and 5.3 with PostgreSQL and MariaDB.
- Tested on Moodle 4.5, 5.2 and 5.3. Nothing to do after upgrading.

