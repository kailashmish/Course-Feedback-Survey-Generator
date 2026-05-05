<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Privacy API implementation for local_feedbackbulkrollout.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_feedbackbulkrollout\privacy;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider for plugin metadata declaration.
 */
class provider implements \core_privacy\local\metadata\null_provider {

    /**
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
