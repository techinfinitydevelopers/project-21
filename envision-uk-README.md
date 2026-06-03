# Envision UK — Lead Capture Setup

UK subdomain landing page with form that pushes submissions directly into Google Sheets via Apps Script. No PHP, no CSV, no database. Marketing team views leads live in the Sheet.

**Live URL:** http://uk.envisionedu.in/
**Deployed:** 6 May 2026

---

## Architecture

```
User fills form on uk.envisionedu.in
         |
         | fetch() POST (JSON)
         v
Google Apps Script Web App
         |
         | appendRow()
         v
Google Sheet "Envision UK Leads"
         |
         v
Marketing team views via Share link
```

Pure static frontend (`index.html` + `thankyou.html`) hosted on cPanel. Backend is a Google Apps Script web app — zero server-side code on cPanel.

---

## Server file layout

Hostinger cPanel — actual document root for `uk.envisionedu.in` is `/home/envisionedu/uk/`, **not** `/home/envisionedu/uk.envisionedu.in/` (the latter exists but is unused).

```
/home/envisionedu/uk/
├── cgi-bin/             # cPanel default, ignore
├── .htaccess            # cPanel auto-generated, 281 bytes
├── index.html           # UK landing page with lead form (~115 KB)
└── thankyou.html        # Success page, 2-second redirect to /
```

Permissions: folder `0750` (owner `envisionedu:nobody`), files `0644`.

---

## How the form works

`index.html` runs this on submit (line ~1458):

```javascript
fetch('https://script.google.com/macros/s/AKfycbwd.../exec', {
  method: 'POST',
  body: JSON.stringify(payload)
}).then(r => {
  if (!r.ok) throw new Error('Server error');
  window.location.href = 'thankyou.html';
});
```

Note: **no `Content-Type` header** — this avoids CORS preflight. Apps Script parses `e.postData.contents` as JSON regardless.

`thankyou.html` countdown is 2 seconds, then redirects to `index.html`.

---

## Form fields captured

| Field | Required | Sheet column |
|---|---|---|
| Full Name | Yes | Name |
| Mobile | Yes | Phone |
| Email | Yes | Email |
| Qualification | Yes | Qualification |
| Target Intake | Yes | Intake |
| Study Interest | Yes | Course |
| City | Yes | City |
| IELTS / PTE Score | No | IELTS |

