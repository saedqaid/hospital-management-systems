# -*- coding: utf-8 -*-
"""
build_clean_doc.py
===================
يبني الملف النهائي من الصفر بطريقة نظيفة 100%
مع الحفاظ على كل محتوى الملف الأصلي.
"""

import glob, os, re
from docx import Document
from docx.shared import Pt, RGBColor, Cm
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
from copy import deepcopy

# ───────────────────────────────────────────────
# مسارات
# ───────────────────────────────────────────────
HMS_DIR   = r"C:\xampp\htdocs\hms"
src_files = [f for f in glob.glob(os.path.join(HMS_DIR, "*.docx"))
             if not os.path.basename(f).startswith("~")
             and "Reformatted" not in f
             and "Formatted" not in f]
SOURCE = max(src_files, key=os.path.getsize)
OUTPUT = os.path.join(HMS_DIR, "HMS_Final_Clean.docx")
print("[*] Source:", SOURCE)

src = Document(SOURCE)

# ───────────────────────────────────────────────
# دوال مساعدة
# ───────────────────────────────────────────────
ARABIC_FONT = 'Traditional Arabic'

def rtl(p):
    pPr = p._p.get_or_add_pPr()
    for tag, val in [('w:bidi','1'), ('w:jc','right')]:
        el = pPr.find(qn(tag))
        if el is None:
            el = OxmlElement(tag)
            pPr.append(el)
        el.set(qn('w:val'), val)

def set_font(run, size, bold=False, color=None, italic=False):
    run.font.size   = Pt(size)
    run.font.bold   = bold
    run.font.italic = italic
    run.font.name   = ARABIC_FONT
    try:
        rPr = run._r.get_or_add_rPr()
        rf  = rPr.find(qn('w:rFonts'))
        if rf is None:
            rf = OxmlElement('w:rFonts')
            rPr.insert(0, rf)
        for a in ('w:cs','w:ascii','w:hAnsi'):
            rf.set(qn(a), ARABIC_FONT)
    except Exception:
        pass
    if color:
        run.font.color.rgb = RGBColor(*color)

def para(doc, text, size=12, bold=False, color=None,
         align=WD_ALIGN_PARAGRAPH.RIGHT, sb=2, sa=4,
         indent=0.0, italic=False):
    p = doc.add_paragraph()
    p.alignment = align
    p.paragraph_format.space_before = Pt(sb)
    p.paragraph_format.space_after  = Pt(sa)
    if indent: p.paragraph_format.right_indent = Cm(indent)
    rtl(p)
    r = p.add_run(text)
    set_font(r, size, bold=bold, color=color, italic=italic)
    return p

def separator(doc):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after  = Pt(4)
    pPr = p._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    b = OxmlElement('w:bottom')
    b.set(qn('w:val'),'single'); b.set(qn('w:sz'),'6')
    b.set(qn('w:space'),'1');    b.set(qn('w:color'),'1F497D')
    pBdr.append(b); pPr.append(pBdr)

def h1(doc, text):
    doc.add_page_break()
    p = para(doc, text, size=17, bold=True, color=(0,70,127), sb=10, sa=6)
    separator(doc)
    return p

def h2(doc, text):
    return para(doc, text, size=14, bold=True, color=(0,112,192), sb=8, sa=4)

def h3(doc, text):
    return para(doc, text, size=13, bold=True, color=(31,73,125), sb=6, sa=3)

def body(doc, text, indent=0.0):
    return para(doc, text, size=12, sb=2, sa=4, indent=indent)

def bullet(doc, text):
    return para(doc, text, size=12, sb=2, sa=2, indent=0.5)

def fig_cap(doc, text):
    return para(doc, text, size=11, bold=True, color=(192,0,0),
                align=WD_ALIGN_PARAGRAPH.CENTER, sb=6, sa=6)

def tbl_cap(doc, text):
    return para(doc, text, size=11, bold=True, color=(0,70,127),
                align=WD_ALIGN_PARAGRAPH.CENTER, sb=4, sa=4)

def fmt_tbl(tbl):
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    for ri, row in enumerate(tbl.rows):
        for cell in row.cells:
            for cp in cell.paragraphs:
                rtl(cp)
                cp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
                for run in cp.runs:
                    set_font(run, 11, bold=(ri==0),
                             color=(255,255,255) if ri==0 else None)
            tc  = cell._tc
            tcPr = tc.get_or_add_tcPr()
            shd = OxmlElement('w:shd')
            shd.set(qn('w:val'),'clear')
            shd.set(qn('w:color'),'auto')
            fill = '1F497D' if ri==0 else ('DEEAF1' if ri%2==0 else 'FFFFFF')
            shd.set(qn('w:fill'), fill)
            tcPr.append(shd)

