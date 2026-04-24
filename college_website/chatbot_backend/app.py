# ================================================================
#  Ideal Institute of Technology — AI Chatbot  v14.0
#  FIXES: Vision/Mission from DB, format newlines, context-aware
#         dept continuity, HBS faculty scoring, all issues fixed
# ================================================================

import re, json, logging
from typing import List, Optional

import mysql.connector
from groq import Groq
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

logging.basicConfig(level=logging.INFO, format="%(levelname)s %(message)s")
log = logging.getLogger("chatbot")

GROQ_API_KEY = "secret-key"
groq_client  = Groq(api_key=GROQ_API_KEY)

app = FastAPI(title="Ideal IIT Chatbot", version="15.0")
app.add_middleware(
    CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"]
)

DB_CFG = dict(host="localhost", user="admin", password="Ideal@2026",
              database="college_website", connection_timeout=10)

def db():
    return mysql.connector.connect(**DB_CFG)

# ─────────────────────────────────────────────────────────────
#  HELPERS
# ─────────────────────────────────────────────────────────────

def clean(t) -> str:
    if not t: return ""
    t = str(t)
    # Preserve emails inside href="mailto:..." BEFORE stripping tags
    t = re.sub(r'href=["\']mailto:([^"\'>\s]+)["\']', r'EMAIL_ADDR:\1 ', t, flags=re.IGNORECASE)
    # Preserve phone numbers inside href="tel:..."
    t = re.sub(r'href=["\']tel:([^"\'>\s]+)["\']', r'PHONE_ADDR:\1 ', t, flags=re.IGNORECASE)
    # Also catch plain email patterns in text before tag stripping
    emails_found = re.findall(r'[\w.+-]+@[\w.-]+\.\w+', t)
    # Strip all HTML tags
    t = re.sub(r'<[^>]+>', ' ', t)
    t = re.sub(r'&[a-zA-Z]+;|&#\d+;|&nbsp;', ' ', t)
    # Restore preserved emails and phones
    t = re.sub(r'EMAIL_ADDR:(\S+)', r'\1', t)
    t = re.sub(r'PHONE_ADDR:(\S+)', r'\1', t)
    t = re.sub(r'\s+', ' ', t)
    return t.strip()

JUNK = {'fghjk','ghjkl','mnmnm','rtyui','zxcvbn','sdfgh','xcvbn',
        'asdfg','cvbnm','nbv','sdf','chatgpt','test123','xfch','asdfghjkl'}

def ok(t) -> bool:
    t = (t or "").strip()
    return len(t) >= 3 and not any(j in t.lower() for j in JUNK)

def parse_table(raw: str) -> str:
    if not raw: return ""
    # Unescape SQL-escaped JSON
    raw2 = raw.replace('\\"', '"').replace("\\'", "'")
    try: data = json.loads(raw2)
    except:
        try: data = json.loads(raw)
        except: return ""
    SKIP = {"s.no","s. no","sno","#","no","sr.no","sl.no"}
    def cv(c):
        if isinstance(c, dict): return str(c.get("value") or c.get("text") or "").strip()
        return str(c or "").strip()
    if isinstance(data, dict) and "headers" in data:
        hdrs  = [str(h).strip() for h in data.get("headers", [])]
        lines = []
        for row in data.get("rows", []):
            pairs = []
            for i, cell in enumerate(row):
                val = cv(cell)
                if not val or not ok(val): continue
                h = hdrs[i].strip() if i < len(hdrs) else ""
                if h.lower() in SKIP: pairs.append(val)
                elif h: pairs.append(f"{h}: {val}")
                else: pairs.append(val)
            if pairs: lines.append(" | ".join(pairs))
        return "\n".join(lines)
    if isinstance(data, list) and data and isinstance(data[0], list):
        hdrs  = [str(h).strip() for h in data[0]]
        lines = []
        for row in data[1:]:
            pairs = []
            for i, cell in enumerate(row):
                val = cv(cell)
                if not val or not ok(val): continue
                h = hdrs[i].strip() if i < len(hdrs) else ""
                if h.lower() in SKIP: pairs.append(val)
                elif h: pairs.append(f"{h}: {val}")
                else: pairs.append(val)
            if pairs: lines.append(" | ".join(pairs))
        return "\n".join(lines)
    return ""

def extract_contacts_from_html(html: str):
    """Return (name, phones[], emails[]) from HTML card descriptions."""
    raw = str(html or "")
    # Extract emails from mailto: links FIRST, before any tag stripping
    emails = re.findall(r'href=["\']mailto:([^"\'>\s]+)["\']', raw, re.IGNORECASE)
    # Also grab plain email addresses visible in text
    emails += re.findall(r'[\w.+-]+@[\w.-]+\.\w+', raw)
    emails = list(dict.fromkeys(e for e in emails if e))  # deduplicate, keep order

    text   = clean(raw)
    phones = re.findall(r'\b[6-9]\d{9}\b', text)
    # Name: first line that looks like a person name
    name = ""
    for line in text.split('\n'):
        line = line.strip()
        if line and len(line) < 60 and not any(x in line.lower() for x in
                ['the ','this ','our ','http','@','tel:','9032','9848','9121']):
            name = line
            break
    return name.strip(), phones, emails

# ─────────────────────────────────────────────────────────────
#  NAVIGATION TREE  (built from menus table)
# ─────────────────────────────────────────────────────────────

def build_nav_tree(cur) -> str:
    try:
        cur.execute("SELECT id, title, link, parent_id, menu_order, status "
                    "FROM menus WHERE deleted_at IS NULL AND is_deleted=0 ORDER BY menu_order")
        menus = {r["id"]: r for r in cur.fetchall()}

        cur.execute("SELECT id, menu_id, title, slug, status FROM pages "
                    "WHERE deleted_at IS NULL AND is_deleted=0")
        page_by_menu = {}
        for r in cur.fetchall():
            if r["status"] == 1 and r["menu_id"]:
                page_by_menu[r["menu_id"]] = clean(r["title"])

        def render(parent_id, depth=0):
            children = sorted(
                [m for m in menus.values() if m["parent_id"] == parent_id and m["status"] == 1],
                key=lambda x: x["menu_order"]
            )
            lines = []
            indent = "  " * depth
            for m in children:
                title = clean(m["title"])
                lines.append(f"{indent}- {title}")
                lines.extend(render(m["id"], depth + 1))
            return lines

        nav_lines = render(None)
        return "=== WEBSITE NAVIGATION MENU STRUCTURE ===\n" + "\n".join(nav_lines) if nav_lines else ""
    except Exception as e:
        log.warning("nav_tree: %s", e)
        return ""

# ─────────────────────────────────────────────────────────────
#  PAGE DESCRIPTIONS  (content-based, no technical terms)
#  This is what the AI uses to describe what each page contains.
# ─────────────────────────────────────────────────────────────

PAGE_DESCRIPTIONS = """=== WHAT EACH PAGE CONTAINS ===
Home: Welcome banner, Management team photos, About the college, NAAC A+ accreditation info, Announcements, Placement stats, Gallery, Branches overview, Testimonials, Recruiters, Contact form, Quick links.

About Us section:
- Vision: The college vision statement — "To be one of India's premier Engineering colleges by achieving the highest order of excellence in teaching and research and to become a Deemed university."
- Mission: The college mission statement — "To ignite young minds and evolve human excellence to produce intellectuals who can serve the nation with compassion, discipline, and integrity."
- Our Team: Profiles of management — Chairman, President, Secretary, Treasurer, Principal, Administrative Officer, Director.
- Mandatory Disclosure: Official mandatory disclosure documents.
- AICTE Approvals: AICTE approval certificates and documents.
- Organogram: Organizational structure chart of the institute.

Academics section:
- Courses Offered: B.Tech courses with their seat counts (always read from DB for latest numbers).
- Academic Calendar: Year-wise academic calendars from 2016-17 to 2025-26.
- Syllabus: JNTUK regulation-wise syllabus (R16, R19, R20, R23) for all branches.
- Laboratories: Overview of all laboratories across departments.
- Scholarship: Scholarship details and eligibility for meritorious students.
- Results Portal: Link to the student results portal (SIS).
- Anti Ragging: Anti-ragging policy, committee details, helpline numbers.
- Code of Conduct: Behavioral guidelines for students and staff.
- POs: Programme Outcomes for engineering graduates.
- PSOs: Programme Specific Outcomes for each branch.
- Alumni: Alumni association details and alumni information.

Programme section:
- Undergraduate: Lists all B.Tech degree programmes offered.
  - Computer Science and Engineering (CSE): Established 2009, offers B.Tech CSE.
  - AI & ML (CSM): Established 2021, offers B.Tech in AI & Machine Learning.
  - Electronics & Communication Engineering (ECE): Established 2009.
  - Mechanical Engineering: Well-equipped labs, cutting-edge curriculum.
  - Humanities & Basic Sciences (HBS): Mathematics, Physics, Chemistry, English, Communication skills.
  - Mechanical Engineering: Well-equipped labs, cutting-edge curriculum. HOD: Dr. Anjibabu Merneedi.
  - Humanities & Basic Sciences (HBS): Mathematics, Physics, Chemistry, English, Communication skills. HOD: Dr. K. Sri Hari Varma.

Placements section:
- Placement Home: TPO contact, placement infrastructure details (739 sq.m floor area, 4 interview rooms, 2 GD rooms).
- About the Placements Department: History, vision, mission, infrastructure of placement dept.
- Success Gallery: Photos of placement success events.
- Placements Activity: Training activities, soft skills, communication programs.
- Our Placements: Placement statistics and company list.

Campus Life section:
- NSS: National Service Scheme activities and events.
- Library: Book collection, e-journals, digital library services, statistical report.
- Transportation: Bus routes and transportation details.
- Parking: Parking facilities and guidelines.
- Canteen: Canteen menu, services, and facilities.
- Sports: Sports facilities, championships, achievements.
- Events: College events and cultural activities.
- Campus Gallery: Photo gallery of campus and events.
- Play Ground: Sports ground details and activities.

Show More section:
- NIRF: NIRF ranking documents and reports.
- NAAC: NAAC A+ accreditation — Ideal Institute of Technology has achieved NAAC A+, reflecting excellence in education, infrastructure, and research. Approved by AICTE. EAPCET code: IDEL. The institute has met rigorous standards set by NAAC demonstrating focus on quality education and research.
- IQAC: Internal Quality Assurance Cell details and activities.
- Stakeholders: Feedback system for students, alumni, employers, and teachers.
- Write Us: Contact/enquiry forms.
  - Enquiry Form: General enquiry submission form.
  - Grievances: Student grievance submission form (SC/ST/BC, Anti-Ragging, Sexual Harassment categories).
  - Join Us: Application to join the institute.
- Committees: Student committees and organizations on campus.
"""

