<?php
// This file is part of Moodle - http://moodle.org/

/**
 * CLI script for local_feedbackbulkrollout.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/local/feedbackbulkrollout/classes/cli_runner.php');

\local_feedbackbulkrollout\cli_runner::main();
