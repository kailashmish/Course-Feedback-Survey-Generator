<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Event: bulk feedback rollout finished (audit log).
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_feedbackbulkrollout\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Logged after a rollout run completes (success path).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_rollout_completed extends \core\event\base {

    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->context = \context_system::instance();
    }

    public static function get_name(): string {
        return get_string('eventbulkrolloutcompleted', 'local_feedbackbulkrollout');
    }

    public function get_description(): string {
        $other = $this->other ?? [];
        $matched = (int)($other['matched'] ?? 0);
        $created = (int)($other['created'] ?? 0);
        $skipped = (int)($other['skipped'] ?? 0);
        $failed = (int)($other['failed'] ?? 0);
        $activity = s($other['activityname'] ?? '');
        return "User id {$this->userid} ran feedback bulk rollout for activity '{$activity}'. " .
            "Matched={$matched}, created={$created}, skipped={$skipped}, failed={$failed}.";
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/feedbackbulkrollout/index.php');
    }
}
