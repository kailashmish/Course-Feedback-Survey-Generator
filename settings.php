<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Admin navigation entry.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $ADMIN, $hassiteconfig;

$ADMIN->add('localplugins', new admin_externalpage(
    'local_feedbackbulkrollout_rollout',
    get_string('pluginname', 'local_feedbackbulkrollout'),
    new moodle_url('/local/feedbackbulkrollout/index.php'),
    'local/feedbackbulkrollout:execute'
));
