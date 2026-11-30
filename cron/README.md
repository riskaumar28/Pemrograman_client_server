# Telegram reminders

Create a Railway Cron service from the StudyMate repository and use the same
Dockerfile and environment variables as the web service. Set the cron schedule
to run every minute so short reminder intervals are checked on time, and set its
start command to:

```text
php /var/www/html/cron/send_telegram_reminders.php
```

The worker sends class reminders 24 hours before each scheduled class. For tasks,
each user can enable reminders and choose an interval (minutes, hours, or days)
and maximum reminder count on the **Daftar Tugas** page. Reminders start one
interval after settings are saved and repeat until the task is completed, its
deadline passes, or the maximum count is reached. For example, one minute and
three reminders sends at most three reminders, one minute apart. The default is
enabled, one day, three reminders. Up to 30 reminders and intervals up to one
year are supported. The worker uses `APP_TIMEZONE` (defaults to
`Asia/Jakarta`) and creates the `telegram_reminders` and
`task_reminder_settings` tables automatically. The database user must be allowed
to create these tables.

The user must first link StudyMate to the Telegram bot and press Start in the
bot chat. The Railway service also needs the existing MySQL and Telegram
environment variables.

## Enable the AI chatbot

The web chatbot is available from the **AI Chatbot** menu. After adding an
OpenAI-compatible provider API key, it can also answer normal text messages
sent to the linked Telegram bot. Configure these server-side values:

- `AI_API_KEY` — API key from the AI provider.
- `AI_API_URL` — chat-completions endpoint; defaults to the OpenAI endpoint.
- `AI_MODEL` — model name; defaults to `gpt-4o-mini`.

For XAMPP, copy `config/ai.local.example.php` to
`config/ai.local.php` and enter the key there. That local file is excluded from
Git. For Railway, add the values as service variables; `.env.example` lists
the variable names. Do not put an API key in browser code or commit it.

The chatbot uses the user's saved class schedule, unfinished tasks, and recent
chat messages to answer. Chat messages and this selected study context are sent
to the configured AI provider. The same saved conversation history is shared
between the StudyMate web chat and linked Telegram chat.

## Run locally with XAMPP on Windows

The reminder worker must run continuously; opening the website does not send
reminders by itself. In production, use Windows Task Scheduler to create a task
that runs every minute:

- **Program/script:** `C:\xampp\php\php.exe` (use the PHP CLI executable from
  your XAMPP installation)
- **Add arguments:** `"C:\xampp\htdocs\STUDYMATE_NEW\cron\send_telegram_reminders.php"`
- **Start in:** `C:\xampp\htdocs\STUDYMATE_NEW`

For local setup, copy `config/telegram.local.example.php` to
`config/telegram.local.php` and fill in:

- `TELEGRAM_BOT_TOKEN` — the token for your bot from Telegram's BotFather. Keep
  it private and do not send it in chat.
- `TELEGRAM_BOT_USERNAME` — the bot username without `@` (currently
  `AsistenRemindBot`).
- `TELEGRAM_WEBHOOK_SECRET` — a private random secret used to validate webhook
  requests.

These same names can be configured as Windows environment variables or
production service variables. `config/telegram.local.php` is excluded from Git.
When any Telegram environment variable is empty or still uses a
`REPLACE_WITH_...` placeholder, the application falls back to the local config
file if it exists. Otherwise, set all three environment variables.
Set `APP_TIMEZONE` to `Asia/Jakarta` in the Windows environment, or rely on the
worker's default. Make sure the CLI PHP process can read the Telegram and MySQL
configuration.

On the StudyMate Telegram page, click the button showing the configured bot
username. It opens that bot directly with a one-time linking code; press
**Start** in Telegram to link or update your account.

### Receive bot messages locally

Webhook mode requires a public HTTPS URL, which `localhost` does not provide.
For local development, use the polling worker instead; it needs no tunnel:

1. Make sure Telegram does not have a webhook registered for this bot. If one
   was registered earlier, remove it before using polling.
2. Open PowerShell in `C:\xampp\htdocs\STUDYMATE_NEW` and run:

   ```powershell
   & "C:\xampp\php\php.exe" telegram\polling.php
   ```

3. Keep that PowerShell window open. This worker now checks due schedule and
   task reminders every minute as well as receiving bot messages. The separate
   scheduled reminder task above is only needed if reminders must run while
   Telegram polling is stopped.
4. On the Telegram page, press
   **Buka @AsistenRemindBot di Telegram** and press **Start** on the bot's
   link. Use this button so Telegram receives the one-time linking code; typing
   `/start` manually only opens the bot greeting and does not link the account.
5. Send `/help` or a text message to the bot. Press **Ctrl+C** in PowerShell
   to stop polling.

The polling worker checks Telegram at regular intervals while it is running.
Do not run polling at the same time as webhook mode for the same bot. The
worker detects a registered webhook and stops with an instruction instead of
silently changing the bot's delivery mode.

The **Kirim tes notifikasi** button only tests outgoing messages. It does not
confirm that incoming updates such as `/start` are being received. If the bot
does not reply locally, make sure the polling command above is still running
and check its PowerShell window for errors.

After linking an account, open `http://localhost/STUDYMATE_NEW/tecnotif.php`
and press **Kirim tes notifikasi** to verify that the bot can deliver a message.
This sends one test message only. Scheduled reminders are checked by the
polling worker every minute or by the separate one-minute task.

For production, keep using a public HTTPS webhook and register it with the
Railway instructions below.

## Register the Telegram webhook

Set `APP_BASE_URL` on the Railway web service to its public HTTPS domain, then
register the webhook once from a terminal with the Railway CLI linked to this
project:

```text
railway run php telegram/set_webhook.php
```

The command reads `TELEGRAM_BOT_TOKEN` and `TELEGRAM_WEBHOOK_SECRET` from the
Railway environment and registers `APP_BASE_URL/telegram/webhook.php`. Do not
put the bot token directly in a command or URL.
