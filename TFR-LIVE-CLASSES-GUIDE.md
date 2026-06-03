# TFR — Live Classes Module
## Complete User Guide (Admin · Teacher · Coordinator · Student)

**Site:** https://tfrplay.com
**Version:** Live Classes v1 (Phases 1–7 complete)
**Last updated:** 26-May-2026

---

## 1. Quick Credentials Reference

### 1.1 Existing Admin Logins (already created earlier)
| Email | Password | Notes |
|---|---|---|
| `admin@thefoundationroom.in` | *(your existing pwd)* | Primary admin |
| `admin2@thefoundationroom.in` | *(your existing pwd)* | Backup admin |

### 1.2 Existing Teacher Login (newly linked to Live Classes)
| Email | Password | Role | Linked Teacher |
|---|---|---|---|
| `niladri@thefoundationroom.in` | **`Niladri@2026`** | Instructor → Teacher | Niladri Kumar (Sitar) |

> On login Niladri is auto-redirected to `/teacher-live-dashboard.html`.

### 1.3 Existing Test Student
| Email | Password | Role |
|---|---|---|
| `lctest@tfr.local` | `TestPass#2026` | Student (used for booking tests) |

---

## 2. Architecture & URLs

### 2.1 Public pages (anyone can see)
| URL | Purpose |
|---|---|
| `https://tfrplay.com/live-classes` | Instrument landing — 3 sections (Sitar, Kathak, Vocals) |
| `https://tfrplay.com/live-classes/niladri-kumar` | Teacher hero + Raags Taught (info-only) |
| `https://tfrplay.com/live-classes/niladri-kumar/book` | Date-wise slot list with Book button |
| `https://tfrplay.com/live-classes/book/:slotId` | Booking form with Razorpay + coupon |
| `https://tfrplay.com/live-classes/thank-you?bookingId=…` | Confirmation page |

### 2.2 Authenticated pages
| URL | Who |
|---|---|
| `/signin.html` | Everyone — login + student register |
| `/admin-panel.html` | Admin |
| `/admin-live-classes.html` | Admin — Live Classes module |
| `/staff-register.html` | **Admin-only HIDDEN URL** — create Instructor / Teacher / Coordinator |
| `/teacher-live-dashboard.html` | Teacher (instructor + linked to lc_teachers) |
| `/coordinator-dashboard.html` | Coordinator (scoped to one teacher) |
| `/my-live-classes.html` | Student — upcoming classes + Join button |
| `/my-live-class-materials.html` | Student — assigned content (PDF/video/link/text) |
| `/live-class-room.html?b={bookingId}` | Student — embedded Jitsi meet room |

### 2.3 Live meeting (Jitsi)
| URL pattern | Behaviour |
|---|---|
| `https://meet.tfrplay.com/tfr-slot-{slotId}` | Default per-slot Jitsi room |
| `https://meet.google.com/...` (custom) | If admin pastes Google Meet URL → opens in new tab |

---

## 3. Roles & Permissions

| Role | Can create | Can read | Can edit |
|---|---|---|---|
| **Admin** | Everything | Everything | Everything |
| **Teacher** | Own Coordinators · Content assignments | Own slots + own students + own bookings | Own slot prices (via admin edit) · own assignments |
| **Coordinator** | Content assignments (for assigned teacher) | Assigned teacher's slots + students + bookings | Assigned teacher's slot prices · own assignments |
| **Instructor** (course-only) | — | Course portal (existing) | Existing course portal |
| **Student** | Own bookings (via public flow) | Own bookings + assigned content + upcoming classes | — |

### Scoping guarantees (enforced at SQL level)
- Teacher A **CANNOT** see Teacher B's bookings, students or prices
- Coordinator assigned to Teacher A **CANNOT** see Teacher B's data
- Coordinator **CANNOT** create users, except admin via staff-register
- Student **CANNOT** see other students' bookings (matched by `user_id` OR `email`)

---

## 4. Admin — Step-by-step usage

### 4.1 Login
1. Open `https://tfrplay.com/signin.html`
2. Use admin email + password
3. Lands on `/admin-panel.html`
4. Sidebar → **Live Class Bookings** → opens `/admin-live-classes.html`

