# Run Guide

This guide explains quick usage for `local_feedbackbulkrollout`.

## Web UI

1. Open `Site administration > Plugins > Local plugins > Course Feedback Survey Generator`.
2. Fill survey name and source Feedback.
3. Keep **Dry run** enabled first.
4. Run and review output log.
5. Disable dry run and execute when results look correct.

## CLI

```bash
php local/feedbackbulkrollout/cli/rollout.php --help
```

Example:

```bash
php local/feedbackbulkrollout/cli/rollout.php \
  --name="End of Course Survey" \
  --sourcefeedbackid=123 \
  --allactivecourses=1 \
  --weeknumber=9 \
  --dryrun=1
```