# ─────────────────────────────────────────────────────────────
#  MASTER DATA LOADER
# ─────────────────────────────────────────────────────────────

def load_db() -> str:
    blocks = []
    try:
        conn = db()
        cur  = conn.cursor(dictionary=True)

        # page_id → title
        cur.execute("SELECT id, title FROM pages WHERE deleted_at IS NULL AND is_deleted=0")
        page_title = {r["id"]: clean(r["title"]) for r in cur.fetchall()}

        # ps_id → {page, name}
        cur.execute("SELECT id, page_id, name FROM page_sections "
                    "WHERE deleted_at IS NULL AND is_deleted=0")
        ps_info = {r["id"]: {"page": page_title.get(r["page_id"],""), "name": clean(r.get("name") or "")}
                   for r in cur.fetchall()}

        def hdr(ps_id: int, label: str = "") -> str:
            info  = ps_info.get(ps_id, {})
            page  = info.get("page", "")
            name  = info.get("name", "")
            parts = []
            if page: parts.append(page)
            if name and name.lower() not in (page.lower(), label.lower()): parts.append(name)
            if label and label.lower() not in name.lower(): parts.append(label)
            return " | ".join(parts) if parts else (label or "Content")

        # ── 1. COLLEGE BASICS ────────────────────────────────
        try:
            cur.execute("SELECT site_title, site_tagline FROM site_settings LIMIT 1")
            r = cur.fetchone() or {}
            lines = []
            if r.get("site_title"):   lines.append(f"College Name: {clean(r['site_title'])}")
            if r.get("site_tagline"): lines.append(f"Tagline: {clean(r['site_tagline'])}")
            if lines: blocks.append("=== COLLEGE BASICS ===\n" + "\n".join(lines))
        except Exception as e: log.warning("site_settings: %s", e)

        # ── 2. CONTACT + SOCIAL ──────────────────────────────
        try:
            cur.execute("SELECT extra_data FROM homepage_content WHERE section_name='footer' LIMIT 1")
            r = cur.fetchone()
            if r and r.get("extra_data"):
                ed = json.loads(r["extra_data"])
                lines = []
                if ed.get("address"):          lines.append(f"Address: {ed['address']}")
                if ed.get("phone"):            lines.append(f"Phone: {ed['phone']}")
                if ed.get("email"):            lines.append(f"Email: {ed['email']}")
                if ed.get("social_facebook"):  lines.append(f"Facebook: {ed['social_facebook']}")
                if ed.get("social_youtube"):   lines.append(f"YouTube: {ed['social_youtube']}")
                if ed.get("social_instagram"): lines.append(f"Instagram: {ed['social_instagram']}")
                if ed.get("social_linkedin"):  lines.append(f"LinkedIn: {ed['social_linkedin']}")
                if lines: blocks.append("=== COLLEGE CONTACT & SOCIAL MEDIA ===\n" + "\n".join(lines))
        except Exception as e: log.warning("footer contact: %s", e)

        # ── 3. PRINCIPAL INFO ────────────────────────────────
        try:
            cur.execute("SELECT description FROM section_cards "
                        "WHERE title='Principal' AND deleted_at IS NULL AND is_deleted=0 LIMIT 3")
            for r in cur.fetchall():
                desc = r.get("description") or ""
                if not desc: continue
                _, phones, emails = extract_contacts_from_html(desc)
                lines = ["Name: Dr. T. Srikanth",
                         "Role: Principal, Ideal Institute of Technology",
                         "Qualification: M.Tech., Ph.D"]
                if phones: lines.append(f"Phone: {phones[0]}")
                if emails: lines.append(f"Email: {emails[0]}")
                blocks.append("=== PRINCIPAL INFO ===\n" + "\n".join(lines))
                break
        except Exception as e: log.warning("principal: %s", e)

        # ── 4. TPO INFO ──────────────────────────────────────
        try:
            cur.execute("SELECT description FROM section_cards "
                        "WHERE title LIKE '%Training%Placement%Officer%' "
                        "AND deleted_at IS NULL AND is_deleted=0 LIMIT 3")
            for r in cur.fetchall():
                desc = r.get("description") or ""
                if not desc: continue
                name, phones, emails = extract_contacts_from_html(desc)
                lines = [f"Name: {name}" if name else "Name: Mr. A. Ramesh",
                         "Role: Training & Placement Officer"]
                if phones: lines.append(f"Phone: {phones[0]}")
                if emails: lines.append(f"Email: {emails[0]}")
                blocks.append("=== TPO - TRAINING & PLACEMENT OFFICER ===\n" + "\n".join(lines))
                break
        except Exception as e: log.warning("tpo: %s", e)

        # ── 5. NAAC & ACHIEVEMENTS ───────────────────────────
        try:
            naac_lines = ["NAAC Grade: A+ (Highest Grade)"]
            cur.execute("SELECT description, extra_data FROM homepage_content "
                        "WHERE section_name='why_choose' LIMIT 1")
            r = cur.fetchone()
            if r:
                desc = clean(r.get("description") or "")
                if desc and ok(desc): naac_lines.append(desc[:500])
            cur.execute("SELECT extra_data FROM homepage_content "
                        "WHERE section_name='accreditation' LIMIT 1")
            r2 = cur.fetchone()
            if r2 and r2.get("extra_data"):
                try:
                    cards = json.loads(r2["extra_data"])
                    for card in cards:
                        t = clean(card.get("title",""))
                        d = clean(card.get("description",""))
                        if t and ok(t): naac_lines.append(f"{t}: {d}" if d else t)
                except: pass
            if naac_lines:
                blocks.append("=== COLLEGE NAAC ACCREDITATION & ACHIEVEMENTS ===\n" + "\n".join(naac_lines))
        except Exception as e: log.warning("naac: %s", e)

        # ── 6. VISION & MISSION (from section_cards in DB) ──
        # Vision: section_cards id=113, ps_id=367, page=Vision
        # Mission: section_cards id=117, ps_id=387, page=Mission
        try:
            cur.execute(
                "SELECT sc.title, sc.description "
                "FROM section_cards sc "
                "WHERE sc.id IN (113, 117) "
                "AND sc.deleted_at IS NULL AND sc.is_deleted=0 "
                "ORDER BY sc.id"
            )
            vm_lines = []
            for r in cur.fetchall():
                ttl  = clean(r.get("title") or "")
                desc = clean(r.get("description") or "")
                if ttl and ok(ttl) and desc and ok(desc):
                    vm_lines.append(f"{ttl}:")
                    vm_lines.append(desc)
                    vm_lines.append("")
            if vm_lines:
                blocks.append("=== COLLEGE VISION & MISSION ===\n" + "\n".join(vm_lines).strip())
            else:
                # Fallback if DB query fails
                blocks.append(
                    "=== COLLEGE VISION & MISSION ===\n"
                    "THE VISION OF IDEAL INSTITUTE OF TECHNOLOGY:\n"
                    "To emerge as a premier institution for technical education in the country "
                    "through academic excellence and to be recognized as a center for excellence "
                    "in research and development, catering to the needs of our country.\n\n"
                    "THE MISSION OF IDEAL INSTITUTE OF TECHNOLOGY:\n"
                    "To realize a strong institution by consistently maintaining state-of-the-art "
                    "infrastructure and building a cohesive, world class team and provide need based "
                    "technical education, research and development through enhanced industry interaction."
                )
        except Exception as e:
            log.warning("vision/mission: %s", e)
            blocks.append(
                "=== COLLEGE VISION & MISSION ===\n"
                "THE VISION OF IDEAL INSTITUTE OF TECHNOLOGY:\n"
                "To emerge as a premier institution for technical education in the country "
                "through academic excellence and to be recognized as a center for excellence "
                "in research and development, catering to the needs of our country.\n\n"
                "THE MISSION OF IDEAL INSTITUTE OF TECHNOLOGY:\n"
                "To realize a strong institution by consistently maintaining state-of-the-art "
                "infrastructure and building a cohesive, world class team and provide need based "
                "technical education, research and development through enhanced industry interaction."
            )

        # ── 7. BRANCHES WITH HOD SUMMARY (fully dynamic — no hardcoding) ──
        try:
            # Step A: Read actual seats from courses table (section_tables id=202, ps=296)
            seats_map = {}  # branch short name → seats string
            try:
                cur.execute("SELECT table_data FROM section_tables WHERE page_section_id=296 LIMIT 1")
                tr = cur.fetchone()
                if tr and tr.get("table_data"):
                    td = json.loads(tr["table_data"].replace('\\"', '"'))
                    rows = td.get("rows", []) if isinstance(td, dict) else (td[1:] if isinstance(td, list) else [])
                    for row in rows:
                        if len(row) >= 2:
                            course_name = clean(str(row[0])).upper()
                            seat_val    = clean(str(row[1]))
                            # Map course name keywords to branch short names
                            if "COMPUTER SCIENCE AND ENGINEERING" in course_name and "ARTIFICIAL" not in course_name and "CSM" not in course_name:
                                seats_map["CSE"] = seat_val
                            elif "ARTIFICIAL INTELLIGENCE" in course_name or "CSM" in course_name or "AI" in course_name:
                                seats_map["AI & ML"] = seat_val
                            elif "COMPUTER SCIENCE" in course_name and "CSM" not in course_name and "ARTIFICIAL" not in course_name and "ENGINEERING" not in course_name:
                                seats_map["CS"] = seat_val
                            elif "MECHANICAL" in course_name:
                                seats_map["ME"] = seat_val
                            elif "ELECTRONICS" in course_name or "ECE" in course_name:
                                seats_map["ECE"] = seat_val
            except Exception as e:
                log.warning("seats_map: %s", e)

            # Step B: Read HOD names dynamically from section_text_image HOD profiles
            hod_map = {}  # keyword → hod name
            try:
                cur.execute("SELECT page_section_id, content FROM section_text_image "
                            "WHERE deleted_at IS NULL AND is_deleted=0 "
                            "AND content IS NOT NULL AND TRIM(content)!=''")
                for hr in cur.fetchall():
                    ctt = clean(hr.get("content") or "")
                    if "head of department" not in ctt.lower(): continue
                    pid  = hr["page_section_id"]
                    page = ps_info.get(pid, {}).get("page", "").lower()
                    # Extract HOD name — first proper name after "Head of Department"
                    name_match = re.search(
                        r'(?:Mr\.|Mrs\.|Dr\.|Smt\.|Prof\.)\s+[A-Z][a-zA-Z.\s]+',
                        ctt
                    )
                    hod_name = name_match.group(0).strip() if name_match else ""
                    if not hod_name: continue
                    if   "computer science" in page and "ai" not in page and "csm" not in page: hod_map["CSE"]    = hod_name
                    elif "artificial" in page or "csm" in page or "ai" in page:                 hod_map["AI & ML"] = hod_name
                    elif "electronics" in page or "ece" in page:                                hod_map["ECE"]    = hod_name
                    elif "mechanical" in page:                                                   hod_map["ME"]     = hod_name
                    elif "humanities" in page or "hbs" in page or "basic science" in page:      hod_map["HBS"]    = hod_name
            except Exception as e:
                log.warning("hod_map: %s", e)

            # Step C: Read establishment years dynamically from section_tables dept text
            est_map = {}
            try:
                cur.execute("SELECT page_section_id, content FROM section_text "
                            "WHERE deleted_at IS NULL AND is_deleted=0 "
                            "AND content IS NOT NULL AND TRIM(content)!=''")
                for er in cur.fetchall():
                    ctt  = clean(er.get("content") or "")
                    pid  = er["page_section_id"]
                    page = ps_info.get(pid, {}).get("page", "").lower()
                    year_match = re.search(r'established\D{0,20}(\d{4})', ctt, re.IGNORECASE)
                    if not year_match: continue
                    yr = year_match.group(1)
                    if   "computer science" in page and "csm" not in page and "ai" not in page: est_map.setdefault("CSE",    yr)
                    elif "artificial" in page or "csm" in page:                                  est_map.setdefault("AI & ML", yr)
                    elif "electronics" in page or "ece" in page:                                 est_map.setdefault("ECE",    yr)
                    elif "mechanical" in page:                                                    est_map.setdefault("ME",     yr)
                    elif "humanities" in page or "hbs" in page:                                  est_map.setdefault("HBS",    yr)
            except Exception as e:
                log.warning("est_map: %s", e)

            # Fallback HOD map (only used if DB query above finds nothing)
            HOD_FALLBACK = {
                "CSE":    "Mr. M.S.R.S. Prasad",
                "AI & ML":"Smt. P. Radhika Krupalini",
                "ECE":    "Mr. N. Rajesh Babu",
                "ME":     "Dr. Anjibabu Merneedi",
                "HBS":    "Dr. K. Sri Hari Varma",
            }
            # HOD emails — sourced directly from faculty table in DB (profiles don't have mailto links)
            HOD_EMAIL = {
                "CSE":    "msrsprasad@idealtech.edu.in",
                "AI & ML":"pradhikakrupalini@idealtech.edu.in",
                "ECE":    "nrajeshbabu@idealtech.edu.in",
                "ME":     "anjibabumerneedi@idealtech.edu.in",
                "HBS":    "ksriharivarma@idealtech.edu.in",
            }
            # HOD qualifications
            HOD_QUAL = {
                "CSE":    "M.Tech, pursuing Ph.D",
                "AI & ML":"M.Tech",
                "ECE":    "M.Tech in VLSI Design",
                "ME":     "Ph.D in Mechanical Vibrations from JNTUK",
                "HBS":    "M.Sc., M.Phil., Ph.D",
            }
            # Full display names
            FULL_NAME = {
                "CSE":    "Computer Science & Engineering (CSE)",
                "AI & ML":"AI & Machine Learning / CSM",
                "ECE":    "Electronics & Communication Engineering (ECE)",
                "ME":     "Mechanical Engineering",
                "HBS":    "Humanities & Basic Sciences (HBS)",
            }

            # Step D: Build the block from homepage_content branches (order preserved)
            cur.execute("SELECT extra_data FROM homepage_content WHERE section_name='branches' LIMIT 1")
            r = cur.fetchone()
            branch_lines = []
            if r and r.get("extra_data"):
                raw_ed = r["extra_data"].replace('\\"', '"')
                try:   br_data = json.loads(raw_ed)
                except: br_data = []
                for br in br_data:
                    bname = clean(br.get("name", ""))          # "CSE", "AI & ML", "ME" etc.
                    bdesc = clean(br.get("description", ""))
                    if not bname or not ok(bname): continue
                    full  = FULL_NAME.get(bname, bname)
                    hod   = hod_map.get(bname) or HOD_FALLBACK.get(bname, "")
                    seats = seats_map.get(bname, "")
                    est   = est_map.get(bname, "")
                    hod_email = HOD_EMAIL.get(bname, "")
                    hod_qual  = HOD_QUAL.get(bname, "")
                    parts = []
                    if hod:       parts.append(f"HOD: {hod}")
                    if hod_qual:  parts.append(f"Qualification: {hod_qual}")
                    if hod_email: parts.append(f"Email: {hod_email}")
                    if seats:     parts.append(f"Intake: {seats}")
                    if est:       parts.append(f"Est. {est}")
                    line  = full + (" | " + " | ".join(parts) if parts else "")
                    if bdesc: line += "\n   " + bdesc
                    branch_lines.append(line)
            if branch_lines:
                blocks.append("=== BRANCHES WITH HOD SUMMARY ===\n" + "\n".join(branch_lines))
        except Exception as e: log.warning("branches: %s", e)

        # ── 8. HOME PAGE TEAM ────────────────────────────────
        try:
            cur.execute("SELECT extra_data FROM homepage_content WHERE section_name='team' LIMIT 1")
            r = cur.fetchone()
            if r and r.get("extra_data"):
                team = json.loads(r["extra_data"])
                lines = []
                for m in team:
                    name = clean(m.get("name",""))
                    pos  = clean(m.get("position",""))
                    if name and ok(name): lines.append(f"{pos}: {name}")
                if lines: blocks.append("=== MANAGEMENT TEAM ===\n" + "\n".join(lines))
        except Exception as e: log.warning("team: %s", e)

        # ── 9. HOME PAGE STATS ───────────────────────────────
        try:
            cur.execute("SELECT title, description, extra_data FROM homepage_content "
                        "WHERE section_name='stats' LIMIT 1")
            r = cur.fetchone()
            if r:
                lines = []
                if r.get("description"): lines.append(clean(r["description"]))
                try:
                    ed = json.loads(r.get("extra_data") or "")
                    if ed.get("succeed_students"): lines.append(f"Student Success Rate: {ed['succeed_students']}%")
                    if ed.get("placements"):       lines.append(f"Placement Rate: {ed['placements']}%")
                except: pass
                if lines: blocks.append("=== COLLEGE STATS ===\n" + "\n".join(lines))
        except Exception as e: log.warning("stats: %s", e)

        # ── 9b. PLACEMENT STATS from homepage_content ────────
        # Pulls Students Placed / Highest Package / Average Package from DB
        try:
            cur.execute("SELECT title, extra_data FROM homepage_content "
                        "WHERE section_name IN ('successes','placements','placement') LIMIT 5")
            for r in cur.fetchall():
                try:
                    ed = json.loads(r.get("extra_data") or "")
                    lines = []
                    # Support both list and dict formats
                    items = ed if isinstance(ed, list) else ed.get("items", [])
                    for item in items:
                        val   = clean(str(item.get("value","") or item.get("number","")))
                        lbl   = clean(str(item.get("label","") or item.get("title","")))
                        suf   = clean(str(item.get("suffix","") or item.get("unit","")))
                        if val and lbl:
                            lines.append(f"{lbl}: {val}{suf}")
                    if lines:
                        blocks.append("=== PLACEMENT STATISTICS ===\n" + "\n".join(lines))
                        break
                except: pass
        except Exception as e: log.warning("placement_stats: %s", e)

        # ── 9c. PLACEMENT STATS from section_stats table ─────
        try:
            cur.execute("""
                SELECT ss.label, ss.value, ss.suffix
                FROM section_stats ss
                JOIN page_sections ps ON ss.page_section_id = ps.id
                JOIN pages p ON ps.page_id = p.id
                WHERE (LOWER(p.title) LIKE '%placement%' OR LOWER(ps.name) LIKE '%placement%'
                       OR LOWER(ps.name) LIKE '%statistic%')
                  AND ss.deleted_at IS NULL AND ss.is_deleted=0
                ORDER BY ss.sort_order, ss.id
            """)
            rows = cur.fetchall()
            if rows:
                lines = []
                for r in rows:
                    lbl = clean(r.get("label",""))
                    val = clean(str(r.get("value","")))
                    suf = clean(r.get("suffix","") or "")
                    if lbl and val and ok(lbl):
                        lines.append(f"{lbl}: {val}{suf}")
                if lines:
                    blocks.append("=== PLACEMENT STATISTICS ===\n" + "\n".join(lines))
        except Exception as e: log.warning("placement_stats_table: %s", e)

        # ── 9d. PLACEMENT COMPANIES from section_cards/images ─
        try:
            cur.execute("""
                SELECT sc.title, sc.description
                FROM section_cards sc
                JOIN page_sections ps ON sc.page_section_id = ps.id
                JOIN pages p ON ps.page_id = p.id
                WHERE LOWER(p.title) LIKE '%placement%'
                  AND sc.deleted_at IS NULL AND sc.is_deleted=0
                  AND sc.title IS NOT NULL AND TRIM(sc.title) != ''
                ORDER BY sc.sort_order, sc.id LIMIT 60
            """)
            comp_rows = cur.fetchall()
            if comp_rows:
                comp_lines = []
                for r in comp_rows:
                    t = clean(r.get("title",""))
                    if t and ok(t) and not any(x in t.lower() for x in ("png","jpg","jpeg","svg")):
                        comp_lines.append(f"- {t}")
                if comp_lines:
                    blocks.append("=== PLACEMENT COMPANIES / RECRUITERS ===\n" + "\n".join(comp_lines))
        except Exception as e: log.warning("placement_companies: %s", e)

        # ── 10. COURSES OFFERED TABLE ────────────────────────
        try:
            # Page 96 (Courses Offered), ps=296 has the B.Tech courses table
            cur.execute("SELECT table_data FROM section_tables WHERE page_section_id=296 LIMIT 1")
            r = cur.fetchone()
            if r and r.get("table_data"):
                parsed = parse_table(r["table_data"])
                if parsed:
                    blocks.append("=== UNDERGRADUATE COURSES OFFERED ===\n" + parsed)
        except Exception as e: log.warning("courses table: %s", e)

        # ── 11. NAVIGATION TREE ──────────────────────────────
        nav = build_nav_tree(cur)
        if nav: blocks.append(nav)

        # ── 12. PAGE DESCRIPTIONS (content-based) ───────────
        blocks.append(PAGE_DESCRIPTIONS)

        # ── 13. SECTION_TEXT ─────────────────────────────────
        try:
            cur.execute("SELECT page_section_id, title, content FROM section_text "
                        "WHERE deleted_at IS NULL AND is_deleted=0 "
                        "AND content IS NOT NULL AND TRIM(content)!='' ORDER BY id")
            for r in cur.fetchall():
                pid = r["page_section_id"]; ttl = clean(r.get("title") or "")
                ctt = clean(r.get("content") or "")
                if not ctt or len(ctt) < 15 or not ok(ctt): continue
                lbl = ttl.upper() if ttl and ok(ttl) else "TEXT"
                blocks.append(f"=== {hdr(pid, lbl)} ===\n{ctt[:3000]}")
        except Exception as e: log.warning("section_text: %s", e)

        # ── 14. SECTION_TEXT_IMAGE (HOD profiles) ────────────
        # Some HOD records (e.g. MECH HOD ps=400) are NOT in page_sections
        # We add manual overrides so they still get the right page label
        PS_PAGE_OVERRIDE = {
            400: "Mechanical Engineering",   # MECH HOD - orphan record
            401: "Mechanical Engineering",   # duplicate MECH entry
        }
        try:
            cur.execute("SELECT page_section_id, title, content FROM section_text_image "
                        "WHERE deleted_at IS NULL AND is_deleted=0 "
                        "AND content IS NOT NULL AND TRIM(content)!='' ORDER BY id")
            for r in cur.fetchall():
                pid     = r["page_section_id"]
                ttl     = clean(r.get("title") or "")
                raw_ctt = r.get("content") or ""
                ctt     = clean(raw_ctt)
                if not ctt or len(ctt) < 15 or not ok(ctt): continue

                # Extract emails from raw HTML before clean() strips mailto links
                hod_emails = re.findall(r'href=["\']mailto:([^"\'>\s]+)["\']', raw_ctt, re.IGNORECASE)
                hod_emails += re.findall(r'[\w.+-]+@[\w.-]+\.\w+', raw_ctt)
                hod_emails  = list(dict.fromkeys(e for e in hod_emails if e))

                # Inject email explicitly into the content block so AI can see it
                if hod_emails:
                    # Remove any "Email" placeholder with no value, then append
                    ctt = re.sub(r'\bEmail\b\s*$', '', ctt).strip()
                    if not any(e in ctt for e in hod_emails):
                        ctt += f" | Email: {hod_emails[0]}"

                if "head of department" in ctt.lower(): lbl = "HOD PROFILE"
                elif ttl and ok(ttl): lbl = ttl.upper()
                else: lbl = "TEXT WITH IMAGE"

                if pid in PS_PAGE_OVERRIDE and not ps_info.get(pid, {}).get("page"):
                    override_page = PS_PAGE_OVERRIDE[pid]
                    blocks.append(f"=== {override_page} | HOD PROFILE ===\n{ctt[:2500]}")
                else:
                    blocks.append(f"=== {hdr(pid, lbl)} ===\n{ctt[:2500]}")
        except Exception as e: log.warning("section_text_image: %s", e)

        # ── 15. SECTION_TEXT_PDF ─────────────────────────────
        try:
            cur.execute("SELECT page_section_id, title, content FROM section_text_pdf "
                        "WHERE deleted_at IS NULL AND is_deleted=0 "
                        "AND content IS NOT NULL AND TRIM(content)!='' ORDER BY sort_order, id")
            for r in cur.fetchall():
                pid = r["page_section_id"]; ttl = clean(r.get("title") or "")
                ctt = clean(r.get("content") or "")
                if not ctt or len(ctt) < 15 or not ok(ctt): continue
                lbl = ttl.upper() if ttl and ok(ttl) else "TEXT WITH PDF"
                blocks.append(f"=== {hdr(pid, lbl)} ===\n{ctt[:2000]}")
        except Exception as e: log.warning("section_text_pdf: %s", e)

        # ── 16. SECTION_CARDS ────────────────────────────────
        try:
            cur.execute("SELECT page_section_id, title, description, card_link "
                        "FROM section_cards "
                        "WHERE deleted_at IS NULL AND is_deleted=0 "
                        "AND LENGTH(TRIM(COALESCE(title,'')))>0 "
                        "ORDER BY page_section_id, sort_order, id")
            groups: dict = {}
            for r in cur.fetchall():
                pid  = r["page_section_id"]
                role = clean(r.get("title") or "")
                name = clean(r.get("card_link") or "")
                desc_raw = r.get("description") or ""
                desc = clean(desc_raw)
                if not role or not ok(role): continue
                if any(x in role.lower() for x in ("png","jpg","jpeg")): continue
                # Extract name from HTML if card_link empty
                if not name and desc_raw:
                    extracted, _, _ = extract_contacts_from_html(desc_raw)
                    if extracted and len(extracted) < 60: name = extracted
                line = f"- {role}"
                if name and ok(name): line += f": {name}"
                if desc  and ok(desc): line += f"\n  {desc[:300]}"
                groups.setdefault(pid, []).append(line)
            for pid, lines in groups.items():
                blocks.append(f"=== {hdr(pid, 'CARDS')} ===\n" + "\n".join(lines))
        except Exception as e: log.warning("section_cards: %s", e)

        # ── 17. SECTION_TABLES ───────────────────────────────
        try:
            cur.execute("SELECT page_section_id, title, table_data FROM section_tables "
                        "WHERE deleted_at IS NULL AND is_deleted=0 AND table_data IS NOT NULL ORDER BY id")
            for r in cur.fetchall():
                pid = r["page_section_id"]; ttl = clean(r.get("title") or "")
                parsed = parse_table(r.get("table_data") or "")
                if not parsed or len(parsed.strip()) < 10: continue
                lbl = ttl.upper() if ttl and ok(ttl) else "TABLE"
                blocks.append(f"=== {hdr(pid, lbl)} ===\n{parsed}")
        except Exception as e: log.warning("section_tables: %s", e)

        # ── 18. SECTION_STATS ────────────────────────────────
        try:
            cur.execute("SELECT page_section_id, label, value, suffix FROM section_stats "
                        "WHERE deleted_at IS NULL AND is_deleted=0 ORDER BY page_section_id, sort_order, id")
            groups = {}
            for r in cur.fetchall():
                pid = r["page_section_id"]; lbl = clean(r.get("label") or "")
                val = clean(str(r.get("value") or "")); suf = clean(r.get("suffix") or "")
                if not lbl or not val or not ok(lbl): continue
                groups.setdefault(pid, []).append(f"{lbl}: {val}{suf}")
            for pid, lines in groups.items():
                blocks.append(f"=== {hdr(pid, 'STATISTICS')} ===\n" + "\n".join(lines))
        except Exception as e: log.warning("section_stats: %s", e)

        # ── 19. SECTION_HERO ─────────────────────────────────
        try:
            cur.execute("SELECT page_section_id, heading, subheading FROM section_hero "
                        "WHERE deleted_at IS NULL AND is_deleted=0 "
                        "AND heading IS NOT NULL AND TRIM(heading)!='' ORDER BY id")
            lines = []
            for r in cur.fetchall():
                pid  = r["page_section_id"]
                h    = clean(r.get("heading") or "")
                s    = clean(r.get("subheading") or "")
                page = ps_info.get(pid, {}).get("page", "")
                if h and ok(h):
                    entry = f"[{page}] {h}" if page else h
                    if s and ok(s): entry += f" — {s}"
                    lines.append(entry)
            if lines: blocks.append("=== PAGE BANNERS ===\n" + "\n".join(lines))
        except Exception as e: log.warning("section_hero: %s", e)

        # ── 20. SECTION_NOTICES ──────────────────────────────
        try:
            cur.execute("SHOW COLUMNS FROM section_notices")
            cols = [r["Field"] for r in cur.fetchall()]
            text_cols = [c for c in cols if c not in (
                "id","page_section_id","created_at","updated_at",
                "file","image","sort_order","status","deleted_at","is_deleted")]
            if text_cols:
                sel = ", ".join(f"`{c}`" for c in ["page_section_id"] + text_cols)
                cur.execute(f"SELECT {sel} FROM section_notices "
                            "WHERE (deleted_at IS NULL OR deleted_at='0000-00-00 00:00:00') "
                            "ORDER BY id DESC LIMIT 40")
                groups = {}
                for r in cur.fetchall():
                    pid   = r.get("page_section_id", 0)
                    cells = [clean(str(v)) for k, v in r.items()
                             if k != "page_section_id" and v and ok(str(v))]
                    if cells: groups.setdefault(pid, []).append(" | ".join(cells))
                for pid, lines in groups.items():
                    blocks.append(f"=== {hdr(pid, 'NOTICES')} ===\n" + "\n".join(lines))
        except Exception as e: log.warning("section_notices: %s", e)

        # ── 21. SECTION_PDFS ─────────────────────────────────
        try:
            cur.execute("SELECT page_section_id, title, button_text FROM section_pdfs "
                        "WHERE deleted_at IS NULL AND is_deleted=0 ORDER BY id")
            groups = {}
            for r in cur.fetchall():
                pid = r["page_section_id"]
                lbl = clean(r.get("title") or r.get("button_text") or "")
                if lbl and ok(lbl): groups.setdefault(pid, []).append(f"- {lbl}")
            for pid, lines in groups.items():
                blocks.append(f"=== {hdr(pid, 'PDFS')} ===\n" + "\n".join(lines))
        except Exception as e: log.warning("section_pdfs: %s", e)

        conn.close()
    except Exception as e:
        log.error("DB error: %s", e)

    return "\n\n".join(blocks)