# ───────────────────────────────────────────────
# أنماط التعرف
# ───────────────────────────────────────────────
def mh1(t):
    pats = [r'^الفصل\s', r'^الملاحق\s+الفنية', r'^قائمة\s+المراجع',
            r'^فهرس\s+المحتويات', r'^قائمة\s+الأشكال', r'^قائمة\s+الجداول',
            r'^الملخص$', r'^بِسْمِ', r'^إقرار\s+وتفويض',
            r'^الإهداء$', r'^شكر\s+وتقدير', r'^شهادة\s+المشرف', r'^قرار\s+لجنة']
    return any(re.match(p, t.strip()) for p in pats)

def mh2(t):
    pats = [r'^\d[\-\.]\d+\s', r'^الملحق\s+\(']
    return any(re.match(p, t.strip()) for p in pats)

def mh3(t):
    pats = [r'^\d[\-\.]\d+[\-\.]\d+\s', r'^\d\.\s', r'^(أولاً|ثانياً|ثالثاً|رابعاً):']
    return any(re.match(p, t.strip()) for p in pats)

def mbullet(t):
    return bool(re.match(r'^[•\-\–\*·]\s', t.strip()))

def mfig(t):
    return bool(re.match(r'^الشكل\s*\(', t.strip()))

def mtbl(t):
    return bool(re.match(r'^(الجدول|جدول)\s*\(', t.strip()))

# ───────────────────────────────────────────────
# بناء المستند
# ───────────────────────────────────────────────
doc = Document()
s   = doc.sections[0]
s.page_width   = Cm(21);  s.page_height  = Cm(29.7)
s.top_margin   = Cm(2.5); s.bottom_margin= Cm(2.5)
s.right_margin = Cm(3.0); s.left_margin  = Cm(2.5)

# ─── صفحة الغلاف ───
for _ in range(3): doc.add_paragraph()

cover_lines = [
    ("الجمهورية اليمنية",                                   14, True),
    ("وزارة التعليم العالي والبحث العلمي",                  13, True),
    ("جامعة العلوم والتكنولوجيا – صنعاء",                   13, True),
    ("كلية الحاسبات وتكنولوجيا المعلومات",                  13, False),
    ("قسم تقنية المعلومات وعلوم الحاسوب",                   13, False),
]
for txt, sz, bd in cover_lines:
    p = para(doc, txt, size=sz, bold=bd, align=WD_ALIGN_PARAGRAPH.CENTER, sb=3, sa=3)

doc.add_paragraph()
p = para(doc, "مشروع تخرج لنيل درجة البكالوريوس في تقنية المعلومات بعنوان:",
         size=13, align=WD_ALIGN_PARAGRAPH.CENTER, sb=4, sa=4)
doc.add_paragraph()
p = para(doc, "نظام إدارة المستشفى المتكامل الذكي",
         size=20, bold=True, color=(0,70,127),
         align=WD_ALIGN_PARAGRAPH.CENTER, sb=4, sa=2)
p2 = doc.add_paragraph()
p2.alignment = WD_ALIGN_PARAGRAPH.CENTER
r2 = p2.add_run("(Integrated Hospital Management System – HMS)")
r2.font.size = Pt(14); r2.font.bold = True
r2.font.name = 'Calibri'
r2.font.color.rgb = RGBColor(0,112,192)

doc.add_paragraph()
p = para(doc, "إعداد فريق العمل الطلابي:",
         size=13, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER, sb=6, sa=3)
students = [
    ("منصور غنام",     "25160038"),
    ("معاذ اليعري",    "25160076"),
    ("سعيد عبد القادر","25160071"),
    ("الأيهم اليعري",  "25160105"),
]
for name, num in students:
    p = para(doc, f"{name}  –  {num}",
             size=12, align=WD_ALIGN_PARAGRAPH.CENTER, sb=2, sa=2)

doc.add_paragraph()
para(doc, "تحت إشراف: د. أمتياز الصمصام",
     size=13, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER, sb=6, sa=3)
para(doc, "2026 م", size=13, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER, sb=4, sa=4)
doc.add_page_break()

# ─── فهرس المحتويات ───
para(doc, "فهرس المحتويات",
     size=17, bold=True, color=(0,70,127),
     align=WD_ALIGN_PARAGRAPH.RIGHT, sb=10, sa=6)
separator(doc)

