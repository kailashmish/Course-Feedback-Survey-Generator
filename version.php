<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Plugin version.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin = new stdClass();

$plugin->version   = 2026042900;
$plugin->requires  = 2022112800;        // Moodle 4.1.0 (MOODLE_401_STABLE) minimum.
$plugin->component = 'local_feedbackbulkrollout';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0 (Moodle 4.1+)';