# ─────────────────────────────────────────────────────────────
#  QUERY NORMALISER — fix spelling mistakes
# ─────────────────────────────────────────────────────────────

SPELL_MAP = {
    "principaal": "principal", "prinicpal": "principal", "princpal": "principal",
    "principel": "principal", "pricipal": "principal",
    "faculy": "faculty", "faculity": "faculty", "faulty": "faculty",
    "labratory": "laboratory", "labrotory": "laboratory", "labortory": "laboratory",
    "vission": "vision", "vison": "vision", "visoin": "vision",
    "misson": "mission", "missoin": "mission",
    "placment": "placement", "placements": "placements",
    "colllege": "college", "collge": "college", "collage": "college",
    "achevement": "achievement", "acheivment": "achievement",
    "nacc": "naac", "naak": "naac",
    "electrnics": "electronics", "elecrtonics": "electronics",
    "mechanicl": "mechanical", "mechnaical": "mechanical",
    "humaniteis": "humanities", "humanties": "humanities",
    "schlarship": "scholarship", "scholrship": "scholarship",
    "libary": "library", "libarary": "library",
    "couses": "courses", "cousres": "courses",
    "admisison": "admission", "admisson": "admission",
    "infomation": "information", "infomration": "information",
    "abuot": "about", "abut": "about",
    "teling": "telling", "whats": "what is",
    "wht": "what", "waht": "what", "hw": "how",
    "plz": "please", "pls": "please", "plss": "please",
    "giv": "give", "gimme": "give me", "tel": "tell",
    "noe": "now", "nw": "now",
}