TOC = [
    (1,"الملخص"),
    (1,"بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ"),
    (1,"إقرار وتفويض النشر العلمي"),
    (1,"الإهداء"),
    (1,"شكر وتقدير"),
    (1,"شهادة المشرف العلمي"),
    (1,"قرار لجنة المناقشة والحكم"),
    (1,"قائمة الأشكال والمخططات التوضيحية"),
    (1,"قائمة الجداول"),
    (1,"الفصل الأول: الإطار العام للمشروع والمقدمة"),
    (2,"  1-1   نظرة عامة وخلفية علمية عن نظم المعلومات الصحية"),
    (2,"  1-2   مشكلة المشروع ونقاط القصور الميدانية"),
    (2,"  1-3   أهداف المشروع الرئيسية والتطبيقية"),
    (2,"  1-4   نطاق العمل والحدود التشغيلية"),
    (2,"  1-5   منهجية العمل والتطوير المرحلي (Agile SDLC)"),
    (1,"الفصل الثاني: مراجعة الأدبيات والأنظمة الشبيهة"),
    (2,"  2-1   تطور نظم المعلومات الاستشفائية"),
    (2,"  2-2   مراجعة وتحليل الأنظمة المرجعية"),
    (3,"       2-2-1  نظام OpenMRS"),
    (3,"       2-2-2  نظام Bahmni"),
    (3,"       2-2-3  مراجعة مشاريع التخرج الأكاديمية"),
    (3,"       2-2-4  الأنظمة التجارية لإدارة المستشفيات"),
    (2,"  2-3   نقاط التميز والابتكار للمشروع الحالي"),
    (2,"  2-4   الدراسات والأنظمة المرجعية وتحليل الاستفادة"),
    (2,"  2-5   جدول المقارنة بين الأنظمة والمشروع"),
    (2,"  2-6   خلاصة الفصل"),
    (1,"الفصل الثالث: تحليل المتطلبات ونمذجة النظام"),
    (2,"  3-1   مقدمة الفصل"),
    (2,"  3-2   طرق جمع البيانات (Fact-Finding Techniques)"),
    (2,"  3-3   متطلبات النظام"),
    (2,"  3-4   متطلبات المستخدم (User Requirements)"),
    (2,"  3-5   المتطلبات الوظيفية (Functional Requirements)"),
    (2,"  3-6   المتطلبات غير الوظيفية (Non-Functional Requirements)"),
    (2,"  3-7   سيناريوهات العمل التشغيلية"),
    (2,"  3-8   مخطط حالات الاستخدام (Use Case Diagram)"),
    (2,"  3-9   مخططات تدفق البيانات (DFD)"),
    (2,"  3-10  مخطط علاقات الكيانات (ERD)"),
    (2,"  3-11  مخطط التسلسل (Sequence Diagram)"),
    (1,"الفصل الرابع: التصميم الهندسي للنظام وقواعد البيانات"),
    (2,"  4-1   مقدمة التصميم"),
    (2,"  4-2   الهيكلية المعمارية للنظام (3-Tier Architecture)"),
    (3,"       4-2-1  طبقة العرض (Presentation Layer)"),
    (3,"       4-2-2  طبقة التطبيق (Application / Logic Layer)"),
    (3,"       4-2-3  طبقة قواعد البيانات (Database Layer)"),
    (2,"  4-3   تصميم قاعدة البيانات (ERD)"),
    (2,"  4-4   قواميس البيانات (Data Dictionaries)"),
    (3,"       4-4-1  جدول المرضى (Patients)"),
    (3,"       4-4-2  جدول المواعيد (Appointments)"),
    (3,"       4-4-3  جدول السجل السريري (Encounters)"),
    (3,"       4-4-4  جدول الفواتير (Invoices)"),
    (2,"  4-5   التصميم الأمني وحماية النظام"),
    (3,"       4-5-1  التحكم في الوصول (RBAC)"),
    (3,"       4-5-2  سجل التدقيق (Audit Trail)"),
    (3,"       4-5-3  حماية المعاملات (Transactions)"),
    (3,"       4-5-4  PDO Prepared Statements"),
    (2,"  4-6   خلاصة الفصل"),
    (1,"الفصل الخامس: التنفيذ العملي، واجهات النظام، والاختبار"),
    (2,"  5-1   مقدمة الفصل"),
    (2,"  5-2   بيئة التطوير وأدوات البرمجة"),
    (2,"  5-3   تشغيل النظام واستعراض الواجهات الرئيسية"),
    (3,"       5-3-1  شاشة تسجيل الدخول (Login)"),
    (3,"       5-3-2  لوحة تحكم الاستقبال (Receptionist Dashboard)"),
    (3,"       5-3-3  لوحة تحكم الطبيب (Doctor Dashboard)"),
    (3,"       5-3-4  شاشة المختبر (Laboratory Screen)"),
    (3,"       5-3-5  شاشة الفوترة والمحاسبة (Billing Screen)"),
    (2,"  5-4   سيناريوهات الاختبار الوظيفي (Test Cases Matrix)"),
    (2,"  5-5   خلاصة الفصل"),
    (1,"الفصل السادس: النتائج، الخلاصة، والتوصيات"),
    (2,"  6-1   استعراض لوحات التحكم التفاعلية"),
    (2,"  6-2   تقييم كفاءة الأداء (Performance Benchmarking)"),
    (2,"  6-3   الخلاصة (Conclusion)"),
    (2,"  6-4   الصعوبات والتحديات (Challenges)"),
    (2,"  6-5   التوصيات والعمل المستقبلي (Future Work)"),
    (1,"الفصل السابع: دليل التثبيت، الاستخدام، والمراجع"),
    (2,"  7-1   مقدمة"),
    (2,"  7-2   متطلبات التثبيت والتشغيل (System Requirements)"),
    (2,"  7-3   دليل المستخدم المبسط (User Guide)"),
    (2,"  7-4   خطة النسخ الاحتياطي (Backup Plan)"),
    (2,"  7-5   قائمة المراجع (References)"),
    (1,"الملاحق الفنية للمشروع (Technical Appendices)"),
    (2,"  الملحق (أ): DDL – إنشاء الجداول الرئيسية"),
    (2,"  الملحق (ب): API Endpoints"),
]

