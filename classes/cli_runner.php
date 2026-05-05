<?php
// This file is part of Moodle - http://moodle.org/

namespace local_feedbackbulkrollout;

defined('MOODLE_INTERNAL') || die();

/**
 * CLI entry for bulk rollout.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cli_runner {

    /**
     * Main CLI routine (call after config.php and clilib).
     */
    public static function main(): void {
        global $CFG;

        require_once($CFG->libdir . '/clilib.php');
        require_once($CFG->dirroot . '/local/feedbackbulkrollout/classes/rollout_service.php');

        $admin = get_admin();
        if (!$admin) {
            cli_error('No admin user found. Cannot continue.');
        }
        \core\session\manager::set_user($admin);

        list($options, $unrecognized) = cli_get_params(
            [
                'name' => null,
                'intro' => '',
                'pattern' => null,
                'courseids' => null,
                'categoryids' => null,
                'weeknumber' => 9,
                'sectionkeywordcustom' => null,
                'timeopen' => null,
                'timeclose' => null,
                'anonymous' => 'yes',
                'multiple' => 0,
                'publishstats' => 0,
                'visible' => 1,
                'completiononsubmit' => 1,
                'sourcefeedbackid' => 0,
                'allactivecourses' => 0,
                'dryrun' => 1,
                'termstart' => null,
                'openweek' => null,
                'openweekday' => 'mon',
                'closeweek' => null,
                'closeweekday' => 'mon',
                'help' => false,
            ],
            [
                'h' => 'help',
            ]
        );

        if ($options['help'] || !empty($unrecognized)) {
            echo self::help_text();
            exit(0);
        }

        $result = rollout_service::execute($options);
        foreach ($result['lines'] as $line) {
            if (strpos($line, '[ERROR]') === 0) {
                cli_problem($line);
            } else {
                cli_writeln($line);
            }
        }

        if (!$result['success']) {
            exit(1);
        }
        exit(0);
    }

    /**
     * @return string
     */
    public static function help_text(): string {
        return "Bulk create Feedback activities in matching courses (local_feedbackbulkrollout).

Required:
--name=\"End of Course Survey\"         Optional if default survey name is set in plugin settings.

Course targeting (use at least one, unless allactivecourses=1):
--pattern=\"Fall2026\"                  Match course shortname OR fullname (case-insensitive).
--courseids=\"12,45,91\"                Only these course IDs.
--categoryids=\"3,8\"                   Only courses in these categories.
--allactivecourses=1                    Target all active courses (visible and not ended).

Optional settings:
--intro=\"Please complete this survey.\"
--weeknumber=9                         Target week number for placement.
--sectionkeywordcustom=\"2 May - 8 May\" Optional exact section keyword override.
--timeopen=\"2026-10-01 00:00:00\"
--timeclose=\"2026-11-01 23:59:59\"
--anonymous=yes|no
--multiple=0|1
--publishstats=0|1
--visible=0|1
--completiononsubmit=0|1
--sourcefeedbackid=123                Clone questions from this feedback activity.
                                      Optional if default source feedback ID is set in plugin settings.
--dryrun=1                            Preview only (no changes). Set 0 to create activities.

Optional auto-date (if timeopen/timeclose not fully set):
--termstart=\"2026-08-24\"
--openweek=9
--openweekday=mon
--closeweek=10
--closeweekday=mon

Also available: Site admin > Local plugins > Feedback bulk rollout (web form + URL query params).
Placement rule order: custom keyword match (if provided), Week N text match, then section number N fallback.

Example:
php local/feedbackbulkrollout/cli/rollout.php \\
  --pattern=\"Fall2026\" \\
  --termstart=\"2026-08-24\" \\
  --openweek=9
";
    }
}