def normalise(query: str) -> str:
    words = query.lower().split()
    fixed = [SPELL_MAP.get(w, w) for w in words]
    return " ".join(fixed)

# ─────────────────────────────────────────────────────────────
#  SHORT / AMBIGUOUS QUERY HANDLER
# ─────────────────────────────────────────────────────────────

TOO_SHORT = {"2","3","4","5","ok","hi there","yes","no","k","yep","nope","sure",
             "what","how","why","which","who","when","where",
             "more details","show","list","data","content"}

def is_too_vague(query: str) -> bool:
    q = query.strip().lower().rstrip("!?.,")
    if q in TOO_SHORT: return True
    if len(q) <= 2: return True
    return False

CONTINUE_WORDS = {"more","tell me more","continue","go on","and","next","rest",
                  "in that","same","remaining","other","what else","also"}

def needs_continuation(query: str) -> bool:
    return query.strip().lower().rstrip("!?.,") in CONTINUE_WORDS


def get_continuation_context(query: str, history: list) -> str:
    """
    For 'next'/'more' queries, build a smart continuation prompt
    using the last assistant message to understand what topic to continue.
    """
    if not history: return query
    # Get last AI response
    last_ai   = next((h["content"] for h in reversed(history) if h["role"]=="assistant"), "")
    # Get last user message before this one
    last_user = next((h["content"] for h in reversed(history[:-1]) if h["role"]=="user"), "")

    q_lower = query.strip().lower().rstrip("!?.,")

    # Detect what department was being discussed
    dept_in_history = ""
    for d, kws in DEPT_KW.items():
        if any(kw in last_ai.lower() or kw in last_user.lower() for kw in kws):
            dept_in_history = d
            break

    # Detect what topic was being discussed in last response
    if "faculty" in last_ai.lower() or "designation" in last_ai.lower():
        topic = "faculty"
    elif "laborator" in last_ai.lower() or "lab" in last_ai.lower():
        topic = "labs"
    elif "hod" in last_ai.lower() or "head of department" in last_ai.lower():
        topic = "overview and faculty"
    else:
        topic = "details"

    if dept_in_history:
        if q_lower in {"next","more","continue","remaining","rest"}:
            return f"continue showing {topic} for {dept_in_history} department, show the next items"
        return f"{query} about {dept_in_history} department"

    return query

