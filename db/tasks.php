<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Scheduled task definitions.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => '\local_feedbackbulkrollout\task\week9_rollout_task',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '2',
        'day' => '*',
        'dayofweek' => '1',
        'month' => '*',
    ],
];