### 4.2 Create a Teacher profile (manual route)
1. `/admin-live-classes.html` → **Teachers** tab → **+ New Teacher**
2. Fill: Name, Slug (auto-lowercased), Instrument dropdown (sitar/kathak/vocals/…)
3. Photo URL (paste from Wasabi/external) + Bio
4. Landing-page content (hero text, trust strip, learn cards, raags-section label, etc.)
5. **Save**
6. To give them login → in same modal, scroll to **"Teacher login account"** section
7. Enter email + password → click **"Create + link new user"**
8. Done — teacher can now log in.

### 4.3 Create a Slot
1. **Slots** tab → **+ New Slot**
2. Select Teacher
3. Title (optional, e.g. "Jhinjoti — Intro")
4. Date + Start time (24h IST) + Duration (min) + Total seats
5. **Meet link**: leave blank → backend auto-generates `https://meet.tfrplay.com/tfr-slot-{id}` (Jitsi)
   OR paste a Google Meet URL to override (will open in new tab on student side)
6. Add price options (Basic / Premium / etc) with rupee amount
7. **Save**

### 4.4 Manage Coupons
1. **Coupons** tab → **+ New Coupon**
2. Code (e.g. `WELCOME10`), Type (% or flat), Value, Max uses, Expiry
3. Delete works **soft** if any booking used it (deactivates), **hard** if unused

### 4.5 Create Staff Accounts (Instructor / Teacher / Coordinator)
> Hidden URL — **`https://tfrplay.com/staff-register.html`** — only accessible if logged in as admin.
> Not linked from public navigation. Robots-noindex set.

1. Open URL above (must be logged in as admin)
2. Select **role tile**:
   - **Instructor** → only course portal access
   - **Teacher** → live class teacher + own dashboard (creates `lc_teachers` profile automatically)
   - **Coordinator** → must select which teacher to assign to
3. Fill First name, Last name, Email, Password (min 6)
4. **For Teacher role:** pick instrument from dropdown (sitar/kathak/vocals/…)
   - Optional: link to existing teacher profile (instead of auto-create)
5. **For Coordinator role:** select assigned teacher from dropdown (required)
6. **Create staff account**

### 4.6 View All Bookings + Export CSV
1. `/admin-live-classes.html` → **Bookings** tab
2. Filter by slot / date / status
3. **Export CSV** button downloads all data

---

## 5. Teacher — Step-by-step usage

> Example: Niladri Kumar logs in.

### 5.1 Login
1. Go to `https://tfrplay.com/signin.html`
2. Email: `niladri@thefoundationroom.in`
3. Password: `Niladri@2026`
4. **Automatic redirect** → `/teacher-live-dashboard.html`

### 5.2 Dashboard tabs

#### 5.2.1 My Slots
- All your slots (past + upcoming) with date/time/seats/Meet link/status
- Click Meet link to join class

#### 5.2.2 My Students
- Paid bookings only — Name, Email, Phone, Session date, Plan
- **+ Assign content** button per row → opens modal:
  - Type: **PDF / Video / Link / Text note**
  - Title (mandatory)
  - For PDF/Video/Link → paste URL
  - For Text → write note inline
  - **+ Assign** → student sees it in their dashboard immediately

#### 5.2.3 All Bookings
- Same as students but includes pending/cancelled/failed too
- View amounts, statuses, timestamps

#### 5.2.4 My Coordinators
- **+ Add Coordinator** → modal: First/Last name, Email, Password
- Coordinator created with `assigned_teacher_id = your_teacher_id` (auto-scoped)
- They can edit your prices + assign content (but only for your bookings)
- **Remove** button → deactivates that coordinator

### 5.3 Start a Class
1. **My Slots** tab → at class time, click **Join →** link
2. Opens the slot's `meet_link` (Jitsi by default, Google Meet if overridden)

---

## 6. Coordinator — Step-by-step usage

### 6.1 Login
1. Email + Password (provided by Admin or your assigned Teacher)
2. **Automatic redirect** → `/coordinator-dashboard.html`
3. Topbar shows "Coordinator for: {Teacher name}"