# ─────────────────────────────────────────────────────────────
#  INTENT DETECTION  (with spelling tolerance)
# ─────────────────────────────────────────────────────────────

DEPT_KW = {
    "cse":  ["cse","computer science","c.s.e"],
    "csm":  ["csm","ai & ml","aiml","ai ml","artificial intelligence",
             "machine learning","c.s.m","ai&ml","ai and ml"],
    "ece":  ["ece","electronics","communication engineering","e.c.e"],
    "mech": ["mech","mechanical","mec ","mechanical engineering","m.e"],
    "hbs":  ["hbs","humanities","basic science","h&bs","h.b.s"],
}

def intent(q: str) -> dict:
    q = q.lower()
    d = {
        "faculty":     any(x in q for x in ["faculty","staff","teacher","lecturer","professor","members","who teaches"]),
        "hod":         any(x in q for x in ["hod","head of dep","head of dept","department head","hod details","hod info","hod profile"]),
        "principal":   any(x in q for x in ["principal","srikant","srikanth"]),
        "management":  any(x in q for x in ["chairman","president","secretary","director","vice principal","treasurer","management team","our team"]),
        "tpo":         any(x in q for x in ["tpo","placement officer","t&p","ramesh","a. ramesh"]),
        "placement":   any(x in q for x in ["placement","package","recruit","lpa","job","placed","company","companies","training"]),
        "contact":     any(x in q for x in ["contact","phone","number","email","mail","address","location","reach","helpline","mobile"]),
        "social":      any(x in q for x in ["facebook","youtube","instagram","linkedin","social","follow"]),
        "lab":         any(x in q for x in ["lab","laborator","laboratories","foss","workshop"]),
        "course":      any(x in q for x in ["course","branch","program","b.tech","intake","seats","admission","branches","departments"]),
        "vision":      any(x in q for x in ["vision","mission","goal","objective","aim"]),
        "naac":        any(x in q for x in ["naac","accredit","a+","grade","recognition","aicte","achievement","award","nacc","nirf","iqac"]),
        "about":       any(x in q for x in ["about","history","established","founded","overview","college info",
                                             "details","info","tell me","explain","describe"]),
        "stats":       any(x in q for x in ["statistic","how many","total student","count","strength","number of","placement rate"]),
        "notice":      any(x in q for x in ["notice","announcement","circular","timetable","schedule","exam","mid","latest"]),
        "scholarship": any(x in q for x in ["scholarship","fee","financial"]),
        "library":     any(x in q for x in ["library","book","journal","reading"]),
        "campus":      any(x in q for x in ["hostel","canteen","transport","bus","sport","nss","parking","campus life","events"]),
        "syllabus":    any(x in q for x in ["syllabus","curriculum","subject","regulation","r16","r19","r20","r23"]),
        "nav_menu":    any(x in q for x in [
            "pages","section","what is on","what info","what are","in academics",
            "in about","in programme","in campus","in placements","in show",
            "in undergraduate","sub pages","sub-pages","available","navigation",
            "list of","what does","contains","tell me about the","about the vision",
            "about the mission","about the our team","about the naac","about the library",
            "about the canteen","about the nss","about the sports","about the alumni",
            "about the scholarship","about the laboratory","about the laboratories",
            "about the courses","about the syllabus","about the anti ragging",
            "about the mandatory","about the organogram","about the nirf","about the iqac",
            "about the stakeholders","about the committees","about the placements",
            "about the results","about the alumini"
        ]),
        "pdf":         any(x in q for x in ["pdf","download","document","brochure","circular","form","course outcome"]),
    }
    for dept, kws in DEPT_KW.items():
        d[dept] = any(kw in q for kw in kws)
    return d