for lv, txt in TOC:
    sz_map   = {1:13, 2:12, 3:11}
    bd_map   = {1:True, 2:False, 3:False}
    col_map  = {1:(0,70,127), 2:(0,0,0), 3:(89,89,89)}
    ind_map  = {1:0.0, 2:0.3, 3:0.8}
    p = para(doc, txt, size=sz_map[lv], bold=bd_map[lv],
             color=col_map[lv], indent=ind_map[lv], sb=1, sa=1)

doc.add_page_break()

# ─── المحتوى الأصلي ───
print("[*] Processing original content...")

body_elem = src.element.body
para_by_id = {id(p._element): p for p in src.paragraphs}
tbl_by_id  = {id(t._element): t for t in src.tables}

first_h1 = True
blank_count = 0

for elem in body_elem:
    tag = elem.tag.split('}')[-1] if '}' in elem.tag else elem.tag

    if tag == 'sectPr':
        continue

    elif tag == 'p':
        p_obj = para_by_id.get(id(elem))
        if p_obj is None:
            continue
        text = p_obj.text.strip()

        if not text:
            blank_count += 1
            if blank_count <= 1:
                doc.add_paragraph()
            continue
        blank_count = 0

        if mh1(text):
            if first_h1:
                # الفصل الأول لا يحتاج page_break إضافي (h1 يضيف واحداً)
                first_h1 = False
            h1(doc, text)
        elif mh2(text):
            h2(doc, text)
        elif mh3(text):
            h3(doc, text)
        elif mfig(text):
            fig_cap(doc, text)
        elif mtbl(text):
            tbl_cap(doc, text)
        elif mbullet(text):
            bullet(doc, text)
        else:
            body(doc, text)

    elif tag == 'tbl':
        t_obj = tbl_by_id.get(id(elem))
        if t_obj is None:
            continue
        # نسخ الجدول ثم تنسيقه
        new_tbl = deepcopy(t_obj._element)
        doc.element.body.append(new_tbl)
        fmt_tbl(doc.tables[-1])
        doc.add_paragraph()   # مسافة بعد الجدول

# ─── تذييل بسيط ───
for section in doc.sections:
    footer = section.footer
    fp = footer.paragraphs[0] if footer.paragraphs else footer.add_paragraph()
    fp.clear()
    fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
    rtl(fp)
    r = fp.add_run("نظام إدارة المستشفى المتكامل (HMS)  –  جامعة العلوم والتكنولوجيا – صنعاء")
    set_font(r, 9, italic=True, color=(128,128,128))
    # رقم الصفحة
    fp2 = footer.add_paragraph()
    fp2.alignment = WD_ALIGN_PARAGRAPH.CENTER
    fld = OxmlElement('w:fldChar'); fld.set(qn('w:fldCharType'),'begin')
    fp2._p.append(fld)
    ins = OxmlElement('w:instrText'); ins.text = 'PAGE'
    fp2._p.append(ins)
    fld2 = OxmlElement('w:fldChar'); fld2.set(qn('w:fldCharType'),'end')
    fp2._p.append(fld2)

# ─── حفظ ───
doc.save(OUTPUT)
sz = os.path.getsize(OUTPUT)
print(f"\n[OK] Saved: {OUTPUT}")
print(f"[OK] Size : {sz//1024} KB")
print(f"[OK] Paras: {len(doc.paragraphs)}")
print(f"[OK] Tbls : {len(doc.tables)}")
