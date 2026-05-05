<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Web UI + URL query parameter prefill for feedback bulk rollout.
 *
 * @package    local_feedbackbulkrollout
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/feedbackbulkrollout/classes/rollout_service.php');
require_once($CFG->dirroot . '/local/feedbackbulkrollout/classes/form/rollout_form.php');

global $PAGE, $OUTPUT;

$url = new \moodle_url('/local/feedbackbulkrollout/index.php');
admin_externalpage_setup('local_feedbackbulkrollout_rollout', '', null, $url);
$PAGE->set_title(get_string('pluginname', 'local_feedbackbulkrollout'));
$PAGE->set_heading(get_string('heading', 'local_feedbackbulkrollout'));

$form = new \local_feedbackbulkrollout\form\rollout_form();

// Prefill from URL query (same field names as the form) for bookmarks / quicklaunch links.
$prefill = [];
$urlparams = [
    'name' => PARAM_TEXT,
    'intro' => PARAM_TEXT,
    'pattern' => PARAM_TEXT,
    'weeknumber' => PARAM_INT,
    'sectionkeywordcustom' => PARAM_TEXT,
    'sectionkeyword' => PARAM_TEXT,
    'sourcefeedbackid' => PARAM_INT,
    'dryrun' => PARAM_INT,
    'allactivecourses' => PARAM_INT,
];
foreach ($urlparams as $key => $type) {
    $v = optional_param($key, null, $type);
    if ($v !== null && $v !== '') {
        $prefill[$key] = $v;
    }
}
if ($prefill) {
    $form->set_data((object) $prefill);
}

$result = null;
if ($form->is_cancelled()) {
    redirect(new \moodle_url('/'));
} else if ($fromform = $form->get_data()) {
    $options = (array) $fromform;
    $options['allactivecourses'] = !empty($options['allactivecourses']) ? 1 : 0;
    $options['dryrun'] = !empty($options['dryrun']) ? 1 : 0;
    $options['weeknumber'] = (int)($options['weeknumber'] ?? 9);
    $options['sectionkeywordcustom'] = trim((string)($options['sectionkeywordcustom'] ?? ''));
    set_config('defaultname', trim((string)$options['name']), 'local_feedbackbulkrollout');
    set_config('defaultsourcefeedbackid', (int)($options['sourcefeedbackid'] ?? 0), 'local_feedbackbulkrollout');
    $result = \local_feedbackbulkrollout\rollout_service::execute($options);
}

echo $OUTPUT->header();

$steps = [
    get_string('intro_step_1', 'local_feedbackbulkrollout'),
    get_string('intro_step_2', 'local_feedbackbulkrollout'),
    get_string('intro_step_3', 'local_feedbackbulkrollout'),
];
$introbody = \html_writer::tag('p', get_string('intro_lead', 'local_feedbackbulkrollout'));
$introbody .= \html_writer::tag('p', get_string('intro_steps', 'local_feedbackbulkrollout') . ':');
$introbody .= \html_writer::alist($steps, [], 'ol');
$introbody .= \html_writer::tag('p', get_string('intro_bookmark', 'local_feedbackbulkrollout'), ['class' => 'text-muted']);
echo $OUTPUT->box($introbody, 'generalbox');

$form->display();

if ($result !== null) {
    if (!$result['success']) {
        echo $OUTPUT->notification($result['error'], 'error');
    } else {
        $summary = get_string('result_summary', 'local_feedbackbulkrollout', (object) [
            'matched' => $result['matched'],
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'failed' => $result['failed'],
        ]);
        echo $OUTPUT->notification(get_string('result_success', 'local_feedbackbulkrollout') . ' ' . $summary, 'success');
    }
    echo $OUTPUT->heading(get_string('result_log', 'local_feedbackbulkrollout'), 4);
    echo \html_writer::tag('pre', s(implode("\n", $result['lines'])), [
        'class' => 'notifytiny',
        'style' => 'max-height:24em;overflow:auto;',
    ]);
}

echo $OUTPUT->footer();