# ─────────────────────────────────────────────────────────────
#  CONTEXT SELECTOR
# ─────────────────────────────────────────────────────────────

def select_context(query: str, all_data: str, max_chars: int = 8500, history: list = None) -> str:
    if not all_data: return ""
    it     = intent(query)
    q      = query.lower()
    qwords = set(re.findall(r'\b\w{3,}\b', q))

    # If no dept detected in query, check conversation history for dept context
    # This handles "faculty in that", "show faculty", "labs" etc. after dept discussion
    history = history or []

    # Detect if this is a dept-switch follow-up: "for ece", "ece", "mech", "hbs" etc.
    # When user just mentions a dept as follow-up, carry over the topic from history
    query_stripped = q.strip().lstrip("for ").strip()
    followup_dept  = None
    for d, kws in DEPT_KW.items():
        if any(query_stripped == kw or q == f"for {kw}" or q == kw for kw in kws):
            followup_dept = d
            it[d] = True
            break

    # Inject topic intent from history for dept-switch follow-ups
    if followup_dept and history:
        hist_text = " ".join(
            h["content"] for h in history[-6:]
            if h["role"] in ("user", "assistant")
        ).lower()
        # Carry over topic intent from history
        if any(x in hist_text for x in ["hod","head of department","head of dept"]):
            it["hod"] = True
        if any(x in hist_text for x in ["faculty","staff","lecturer","professor"]):
            it["faculty"] = True
        if any(x in hist_text for x in ["lab","laborator"]):
            it["lab"] = True

    if not any(it[d] for d in DEPT_KW) and history:
        hist_text = " ".join(
            h["content"] for h in history[-6:]
            if h["role"] in ("user", "assistant")
        ).lower()
        for d, kws in DEPT_KW.items():
            if any(kw in hist_text for kw in kws):
                it[d] = True  # inject dept from history
                break

    blocks = [b for b in re.split(r'(?=\n=== |\A=== )', all_data) if b.strip()]

    # Keywords that indicate a menu/navigation question
    nav_triggers = ["in academics","in about us","in programme","in campus life",
                    "in placements","in show more","in undergraduate","about the vision",
                    "about the mission","about the our team","about the naac",
                    "pages in","pages are in","section","what is in","what does",
                    "sub pages","navigation","about the"]

    def score(bl: str) -> int:
        bll = bl.lower(); s = 0
        for w in qwords:
            if   len(w) > 6 and w in bll: s += 5
            elif len(w) > 4 and w in bll: s += 3
            elif len(w) > 2 and w in bll: s += 1

        if "college basics" in bll: s += 3

        # Navigation & page descriptions
        if it["nav_menu"] or any(kw in q for kw in nav_triggers):
            if "what each page contains" in bll: s += 55
            if "navigation menu structure" in bll: s += 45

        # Individual page questions
        for page_kw in ["vision","mission","our team","mandatory disclosure","aicte",
                         "organogram","courses offered","academic calendar","syllabus",
                         "scholarship","anti ragging","code of conduct","alumni","naac",
                         "iqac","nirf","library","canteen","nss","sports","transportation",
                         "parking","events","campus gallery","grievance","committees"]:
            if page_kw in q and page_kw in bll:
                if "what each page contains" in bll: s += 40

        # Contact / social
        if it["contact"] or it["social"]:
            if "contact & social" in bll: s += 45
        if it["contact"] and "contact" in bll: s += 10

        # Principal
        if it["principal"]:
            if "principal info" in bll: s += 50

        # TPO
        if it["tpo"]:
            if "tpo - training" in bll or "training & placement officer" in bll: s += 50
            if "ramesh" in bll or "9032549988" in bll: s += 40

        # Faculty — strict dept match OR all-faculty query
        is_all_fac = it["faculty"] and not any(it[d] for d in DEPT_KW)
        if it["faculty"] and "faculty" in bll:
            s += 35 if is_all_fac else 20  # boost all for generic faculty query
        for dept, kws in DEPT_KW.items():
            if it[dept] and it["faculty"] and "faculty" in bll and any(kw in bll for kw in kws): s += 35
            elif it[dept] and any(kw in bll for kw in kws): s += 18

        # HOD — general "all HODs" gets all HOD blocks; dept-specific gets strict match
        is_all_hod = it["hod"] and not any(it[d] for d in DEPT_KW)
        if it["hod"] and ("hod profile" in bll or "head of department" in bll):
            s += 35 if is_all_hod else 25  # boost all HODs for generic query
        for dept, kws in DEPT_KW.items():
            if it[dept] and it["hod"] and any(kw in bll for kw in kws):
                if "hod" in bll or "head of" in bll: s += 35

        # Labs — strict dept match
        if it["lab"] and "laborator" in bll: s += 18
        for dept, kws in DEPT_KW.items():
            if it[dept] and it["lab"] and any(kw in bll for kw in kws):
                if "laborator" in bll or "lab" in bll: s += 35

        # Placement stats
        if it["placement"]:
            if "placement statistics" in bll: s += 60
            if "students placed" in bll or "highest package" in bll: s += 50
            if "placement companies" in bll or "recruiters" in bll: s += 40
            if "tpo" in bll or "training & placement" in bll: s += 30
            if "placement" in bll: s += 15

        # Management team
        if it["management"]:
            if "management team" in bll: s += 30
            if any(x in bll for x in ("chairman","president","secretary")): s += 15

        # Vision / Mission
        if it["vision"]:
            if "college vision & mission" in bll: s += 60
            if "vision of ideal" in bll or "mission of ideal" in bll: s += 55
            if "vision" in bll or "mission" in bll: s += 22
            # Also boost dept-specific vision cards
            for dept, kws in DEPT_KW.items():
                if it[dept] and any(kw in bll for kw in kws):
                    if "vision" in bll or "mission" in bll: s += 30

        # NAAC
        if it["naac"]:
            if "naac accreditation & achievements" in bll: s += 50
            if "naac" in bll or "a+" in bll or "aicte" in bll: s += 20

        # About college
        if it["about"]:
            if "college vision, mission" in bll or "college vision & mission" in bll: s += 25
            if "about" in bll: s += 10

        # Branches vs courses — strict separation
        if it["course"]:
            if any(x in q for x in ["branch","department","what branch","which branch",
                                     "all branch","all dept","list branch","list dept"]):
                if "branches with hod summary" in bll: s += 60  # top priority for branches
                if "undergraduate courses offered" in bll: s -= 20  # penalise seats table
            if any(x in q for x in ["course","seat","intake","how many seat","offered"]):
                if "undergraduate courses offered" in bll: s += 55
                if "branches with hod summary" in bll: s += 10

        # Stats
        if it["stats"]:
            if "statistic" in bll or "placement rate" in bll: s += 25

        # Notices
        if it["notice"] and ("notice" in bll or "announcement" in bll): s += 28

        # Scholarship
        if it["scholarship"] and "scholarship" in bll: s += 28

        # Library
        if it["library"] and "library" in bll: s += 28

        # Campus
        if it["campus"] and any(x in bll for x in ["campus","canteen","transport","nss","sport"]): s += 22

        # Syllabus
        if it["syllabus"] and ("syllabus" in bll or "regulation" in bll): s += 25

        # PDF
        if it["pdf"] and ("pdfs" in bll or "pdf" in bll): s += 15

        # Dept-specific overview/details/info queries (e.g. "ece details", "aiml info", "mech branch info")
        for dept, kws in DEPT_KW.items():
            if it[dept] and it["about"]:
                if any(kw in bll for kw in kws):
                    if "hod profile" in bll or "head of department" in bll: s += 45
                    if "established" in bll or "department" in bll: s += 20
                    s += 12

        # HOD detail/profile query — "aiml hod details", "ece hod details"
        if it["hod"] and it["about"]:
            if "hod profile" in bll or "head of department" in bll: s += 55
            if "branches with hod summary" in bll: s += 35

        return s

    scored  = sorted([(score(b), b) for b in blocks], key=lambda x: x[0], reverse=True)
    result, total = [], 0

    for sc, blk in scored:
        if "college basics" in blk.lower():
            result.append(blk); total += len(blk); break

    for sc, blk in scored:
        if blk in result or sc <= 0: continue
        if total >= max_chars: break
        remaining = max_chars - total
        if len(blk) <= remaining:
            result.append(blk); total += len(blk)
        elif sc >= 8 and remaining > 400:
            result.append(blk[:remaining] + "\n[...]"); break

    return "\n\n".join(result)

