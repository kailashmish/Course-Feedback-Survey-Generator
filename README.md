# local_feedbackbulkrollout

Bulk tool for creating Feedback surveys across multiple Moodle courses.

## What it does

- Creates a new Feedback activity in matching courses.
- Places the activity in a target week/section.
- Optionally copies questions from a source Feedback template.
- Supports dry-run mode for safe preview.

## Entry points

- UI: `Site administration > Plugins > Local plugins > Course Feedback Survey Generator`
- CLI: `php local/feedbackbulkrollout/cli/rollout.php --help`
- Scheduled task: `\local_feedbackbulkrollout\task\week9_rollout_task`

## Notes

- Requires capability: `local/feedbackbulkrollout:execute`
- Logs completion event: `local_feedbackbulkrollout\event\bulk_rollout_completed`
