# AntiSpam Guard

**AntiSpam Guard** is a phpBB extension by **Mundophpbb** that provides invisible anti-spam protection using HoneyPot, timing checks, IP controls, content filters, StopForumSpam integration, logs, statistics, and ACP diagnostics.

---

## English

### What is it?

**AntiSpam Guard** is a phpBB extension that protects your forum against spam using invisible techniques, without relying on traditional CAPTCHA.

It is designed to reduce automated registrations, spam posts, malicious private messages, and contact form abuse while keeping the user experience clean for real users.

---

### What is it for?

AntiSpam Guard helps protect your forum against:

- automated registrations;
- spam posts;
- abusive private messages;
- contact form abuse;
- submissions that are too fast or suspicious;
- excessive URLs in messages;
- blocked IPs or repeated abusive behavior;
- suspicious senders identified by StopForumSpam.

---

### How does it work?

The extension combines several protection layers.

#### HoneyPot

Adds an invisible field to forms. Real users do not see or fill this field, but many automated bots fill every field found in the HTML.

#### Timing analysis

Checks whether a form was submitted too quickly or after too much time, helping detect automation.

#### IP control

Allows you to configure:

- trusted IP whitelist;
- blocked IP blacklist;
- exact IP and CIDR support;
- IP rate limiting within a time window.

#### Content filtering

Allows blocking suspicious terms and limiting the number of URLs per submission.

#### StopForumSpam

Allows checking **StopForumSpam** data to evaluate IP address, email address, and/or username during anti-spam checks.

By default, a direct block requires a strongly listed e-mail, or a strong IP and username together. Partial matches (IP only, username only, or several weak hits) follow **Partial match action**: review only (default), add to score, or block.

The integration has its own ACP page and stores its actions in a dedicated log. Since version **3.3.19**, these records are also displayed on the **Blocking logs** page, in addition to the dedicated StopForumSpam page.

#### Silent mode

Can hide the real blocking reason, reducing clues that bots can use to adapt.

#### Simulation mode

Logs what would have been blocked without preventing the submission. Useful for testing new rules before enabling real blocking.

#### Logs and statistics

The ACP includes logs, filters, CSV and JSON export, statistics, and installation diagnostics. Under **Block logs**, **Export CSV** and **Export JSON** sit next to **Apply filters** and honour the selected filters. **Other exports** produces CSV files for the registration audit, reports sent to StopForumSpam and SFS log reviews.

General logs and StopForumSpam logs can be reviewed in the ACP with their own filters.

Under **Statistics**, select an hourly or daily activity bar to open the corresponding log for that UTC interval. Under **Block logs**, select an IP address to review its current local reputation and retained block history. IP and date filters apply to both logs, and each CSV export uses the filters for its respective table.

Under **Alerts and summaries**, an administrator with forum configuration permission can set the recipient, enable the spike rule, and choose a daily or weekly summary. phpBB’s cron uses the forum’s email settings and calculates periods in UTC. For spike alerts in short windows, configure cron to run frequently enough to detect activity increases.

Use **Download PDF** under **Statistics** to get the totals for the selected interval. To enable country estimation, import the CSV or CSV.GZ [DB-IP Country Lite](https://db-ip.com/db/download/ip-to-country-lite) via **Local country database**. The index is stored in `store/antispamguard-country.dat` and lookups are local. The original database is distributed by DB-IP under CC BY 4.0.

The same alerts screen allows enabling Telegram separately. Enter the bot token, the numeric chat ID, and authorize the bot to post there. Telegram receives totals of blocks and distinct IPs.

Under **Alerts and summaries**, save the destination and use **Send test email** or **Send Telegram test**. Each action uses the saved destination and sends a labeled test message without log data.

Under **Delivery history**, filter attempts from the last 30 days by channel, type, result, or date. The **From** and **Through** filters use UTC dates and include the end date. Open **Daily delivery activity** to view daily counts. Select a date to view or export that day’s attempts with the other filters preserved. The summary counts accepted, failed, and unconfirmed attempts by channel across the entire filtered result. New attempts show the reason for a failure when known. Select a reason under **Most frequent diagnostics** to filter the list and CSV while keeping the other filters. Use **Delivery unconfirmed** to find attempts without a conclusive response. Select **Export delivery history (CSV)** to download all retained records matching the selected filters. The file uses UTC timestamps and diagnostic codes.

Under **Block spike alert**, select **Preview last 7 days** to estimate how many alerts the entered rule would have generated from retained records. The preview checks once per minute and applies the interval between alerts.

Under **Notification cron**, check the latest run per channel, overdue status, and the next summary window in UTC.

#### Hosting provider

People browse from home and mobile networks; rented servers run bots, proxies and VPNs. When the sender’s IP address belongs to a hosting provider or data centre, the decision engine adds points (20 by default). On its own the signal never blocks and never reaches the review threshold: it only weighs together with another signal, such as a form submitted too quickly.

To enable it, import the CSV or CSV.GZ [DB-IP ASN Lite](https://db-ip.com/db/download/ip-to-asn-lite) in **Statistics > Local provider database**. The index is stored in `store/antispamguard-asn.dat` and `store/antispamguard-asn-names.dat`, and lookups are local. The original database is distributed by DB-IP under CC BY 4.0. **Settings > Decision engine** has the switch, the weight and the ASN lists “Also treat as hosting” and “Never treat as hosting”.

#### Automatic cleanup

The extension can automatically prune old logs through phpBB cron using the retention period configured in the ACP.

---

### Main features

- Registration protection;
- posts, replies and edits protection;
- private message protection;
- contact form protection;
- configurable HoneyPot;
- minimum and maximum submission time;
- suspicious word/term filtering;
- URL limit;
- IP whitelist and blacklist;
- IP rate limiting;
- StopForumSpam integration;
- dedicated StopForumSpam logs;
- StopForumSpam logs visible on the dedicated page and on **Blocking logs**;
- StopForumSpam log filters and CSV export;
- silent mode;
- simulation mode;
- ACP logs;
- log filters and pagination;
- individual, bulk and filtered log deletion;
- CSV export;
- settings import/export;
- visual statistics;
- installation diagnostics;
- automatic cleanup through cron;
- ACP permission support;
- clean card-based ACP interface.

---

### Installation

1. Upload the extension to:

```text
/ext/mundophpbb/antispamguard
```

2. Open the phpBB ACP.
3. Go to **Customise > Manage extensions**.
4. Enable **AntiSpam Guard**.
5. Configure the extension in the ACP.

---

### Update

1. Disable the extension in the ACP without deleting data, unless you want to remove everything.
2. Replace the extension files.
3. Clear the phpBB cache.
4. Re-enable the extension through the ACP.
5. Check the **About / Diagnostics** tab.
6. After updating to version **3.3.90**, confirm the migration under **About / Diagnostics** and run the main log self-test.

---

### Recommended initial setup

For a balanced configuration:

- enable HoneyPot;
- enable timing analysis;
- use a moderate minimum time;
- keep logs enabled at first;
- use simulation mode when testing new rules;
- enable StopForumSpam in test mode or log-only mode before applying definitive blocks;
- configure automatic log retention;
- enable email account confirmation in the AntiSpam Guard panel only after configuring and testing phpBB email delivery;
- if you manage the server or CDN, apply one of the `contrib/edge-protection/` templates in observation mode first.

---

### Requirements

- phpBB 3.3.0 or newer;
- PHP 7.1.3 or newer.

---

### Status

Current version: **3.3.93**  
Status: production-ready.

---

## License

GPL-2.0-only