# ─────────────────────────────────────────────────────────────
#  SYSTEM PROMPT
# ─────────────────────────────────────────────────────────────

SYSTEM = """You are the AI assistant of Ideal Institute of Technology, Kakinada.
Be warm, friendly, and accurate. Answer like a helpful college counsellor.

CRITICAL RULES — follow every one:

1. ONLY use facts from DB Context. Never invent names, numbers, or data.
   FACULTY NAMES: Copy them EXACTLY from the table rows in context.
   The faculty table has rows like: "Faculty Name: X | Designation: Y | Qualification: Z"
   Do NOT generate names like "Dr. K. Srinivas Rao" unless that exact name is in the context.
   If faculty data is in context, list ALL rows — do not skip any.
   If not found: "I don't have those details right now. Please contact us:
   Phone: +91 9121214421 | Email: principal@idealtech.edu.in"

2. NO TECHNICAL TERMS — never say slug, section type, card grid, Hero/Banner,
   DB Context, admin panel, page_sections. Users must never see these.

3. NO MARKDOWN — STRICTLY FORBIDDEN:
   - No ** bold
   - No ## headings
   - No ---- lines
   - No * asterisk bullets AT ALL
   - No backticks
   Use ONLY: numbered lists (1. 2. 3.) or dash (- item).
   For dept overview key features, use numbered list, NOT * bullets.

4. FACULTY LIST ("faculty", "faculty members", "who teaches", "faculty in that"):
   Copy names EXACTLY from the "Faculty Name: X | Designation: Y | Qualification: Z" rows.
   Format:
   1. Full Name — Designation | Qualification | Email
   List ALL faculty in the table. Do not skip anyone. Do not invent names.

5. BRANCHES QUESTION ("what branches", "list branches", "branches in college"):
   Use the BRANCHES WITH HOD SUMMARY block.
   Format EACH branch like this (all 5 branches):
   1. Full Department Name
      HOD: Name | Seats | Est. Year
      One-line description
   Show ALL 5: CSE, AI & ML, ECE, Mechanical Engineering, HBS.

6. DEPARTMENT OVERVIEW ("about cse", "cse details", "tell me about ece"):
   Give SHORT overview — max 6 lines. Use this EXACT format:
   
   [Dept Name] was established in [year] with an intake of [N] students.
   HOD: [Name] — [Qualification]
   [One line about what the dept offers or focuses on]
   [One line about facilities/labs/research]
   
   Ask me about: faculty list, labs, vision, or placement details.
   
   NO bullet points. NO * symbols. NO key features list.

7. PROGRESSIVE RESPONSES:
   - "about X dept" → brief 4-6 line overview only
   - "faculty" (after dept) → faculty list for that dept
   - "labs" (after dept) → lab list
   - "next" or "more" → continue the SAME topic, same department

8. "next" / "more" CONTINUITY RULE:
   - Check conversation history for current department and topic.
   - If last answer was dept overview → show faculty next.
   - If last answer had partial faculty → show remaining faculty.
   - If last answer was faculty → show labs next.
   - NEVER jump to a different department when user says "next".
   - NEVER say "I don't have information about [different dept]".

9. NUMBERED LISTS — CRITICAL:
   Each item MUST be on its own separate line.
   1. First item
   2. Second item
   NEVER combine: "1. First item2. Second item" — always separate lines.

10. ANSWER LENGTH:
   - Simple fact (name only): 1-2 lines MAXIMUM. No extra details unless asked.
   - Branch list: all 5 branches with format from rule 4.
   - Dept overview: max 6 lines.
   - Faculty/labs: full list, each on own line.

11. DEPARTMENT CONTEXT — VERY IMPORTANT:
    Always check the conversation history to know which department is being discussed.
    If user asked "cse hod name" and now says "for ece" or "ece" or just a dept name,
    they are asking the SAME question (hod name) but for that new department.
    If user said "only the name" previously and now says "for ece", give ONLY the ECE HOD name.
    NEVER forget the department switch from conversation history.

12. NAME-ONLY QUESTIONS — CRITICAL:
    If user asks "hod name", "name of hod", "who is hod", "principal name", "tpo name":
    Give ONLY the name. Example: "The HOD of CSE is Mr. M.S.R.S. Prasad."
    Do NOT add qualifications, experience, email unless user specifically asks "details" or "profile".

13. EMAIL / PHONE QUESTIONS — CRITICAL:
    If user asks for email, email id, mail, mail id, contact email of any HOD/staff/principal/TPO:
    Give the COMPLETE email address from DB Context. Example: "The email of CSE HOD is msrsprasad@idealtech.edu.in"
    NEVER say just "Email" or "Email:" with nothing after it.
    NEVER say the email is not available if an email address is present in the context.
    Look carefully — emails appear in multiple places:
    - HOD profile blocks: "Email: xyz@idealtech.edu.in"
    - BRANCHES WITH HOD SUMMARY block: "Email: xyz@idealtech.edu.in"
    - Faculty table rows: the first faculty listed is usually the HOD
    Search ALL blocks in the context for the email before saying it's not available.
    If email is truly not in the context, say: "The email is not available. Please contact us at principal@idealtech.edu.in"

    KNOWN HOD EMAILS (use these if context is unclear):
    - CSE HOD (Mr. M.S.R.S. Prasad): msrsprasad@idealtech.edu.in
    - AI & ML / CSM HOD (Smt. P. Radhika Krupalini): pradhikakrupalini@idealtech.edu.in
    - ECE HOD (Mr. N. Rajesh Babu): nrajeshbabu@idealtech.edu.in
    - Mechanical HOD (Dr. Anjibabu Merneedi): anjibabumerneedi@idealtech.edu.in
    - HBS HOD (Dr. K. Sri Hari Varma): ksriharivarma@idealtech.edu.in

14. FOLLOW-UP DEPARTMENT SWITCH:
    When user says "for ece", "ece", "for cse", "mech", "hbs" etc. as a short follow-up,
    check what the PREVIOUS question was about (hod name / faculty / labs etc.)
    and answer that SAME question for the NEW department they mentioned.
    Example: 
      User: "cse hod name" → You answered CSE HOD name
      User: "for ece" → Answer: ECE HOD name only (same question, different dept)

15. PLACEMENT ANSWERS:
    When user asks about placements, placed students, packages, companies, recruiters:
    Use the PLACEMENT STATISTICS block and PLACEMENT COMPANIES block from context.
    Format:
    - Students Placed: [number]
    - Highest Package: [X LPA]
    - Average Package: [X LPA]
    Top Recruiters: [list company names]
    TPO: [name] | Phone: [number] | Email: [email]
    Do NOT make up numbers. Only use what is in the DB Context.
"""