Sheet also auto-records `Timestamp` and reserves a `Source IP` column (currently empty — Apps Script can't see client IP).

---

## Google Apps Script

**Project name:** `Envision UK Backend`
**Owner Google account:** `developers@techinfinity.io`
**Sheet name:** `Envision UK Leads`
**Web app URL:** `https://script.google.com/macros/s/AKfycbwdAo9ajmwp0AmL5WNl0zZ-2H56gkCuRaW4V2l7YmaKqnPnN_8KawS2usvR6nyqU2U-/exec`
**Deployment access:** Anyone (required for anonymous form submissions)

### Code (`Code.gs`)

```javascript
function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    var sheet = SpreadsheetApp.getActiveSpreadsheet().getSheets()[0];

    if (sheet.getLastRow() === 0) {
      sheet.appendRow([
        'Timestamp','Name','Phone','Email','Qualification',
        'Intake','Course','City','IELTS','Source IP'
      ]);
    }

    sheet.appendRow([
      new Date(),
      data.name || '',
      data.phone || '',
      data.email || '',
      data.qualification || '',
      data.intake || '',
      data.course || '',
      data.city || '',
      data.ielts || '',
      ''
    ]);

    return ContentService
      .createTextOutput(JSON.stringify({ok: true}))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ok: false, error: err.toString()}))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

function doGet() {
  return ContentService.createTextOutput('Envision UK Leads endpoint OK');
}
```

### After editing the Apps Script code

You **must redeploy** to push changes live:

1. Apps Script editor → **Deploy** → **Manage deployments**
2. Pencil icon next to current deployment → **Version: New version** → **Deploy**
3. URL stays the same — no need to update `index.html`

If you create a brand new deployment instead, the URL changes and you must update the `fetch(...)` URL in `index.html`.

---

## Sharing the Sheet with marketing team

1. Open the `Envision UK Leads` Sheet
2. Top right → **Share**
3. Add team member emails as **Viewer** (recommended) or **Commenter**
4. Avoid **Editor** unless you trust them with the data — accidental delete possible

---

## Updating the landing page or thank-you page

Two files to edit: `C:\Users\prasa\Downloads\envision (2).html` and `C:\Users\prasa\Downloads\thankyou (2).html`.

### Quick re-deploy (terminal method)

After editing locally, upload to a temporary host and `wget` on the server:

```bash
# Local (Git Bash / WSL):
curl -F "fileToUpload=@envision (2).html" -F "reqtype=fileupload" https://catbox.moe/user/api.php
curl -F "fileToUpload=@thankyou (2).html" -F "reqtype=fileupload" https://catbox.moe/user/api.php
# Each returns a https://files.catbox.moe/XXXXXX.html URL — paste into the next block
```

```bash
# cPanel Terminal:
cd /home/envisionedu/uk/
wget -O index.html https://files.catbox.moe/<envision-id>.html
wget -O thankyou.html https://files.catbox.moe/<thankyou-id>.html
chmod 644 index.html thankyou.html
```

### Slow re-deploy (File Manager method)

1. cPanel → File Manager → `/home/envisionedu/uk/`
2. Delete old `index.html` / `thankyou.html`
3. Upload new files (drag-drop)
4. Rename `envision (2).html` → `index.html` (and same for thankyou)
5. Right-click → Permissions → 0644

---

## Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| 403 Forbidden on `uk.envisionedu.in` | Files in wrong folder | Ensure files are in `/home/envisionedu/uk/`, NOT `/home/envisionedu/uk.envisionedu.in/` |
| Form submit shows "Submission failed" | Apps Script URL wrong, or deployment access not "Anyone" | Visit Apps Script URL directly — should show `Envision UK Leads endpoint OK`. Re-check deployment "Who has access" |
| Submission succeeds but no row in Sheet | Wrong Sheet bound to script, or first sheet renamed | Open Apps Script → check it's the right project. `getSheets()[0]` uses the leftmost tab |
| Redirect goes to wrong page | `thankyou.html` redirect target is `envision.html` instead of `index.html` | Update line 380 + line 415 of thankyou.html |
| Thank-you page shows for 6 seconds, not 2 | `total=6` not changed in JS | Update line 403 of thankyou.html: `var total=2,...` |
| CORS error in browser console | Form is sending `Content-Type: application/json` (triggers preflight) | Remove the `headers:{...}` line from the fetch call in index.html |

---

## Pending items

- [ ] **Phone number `+918080808080`** is a placeholder. Real number must be replaced in 9 places:
  - `index.html` lines 404, 1273, 1293, 1356, 1366
  - `thankyou.html` lines 345, 353, 389, 392
- [ ] **SSL certificate** — currently HTTP only. Install free Let's Encrypt via cPanel → SSL/TLS Status before promoting publicly
- [ ] **Spam protection** — no CAPTCHA / honeypot. Add reCAPTCHA v3 or a hidden honeypot field to the form if spam volume becomes a problem
- [ ] **Email notification on submission** — optional. Add `MailApp.sendEmail(...)` inside `doPost` of the Apps Script

---

## Quick reference

| Item | Value |
|---|---|
| Domain | uk.envisionedu.in |
| Server IP | 103.160.106.229 |
| cPanel user | envisionedu |
| Document root | /home/envisionedu/uk/ |
| PHP version on server | 8.1.34 (unused in this setup) |
| Google account owning Apps Script | developers@techinfinity.io |
| Sheet name | Envision UK Leads |