### 6.2 Dashboard tabs

#### 6.2.1 Slots & Prices  ← **only coordinator can edit prices**
- Each slot row shows date/time/seats + price options
- Each price option has editable Label + Amount + **Save** button
- Click Save → price updates immediately (toast confirmation)
- Only your assigned teacher's prices are editable

#### 6.2.2 Students
- Paid bookings of your assigned teacher
- **+ Assign** button per row → same modal as teacher's (PDF/Video/Link/Text)
- Content visible to student in their dashboard

#### 6.2.3 All Bookings
- Read-only list of all bookings (paid/pending/cancelled/failed)

### 6.3 What Coordinator CANNOT do
- ❌ See other teachers' data
- ❌ Edit teacher profile
- ❌ Create slots
- ❌ Delete bookings
- ❌ Access admin panel

---

## 7. Student — Step-by-step usage

### 7.1 Book a class
1. `https://tfrplay.com/live-classes` → pick instrument
2. Pick teacher → see Raags Taught (info-only, no booking)
3. Click **"Choose Your Slot"** or top-of-page button
4. `/live-classes/niladri-kumar/book` → flat date-wise slot list
5. Click **Book →** on desired slot
6. Fill name/email/phone, pick plan, apply coupon (optional)
7. Pay via Razorpay (₹0 for FREEPASS coupon)
8. Land on thank-you page
9. Email arrives with Meet link (Jitsi URL)

### 7.2 View upcoming classes (logged-in)
1. Login at `/signin.html`
2. Sidebar → **My Live Classes**
3. See cards for all paid sessions (chronological)
4. **"Join now →"** button appears 10 min before start, stays until 30 min after end
5. Click → `/live-class-room.html?b={id}` → **Jitsi embedded** inside dashboard
6. Grant camera/mic permission → join class
7. **Leave Class** button cleanly exits

### 7.3 View assigned materials
1. Sidebar → **Live Class Materials**
2. Cards show: type badge (PDF/Video/Link/Text) + title + teacher + session date
3. For PDF/Video/Link → click **Open →** in new tab
4. For Text → content shown inline

---

## 8. Database tables (reference)

| Table | Purpose | Key columns |
|---|---|---|
| `lc_teachers` | Teacher profiles | id, name, slug, instrument, user_id (FK→users), landing_json |
| `lc_raags` | Raags / topics taught | id, teacher_id, name, slug, description |
| `lc_slots` | Bookable sessions | id, teacher_id, slot_date, start_time, duration_min, total_seats, booked_seats, meet_link |
| `lc_price_options` | Price tiers per slot | id, slot_id, label, amount_paise |
| `lc_bookings` | Student bookings | id, slot_id, price_option_id, user_id, email, phone, amount_paid_paise, status, joined_at |
| `lc_coupons` | Discount codes | id, code, discount_type, discount_value, used_count |
| `lc_assignments` | Post-class content | id, booking_id, type, title, file_url, body_text, assigned_by_user_id |
| `users` (extended) | All accounts | + `assigned_teacher_id` for coordinators |

---

## 9. Jitsi / Google Meet behaviour

### 9.1 Jitsi (default)
- URL pattern: `https://meet.tfrplay.com/tfr-slot-{slotId}`
- **Embedded inside** `/live-class-room.html` page
- Student stays inside dashboard — no new tab
- Auto-passes student name + email
- Records `joined_at` on first join
- Hosted on same VPS as TFR

### 9.2 Google Meet (override)
- Admin pastes Google Meet URL in slot's "Meet link" field
- Student page shows **"Open meeting in new tab →"** button (Google Meet blocks iframe)
- Same join tracking via button click

### 9.3 Switching default
- Leave **Meet link** blank during slot create → backend auto-generates Jitsi URL using slot ID
- Existing slots can be edited via admin → blank the field → save → next save logic re-creates Jitsi link
   (Or admin can paste `https://meet.tfrplay.com/tfr-slot-{id}` manually)

---

## 10. Troubleshooting