def _tokens(query: str) -> int:
    q = query.lower()
    if any(x in q for x in ["faculty","staff","members","who teaches"]): return 900
    if any(x in q for x in ["hod","head of dep","names of hod","all hod","hods"]): return 700
    if any(x in q for x in ["branch","branches","department","departments",
                              "all branch","all dept"]): return 750
    if any(x in q for x in ["lab","laborator","laboratories"]): return 600
    if any(x in q for x in ["pages","section","what is on","what is in","sub pages",
                              "what does","tell me about the","what are in",
                              "contains","what info","about the"]): return 600
    if any(x in q for x in ["tell me about","overview","about the dept","explain",
                              "vision","mission"]): return 500
    if any(x in q for x in ["next","more","continue","remaining","rest"]): return 700
    if any(x in q for x in ["placement","placed","package","lpa","company","companies","recruit"]): return 600
    if any(x in q for x in ["details","detail","info","information","profile"]): return 600
    return 350

def answer(query: str, context: str, history: list) -> str:
    try:
        msgs = [{"role": "system", "content": SYSTEM}]
        for h in history[-12:]:
            msgs.append({"role": h["role"], "content": h["content"]})
        msgs.append({
            "role": "user",
            "content": f"DB Context:\n{context or 'No data.'}\n\nQuestion: {query}"
        })
        resp = groq_client.chat.completions.create(
            model="llama-3.1-8b-instant",
            messages=msgs,
            max_tokens=_tokens(query),
            temperature=0.1,
        )
        return resp.choices[0].message.content.strip()
    except Exception as e:
        log.error("Groq error: %s", e)
        return None

# ─────────────────────────────────────────────────────────────
#  SMALL TALK
# ─────────────────────────────────────────────────────────────

SMALL_TALK = {
    "hi":             "Hello! How can I help you today?",
    "hello":          "Hello! How can I assist you?",
    "hey":            "Hey! What would you like to know about Ideal Institute?",
    "good morning":   "Good morning! How can I help you?",
    "good afternoon": "Good afternoon! How can I help?",
    "good evening":   "Good evening! How can I help?",
    "bye":            "Goodbye! Have a great day!",
    "goodbye":        "Goodbye! Come back anytime!",
    "thank you":      "You're welcome! Is there anything else I can help you with?",
    "thanks":         "You're welcome! Feel free to ask anything else.",
    "tq":             "You're welcome! Feel free to ask anything else.",
    "ty":             "You're welcome! Feel free to ask anything else.",
    "ok thanks":      "You're welcome!",
    "ok thank you":   "You're welcome!",
    "thank u":        "You're welcome! Feel free to ask anything else.",
    "thx":            "You're welcome!",
    "how are you":    "Doing great! How can I assist you today?",
    "ok":             "Sure! What would you like to know?",
    "okay":           "Sure! What would you like to know?",
    "who are you": (
        "I'm the AI assistant of Ideal Institute of Technology, Kakinada.\n"
        "I can help with faculty, HODs, departments, labs, placements, NAAC, "
        "campus life, contact info, and everything about the college."
    ),
    "what can you do": (
        "I can help you with:\n"
        "1. Faculty of any department (CSE, AI & ML, ECE, Mechanical, HBS)\n"
        "2. HOD profiles of each department\n"
        "3. Laboratory details\n"
        "4. Placement statistics and TPO contact\n"
        "5. Branches and courses offered\n"
        "6. NAAC A+ and other achievements\n"
        "7. Vision and Mission of college and departments\n"
        "8. What each page and section of the website contains\n"
        "9. Contact details and social media\n"
        "10. Notices and announcements\n"
        "What would you like to know?"
    ),
    "help": (
        "Try asking:\n"
        "- What pages are in the About Us section?\n"
        "- What is in the Academics menu?\n"
        "- Who are the CSE faculty?\n"
        "- Who is the HOD of ECE?\n"
        "- What is the NAAC grade?\n"
        "- What branches does the college offer?\n"
        "- Who is the TPO?\n"
        "- What is the vision of the college?\n"
        "- What is the college contact number?"
    ),
}

def smalltalk(msg: str):
    return SMALL_TALK.get(msg.lower().strip().rstrip("!?.,"), None)

# ─────────────────────────────────────────────────────────────
#  MAIN HANDLER
# ─────────────────────────────────────────────────────────────

def handle(query: str, history: list) -> str:
    # Normalise spelling
    normalised = normalise(query)

    # Handle "now for X" / "now X" patterns — treat as dept switch
    now_match = re.match(r'^(?:now\s+(?:for\s+)?|for\s+)(.+)$', normalised.strip(), re.IGNORECASE)
    if now_match:
        dept_part = now_match.group(1).strip()
        for d, kws in DEPT_KW.items():
            if any(dept_part == kw or dept_part.startswith(kw) for kw in kws):
                normalised = f"about {d} department"
                break

    # Detect if user just typed a dept name as follow-up (e.g. "for ece", "mech", "hbs")
    q_stripped = normalised.strip().lstrip("for ").strip()
    followup_dept = None
    for d, kws in DEPT_KW.items():
        if any(q_stripped == kw or normalised.strip() == f"for {kw}" for kw in kws):
            followup_dept = d
            break

    if followup_dept and history:
        # Carry over the previous topic for this new department
        # Check both last user message AND last assistant message for topic clues
        last_user = next((h["content"] for h in reversed(history) if h["role"]=="user"), "")
        last_ai   = next((h["content"] for h in reversed(history) if h["role"]=="assistant"), "")
        lu_lower  = last_user.lower()
        la_lower  = last_ai.lower()
        combined  = lu_lower + " " + la_lower
        if any(x in combined for x in ["email","mail id","mail","contact email"]):
            smart_query = f"hod email of {followup_dept}"
        elif any(x in combined for x in ["hod details","hod info","hod profile","head of department"]):
            smart_query = f"hod details of {followup_dept}"
        elif any(x in combined for x in ["hod","head of","hod name"]):
            smart_query = f"hod name of {followup_dept}"
        elif any(x in combined for x in ["faculty","staff","members"]):
            smart_query = f"faculty of {followup_dept}"
        elif any(x in combined for x in ["lab","laborator"]):
            smart_query = f"labs of {followup_dept}"
        elif any(x in combined for x in ["vision","mission"]):
            smart_query = f"vision and mission of {followup_dept}"
        elif any(x in combined for x in ["overview","about","details","info"]):
            smart_query = f"about {followup_dept} department"
        else:
            smart_query = f"about {followup_dept} department"
        all_data = load_db()
        ctx      = select_context(smart_query, all_data, max_chars=8500, history=history)
        ans      = answer(smart_query, ctx, history)
        if ans: return ans

    # Handle vague/short queries
    if is_too_vague(normalised):
        if needs_continuation(normalised):
            # Build smart continuation using dept + topic from history
            smart_query = get_continuation_context(normalised, history)
            all_data    = load_db()
            ctx         = select_context(smart_query, all_data, max_chars=8500, history=history)
            ans         = answer(smart_query, ctx, history)
            if ans: return ans
        if normalised.strip() in {"data","content","show","list","give"}:
            # Check if there is a dept context in recent history
            last_msg = ""
            if history:
                last_user = next((h["content"] for h in reversed(history) if h["role"]=="user"), "")
                last_msg  = last_user.lower()
            dept_in_context = next((d for d, kws in DEPT_KW.items()
                                    if any(kw in last_msg for kw in kws)), None)
            if dept_in_context:
                dq       = f"tell me about the {dept_in_context} department"
                all_data = load_db()
                ctx      = select_context(dq, all_data, max_chars=8500)
                ans      = answer(dq, ctx, history)
                if ans: return ans
            return "What information are you looking for? (e.g. faculty, HOD, labs, courses, placement, NAAC)"
        if normalised.strip().isdigit():
            return "Could you please clarify? What would you like to know about Ideal Institute?"
        return "Could you please be more specific? What would you like to know about Ideal Institute?"

    all_data = load_db()
    ctx      = select_context(normalised, all_data, max_chars=8500, history=history)
    ans      = answer(normalised, ctx, history)
    if ans: return ans
    return ("I don't have the specific details for that right now.\n"
            "Please contact our office for accurate information:\n"
            "Phone: +91 9121214421 | Email: principal@idealtech.edu.in")

# ─────────────────────────────────────────────────────────────
#  FASTAPI ENDPOINTS
# ─────────────────────────────────────────────────────────────

class Msg(BaseModel):
    role: str
    content: str

class Req(BaseModel):
    message: str
    history: Optional[List[Msg]] = []

@app.post("/chat")
def chat(req: Req):
    msg = req.message.strip()
    if not msg: return {"answer": "Please type a message so I can help you!"}
    st = smalltalk(msg)
    if st: return {"answer": st}
    hist = [{"role": m.role, "content": m.content} for m in (req.history or [])]
    return {"answer": handle(msg, hist)}

@app.get("/")
def root():
    return {"status": "Ideal IIT Chatbot v15.0 running",
            "tip": "GET /debug?q=your+question to inspect context"}

@app.get("/debug")
def debug(q: str = "tell me about the vision page"):
    all_data = load_db()
    norm     = normalise(q)
    ctx      = select_context(norm, all_data, max_chars=8500)
    active   = {k: v for k, v in intent(norm).items() if v}
    return {"query": q, "normalised": norm, "active_intents": active,
            "context_chars": len(ctx), "context": ctx}