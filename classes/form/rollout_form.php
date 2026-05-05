<?php
// This file is part of Moodle - http://moodle.org/

namespace local_feedbackbulkrollout\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once(__DIR__ . '/../rollout_service.php');

/**
 * Rollout parameters form.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rollout_form extends \moodleform {

    public function definition(): void {
        /** @var \MoodleQuickForm $mform */
        $mform = $this->_form;
        $config = get_config('local_feedbackbulkrollout');

        $mform->addElement('header', 'hdr_activity', get_string('form_section_activity', 'local_feedbackbulkrollout'));

        $mform->addElement('text', 'name', get_string('field_name', 'local_feedbackbulkrollout'), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', 'moodle', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'name', 'local_feedbackbulkrollout');
        if (!empty($config->defaultname)) {
            $mform->setDefault('name', (string)$config->defaultname);
        }

        $mform->addElement('textarea', 'intro', get_string('field_intro', 'local_feedbackbulkrollout'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('intro', PARAM_TEXT);

        $mform->addElement('text', 'pattern', get_string('field_pattern', 'local_feedbackbulkrollout'), [
            'size' => 40,
            'maxlength' => 255,
        ]);
        $mform->setType('pattern', PARAM_TEXT);
        $mform->addHelpButton('pattern', 'pattern', 'local_feedbackbulkrollout');

        $weeknumberoptions = [];
        for ($i = 1; $i <= 16; $i++) {
            $weeknumberoptions[(string)$i] = 'Week ' . $i;
        }
        $mform->addElement('select', 'weeknumber', get_string('weeknumber', 'local_feedbackbulkrollout'), $weeknumberoptions);
        $mform->setType('weeknumber', PARAM_INT);
        $mform->setDefault('weeknumber', (int)($config->targetweeknumber ?? 9));
        $mform->addHelpButton('weeknumber', 'weeknumber', 'local_feedbackbulkrollout');
        $mform->addElement('text', 'sectionkeywordcustom', get_string('sectionkeywordcustom', 'local_feedbackbulkrollout'), [
            'size' => 40,
            'maxlength' => 100,
        ]);
        $mform->setType('sectionkeywordcustom', PARAM_TEXT);
        $mform->addHelpButton('sectionkeywordcustom', 'sectionkeywordcustom', 'local_feedbackbulkrollout');

        $mform->addElement('advcheckbox', 'allactivecourses', get_string('field_allactivecourses', 'local_feedbackbulkrollout'));
        $mform->setType('allactivecourses', PARAM_INT);
        $mform->setDefault('allactivecourses', 1);
        $mform->addHelpButton('allactivecourses', 'allactivecourses', 'local_feedbackbulkrollout');

        $mform->addElement('advcheckbox', 'dryrun', get_string('field_dryrun', 'local_feedbackbulkrollout'));
        $mform->setType('dryrun', PARAM_INT);
        $mform->setDefault('dryrun', 1);
        $mform->addHelpButton('dryrun', 'dryrun', 'local_feedbackbulkrollout');

        $mform->addElement('header', 'hdr_template', get_string('form_section_template', 'local_feedbackbulkrollout'));

        $sourcefeedbackoptions = self::get_source_feedback_options();
        $mform->addElement(
            'select',
            'sourcefeedbackid',
            get_string('field_sourcefeedbackid', 'local_feedbackbulkrollout'),
            $sourcefeedbackoptions
        );
        $mform->setType('sourcefeedbackid', PARAM_INT);
        $defaultsourcefeedbackid = (int)($config->defaultsourcefeedbackid ?? 0);
        if (!isset($sourcefeedbackoptions[$defaultsourcefeedbackid])) {
            $defaultsourcefeedbackid = 0;
        }
        $mform->setDefault('sourcefeedbackid', $defaultsourcefeedbackid);
        $mform->addHelpButton('sourcefeedbackid', 'sourcefeedbackid', 'local_feedbackbulkrollout');
        $mform->addRule('sourcefeedbackid', null, 'required', null, 'client');
        if (count($sourcefeedbackoptions) === 1) {
            $mform->addElement('static', 'sourcefeedbackhint', '', get_string('sourcefeedback_noneavailable', 'local_feedbackbulkrollout'));
        }

        $mform->addElement('hidden', 'anonymous', 'yes');
        $mform->setType('anonymous', PARAM_ALPHA);
        $mform->addElement('hidden', 'multiple', 0);
        $mform->setType('multiple', PARAM_INT);
        $mform->addElement('hidden', 'publishstats', 0);
        $mform->setType('publishstats', PARAM_INT);
        $mform->addElement('hidden', 'visible', 1);
        $mform->setType('visible', PARAM_INT);
        $mform->addElement('hidden', 'completiononsubmit', 1);
        $mform->setType('completiononsubmit', PARAM_INT);

        $this->add_action_buttons(true, get_string('run', 'local_feedbackbulkrollout'));
    }

    public function validation($data, $files): array {
        $errors = [];

        $name = trim((string)($data['name'] ?? ''));
        if ($name !== '' && \core_text::strlen($name) > 255) {
            $errors['name'] = get_string('error_nametoolong', 'local_feedbackbulkrollout');
        }

        $intro = (string)($data['intro'] ?? '');
        if (\core_text::strlen($intro) > 65535) {
            $errors['intro'] = get_string('error_introtoobig', 'local_feedbackbulkrollout');
        }
        if ((int)($data['sourcefeedbackid'] ?? 0) <= 0) {
            $errors['sourcefeedbackid'] = get_string('error_invalidsourcefeedbackid', 'local_feedbackbulkrollout');
        }
        if (empty($data['allactivecourses']) && trim((string)($data['pattern'] ?? '')) === '') {
            $errors['pattern'] = get_string('error_needtargetfilter', 'local_feedbackbulkrollout');
        }
        return $errors;
    }

    /**
     * Build source Feedback select options (only surveys that already have questions).
     *
     * @return array<int, string>
     */
    private static function get_source_feedback_options(): array {
        global $DB;

        $options = [0 => '-- ' . get_string('sourcefeedbackid', 'local_feedbackbulkrollout') . ' --'];
        $records = $DB->get_records_sql(
            "SELECT f.id, f.name, c.shortname
               FROM {feedback} f
               JOIN {course} c ON c.id = f.course
              WHERE EXISTS (
                    SELECT 1
                      FROM {feedback_item} fi
                     WHERE fi.feedback = f.id
               )
           ORDER BY c.shortname, f.name, f.id"
        );

        foreach ($records as $record) {
            $label = '#' . $record->id . ' - ' . format_string($record->name) . ' (' . format_string($record->shortname) . ')';
            $options[(int)$record->id] = $label;
        }

        return $options;
    }
}