| Issue | Fix |
|---|---|
| "Access denied" on `/staff-register.html` | Login as admin first in same browser |
| Teacher login redirects to course portal instead of LC dashboard | `lc_teachers.user_id` not linked — admin → Teachers → Edit → Link User |
| Coordinator login error "not assigned to any teacher" | Admin → users table → set `assigned_teacher_id` |
| "Join now" button stays disabled | Check class time is within window (10 min before → 30 min after) |
| Jitsi room blank screen | Check `meet.tfrplay.com` reachable + browser camera permission |
| Email not received | ZeptoMail credential issue (separate from LC module) |
| Price edit fails for coordinator | Verify coordinator's assigned_teacher_id matches slot's teacher_id |

---

## 11. Backups & restore

### Existing snapshots on VPS
| Path | Date | Purpose |
|---|---|---|
| `/root/backups/tfr-fullsystem-before-changes-26052026/` | 26-May-2026 | Before LC v1 multi-role changes |
| `/root/backups/tfr-fullsystem-post-sitar-raag-feature-20260519-0931/` | 19-May-2026 | After Sitar raag feature |

### Restore command (in emergency)
```bash
ssh -i ~/.ssh/tfr_hostinger root@147.93.18.20
cd /var/www
pm2 stop tfr
cp /root/backups/tfr-fullsystem-before-changes-26052026/archive.db tfr/data/archive.db
pm2 start tfr
```

---

## 12. Feature implementation log (what was built)

### Phase 1 — Raag removed from slots
- Slots now date-based only
- "Raags Taught" section kept as info-only (no booking buttons)
- Raag PDF/content assigned post-class by teacher

### Phase 2 — Multi-instrument support
- Public `/live-classes` always shows Sitar, Kathak, Vocals sections
- Admin dropdown for instrument (sitar/kathak/vocals/tabla/djembey/flute/guitar/harmonium/violin)
- "Coming soon" placeholder when no teachers in section

### Phase 3 — Teacher login + scoped access
- `lc_teachers.user_id` column links to `users.id`
- New page `/teacher-live-dashboard.html`
- Signin auto-redirects linked instructors here
- New API: `/api/lc/teacher/*` (me/slots/bookings/stats)

### Phase 4 — Teacher dashboard
- My Slots / My Students / All Bookings / My Coordinators tabs
- Stats cards (upcoming slots, paid bookings, total revenue)

### Phase 5 — Post-class content assignment
- New table `lc_assignments` (booking_id, type, title, file_url/body_text)
- Teacher dashboard "+ Assign content" button per student
- Coordinator can also assign (scoped)
- Student page `/my-live-class-materials.html`

### Phase 6 — Coordinator role
- New role `coordinator` added to roles + DB triggers
- `users.assigned_teacher_id` column links coordinator to one teacher
- `/coordinator-dashboard.html` page (scoped to assigned teacher)
- Coordinator CAN edit prices (only for assigned teacher)

### Phase 7 — Student Join Class + Jitsi
- Auto-Jitsi link on slot create (`https://meet.tfrplay.com/tfr-slot-{id}`)
- `/my-live-classes.html` — upcoming class list with time-based Join button
- `/live-class-room.html?b={id}` — Jitsi embedded inside dashboard
- `lc_bookings.joined_at` column tracks first join time
- Google Meet fallback: opens in new tab (since Google blocks iframe)

### Plus (extras beyond original plan)
- Hidden `/staff-register.html` page for admin to create staff (no public exposure)
- Teacher self-service: create own coordinators from dashboard
- Coupon soft-delete (preserves historical booking references)
- No-cache meta tags on booking page to prevent stale-JS errors
- Backup before changes (26-May-2026)

---

## 13. Future enhancements (NOT yet built)

- Actual Kathak / Vocals teacher data entry (admin will add via panel)
- Lobby / waiting room for Jitsi (teacher admits students)
- Recording capability on Jitsi (server-side)
- JWT-protected Jitsi rooms (currently anyone with URL can join)
- Email open + click tracking
- Per-teacher revenue analytics page

---

*End of guide. For any access issue or feature request, contact admin.*
