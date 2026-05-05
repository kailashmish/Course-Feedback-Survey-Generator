<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Language strings.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Course Feedback Survey Generator';
$string['feedbackbulkrollout:execute'] = 'Run feedback bulk rollout';
$string['heading'] = 'Course Feedback Survey Generator';
$string['intro_lead'] = 'This tool creates one new Feedback survey in a target week/section for matching courses. It can copy questions from your master source Feedback, skips courses where the same survey name already exists, and supports dry-run preview before writing changes.';
$string['intro_steps'] = 'How to run it';
$string['intro_step_1'] = 'Give the new survey a name (and optional description).';
$string['intro_step_2'] = 'Choose a target week number (or enter a custom week/section keyword) and optionally narrow courses with a name filter.';
$string['intro_step_3'] = 'Choose the master Feedback survey to copy questions from, then run dry-run first and execute when ready.';
$string['intro_bookmark'] = 'Advanced: you can bookmark this page with URL parameters to prefill the form (same names as the fields below).';

$string['run'] = 'Create surveys on active courses';
$string['result'] = 'What happened';
$string['result_summary'] = 'Matched {$a->matched} course(s). Created {$a->created}, skipped {$a->skipped}, failed {$a->failed}.';
$string['result_success'] = 'Rollout finished.';
$string['result_log'] = 'Full log';
$string['matched'] = 'Matched courses';
$string['lines'] = 'Log';

$string['form_section_activity'] = '1. New survey (Feedback activity)';
$string['form_section_template'] = '2. Source survey';

$string['field_name'] = 'Survey / activity name';
$string['field_intro'] = 'Description shown to students (optional)';
$string['field_pattern'] = 'Course name filter (optional)';
$string['pattern'] = 'Course name filter';
$string['pattern_help'] = 'Optional text filter applied to course shortname/fullname. Leave blank to target all active courses (if enabled below).';
$string['weeknumber'] = 'Target week number';
$string['weeknumber_help'] = 'Primary placement selector. The rollout tries section names like "Week N", then falls back to section position N if needed.';
$string['sectionkeywordcustom'] = 'Custom week/section keyword (optional)';
$string['sectionkeywordcustom_help'] = 'Optional override. If filled, this value is used instead of the dropdown selection.';
$string['field_sourcefeedbackid'] = 'Copy questions from this Feedback';
$string['sourcefeedback_noneavailable'] = 'No source Feedback with questions is currently available. Create questions in a Feedback activity first, then reload this page.';
$string['field_allactivecourses'] = 'Target all active courses';
$string['allactivecourses_help'] = 'When enabled, all active courses are eligible. If disabled, you must provide a course name filter.';
$string['field_dryrun'] = 'Dry run (preview only, no changes)';
$string['dryrun_help'] = 'When enabled, the tool reports what would be created, but does not create any activities.';

$string['name'] = 'Survey name';
$string['name_help'] = 'This becomes the Feedback activity name in each course. If a course already has a Feedback with exactly this name, that course is skipped so nothing is overwritten.';

$string['sourcefeedbackid'] = 'Copy questions from another Feedback';
$string['sourcefeedbackid_help'] = 'Select a Feedback activity that already has your questions. Those questions are copied into each new survey; each course still gets its own separate activity.';
$string['task_week9rollout'] = 'Week 9 feedback rollout';
$string['settings_defaultname'] = 'Default survey name';
$string['settings_defaultname_desc'] = 'Used to prefill the rollout form and scheduled task.';
$string['settings_defaultsourcefeedbackid'] = 'Default source Feedback ID';
$string['settings_defaultsourcefeedbackid_desc'] = 'Used to prefill the rollout form and scheduled task.';
$string['settings_targetsectionkeyword'] = 'Section keyword for placement';
$string['settings_targetsectionkeyword_desc'] = 'The rollout places created Feedback activities in the first section whose display name contains this text (case-insensitive).';
$string['settings_targetweeknumber'] = 'Default target week number';
$string['settings_targetweeknumber_desc'] = 'Default week number used for placement in web form and CLI unless overridden.';

$string['error_noname'] = 'Please enter a name for the new survey.';
$string['error_nametoolong'] = 'Activity name must be 255 characters or fewer.';
$string['error_introtoobig'] = 'Intro text is too long.';
$string['error_invalidsourcefeedbackid'] = 'Please enter a valid source Feedback ID greater than 0.';
$string['error_nocoursefilter'] = 'Please provide a course name filter or enable "Target all active courses".';
$string['error_needtargetfilter'] = 'Disable "Target all active courses" only if you provide a course name filter.';
$string['error_plugin'] = 'Plugin is not installed correctly.';

$string['privacy:metadata'] = 'This plugin does not store personal data. It creates standard Feedback module instances and standard Moodle log events when a rollout is run.';

$string['eventbulkrolloutcompleted'] = 'Feedback bulk rollout completed';
