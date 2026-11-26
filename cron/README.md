# Telegram reminders

Create a Railway Cron service from the StudyMate repository and use the same
Dockerfile and environment variables as the web service. Set the cron schedule
to run every five minutes and set its start command to:

```text
php /var/www/html/cron/send_telegram_reminders.php
```

The worker sends class reminders 24 hours before each scheduled class and
unfinished-task reminders 24 hours before their deadlines. It uses
`APP_TIMEZONE` (defaults to `Asia/Jakarta`) and stores sent reminder keys in an
additive `telegram_reminders` table, created automatically on its first run.
The database user must be allowed to create this table.

The user must first link StudyMate to the Telegram bot and press Start in the
bot chat. The Railway service also needs the existing MySQL and Telegram
environment variables.
