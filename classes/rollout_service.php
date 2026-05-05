<?php
// This file is part of Moodle - http://moodle.org/

namespace local_feedbackbulkrollout;

use core_text;
use Throwable;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/modinfolib.php');
require_once($CFG->dirroot . '/mod/feedback/lib.php');

/**
 * Bulk create Feedback activities and optionally clone questions from a template.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rollout_service {

    /**
     * Execute rollout from option array (same shape as CLI get_params).
     *
     * @param array $options
     * @return array{success:bool, error?:string, matched:int, created:int, skipped:int, failed:int,
     *              templatecopied:int, templatecopyfailed:int, lines:string[]}
     */
    public static function execute(array $options): array {
        global $DB;

        $lines = [];
        $config = get_config('local_feedbackbulkrollout');

        $nameraw = trim((string)($options['name'] ?? ''));
        if ($nameraw === '') {
            $nameraw = trim((string)($config->defaultname ?? ''));
        }
        if ($nameraw === '') {
            return self::fail(get_string('error_noname', 'local_feedbackbulkrollout'));
        }
        if (core_text::strlen($nameraw) > 255) {
            return self::fail(get_string('error_nametoolong', 'local_feedbackbulkrollout'));
        }

        try {
            $courseids = self::parse_int_list($options['courseids'] ?? null);
            $categoryids = self::parse_int_list($options['categoryids'] ?? null);
        } catch (\Throwable $e) {
            return self::fail($e->getMessage());
        }
        $multiple = (int)($options['multiple'] ?? 0);
        $publishstats = (int)($options['publishstats'] ?? 0);
        $visible = (int)($options['visible'] ?? 1);
        $completiononsubmit = (int)($options['completiononsubmit'] ?? 1);
        $sourcefeedbackid = (int)($options['sourcefeedbackid'] ?? 0);
        if ($sourcefeedbackid <= 0) {
            $sourcefeedbackid = (int)($config->defaultsourcefeedbackid ?? 0);
        }
        $dryrun = !empty($options['dryrun']);
        $weeknumber = (int)($options['weeknumber'] ?? ($config->targetweeknumber ?? 9));
        if ($weeknumber < 1 || $weeknumber > 16) {
            $weeknumber = 9;
        }
        $sectionkeywordcustom = trim((string)($options['sectionkeywordcustom'] ?? ''));

        if (!in_array($multiple, [0, 1], true) ||
            !in_array($publishstats, [0, 1], true) ||
            !in_array($visible, [0, 1], true) ||
            !in_array($completiononsubmit, [0, 1], true)) {
            return self::fail('multiple, publishstats, visible, and completiononsubmit must be 0 or 1.');
        }

        $anonymousraw = core_text::strtolower(trim((string)($options['anonymous'] ?? 'yes')));
        if (!in_array($anonymousraw, ['yes', 'no'], true)) {
            return self::fail("anonymous must be 'yes' or 'no'.");
        }
        $anonymous = $anonymousraw === 'yes' ? FEEDBACK_ANONYMOUS_YES : FEEDBACK_ANONYMOUS_NO;

        try {
            $timeopen = self::parse_time_arg($options['timeopen'] ?? null, 'timeopen');
            $timeclose = self::parse_time_arg($options['timeclose'] ?? null, 'timeclose');
            $openweekdayparsed = self::parse_weekday_arg($options['openweekday'] ?? 'mon', 'openweekday');
            $closeweekdayparsed = self::parse_weekday_arg($options['closeweekday'] ?? 'mon', 'closeweekday');
        } catch (\Throwable $e) {
            return self::fail($e->getMessage());
        }

        if (($timeopen === 0 || $timeclose === 0) && !empty($options['termstart']) && !empty($options['openweek'])) {
            $termstart = strtotime((string)$options['termstart']);
            if ($termstart === false) {
                return self::fail("Invalid termstart '{$options['termstart']}'.");
            }
            $openweek = (int)$options['openweek'];
            $closeweekraw = $options['closeweek'] ?? null;
            $closeweek = ($closeweekraw === null || $closeweekraw === '')
                ? ($openweek + 1)
                : (int)$closeweekraw;
            if ($openweek < 1 || $closeweek < 1) {
                return self::fail('openweek and closeweek must be 1 or greater.');
            }

            $openweekday = $openweekdayparsed;
            $closeweekday = $closeweekdayparsed;

            $termmonday = strtotime('monday this week', $termstart);
            if ($termmonday === false) {
                return self::fail('Failed to calculate term baseline week.');
            }
            if ($timeopen === 0) {
                $timeopen = strtotime(
                    '+' . ($openweek - 1) . ' weeks +' . ($openweekday - 1) . ' days',
                    $termmonday
                );
            }
            if ($timeclose === 0) {
                $timeclose = strtotime(
                    '+' . ($closeweek - 1) . ' weeks +' . ($closeweekday - 1) . ' days 23:59:59',
                    $termmonday
                );
            }
        }

        if ($timeopen && $timeclose && $timeclose <= $timeopen) {
            return self::fail('timeclose must be later than timeopen.');
        }

        $params = [];
        $wheresql = ["c.id <> :siteid"];
        $params['siteid'] = SITEID;
        $wheresql[] = "c.visible = :visiblecourse";
        $params['visiblecourse'] = 1;
        $wheresql[] = "(c.enddate = 0 OR c.enddate > :nowts)";
        $params['nowts'] = time();
        $allowallactive = !empty($options['allactivecourses']);

        if ($courseids) {
            [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
            $wheresql[] = "c.id {$insql}";
            $params += $inparams;
        }

        if ($categoryids) {
            [$catsql, $catparams] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED, 'cat');
            $wheresql[] = "c.category {$catsql}";
            $params += $catparams;
        }

        $patterntext = trim((string)($options['pattern'] ?? ''));
        if ($patterntext !== '') {
            $wheresql[] = $DB->sql_like('LOWER(c.shortname)', ':patternshort', false, false) .
                ' OR ' . $DB->sql_like('LOWER(c.fullname)', ':patternfull', false, false);
            $likepattern = '%' . core_text::strtolower($patterntext) . '%';
            $params['patternshort'] = $likepattern;
            $params['patternfull'] = $likepattern;
        }

        if (!$allowallactive && !$courseids && !$categoryids && $patterntext === '') {
            return self::fail(get_string('error_nocoursefilter', 'local_feedbackbulkrollout'));
        }

        $sql = "SELECT c.id, c.shortname, c.fullname, c.category
                  FROM {course} c
                 WHERE " . implode(' AND ', array_map(static function ($where) {
                    if (strpos($where, ' OR ') !== false) {
                        return '(' . $where . ')';
                    }
                    return $where;
                }, $wheresql)) . "
              ORDER BY c.id";

        $courses = $DB->get_records_sql($sql, $params);
        $matched = count($courses);
        if (!$courses) {
            $lines[] = 'No matching courses found.';
            self::log_rollout_completed_event($nameraw, 0, 0, 0, 0);
            return [
                'success' => true,
                'matched' => 0,
                'created' => 0,
                'skipped' => 0,
                'failed' => 0,
                'templatecopied' => 0,
                'templatecopyfailed' => 0,
                'lines' => $lines,
            ];
        }

        $feedbackmodule = $DB->get_record('modules', ['name' => 'feedback'], '*', MUST_EXIST);
        $sourcetemplate = null;
        if ($sourcefeedbackid > 0) {
            $sourcefeedback = $DB->get_record('feedback', ['id' => $sourcefeedbackid], '*', MUST_EXIST);
            $templatename = 'tmp_bulk_rollout_' . time() . '_' . random_int(1000, 9999);
            if (!feedback_save_as_template($sourcefeedback, $templatename, 0)) {
                return self::fail(
                    "Failed to build template from source feedback id {$sourcefeedbackid}. Ensure it has questions."
                );
            }
            $sourcetemplate = $DB->get_record(
                'feedback_template',
                ['course' => $sourcefeedback->course, 'name' => $templatename],
                '*',
                MUST_EXIST
            );
        }

        $created = 0;
        $skipped = 0;
        $failed = 0;
        $templatecopied = 0;
        $templatecopyfailed = 0;

        $name = $nameraw;
        $intro = (string)($options['intro'] ?? '');
        if (core_text::strlen($intro) > 65535) {
            return self::fail(get_string('error_introtoobig', 'local_feedbackbulkrollout'));
        }

        $lines[] = 'Matched courses: ' . $matched;
        if ($dryrun) {
            $lines[] = 'Create mode: DRY RUN (no database changes).';
        } else {
            $lines[] = 'Create mode: writing changes.';
        }
        if ($sectionkeywordcustom !== '') {
            $lines[] = "Section target: custom keyword '{$sectionkeywordcustom}'.";
        } else {
            $lines[] = "Section target: week {$weeknumber}.";
        }

        foreach ($courses as $course) {
            $section = self::resolve_section_number($course, $weeknumber, $sectionkeywordcustom);
            if ($section === null) {
                $skipped++;
                if ($sectionkeywordcustom !== '') {
                    $lines[] = "[SKIP] Course {$course->id} ({$course->shortname}): no section matched custom keyword '{$sectionkeywordcustom}'.";
                } else {
                    $lines[] = "[SKIP] Course {$course->id} ({$course->shortname}): no section matched week {$weeknumber}.";
                }
                continue;
            }

            $existing = $DB->record_exists_sql(
                "SELECT 1
                   FROM {course_modules} cm
                   JOIN {feedback} f ON f.id = cm.instance
                  WHERE cm.course = :courseid
                    AND cm.module = :moduleid
                    AND f.name = :feedbackname",
                [
                    'courseid' => $course->id,
                    'moduleid' => $feedbackmodule->id,
                    'feedbackname' => $name,
                ]
            );

            if ($existing) {
                $skipped++;
                $lines[] = "[SKIP] Course {$course->id} ({$course->shortname}): feedback '{$name}' already exists.";
                continue;
            }

            if ($dryrun) {
                $created++;
                $lines[] = "[DRYRUN] Would create feedback in course {$course->id} ({$course->shortname}) in section {$section}.";
                continue;
            }

            try {
                [$module, $context, $cw, $cm, $data] = prepare_new_moduleinfo_data($course, 'feedback', $section);
                unset($context, $cw, $cm);

                $data->name = $name;
                $data->intro = $intro;
                $data->introformat = FORMAT_HTML;
                $data->visible = $visible;

                $data->anonymous = $anonymous;
                $data->email_notification = 0;
                $data->multiple_submit = $multiple;
                $data->autonumbering = 0;
                $data->site_after_submit = '';
                $data->page_after_submit = '';
                $data->page_after_submitformat = FORMAT_HTML;
                $data->page_after_submit_editor = ['itemid' => false];
                $data->publish_stats = $publishstats;
                $data->timeopen = $timeopen;
                $data->timeclose = $timeclose;
                $data->completionsubmit = $completiononsubmit;

                if ($completiononsubmit === 1) {
                    $data->completion = COMPLETION_TRACKING_AUTOMATIC;
                    $data->completionview = COMPLETION_VIEW_NOT_REQUIRED;
                } else {
                    $data->completion = COMPLETION_TRACKING_NONE;
                }

                $createdcm = add_moduleinfo($data, $course);
                $lines[] = "[OK] Created feedback in course {$course->id} ({$course->shortname}), cmid {$createdcm->coursemodule}.";
                if ($sourcetemplate) {
                    try {
                        $targetfeedback = $DB->get_record('feedback', ['id' => $createdcm->instance], '*', MUST_EXIST);
                        feedback_items_from_template($targetfeedback, $sourcetemplate->id, true);
                        $templatecopied++;
                        $lines[] = "[OK] Copied template items to feedback id {$targetfeedback->id} in course {$course->id}.";
                    } catch (Throwable $e) {
                        $templatecopyfailed++;
                        $lines[] = "[ERROR] Template copy failed in course {$course->id}: {$e->getMessage()}";
                    }
                }
                $created++;
            } catch (Throwable $e) {
                $failed++;
                $lines[] = "[ERROR] Course {$course->id} ({$course->shortname}): {$e->getMessage()}";
            }
        }

        if ($sourcetemplate) {
            feedback_delete_template($sourcetemplate);
        }

        $lines[] = '';
        $lines[] = "Done. created={$created}, skipped={$skipped}, failed={$failed}, " .
            "templatecopied={$templatecopied}, templatecopyfailed={$templatecopyfailed}.";

        self::log_rollout_completed_event($name, $matched, $created, $skipped, $failed);

        return [
            'success' => true,
            'matched' => $matched,
            'created' => $created,
            'skipped' => $skipped,
            'failed' => $failed,
            'templatecopied' => $templatecopied,
            'templatecopyfailed' => $templatecopyfailed,
            'lines' => $lines,
        ];
    }

    /**
     * Write standard log event for auditors (web + CLI as current user).
     *
     * @param string $activityname
     * @param int $matched
     * @param int $created
     * @param int $skipped
     * @param int $failed
     */
    private static function log_rollout_completed_event(
        string $activityname,
        int $matched,
        int $created,
        int $skipped,
        int $failed
    ): void {
        global $USER;

        $userid = 0;
        if (isset($USER) && !empty($USER->id)) {
            $userid = (int)$USER->id;
        } else {
            $admin = get_admin();
            if ($admin && !empty($admin->id)) {
                $userid = (int)$admin->id;
            }
        }

        $event = \local_feedbackbulkrollout\event\bulk_rollout_completed::create([
            'userid' => $userid,
            'other' => [
                'matched' => $matched,
                'created' => $created,
                'skipped' => $skipped,
                'failed' => $failed,
                'activityname' => core_text::substr($activityname, 0, 200),
            ],
        ]);
        $event->trigger();
    }

    /**
     * @param string $message
     * @return array
     */
    private static function fail(string $message): array {
        return [
            'success' => false,
            'error' => $message,
            'matched' => 0,
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
            'templatecopied' => 0,
            'templatecopyfailed' => 0,
            'lines' => [$message],
        ];
    }

    /**
     * @param string|null $raw
     * @return int[]
     */
    public static function parse_int_list(?string $raw): array {
        if (empty($raw)) {
            return [];
        }

        $parts = preg_split('/\s*,\s*/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) {
            return [];
        }

        $out = [];
        foreach ($parts as $part) {
            if (!ctype_digit($part)) {
                throw new \RuntimeException("Invalid integer list value '{$part}'.");
            }
            $out[] = (int)$part;
        }
        return array_values(array_unique($out));
    }

    /**
     * @param string|null $raw
     * @param string $argname
     * @return int
     */
    public static function parse_time_arg(?string $raw, string $argname): int {
        if ($raw === null || $raw === '') {
            return 0;
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            throw new \RuntimeException("Invalid {$argname} datetime '{$raw}'.");
        }
        return $ts;
    }

    /**
     * @param string|null $raw
     * @param string $argname
     * @return int
     */
    public static function parse_weekday_arg(?string $raw, string $argname): int {
        $value = core_text::strtolower(trim((string)$raw));
        $map = [
            'mon' => 1, 'monday' => 1,
            'tue' => 2, 'tuesday' => 2,
            'wed' => 3, 'wednesday' => 3,
            'thu' => 4, 'thursday' => 4,
            'fri' => 5, 'friday' => 5,
            'sat' => 6, 'saturday' => 6,
            'sun' => 7, 'sunday' => 7,
        ];
        if (!isset($map[$value])) {
            throw new \RuntimeException("Invalid {$argname} '{$raw}'. Use mon..sun.");
        }
        return $map[$value];
    }

    /**
     * Resolve a section number in the course by display name match.
     *
     * @param \stdClass $course
     * @param string $sectionnamepart
     * @return int|null
     */
    private static function resolve_section_number(\stdClass $course, int $weeknumber, string $customkeyword = ''): ?int {
        $modinfo = get_fast_modinfo($course);
        $needle = core_text::strtolower(trim($customkeyword));
        if ($needle !== '') {
            foreach ($modinfo->get_section_info_all() as $sectioninfo) {
                $displayname = get_section_name($course, $sectioninfo);
                if ($displayname === null) {
                    continue;
                }
                if (strpos(core_text::strtolower($displayname), $needle) !== false) {
                    return (int)$sectioninfo->section;
                }
            }
            return null;
        }

        $weekwords = [
            1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six',
            7 => 'seven', 8 => 'eight', 9 => 'nine', 10 => 'ten', 11 => 'eleven', 12 => 'twelve',
            13 => 'thirteen', 14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen',
        ];
        $weeknumericneedle = 'week ' . $weeknumber;
        $weekwordneedle = 'week ' . ($weekwords[$weeknumber] ?? '');

        foreach ($modinfo->get_section_info_all() as $sectioninfo) {
            $displayname = get_section_name($course, $sectioninfo);
            if ($displayname === null) {
                continue;
            }
            $normalised = core_text::strtolower($displayname);
            if (strpos($normalised, $weeknumericneedle) !== false) {
                return (int)$sectioninfo->section;
            }
            if ($weekwordneedle !== 'week ' && strpos($normalised, $weekwordneedle) !== false) {
                return (int)$sectioninfo->section;
            }
        }

        foreach ($modinfo->get_section_info_all() as $sectioninfo) {
            if ((int)$sectioninfo->section === $weeknumber) {
                return (int)$sectioninfo->section;
            }
        }

        return null;
    }
}
