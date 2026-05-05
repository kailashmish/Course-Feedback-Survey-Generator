<?php
// This file is part of Moodle - http://moodle.org/

namespace local_feedbackbulkrollout\task;

defined('MOODLE_INTERNAL') || die();

use local_feedbackbulkrollout\rollout_service;

/**
 * Scheduled rollout task using plugin defaults.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class week9_rollout_task extends \core\task\scheduled_task {

    /**
     * @return string
     */
    public function get_name(): string {
        return get_string('task_week9rollout', 'local_feedbackbulkrollout');
    }

    /**
     * Execute scheduled rollout using saved defaults.
     */
    public function execute(): void {
        $config = get_config('local_feedbackbulkrollout');
        $name = trim((string)($config->defaultname ?? ''));
        $sourceid = (int)($config->defaultsourcefeedbackid ?? 0);

        if ($name === '' || $sourceid <= 0) {
            mtrace('local_feedbackbulkrollout: task skipped (missing defaultname/defaultsourcefeedbackid setting).');
            return;
        }

        $options = [
            'name' => $name,
            'sourcefeedbackid' => $sourceid,
            'weeknumber' => (int)($config->targetweeknumber ?? 9),
            'allactivecourses' => 1,
            'dryrun' => 1,
        ];

        $result = rollout_service::execute($options);
        foreach ($result['lines'] as $line) {
            mtrace('local_feedbackbulkrollout: ' . $line);
        }
    }
}
