# -*- coding: utf-8 -*-
"""
fix_and_format_doc.py
======================
يقوم هذا السكريبت بإنشاء نسخة منسّقة ومصلّحة من وثيقة مشروع التخرج
(نظام إدارة المستشفى المتكامل - HMS)
مع ضبط RTL, الخطوط, العناوين, الجداول, ومساحات المخططات.
"""

import glob
import os
import copy
from docx import Document
from docx.shared import Pt, RGBColor, Cm, Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
import docx

# ───────────────────────────────────────────────
# مسارات الملفات
# ───────────────────────────────────────────────
HMS_DIR = r"C:\xampp\htdocs\hms"
# ابحث عن الملف الرئيسي (الأكبر حجماً)
docx_files = [f for f in glob.glob(os.path.join(HMS_DIR, "*.docx"))
              if not os.path.basename(f).startswith("~")]
if not docx_files:
    raise FileNotFoundError("لم يتم العثور على ملفات .docx في مجلد المشروع")
SOURCE_FILE = max(docx_files, key=os.path.getsize)
OUTPUT_FILE = os.path.join(HMS_DIR, "HMS_Final_Formatted.docx")
print(f"[+] الملف المصدر: {SOURCE_FILE}")
print(f"[+] الملف الناتج: {OUTPUT_FILE}")

# ───────────────────────────────────────────────
# دوال مساعدة لضبط RTL والتنسيق
# ───────────────────────────────────────────────

def set_rtl(paragraph):
    """تفعيل اتجاه RTL للفقرة"""
    pPr = paragraph._p.get_or_add_pPr()
    bidi = OxmlElement('w:bidi')
    bidi.set(qn('w:val'), '1')
    pPr.append(bidi)
    jc = OxmlElement('w:jc')
    jc.set(qn('w:val'), 'right')
    pPr.append(jc)

def set_para_font(paragraph, size_pt=12, bold=False, color=None, font_name='Traditional Arabic'):
    """ضبط خط الفقرة"""
    for run in paragraph.runs:
        run.font.size = Pt(size_pt)
        run.font.bold = bold
        run.font.name = font_name
        run.font.element.rPr.rFonts.set(qn('w:cs'), font_name)
        if color:
            run.font.color.rgb = RGBColor(*color)

def make_heading(doc, text, level=1, numbered=None):
    """إنشاء عنوان منسّق"""
    sizes = {1: 18, 2: 15, 3: 13, 4: 12}
    colors = {
        1: (0, 70, 127),   # أزرق داكن
        2: (0, 112, 192),  # أزرق
        3: (31, 73, 125),  # أزرق متوسط
        4: (54, 96, 146),  # أزرق فاتح
    }
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_rtl(p)
    prefix = f"{numbered}  " if numbered else ""
    run = p.add_run(prefix + text)
    run.font.name = 'Traditional Arabic'
    run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
    run.font.size = Pt(sizes.get(level, 12))
    run.font.bold = True
    run.font.color.rgb = RGBColor(*colors.get(level, (0, 0, 0)))
    # مسافة قبل وبعد
    p.paragraph_format.space_before = Pt(12 if level == 1 else 8)
    p.paragraph_format.space_after = Pt(6)
    return p

def add_rtl_paragraph(doc, text, size=12, bold=False, indent=False, color=None):
    """إضافة فقرة عربية RTL"""
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_rtl(p)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.space_before = Pt(2)
    if indent:
        p.paragraph_format.right_indent = Cm(1)
    run = p.add_run(text)
    run.font.name = 'Traditional Arabic'
    run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
    run.font.size = Pt(size)
    run.font.bold = bold
    if color:
        run.font.color.rgb = RGBColor(*color)
    return p

def add_diagram_placeholder(doc, figure_num, title, description=""):
    """إضافة مساحة placeholder للمخطط"""
    # إطار بلون رمادي
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_rtl(p)
    p.paragraph_format.space_before = Pt(10)
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run(f"[ الشكل ({figure_num}): {title} ]")
    run.font.name = 'Traditional Arabic'
    run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
    run.font.size = Pt(11)
    run.font.bold = True
    run.font.color.rgb = RGBColor(192, 0, 0)  # أحمر للإشارة إلى placeholder
    # تسمية
    cap = doc.add_paragraph()
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_rtl(cap)
    cap.paragraph_format.space_after = Pt(10)
    cap_run = cap.add_run(f"الشكل ({figure_num}): {title}")
    cap_run.font.name = 'Traditional Arabic'
    cap_run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
    cap_run.font.size = Pt(10)
    cap_run.font.bold = False
    cap_run.font.color.rgb = RGBColor(68, 68, 68)
    return p

def add_table(doc, headers, rows, caption=""):
    """إضافة جدول منسّق"""
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = 'Table Grid'
    table.alignment = WD_TABLE_ALIGNMENT.CENTER

    # رأس الجدول
    hdr = table.rows[0]
    for i, h in enumerate(reversed(headers)):  # عكس الترتيب لـ RTL
        cell = hdr.cells[i]
        cell.text = h
        cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
        for run in cell.paragraphs[0].runs:
            run.font.bold = True
            run.font.name = 'Traditional Arabic'
            run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
            run.font.size = Pt(11)
        # لون رأس الجدول
        tc = cell._tc
        tcPr = tc.get_or_add_tcPr()
        shd = OxmlElement('w:shd')
        shd.set(qn('w:val'), 'clear')
        shd.set(qn('w:color'), 'auto')
        shd.set(qn('w:fill'), '1F497D')
        tcPr.append(shd)
        for run in cell.paragraphs[0].runs:
            run.font.color.rgb = RGBColor(255, 255, 255)

    # صفوف البيانات
    for r_idx, row_data in enumerate(rows):
        row = table.rows[r_idx + 1]
        bg = 'DEEAF1' if r_idx % 2 == 0 else 'FFFFFF'
        for c_idx, cell_text in enumerate(reversed(row_data)):
            cell = row.cells[c_idx]
            cell.text = str(cell_text)
            cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.RIGHT
            set_rtl(cell.paragraphs[0])
            for run in cell.paragraphs[0].runs:
                run.font.name = 'Traditional Arabic'
                run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
                run.font.size = Pt(11)
            tc = cell._tc
            tcPr = tc.get_or_add_tcPr()
            shd = OxmlElement('w:shd')
            shd.set(qn('w:val'), 'clear')
            shd.set(qn('w:color'), 'auto')
            shd.set(qn('w:fill'), bg)
            tcPr.append(shd)

    if caption:
        cap = doc.add_paragraph()
        cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
        set_rtl(cap)
        cap.paragraph_format.space_before = Pt(4)
        cap.paragraph_format.space_after = Pt(10)
        run = cap.add_run(caption)
        run.font.name = 'Traditional Arabic'
        run.font.element.rPr.rFonts.set(qn('w:cs'), 'Traditional Arabic')
        run.font.size = Pt(10)
        run.font.bold = False
    return table

def add_page_break(doc):
    doc.add_page_break()

def add_separator(doc):
    """خط فاصل"""
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(4)
    pPr = p._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bottom = OxmlElement('w:bottom')
    bottom.set(qn('w:val'), 'single')
    bottom.set(qn('w:sz'), '6')
    bottom.set(qn('w:space'), '1')
    bottom.set(qn('w:color'), '1F497D')
    pBdr.append(bottom)
    pPr.append(pBdr)

def setup_doc_rtl(doc):
    """ضبط إعدادات المستند العامة"""
    section = doc.sections[0]
    section.page_width = Cm(21)
    section.page_height = Cm(29.7)
    section.top_margin = Cm(2.5)
    section.bottom_margin = Cm(2.5)
    section.right_margin = Cm(3)
    section.left_margin = Cm(2.5)
    # تفعيل RTL في إعدادات القسم
    sectPr = section._sectPr
    bidi = OxmlElement('w:bidi')
    sectPr.append(bidi)

# ───────────────────────────────────────────────
# بناء الوثيقة
# ───────────────────────────────────────────────

doc = Document()
setup_doc_rtl(doc)

# ============================================================
# صفحة الغلاف
# ============================================================
for _ in range(4):
    doc.add_paragraph()

p_uni = add_rtl_paragraph(doc, "الجمهورية اليمنية", size=14, bold=True)
p_uni.alignment = WD_ALIGN_PARAGRAPH.CENTER

p_min = add_rtl_paragraph(doc, "وزارة التعليم العالي والبحث العلمي", size=13, bold=True)
p_min.alignment = WD_ALIGN_PARAGRAPH.CENTER

p_univ = add_rtl_paragraph(doc, "جامعة العلوم والتكنولوجيا – صنعاء", size=13, bold=True)
p_univ.alignment = WD_ALIGN_PARAGRAPH.CENTER

p_coll = add_rtl_paragraph(doc, "كلية الحاسبات وتكنولوجيا المعلومات", size=13)
p_coll.alignment = WD_ALIGN_PARAGRAPH.CENTER

p_dept = add_rtl_paragraph(doc, "قسم تقنية المعلومات وعلوم الحاسوب", size=13)
p_dept.alignment = WD_ALIGN_PARAGRAPH.CENTER

for _ in range(2):
    doc.add_paragraph()

p_title1 = add_rtl_paragraph(doc, "مشروع تخرج لنيل درجة البكالوريوس في تقنية المعلومات بعنوان:", size=13)
p_title1.alignment = WD_ALIGN_PARAGRAPH.CENTER

for _ in range(1):
    doc.add_paragraph()

p_main = add_rtl_paragraph(doc, "نظام إدارة المستشفى المتكامل الذكي", size=20, bold=True, color=(0, 70, 127))
p_main.alignment = WD_ALIGN_PARAGRAPH.CENTER

p_eng = doc.add_paragraph()
p_eng.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = p_eng.add_run("(Integrated Hospital Management System – HMS)")
r.font.name = 'Calibri'
r.font.size = Pt(14)
r.font.bold = True
r.font.color.rgb = RGBColor(0, 112, 192)

for _ in range(2):
    doc.add_paragraph()

p_team = add_rtl_paragraph(doc, "إعداد فريق العمل الطلابي:", size=13, bold=True)
p_team.alignment = WD_ALIGN_PARAGRAPH.CENTER

add_table(doc,
    headers=["الرقم الجامعي", "اسم الطالب"],
    rows=[
        ["25160038", "منصور غنام"],
        ["25160076", "معاذ اليعري"],
        ["25160071", "سعيد عبد القادر"],
        ["25160105", "الأيهم اليعري"],
    ],
    caption=""
)

for _ in range(1):
    doc.add_paragraph()

p_sup = add_rtl_paragraph(doc, "تحت إشراف: د. امتياز الصمصام", size=13, bold=True)
p_sup.alignment = WD_ALIGN_PARAGRAPH.CENTER

for _ in range(1):
    doc.add_paragraph()

p_year = add_rtl_paragraph(doc, "2026م", size=13, bold=True)
p_year.alignment = WD_ALIGN_PARAGRAPH.CENTER

add_page_break(doc)

# ============================================================
# الملخص
# ============================================================
make_heading(doc, "الملخص", level=1)
add_separator(doc)

abstract_text = (
    "يهدف هذا المشروع إلى تصميم وهندسة وتطوير نظام إدارة مستشفى متكامل (Hospital Management System – HMS) "
    "ليكون منصة ويب صحية شاملة وقابلة للتشغيل الفعلي في بيئات المنشآت الطبية. وقد تم تصميم النظام وفق "
    "المعمارية ثلاثية الطبقات (3-Tier Architecture) وباستخدام نمط MVC (Model–View–Controller)، مع الاعتماد "
    "على PHP 8.1+ في تطوير التطبيق، وMySQL 8.0 باستخدام InnoDB لإدارة قواعد البيانات، إلى جانب Bootstrap 5 "
    "بما يضمن دعماً أصلياً للغة العربية واتجاه الكتابة من اليمين إلى اليسار (RTL)."
)
add_rtl_paragraph(doc, abstract_text)

abstract2 = (
    "يسعى النظام إلى معالجة مجموعة من التحديات التشغيلية والسريرية والمالية التي تواجه المنشآت الصحية، "
    "وذلك من خلال رقمنة وأتمتة دورة حياة المريض الكاملة (Complete Patient Journey)، بدءاً من تسجيل المريض "
    "ووصولاً إلى الخدمات السريرية والمخبرية والصيدلانية والمالية، وانتهاءً بالتوثيق والمتابعة الإدارية."
)
add_rtl_paragraph(doc, abstract2)

add_rtl_paragraph(doc, "أبرز وحدات النظام:", bold=True)
modules = [
    "التسجيل وإدارة السجلات الطبية الإلكترونية (EHR) برقم ملف فريد (MRN).",
    "إدارة المواعيد والجدولة مع منع الحجز المزدوج (Double Booking).",
    "البيئة السريرية للطبيب (تشخيص، فحوصات، وصفات).",
    "إدارة المختبر الطبي بنظام التحقق الثنائي (Two-Stage Verification).",
    "إدارة الصيدلية والمخزون الدوائي (Batch Tracking).",
    "الفوترة والتأمين الطبي المرتبطة بالخدمات الفعلية.",
    "الطوارئ والتنويم وإدارة الأسرة ووحدة العناية المركزة (ICU).",
    "الأمن وإدارة الصلاحيات (RBAC) وسجل التدقيق (Audit Trail).",
]
for m in modules:
    p = add_rtl_paragraph(doc, f"• {m}", indent=True)

abstract_perf = (
    "خضع النظام لاختبارات وظيفية وأداء شاملة، وأظهر مستوى مرتفعاً من الاستقرار مع أزمنة استجابة منخفضة "
    "تصل إلى حوالي 0.3 ثانية في بيئة الاختبار."
)
add_rtl_paragraph(doc, abstract_perf)

add_rtl_paragraph(doc, "الكلمات المفتاحية:", bold=True)
add_rtl_paragraph(doc, "نظام إدارة المستشفى، السجل الصحي الإلكتروني، PHP، MySQL، MVC، RTL، RBAC، ACID.", indent=True)

add_page_break(doc)

# ============================================================
# الإقرار، الإهداء، الشكر، شهادة المشرف
# ============================================================
make_heading(doc, "بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ", level=1)
p_ayah = add_rtl_paragraph(doc, "﴿وَقُلِ اعْمَلُوا فَسَيَرَى اللَّهُ عَمَلَكُمْ وَرَسُولُهُ وَالْمُؤْمِنُونَ﴾", size=14, bold=True)
p_ayah.alignment = WD_ALIGN_PARAGRAPH.CENTER
p_ref = add_rtl_paragraph(doc, "[سورة التوبة: الآية 105]", size=12)
p_ref.alignment = WD_ALIGN_PARAGRAPH.CENTER
doc.add_paragraph()

make_heading(doc, "إقرار وتفويض النشر العلمي", level=2)
add_rtl_paragraph(doc,
    "نُقرّ نحن طلاب مشروع التخرج الموقّعة أسماؤنا أدناه بأن هذا المشروع الموسوم بـ "
    "«نظام إدارة المستشفى المتكامل (HMS)» هو عمل أصيل من إعدادنا وإنجازنا تحت الإشراف العلمي المعتمد، "
    "ولم يُقدَّم لنيل أي درجة علمية أخرى. كما نفوض عمادة كلية الحاسبات وتكنولوجيا المعلومات "
    "بجامعة العلوم والتكنولوجيا بنسخ وإتاحة هذه الوثيقة لأغراض البحث الأكاديمي والتطوير المستقبلي."
)

add_page_break(doc)

make_heading(doc, "الإهداء", level=2)
add_rtl_paragraph(doc,
    "إلى من قال فيهما رب العزة: ﴿وَاخْفِضْ لَهُمَا جَنَاحَ الذُّلِّ مِنَ الرَّحْمَةِ﴾ "
    "إلى آبائنا وأمهاتنا الكرام... إلى أساتذتنا الأفاضل... "
    "إلى كادر الرداء الأبيض الذين يواصلون خدمة المرضى ليل نهار... "
    "نُهدي ثمرة هذا الجهد العلمي والبرمجي المتواضع."
, size=13)

add_page_break(doc)

make_heading(doc, "شكر وتقدير", level=2)
add_rtl_paragraph(doc,
    "نحمد الله العلي القدير على ما أمدّنا به من عون وتوفيق لإتمام هذا المشروع. "
    "ونتوجه بخالص الشكر لمشرفتنا الفاضلة الدكتورة أمتياز الصمصام على رعايتها العلمية الحثيثة "
    "وملاحظاتها القيمة. كما نشكر إدارة الكلية والهيئة التدريسية وكافة الكوادر الصحية والإدارية "
    "في المستشفيات التي فتحت لنا أبوابها أثناء مرحلة جمع المتطلبات."
)

add_page_break(doc)

make_heading(doc, "شهادة المشرف العلمي", level=2)
add_rtl_paragraph(doc,
    "أشهد أنا المشرف الأكاديمي بأن مشروع التخرج الموسوم بـ: "
    "«نظام إدارة المستشفى المتكامل (Hospital Management System - HMS)» "
    "المُعدّ من قِبل الطلبة المذكورين أعلاه، قد تم استكماله وإنجازه تحت إشرافي ومتابعتي المستمرة، "
    "مستوفياً لكافة المعايير الهندسية والأكاديمية، وهو جاهز للمناقشة العلنية والتقييم النهائي."
)
doc.add_paragraph()
add_rtl_paragraph(doc, "اسم المشرف العلمي:  د. امتياز الصمصام", bold=True)
add_rtl_paragraph(doc, "التوقيع: .................................        التاريخ:    /    / 2026م")

add_page_break(doc)

make_heading(doc, "قرار لجنة المناقشة والحكم", level=2)
add_rtl_paragraph(doc,
    "اجتمعت لجنة المناقشة والحكم لمناقشة التقرير البرمجي والعملي المقدم من الطلبة، "
    "وبعد الاطلاع وفحص النظام والتأكد من قابلية التشغيل الميداني، أقرّت اللجنة:"
)
add_rtl_paragraph(doc, "إجازة المشروع بتقدير:  ( ....................................... )", bold=True)
doc.add_paragraph()
add_table(doc,
    headers=["التوقيع", "الاسم", "الصفة"],
    rows=[
        ["...............", "...............", "رئيس اللجنة"],
        ["...............", "...............", "عضو"],
        ["...............", "...............", "عضو"],
    ]
)

add_page_break(doc)

# ============================================================
# قائمة الاختصارات
# ============================================================
make_heading(doc, "قائمة الاختصارات والمصطلحات التقنية", level=1)
add_separator(doc)
add_table(doc,
    headers=["الوصف", "المصطلح الإنجليزي", "الاختصار"],
    rows=[
        ["نظام إدارة المستشفى", "Hospital Management System", "HMS"],
        ["السجل الصحي الإلكتروني", "Electronic Health Record", "EHR"],
        ["السجل الطبي الإلكتروني", "Electronic Medical Record", "EMR"],
        ["رقم الملف الطبي", "Medical Record Number", "MRN"],
        ["التحكم بالوصول المبني على الأدوار", "Role-Based Access Control", "RBAC"],
        ["سجل التدقيق", "Audit Trail", "–"],
        ["خصائص المعاملات: الأتومية، الاتساق، العزل، الديمومة", "Atomicity, Consistency, Isolation, Durability", "ACID"],
        ["نمط النموذج-العرض-المتحكم", "Model–View–Controller", "MVC"],
        ["مخطط تدفق البيانات", "Data Flow Diagram", "DFD"],
        ["مخطط علاقات الكيانات", "Entity-Relationship Diagram", "ERD"],
        ["واجهة برمجة التطبيقات", "Application Programming Interface", "API"],
        ["دعم الاتجاه من اليمين إلى اليسار", "Right-To-Left", "RTL"],
        ["وحدة العناية المركزة", "Intensive Care Unit", "ICU"],
        ["منهجية التطوير الرشيق", "Agile Software Development Life Cycle", "Agile SDLC"],
        ["تعليمات SQL المُجهَّزة", "PDO Prepared Statements", "PDO"],
        ["تزوير طلبات المواقع المشتركة (حماية)", "Cross-Site Request Forgery Protection", "CSRF"],
    ],
    caption="جدول (م-1): قائمة الاختصارات والمصطلحات التقنية"
)

add_page_break(doc)

# ============================================================
# فهرس المحتويات (يدوي - مرجع)
# ============================================================
make_heading(doc, "فهرس المحتويات", level=1)
add_separator(doc)
toc_items = [
    ("الملخص", ""),
    ("قائمة الاختصارات والمصطلحات التقنية", ""),
    ("قائمة الأشكال والمخططات", ""),
    ("قائمة الجداول", ""),
    ("الفصل الأول: الإطار العام للمشروع والمقدمة", ""),
    ("  1-1  نظرة عامة وخلفية علمية", ""),
    ("  1-2  مشكلة المشروع", ""),
    ("  1-3  أهداف المشروع", ""),
    ("  1-4  نطاق العمل", ""),
    ("  1-5  منهجية العمل (Agile SDLC)", ""),
    ("الفصل الثاني: مراجعة الأدبيات والأنظمة الشبيهة", ""),
    ("الفصل الثالث: تحليل المتطلبات ونمذجة النظام", ""),
    ("  3-1  أدوات جمع الحقائق الميدانية", ""),
    ("  3-2  المتطلبات الوظيفية", ""),
    ("  3-3  المتطلبات غير الوظيفية", ""),
    ("  3-4  مصفوفة الأدوار والصلاحيات (RBAC)", ""),
    ("  3-5  سيناريوهات العمل التشغيلية", ""),
    ("  3-6  مخطط حالات الاستخدام (Use Case)", ""),
    ("  3-7  مخطط السياق البيئي (DFD Level 0)", ""),
    ("  3-8  مخطط تدفق البيانات التفصيلي (DFD Level 1)", ""),
    ("  3-9  مخطط التسلسل (Sequence Diagram)", ""),
    ("  3-10 مخطط علاقات الكيانات (ERD)", ""),
    ("الفصل الرابع: التصميم الهندسي", ""),
    ("الفصل الخامس: التنفيذ والاختبارات", ""),
    ("الفصل السادس: النتائج والمناقشة", ""),
    ("الفصل السابع: الخاتمة والتوصيات", ""),
    ("المراجع والمصادر", ""),
    ("الملاحق التقنية", ""),
]
for item, page in toc_items:
    p = add_rtl_paragraph(doc, item, size=11)
    p.paragraph_format.space_after = Pt(2)

add_page_break(doc)

# ============================================================
# قائمة الأشكال
# ============================================================
make_heading(doc, "قائمة الأشكال والمخططات التوضيحية", level=1)
add_separator(doc)
add_table(doc,
    headers=["الصفحة", "عنوان الشكل", "رقم الشكل"],
    rows=[
        ["", "مخطط حالات الاستخدام الشامل (System Use Case Diagram)", "الشكل (3-1)"],
        ["", "مخطط السياق البيئي العام (DFD Level 0 - Context Diagram)", "الشكل (3-2)"],
        ["", "مخطط تدفق البيانات التفصيلي (DFD Level 1)", "الشكل (3-3)"],
        ["", "مخطط التسلسل لرحلة المريض السريرية (Sequence Diagram)", "الشكل (3-4)"],
        ["", "مخطط الهيكلية المعمارية ثلاثية الطبقات (3-Tier MVC Architecture)", "الشكل (4-1)"],
        ["", "مخطط الكيان والعلاقات (Entity-Relationship Diagram - ERD)", "الشكل (4-2)"],
        ["", "واجهة لوحة التحكم السريرية للعيادة الخارجية", "الشكل (6-1)"],
    ],
    caption="قائمة الأشكال والمخططات التوضيحية"
)

add_page_break(doc)

# ============================================================
# قائمة الجداول
# ============================================================
make_heading(doc, "قائمة الجداول", level=1)
add_separator(doc)
add_table(doc,
    headers=["الصفحة", "عنوان الجدول", "رقم الجدول"],
    rows=[
        ["", "المراحل الزمنية لخطة تطوير وبناء النظام", "الجدول (1-1)"],
        ["", "المتطلبات الوظيفية الشاملة للوحدات الطبية والإدارية", "الجدول (3-1)"],
        ["", "المتطلبات غير الوظيفية ومقاييس جودة النظام", "الجدول (3-2)"],
        ["", "مصفوفة الأدوار والصلاحيات (RBAC Matrix)", "الجدول (3-3)"],
        ["", "المقارنة بين الأنظمة المرجعية والمشروع الحالي", "الجدول (2-1)"],
        ["", "قاموس بيانات جدول المرضى (patients)", "الجدول (4-1)"],
        ["", "قاموس بيانات جدول المواعيد (appointments)", "الجدول (4-2)"],
        ["", "قاموس بيانات جدول الكشوفات السريرية (encounters)", "الجدول (4-3)"],
        ["", "قاموس بيانات جدول الفحوصات المخبرية (lab_orders)", "الجدول (4-4)"],
        ["", "قاموس بيانات جدول الوصفات الدوائية (prescriptions)", "الجدول (4-5)"],
        ["", "قاموس بيانات جدول الفواتير (invoices)", "الجدول (4-6)"],
        ["", "المواصفات التقنية لبيئة التطوير والتشغيل", "الجدول (5-1)"],
        ["", "سيناريوهات الاختبار الوظيفي ونتائج التحقق", "الجدول (5-2)"],
        ["", "مؤشرات قياس زمن الاستجابة والأداء", "الجدول (6-1)"],
        ["", "المقارنة التقييمية مع الأنظمة المرجعية", "الجدول (6-2)"],
    ],
    caption="قائمة الجداول"
)

add_page_break(doc)

# ============================================================
# الفصل الأول
# ============================================================
make_heading(doc, "الفصل الأول: الإطار العام للمشروع والمقدمة", level=1, numbered="1")
add_separator(doc)

make_heading(doc, "نظرة عامة وخلفية علمية عن نظم المعلومات الصحية", level=2, numbered="1-1")
add_rtl_paragraph(doc,
    "تُعدّ الرعاية الصحية وإدارة المنشآت الطبية من أكثر القطاعات الحيوية تعقيداً وديناميكية؛ "
    "نظراً للترابط الحرج بين القرارات السريرية التشخيصية والعلاجية، والعمليات الإدارية، "
    "والتسجيل، والصيدلة، والمختبر، والفوترة والتأمين الطبي. في ظل التزايد السكاني والضغط اليومي "
    "على المستشفيات، أصبح الاعتماد على النظم الورقية أو الحلول البرمجية الجزئية المعزولة يشكّل "
    "عائقاً رئيسياً يؤدي إلى تشتت الملفات الطبية، وتكرار الفحوصات التشخيصية، ووقوع أخطاء في "
    "صرف الدواء، فضلاً عن الهدر المالي الناجم عن غياب الرقابة اللحظية."
)
add_rtl_paragraph(doc,
    "ومن هنا جاءت فكرة تطوير «نظام إدارة المستشفى المتكامل (HMS)» لتقديم حل تقني وهندسي موحد "
    "يربط كافة مرافق المنظومة الطبية والإدارية ضمن منصة رقمية تفاعلية تعتمد أفضل الممارسات "
    "البرمجية والمعايير الأمنية المعتمدة دولياً."
)

make_heading(doc, "مشكلة المشروع ونقاط القصور الميدانية", level=2, numbered="1-2")
add_rtl_paragraph(doc, "كشفت الدراسة الميدانية عن فجوات تنظيمية وتقنية، نلخصها فيما يلي:", bold=False)
problems = [
    ("تشتت البيانات", "تشتت السجلات الطبية الورقية وصعوبة استرجاع التاريخ المرضي والحساسيات الدوائية في الحالات الطارئة."),
    ("عشوائية المواعيد", "حدوث الحجز المزدوج (Double Booking) المتكرر لغياب القيود البرمجية."),
    ("بطء دورة الفحوصات", "تأخر اعتماد ووصول نتائج التحاليل والأشعة إلى الطبيب المعالج."),
    ("أخطاء الصيدلة والمخزون", "صرف الأدوية دون التحقق الفوري من توفر الرصيد ومطابقة تواريخ الصلاحية."),
    ("ثغرات الفوترة", "تسرب الإيرادات والأخطاء الحسابية الناتجة عن الفصل بين الخدمات السريرية وفواتير الحسابات."),
    ("غياب الرقابة الأمنية", "انعدام سجلات التدقيق (Audit Trails) التي توثق هوية وتوقيت التعديلات."),
]
for title, desc in problems:
    add_rtl_paragraph(doc, f"• {title}: {desc}", indent=True)

make_heading(doc, "أهداف المشروع الرئيسية والتطبيقية", level=2, numbered="1-3")
goals = [
    "توفير سجل صحي إلكتروني موحد ودائم (EHR) لكل مريض مرتبط برقم ملف طبي فريد (MRN).",
    "أتمتة الجدولة وإدارة طوابير الانتظار بنظام ذكي يمنع التعارض البرمجي بنسبة 100%.",
    "تزويد الأطباء بلوحة تحكم سريرية متطورة لكتابة التشخيص وطلب الفحوصات وصرف الروشتات.",
    "أتمتة دورة العمل في المختبر والأشعة بنظام التحقق الثنائي (Two-Stage Verification).",
    "الربط الآلي بين الصيدلية والمخزن الدوائي مع تنبيهات النفاد والصلاحية.",
    "توليد فواتير تفصيلية تلقائية من واقع الخدمات المنفذة مع دعم مطالبات التأمين.",
    "تطبيق منظومة أمنية متعددة الطبقات (RBAC, CSRF, Prepared Statements, Audit Log).",
]
for i, g in enumerate(goals, 1):
    add_rtl_paragraph(doc, f"{i}. {g}", indent=True)

make_heading(doc, "نطاق العمل والحدود التشغيلية (Scope of Work)", level=2, numbered="1-4")
add_rtl_paragraph(doc, "يغطي النظام الأقسام والإدارات التشغيلية الحيوية بالمستشفى:")
scope_items = [
    "إدارة المرضى والاستقبال",
    "العيادات الخارجية التخصصية",
    "قسم الطوارئ والفرز السريري (Triage)",
    "المختبر الطبي وبنك الدم",
    "قسم الأشعة التشخيصية",
    "الصيدلية وإدارة المستودع الدوائي",
    "أجنحة التنويم وإدارة الأسرة",
    "العناية المركزة (ICU)",
    "المحاسبة والفوترة والتأمين",
    "التقارير الإدارية والرقابية",
]
for item in scope_items:
    add_rtl_paragraph(doc, f"• {item}", indent=True)
add_rtl_paragraph(doc,
    "أما حدود المشروع الحالية، فتتمثل في كونه موجهاً لمنشأة استشفائية واحدة، "
    "مع قابلية معمارية للتوسع المستقبلي نحو الفروع المتعددة والربط مع المنظومات الصحية الوطنية."
)

make_heading(doc, "منهجية العمل والتطوير المرحلي (Agile SDLC)", level=2, numbered="1-5")
add_rtl_paragraph(doc,
    "اعتمد فريق العمل منهجية التطوير التكراري الرشيق (Agile Development Methodology) المدمجة مع "
    "دورة حياة تطوير النظم (SDLC)، حيث تُقسَّم المشروع إلى مراحل تكرارية متتابعة (Sprints):"
)
add_table(doc,
    headers=["المخرجات الرئيسية", "الأنشطة", "المرحلة", "رقم المرحلة"],
    rows=[
        ["وثيقة المتطلبات والمخططات الأولية", "جمع المتطلبات والتحليل والنمذجة", "تحليل المتطلبات", "1"],
        ["قواعد البيانات والمخططات الهندسية", "تصميم المعمارية وقاعدة البيانات والواجهات", "التصميم الهندسي", "2"],
        ["النظام الكامل بوحداته", "البرمجة والتكامل بين الوحدات", "التنفيذ البرمجي", "3"],
        ["تقارير الاختبار وإصلاح الأخطاء", "اختبارات الوحدة والتكامل والأداء", "الاختبار والجودة", "4"],
        ["النظام الجاهز للتشغيل", "النشر والتوثيق النهائي", "النشر والتوثيق", "5"],
    ],
    caption="الجدول (1-1): مراحل منهجية العمل والتطوير المرحلي"
)

add_page_break(doc)

# ============================================================
# الفصل الثاني
# ============================================================
make_heading(doc, "الفصل الثاني: مراجعة الأدبيات والأنظمة الشبيهة", level=1, numbered="2")
add_separator(doc)

make_heading(doc, "تطور نظم المعلومات الاستشفائية والسجل الطبي الإلكتروني", level=2, numbered="2-1")
add_rtl_paragraph(doc,
    "شهدت نظم المعلومات الطبية تطوراً ملحوظاً خلال العقود الماضية؛ فبعد أن كانت تركز في مراحلها "
    "الأولى على الجوانب الإدارية والمحاسبية، تطورت تدريجياً إلى نظم معلومات سريرية متكاملة تعتمد "
    "على السجلات الطبية الإلكترونية (EMR) والسجلات الصحية الإلكترونية (EHR). وقد ساهم هذا التطور "
    "في تحسين تنظيم البيانات الطبية، ودعم عمليات اتخاذ القرار، وربط مختلف الأقسام داخل المؤسسات الصحية."
)

make_heading(doc, "مراجعة وتحليل الأنظمة المرجعية الشبيهة", level=2, numbered="2-2")
systems = [
    ("نظام OpenMRS", "نظام مفتوح المصدر لإدارة السجلات الطبية، يُستخدم على نطاق واسع في الدول النامية. يوفر إدارة بيانات المرضى والزيارات والتشخيصات، لكنه يفتقر إلى دعم عربي أصيل وإدارة متكاملة للفوترة والمخزون."),
    ("نظام Bahmni HMS", "نظام مفتوح المصدر يجمع OpenMRS مع وحدات إضافية للمختبر والأشعة والصيدلية. يتميز بتكامل أقسامه، لكنه يواجه تحديات في البيئات ذات الموارد المحدودة وغياب دعم RTL الكامل."),
    ("الأنظمة التجارية", "أنظمة مثل Medisoft وAdvancedMD تقدم حلولاً متكاملة لكنها مكلفة ولا تناسب البيئة اليمنية من حيث التعريب والتخصيص."),
    ("مشاريع التخرج الأكاديمية", "تركز عادةً على جوانب محدودة (تسجيل المرضى أو المواعيد فقط) دون تكامل شامل بين الوحدات أو تطبيق معايير أمان متقدمة."),
]
for title, desc in systems:
    make_heading(doc, title, level=3)
    add_rtl_paragraph(doc, desc)

make_heading(doc, "نقاط التميز والابتكار للمشروع الحالي", level=2, numbered="2-3")
distinctions = [
    "دعم اللغة العربية بصورة أصلية وشاملة (Native RTL) في مختلف الواجهات والتقارير.",
    "تطبيق آليات لمنع الحجز المزدوج برمجياً وعلى مستوى قاعدة البيانات.",
    "استخدام PDO Prepared Statements للحد من مخاطر هجمات SQL Injection.",
    "استخدام معاملات قاعدة البيانات (ACID Transactions) لحماية سلامة البيانات.",
    "نظام تدقيق رقابي (Audit Trail) لتوثيق العمليات الحساسة.",
    "تكامل شامل بين جميع الأقسام: الطبيب، المختبر، الصيدلية، الفوترة.",
    "صلاحيات متعددة المستويات وفق أدوار المستخدمين (RBAC).",
]
for d in distinctions:
    add_rtl_paragraph(doc, f"✓ {d}", indent=True)

make_heading(doc, "جدول المقارنة بين الأنظمة المرجعية والمشروع الحالي", level=2, numbered="2-4")
add_table(doc,
    headers=["المشروع الحالي (HMS)", "الأنظمة التجارية", "Bahmni", "OpenMRS", "الميزة"],
    rows=[
        ["✓ أصيل", "✓ جزئي", "✗", "✗", "دعم عربي RTL"],
        ["✓ كامل", "✓", "✓ جزئي", "✓ جزئي", "إدارة المرضى"],
        ["✓ مع منع مزدوج", "✓", "✓", "✓ جزئي", "إدارة المواعيد"],
        ["✓ تحقق ثنائي", "✓", "✓", "✓ جزئي", "وحدة المختبر"],
        ["✓ مع دفعات", "✓", "✓ جزئي", "✗", "إدارة الصيدلية"],
        ["✓ مرتبط بالخدمات", "✓", "✓ جزئي", "✗", "الفوترة والتأمين"],
        ["✓ RBAC كامل", "✓", "✓ جزئي", "✓ جزئي", "الأمن وصلاحيات"],
        ["✓ Audit Trail", "✓", "✗", "✗", "سجل التدقيق"],
        ["✓ ICU/طوارئ", "✓", "✓ جزئي", "✗", "وحدات متخصصة"],
        ["مجاني/مفتوح", "مرتفع التكلفة", "مجاني", "مجاني", "التكلفة"],
    ],
    caption="الجدول (2-1): المقارنة بين الأنظمة المرجعية والمشروع الحالي"
)

add_page_break(doc)

# ============================================================
# الفصل الثالث
# ============================================================
make_heading(doc, "الفصل الثالث: تحليل المتطلبات ونمذجة النظام", level=1, numbered="3")
add_separator(doc)
add_rtl_paragraph(doc,
    "يُعدّ تحليل المتطلبات ونمذجة النظام حجر الأساس لنجاح أي مشروع برمجي، حيث تمثّل هذه المرحلة "
    "الجسر الذي يربط بين المشاكل العملية الموجودة في بيئة العمل الفعلية، وبين الحلول التقنية المقترحة."
)

make_heading(doc, "أدوات جمع الحقائق الميدانية (Fact-Finding Techniques)", level=2, numbered="3-1")
techniques = [
    ("المقابلات المباشرة (Interviews)", "مقابلات شخصية مع الأطباء ورؤساء التمريض ومسؤولي المختبرات والمحاسبين لتحديد الاحتياجات والمشاكل اليومية."),
    ("الملاحظة الميدانية (Observation)", "معايشة مسار المريض الحقيقي داخل بيئة العمل من الاستقبال حتى الفوترة لفهم تسلسل العمليات."),
    ("فحص الوثائق والنماذج (Document Analysis)", "تحليل استمارات الفحص وسندات القبض والوصفات الطبية وتقارير التحاليل الورقية لتحويلها إلى عمليات إلكترونية."),
]
for title, desc in techniques:
    make_heading(doc, title, level=3)
    add_rtl_paragraph(doc, desc)

make_heading(doc, "المتطلبات الوظيفية المفصّلة (Functional Requirements)", level=2, numbered="3-2")
add_table(doc,
    headers=["الأولوية", "المتطلبات الرئيسية", "الوحدة / الوظيفة", "الرقم"],
    rows=[
        ["عالية", "تسجيل المرضى، البحث، إنشاء MRN، إدارة الملف الطبي", "إدارة المرضى والاستقبال", "FR-01"],
        ["عالية", "حجز المواعيد، منع الحجز المزدوج، إدارة قوائم الانتظار", "إدارة المواعيد", "FR-02"],
        ["عالية", "تسجيل الأعراض والتشخيص، طلب الفحوصات، الوصفات الإلكترونية", "البيئة السريرية للطبيب", "FR-03"],
        ["عالية", "استلام طلبات الفحص، إدخال النتائج، التحقق الثنائي", "المختبر الطبي والأشعة", "FR-04"],
        ["عالية", "صرف الأدوية وفق الوصفة، تحديث المخزون، تتبع الدفعات", "الصيدلية والمخزون", "FR-05"],
        ["عالية", "إنشاء الفواتير، تسجيل الدفع، سند القبض، مطالبات التأمين", "الفوترة والتأمين", "FR-06"],
        ["متوسطة", "فرز الحالات (Triage)، إدارة التنويم والأسرة، بنك الدم، ICU", "الطوارئ والتنويم", "FR-07"],
        ["متوسطة", "تقارير إدارية، إحصائيات يومية/شهرية، مؤشرات الأداء", "التقارير والإحصائيات", "FR-08"],
        ["عالية", "تسجيل العمليات الحساسة مع الهوية والتوقيت", "سجل التدقيق (Audit Trail)", "FR-09"],
        ["عالية", "إدارة المستخدمين، تعيين الأدوار والصلاحيات (RBAC)", "إدارة المستخدمين والصلاحيات", "FR-10"],
    ],
    caption="الجدول (3-1): المتطلبات الوظيفية الشاملة للوحدات الطبية والإدارية"
)

make_heading(doc, "المتطلبات غير الوظيفية (Non-Functional Requirements)", level=2, numbered="3-3")
add_table(doc,
    headers=["المقياس / المعيار", "المتطلب", "الفئة"],
    rows=[
        ["زمن استجابة < 2 ثانية للعمليات العادية", "سرعة الاستجابة", "الأداء (Performance)"],
        ["دعم 50+ مستخدم متزامن", "التزامن", "الأداء (Performance)"],
        ["RBAC + CSRF + PDO + تشفير كلمات المرور", "آليات الأمان", "الأمان (Security)"],
        ["سجل تدقيق كامل لجميع العمليات الحساسة", "Audit Trail", "الأمان (Security)"],
        ["قاعدة بيانات MySQL InnoDB مع ACID", "سلامة البيانات", "الموثوقية (Reliability)"],
        ["نسخ احتياطية دورية وآلية استعادة", "التعافي من الأعطال", "الموثوقية (Reliability)"],
        ["دعم Bootstrap 5 RTL، متوافق مع الشاشات المختلفة", "الاستجابة", "قابلية الاستخدام (Usability)"],
        ["واجهة عربية كاملة مع RTL أصيل", "اللغة والاتجاه", "قابلية الاستخدام (Usability)"],
        ["معمارية MVC تسمح بالتوسع المستقبلي", "قابلية التوسع", "قابلية الصيانة (Maintainability)"],
        ["كود موثق ومنظم وفق معايير PSR", "جودة الكود", "قابلية الصيانة (Maintainability)"],
    ],
    caption="الجدول (3-2): المتطلبات غير الوظيفية ومقاييس جودة النظام"
)

make_heading(doc, "مصفوفة الأدوار والصلاحيات الوظيفية (RBAC Matrix)", level=2, numbered="3-4")
add_table(doc,
    headers=["التقارير", "المالية", "المخزون", "الأشعة/مختبر", "الصيدلية", "الطبيب", "الاستقبال", "الدور"],
    rows=[
        ["✓", "✗", "✗", "✗", "✗", "✗", "✓", "موظف الاستقبال"],
        ["✓ (طبي)", "✗", "✗", "✓ طلب", "✓ طلب", "✓", "✗", "الطبيب المعالج"],
        ["✓ (مخبري)", "✗", "✗", "✓ نتائج", "✗", "✗", "✗", "فني المختبر"],
        ["✓ (صيدلة)", "✗", "✓", "✗", "✓ صرف", "✗", "✗", "الصيدلي"],
        ["✓ (مالي)", "✓", "✗", "✗", "✗", "✗", "✗", "المحاسب"],
        ["✓ كاملة", "✓", "✓", "✓", "✓", "✓", "✓", "مدير النظام"],
    ],
    caption="الجدول (3-3): مصفوفة الأدوار والصلاحيات الوظيفية (RBAC Matrix)"
)

make_heading(doc, "سيناريوهات العمل التشغيلية (System Scenarios)", level=2, numbered="3-5")

scenarios = [
    ("السيناريو الأول: تسجيل المريض وحجز الموعد — قسم الاستقبال",
     "موظف الاستقبال (Receptionist)",
     [
         "يحضر المريض إلى مكتب الاستقبال لطلب الكشف.",
         "يبحث موظف الاستقبال في النظام عن ملف المريض باستخدام رقم الهاتف أو الاسم.",
         "إذا لم يكن المريض مسجلاً، يُدخِل بياناته ويُنشئ النظام رقم ملف طبي فريد (MRN).",
         "يختار الموظف العيادة المطلوبة والطبيب المتاح.",
         "يُؤكّد الموعد؛ فيُسجّله النظام ويُضيف المريض لقائمة الانتظار.",
     ],
     "إنشاء ملف المريض، تسجيل الموعد، إدراج المريض في قائمة الانتظار."),
    ("السيناريو الثاني: الفحص السريري وطلب الخدمات — عيادة الطبيب",
     "الطبيب المعالج (Doctor)",
     [
         "يفتح الطبيب لوحة التحكم ويستعرض قائمة المرضى المنتظرين.",
         "يختار المريض الحالي ويفتح ملفه السريري.",
         "يراجع التاريخ الطبي والزيارات السابقة.",
         "يسجّل الأعراض والملاحظات والتشخيص.",
         "يطلب الفحوصات المخبرية أو الأشعة إلكترونياً.",
         "يُنشئ ويعتمد الوصفة الطبية الإلكترونية.",
         "يحفظ بيانات الزيارة؛ فيُرسل النظام الطلبات للأقسام المعنية.",
     ],
     "تسجيل الزيارة الطبية، إنشاء طلبات الفحوصات والوصفة، إتاحتها للأقسام."),
    ("السيناريو الثالث: الفحوصات وصرف الأدوية — المختبر والصيدلية",
     "فني المختبر (Lab Technician) والصيدلي (Pharmacist)",
     [
         "يستقبل فني المختبر طلب الفحص إلكترونياً.",
         "يُجري الفحص ويُدخل النتيجة في النظام.",
         "يعتمد النتيجة؛ فتظهر في ملف المريض.",
         "يفتح الصيدلي الوصفة المعتمدة ويُجهّز الأدوية.",
         "يُؤكّد الصرف؛ فيُحدّث النظام المخزون تلقائياً.",
         "تُسجَّل قيمة الأدوية في الحساب المالي للمريض.",
     ],
     "تسجيل النتائج، صرف الأدوية، تحديث المخزون، إضافة التكاليف للحساب المالي."),
    ("السيناريو الرابع: إصدار الفاتورة وإغلاق الزيارة — المحاسبة",
     "المحاسب (Accountant)",
     [
         "يفتح المحاسب الملف المالي للمريض.",
         "يجمع النظام تكاليف الزيارة (كشف + فحوصات + أدوية + خدمات أخرى).",
         "يُطبّق النظام التغطية التأمينية إن وُجدت.",
         "يدفع المريض المبلغ المستحق.",
         "يُسجّل المحاسب الدفع ويُصدر سند قبض إلكتروني.",
         "يُغلق النظام زيارة المريض.",
     ],
     "إصدار الفاتورة، تسجيل الدفع، إصدار سند القبض، إغلاق زيارة المريض."),
]

for sc_title, sc_actor, sc_steps, sc_output in scenarios:
    make_heading(doc, sc_title, level=3)
    add_rtl_paragraph(doc, f"المستخدم الرئيسي: {sc_actor}", bold=True)
    add_rtl_paragraph(doc, "خطوات التنفيذ:", bold=False)
    for i, step in enumerate(sc_steps, 1):
        add_rtl_paragraph(doc, f"{i}. {step}", indent=True)
    add_rtl_paragraph(doc, f"المخرجات: {sc_output}", bold=True, color=(0, 112, 0))
    doc.add_paragraph()

make_heading(doc, "مخطط حالات الاستخدام (Use Case Diagram)", level=2, numbered="3-6")
add_rtl_paragraph(doc,
    "يُمثّل مخطط حالات الاستخدام التفاعل بين الفاعلين (Actors) والوظائف والخدمات التي يقدمها النظام. "
    "ويساعد على تحديد الوظائف التي يستطيع كل مستخدم تنفيذها وفقاً للدور والصلاحيات الممنوحة له."
)
add_diagram_placeholder(doc, "3-1", "مخطط حالات الاستخدام الشامل لمستخدمي النظام (System Use Case Diagram)")

add_rtl_paragraph(doc, "توزيع حالات الاستخدام حسب الفاعلين الأساسيين:", bold=True)
actors = [
    ("موظف الاستقبال", "تسجيل مريض جديد، حجز المواعيد، تأكيد الحضور، إصدار تذكرة الدور وتنظيم قائمة الانتظار."),
    ("الطبيب المعالج", "فتح السجل الطبي، استعراض البيانات السابقة، إدخال الأعراض والتشخيص، طلب الفحوصات، إصدار الوصفات."),
    ("فني المختبر والأشعة", "استلام طلبات الفحص، إدخال النتائج والقراءات، اعتماد النتائج وإتاحتها للطبيب."),
    ("الصيدلي", "استعراض الوصفة، التحقق من رصيد الدواء، تأكيد الصرف، تحديث المخزون."),
    ("المحاسب ومسؤول التأمين", "استعراض الخدمات، إصدار الفاتورة، احتساب التأمين، استلام المبلغ، إصدار سند القبض."),
    ("مدير النظام / الإدارة", "استعراض التقارير والإحصائيات ومؤشرات الأداء والبيانات المالية."),
]
for actor, duties in actors:
    add_rtl_paragraph(doc, f"• {actor}:", bold=True)
    add_rtl_paragraph(doc, f"  {duties}", indent=True)

make_heading(doc, "مخطط السياق البيئي للبيانات (DFD Level 0 - Context Diagram)", level=2, numbered="3-7")
add_rtl_paragraph(doc,
    "يوضح مخطط السياق البيئي الحدود الإجمالية للنظام وعلاقته بالكيانات والجهات الخارجية المتفاعلة معه، "
    "دون الدخول في تفاصيل العمليات الداخلية."
)
add_diagram_placeholder(doc, "3-2", "مخطط السياق البيئي العام لتدفق البيانات (DFD Level 0 - Context Diagram)")

add_rtl_paragraph(doc, "تحليل تدفقات مخطط السياق البيئي:", bold=True)
flows = [
    ("المريض والمرافق", "يُقدّم بيانات شخصية وطلبات حجز المواعيد؛ يتلقى تذكرة الطابور والتقارير الطبية وفق الصلاحيات."),
    ("الطبيب المعالج", "يسترجع السجل الطبي ونتائج الفحوصات؛ يُدخل الأعراض والتشخيصات ويُرسل الطلبات."),
    ("موظف الاستقبال", "يُدخل بيانات المرضى الجدد ويحجز المواعيد وينظّم قائمة الانتظار."),
    ("فني المختبر والأشعة", "يستقبل طلبات الفحوصات ويسجّل النتائج ويعتمدها."),
    ("الصيدلي", "يستقبل الوصفات ويتحقق من توفر الأدوية ويسجّل الصرف."),
    ("المحاسب ومسؤول التأمين", "يتعامل مع الفواتير ويسجّل السداد ويصدر سند القبض."),
]
for actor, flow in flows:
    add_rtl_paragraph(doc, f"• {actor}: {flow}", indent=True)

make_heading(doc, "مخطط تدفق البيانات التفصيلي (DFD Level 1)", level=2, numbered="3-8")
add_rtl_paragraph(doc,
    "يُفكّك مخطط المستوى الأول النظام إلى مجموعة من العمليات الفرعية الرئيسية، مع توضيح "
    "مسار تدفق البيانات بينها وبين مستودعات البيانات الدائمة (Data Stores)."
)
add_diagram_placeholder(doc, "3-3", "مخطط تدفق البيانات التفصيلي للعمليات الداخلية (DFD Level 1)")

add_rtl_paragraph(doc, "شرح العمليات ومستودعات البيانات:", bold=True)
processes = [
    ("1.0 – إدارة المرضى والمواعيد (D1)", "تستقبل بيانات المرضى وطلبات الحجز وتخزّنها في مستودع المرضى والمواعيد."),
    ("2.0 – الكشف السريري والتشخيص (D2)", "تقرأ بيانات المريض من D1 وتسجّل الكشف والأعراض والتشخيص في السجلات السريرية."),
    ("3.0 – الفحوصات والأشعة (D2)", "تستقبل أوامر الفحوصات من العملية 2.0 وتسجّل النتائج في D2."),
    ("4.0 – صرف الأدوية والمخزون (D3)", "تقرأ الوصفات وتتحقق من توفر الأدوية وتسجّل الصرف وتحدّث D3."),
    ("5.0 – الفوترة والتحصيل (D4)", "تجمع تكاليف الخدمات وتُنشئ الفواتير وتسجّل عمليات التحصيل في D4."),
    ("6.0 – التقارير والإحصائيات", "تستخرج البيانات من D1–D4 وتُنتج التقارير الإدارية."),
]
for proc, desc in processes:
    add_rtl_paragraph(doc, f"• العملية {proc}:", bold=True)
    add_rtl_paragraph(doc, f"  {desc}", indent=True)

make_heading(doc, "مخطط التسلسل لرحلة المريض السريرية (Sequence Diagram)", level=2, numbered="3-9")
add_rtl_paragraph(doc,
    "يُوصّف مخطط التسلسل التفاعل الزمني وحركة الرسائل بين الكيانات (المستخدم، الواجهة، الخدمة، قاعدة البيانات) "
    "خلال رحلة المريض داخل المستشفى."
)
add_diagram_placeholder(doc, "3-4", "مخطط التسلسل التفاعلي لرحلة المريض السريرية (Sequence Diagram)")

make_heading(doc, "مخطط علاقات الكيانات (ERD)", level=2, numbered="3-10")
add_rtl_paragraph(doc,
    "يوضح مخطط العلاقات بين الكيانات هيكلية قاعدة البيانات والكيانات الأساسية (المرضى، المواعيد، "
    "الفحوصات، الوصفات، الفواتير) والعلاقات التي تربطها لضمان تكامل البيانات."
)
add_diagram_placeholder(doc, "3-5", "مخطط الكيان والعلاقات الكامل (ERD – Entity-Relationship Diagram)")

add_page_break(doc)

# ============================================================
# الفصل الرابع
# ============================================================
make_heading(doc, "الفصل الرابع: التصميم الهندسي للنظام وقواعد البيانات", level=1, numbered="4")
add_separator(doc)

make_heading(doc, "الهيكلية المعمارية ثلاثية الطبقات (3-Tier MVC Architecture)", level=2, numbered="4-1")
add_rtl_paragraph(doc, "اعتمد النظام على المعمارية ثلاثية الطبقات وفق النمط التالي:")
tiers = [
    ("طبقة العرض (Presentation Layer)", "HTML5, Bootstrap 5, JavaScript, CSS3 مع دعم RTL كامل. تتولى عرض الواجهات وتلقّي المدخلات من المستخدم."),
    ("طبقة التطبيق (Application Layer)", "PHP 8.1+ وفق نمط MVC. تتولى منطق الأعمال (Business Logic) ومعالجة الطلبات والتحقق منها."),
    ("طبقة البيانات (Data Layer)", "MySQL 8.0 مع InnoDB وPDO Prepared Statements. تتولى التخزين والاسترجاع والحماية من SQL Injection."),
]
for title, desc in tiers:
    add_rtl_paragraph(doc, f"• {title}:", bold=True)
    add_rtl_paragraph(doc, f"  {desc}", indent=True)
add_diagram_placeholder(doc, "4-1", "الهيكلية المعمارية البرمجية ثلاثية الطبقات (3-Tier MVC Architecture)")

make_heading(doc, "مخطط العلاقات بين الكيانات (ERD Diagram)", level=2, numbered="4-2")
add_rtl_paragraph(doc, "يُمثّل ERD الجداول الرئيسية وعلاقاتها في قاعدة البيانات:")
add_diagram_placeholder(doc, "4-2", "مخطط الكيان والعلاقات لقاعدة البيانات (ERD)")

make_heading(doc, "قواميس بيانات الجداول الأساسية", level=2, numbered="4-3")

dict_tables = [
    ("المرضى (patients)", "الجدول (4-1)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف المريض (PK)", "PK, AUTO_INCREMENT", "INT", "11", "patient_id"],
         ["الاسم الكامل", "NOT NULL", "VARCHAR", "100", "full_name"],
         ["تاريخ الميلاد", "NOT NULL", "DATE", "–", "birth_date"],
         ["الجنس", "ENUM('M','F')", "ENUM", "–", "gender"],
         ["رقم الهاتف", "UNIQUE", "VARCHAR", "20", "phone"],
         ["رقم الملف الطبي", "UNIQUE, NOT NULL", "VARCHAR", "20", "mrn"],
         ["العنوان", "NULL", "TEXT", "–", "address"],
         ["فصيلة الدم", "NULL", "VARCHAR", "5", "blood_type"],
         ["الحساسيات الدوائية", "NULL", "TEXT", "–", "allergies"],
         ["تاريخ التسجيل", "DEFAULT NOW()", "DATETIME", "–", "created_at"],
     ]),
    ("المواعيد (appointments)", "الجدول (4-2)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف الموعد (PK)", "PK, AUTO_INCREMENT", "INT", "11", "appointment_id"],
         ["معرف المريض (FK)", "FK → patients", "INT", "11", "patient_id"],
         ["معرف الطبيب (FK)", "FK → doctors", "INT", "11", "doctor_id"],
         ["تاريخ ووقت الموعد", "NOT NULL", "DATETIME", "–", "appointment_datetime"],
         ["حالة الموعد", "ENUM", "ENUM", "–", "status"],
         ["ملاحظات", "NULL", "TEXT", "–", "notes"],
         ["تاريخ الإنشاء", "DEFAULT NOW()", "DATETIME", "–", "created_at"],
     ]),
    ("الكشوفات السريرية (encounters)", "الجدول (4-3)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف الكشف (PK)", "PK, AUTO_INCREMENT", "INT", "11", "encounter_id"],
         ["معرف المريض (FK)", "FK → patients", "INT", "11", "patient_id"],
         ["معرف الطبيب (FK)", "FK → doctors", "INT", "11", "doctor_id"],
         ["تاريخ الكشف", "NOT NULL", "DATE", "–", "encounter_date"],
         ["الأعراض", "NULL", "TEXT", "–", "symptoms"],
         ["التشخيص", "NULL", "TEXT", "–", "diagnosis"],
         ["الملاحظات الطبية", "NULL", "TEXT", "–", "notes"],
         ["حالة الكشف", "NOT NULL", "VARCHAR", "20", "status"],
     ]),
    ("الفحوصات المخبرية (lab_orders)", "الجدول (4-4)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف الطلب (PK)", "PK, AUTO_INCREMENT", "INT", "11", "lab_order_id"],
         ["معرف الكشف (FK)", "FK → encounters", "INT", "11", "encounter_id"],
         ["نوع الفحص", "NOT NULL", "VARCHAR", "100", "test_type"],
         ["النتيجة", "NULL", "TEXT", "–", "result"],
         ["حالة الطلب", "ENUM", "ENUM", "–", "status"],
         ["تاريخ الاعتماد", "NULL", "DATETIME", "–", "verified_at"],
         ["معرف المُعتمِد (FK)", "FK → users", "INT", "11", "verified_by"],
     ]),
    ("الوصفات الدوائية (prescriptions)", "الجدول (4-5)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف الوصفة (PK)", "PK, AUTO_INCREMENT", "INT", "11", "prescription_id"],
         ["معرف الكشف (FK)", "FK → encounters", "INT", "11", "encounter_id"],
         ["معرف الدواء (FK)", "FK → medications", "INT", "11", "medication_id"],
         ["الجرعة", "NOT NULL", "VARCHAR", "100", "dosage"],
         ["مدة العلاج", "NOT NULL", "VARCHAR", "50", "duration"],
         ["حالة الصرف", "ENUM", "ENUM", "–", "dispensed_status"],
         ["تاريخ الصرف", "NULL", "DATETIME", "–", "dispensed_at"],
     ]),
    ("الفواتير (invoices)", "الجدول (4-6)",
     ["الوصف", "القيود", "النوع", "الحجم", "اسم الحقل"],
     [
         ["معرف الفاتورة (PK)", "PK, AUTO_INCREMENT", "INT", "11", "invoice_id"],
         ["معرف المريض (FK)", "FK → patients", "INT", "11", "patient_id"],
         ["معرف الكشف (FK)", "FK → encounters", "INT", "11", "encounter_id"],
         ["المجموع الكلي", "NOT NULL", "DECIMAL", "10,2", "total_amount"],
         ["حصة التأمين", "DEFAULT 0.00", "DECIMAL", "10,2", "insurance_amount"],
         ["المبلغ المدفوع", "DEFAULT 0.00", "DECIMAL", "10,2", "paid_amount"],
         ["حالة الفاتورة", "ENUM", "ENUM", "–", "status"],
         ["تاريخ الإصدار", "DEFAULT NOW()", "DATETIME", "–", "created_at"],
     ]),
]

for tbl_title, tbl_caption, headers, rows in dict_tables:
    make_heading(doc, f"قاموس بيانات جدول {tbl_title}", level=3)
    add_table(doc, headers=headers, rows=rows, caption=tbl_caption)
    doc.add_paragraph()

make_heading(doc, "التصميم الأمني وحماية المعاملات (ACID & Security Architecture)", level=2, numbered="4-4")
add_rtl_paragraph(doc, "اعتمد النظام مجموعة من الآليات الأمنية المتعددة الطبقات:")
security = [
    ("التحكم بالوصول (RBAC)", "كل مستخدم يملك دوراً محدداً يحدد الصفحات والعمليات المسموح بها."),
    ("الحماية من CSRF", "رمز CSRF_TOKEN يُرفق بكل نموذج لمنع تزوير الطلبات."),
    ("PDO Prepared Statements", "جميع استعلامات قاعدة البيانات مُجهَّزة مسبقاً لمنع SQL Injection."),
    ("تشفير كلمات المرور", "استخدام password_hash() وpassword_verify() مع BCRYPT."),
    ("معاملات ACID", "تُحاط العمليات الحرجة (الصرف، الفوترة) بـ BEGIN TRANSACTION / COMMIT / ROLLBACK."),
    ("سجل التدقيق (Audit Trail)", "يُسجَّل كل تغيير حساس مع هوية المستخدم والتوقيت والقيمة القديمة والجديدة."),
]
for title, desc in security:
    add_rtl_paragraph(doc, f"• {title}:", bold=True)
    add_rtl_paragraph(doc, f"  {desc}", indent=True)

add_page_break(doc)

# ============================================================
# الفصل الخامس
# ============================================================
make_heading(doc, "الفصل الخامس: التنفيذ البرمجي والاختبارات", level=1, numbered="5")
add_separator(doc)

make_heading(doc, "بيئة التطوير والتقنيات البرمجية المستخدمة", level=2, numbered="5-1")
add_table(doc,
    headers=["الإصدار / التفاصيل", "التقنية / الأداة", "الفئة"],
    rows=[
        ["PHP 8.1+", "PHP", "لغة البرمجة الخلفية"],
        ["MySQL 8.0 مع InnoDB", "MySQL", "قاعدة البيانات"],
        ["Apache 2.4 (XAMPP)", "Apache", "خادم الويب"],
        ["Bootstrap 5 RTL", "Bootstrap 5", "إطار الواجهة الأمامية"],
        ["HTML5 / CSS3 / JavaScript (ES6+)", "Frontend", "تقنيات الواجهة"],
        ["PDO (PHP Data Objects)", "PDO", "طبقة الوصول لقاعدة البيانات"],
        ["Visual Studio Code", "VS Code", "بيئة التطوير المتكاملة"],
        ["Git / GitHub", "Git", "نظام التحكم بالإصدارات"],
        ["PlantUML / draw.io", "أدوات الرسم", "رسم المخططات التقنية"],
    ],
    caption="الجدول (5-1): المواصفات التقنية لبيئة التطوير والتشغيل"
)

make_heading(doc, "التنفيذ البرمجي للوظائف الحيوية", level=2, numbered="5-2")
add_rtl_paragraph(doc, "تم تنفيذ الوظائف الحيوية التالية بالكامل:")
impl_items = [
    "نظام تسجيل المرضى وإنشاء MRN تلقائياً.",
    "نظام حجز المواعيد مع منع الحجز المزدوج برمجياً ومن مستوى قاعدة البيانات.",
    "لوحة التحكم السريرية للطبيب (تشخيص، فحوصات، وصفات في نافذة موحدة).",
    "نظام المختبر بالتحقق الثنائي من التقني ومشرف المختبر.",
    "الصيدلية مع تتبع الدفعات (Batch) وتواريخ الصلاحية.",
    "الفوترة التلقائية المرتبطة بالخدمات الفعلية.",
    "وحدة الطوارئ (Triage) مع نظام تصنيف الحالات.",
    "وحدة التنويم وإدارة الأسرة.",
    "وحدة العناية المركزة (ICU) ومتابعة المؤشرات الحيوية.",
    "نظام التقارير والإحصائيات الإدارية.",
    "سجل التدقيق (Audit Trail) الشامل.",
    "لوحة الإدارة لإدارة المستخدمين والأدوار.",
]
for item in impl_items:
    add_rtl_paragraph(doc, f"• {item}", indent=True)

make_heading(doc, "استراتيجية ومستويات الاختبارات الشاملة", level=2, numbered="5-3")
tests = [
    ("اختبار الوحدة (Unit Testing)", "اختبار كل دالة ووحدة برمجية بمعزل لضمان صحة المنطق."),
    ("اختبار التكامل (Integration Testing)", "اختبار تكامل الوحدات مع بعضها (مثل الطبيب مع المختبر مع الصيدلية)."),
    ("اختبار القبول (Acceptance Testing)", "اختبار مع مستخدمين فعليين للتأكد من توافق النظام مع متطلباتهم."),
    ("اختبار الأداء (Performance Testing)", "قياس زمن الاستجابة تحت أحمال مختلفة باستخدام أدوات محاكاة."),
    ("اختبار الأمان (Security Testing)", "اختبار الحماية ضد SQL Injection وCSRF وهجمات XSS."),
]
for title, desc in tests:
    add_rtl_paragraph(doc, f"• {title}:", bold=True)
    add_rtl_paragraph(doc, f"  {desc}", indent=True)

make_heading(doc, "جدول سيناريوهات الاختبار الوظيفي (Test Cases Matrix)", level=2, numbered="5-4")
add_table(doc,
    headers=["النتيجة", "المخرج المتوقع", "خطوات الاختبار", "المدخلات", "اسم سيناريو الاختبار", "الرقم"],
    rows=[
        ["ناجح ✓", "إنشاء MRN وتسجيل الملف", "إدخال البيانات → حفظ", "بيانات مريض جديد صحيحة", "تسجيل مريض جديد", "TC-01"],
        ["ناجح ✓", "رسالة خطأ: البيانات ناقصة", "إرسال نموذج فارغ", "بيانات مريض ناقصة", "تحقق بيانات التسجيل", "TC-02"],
        ["ناجح ✓", "تسجيل الموعد وإضافته لقائمة الانتظار", "اختيار طبيب ووقت → تأكيد", "طبيب متاح + وقت حر", "حجز موعد جديد", "TC-03"],
        ["ناجح ✓", "رسالة: الوقت محجوز مسبقاً", "محاولة حجز وقت مشغول", "طبيب + وقت مشغول", "منع الحجز المزدوج", "TC-04"],
        ["ناجح ✓", "ظهور الملف السريري مع التاريخ", "فتح ملف مريض موجود", "اختيار مريض من القائمة", "فتح السجل الطبي", "TC-05"],
        ["ناجح ✓", "إنشاء طلب فحص وإرساله للمختبر", "كتابة طلب → حفظ", "نوع الفحص المطلوب", "طلب فحوصات مخبرية", "TC-06"],
        ["ناجح ✓", "تحديث المخزون وتسجيل الصرف", "تأكيد صرف دواء", "وصفة معتمدة + دواء متوفر", "صرف دواء من الصيدلية", "TC-07"],
        ["ناجح ✓", "رسالة: الدواء غير متوفر", "محاولة صرف دواء نافد", "كمية المخزون = 0", "صرف دواء غير متوفر", "TC-08"],
        ["ناجح ✓", "فاتورة مفصّلة وسند قبض", "إنشاء فاتورة → دفع → تأكيد", "خدمات مكتملة + مبلغ مدفوع", "إصدار فاتورة وإغلاق زيارة", "TC-09"],
        ["ناجح ✓", "رفض الطلب وتسجيل المحاولة في السجل", "محاولة الوصول بدون صلاحية", "مستخدم + صفحة غير مُخوَّلة", "اختبار صلاحيات RBAC", "TC-10"],
    ],
    caption="الجدول (5-2): سيناريوهات الاختبار الوظيفي ونتائج التحقق (Test Cases)"
)

add_page_break(doc)

# ============================================================
# الفصل السادس
# ============================================================
make_heading(doc, "الفصل السادس: النتائج ومناقشة الأداء", level=1, numbered="6")
add_separator(doc)

make_heading(doc, "استعراض لوحات التحكم التفاعلية وواجهات النظام", level=2, numbered="6-1")
add_rtl_paragraph(doc,
    "طُوِّرت واجهات النظام باستخدام Bootstrap 5 مع دعم RTL الكامل، مما يضمن تجربة مستخدم سلسة "
    "وبديهية باللغة العربية. فيما يلي نماذج من الشاشات الرئيسية:"
)
screens = [
    "شاشة تسجيل الدخول (Login) – مع حماية CSRF وتشفير كلمة المرور.",
    "لوحة تحكم الاستقبال – قائمة المرضى، البحث السريع، حجز المواعيد.",
    "لوحة تحكم الطبيب – ملف المريض السريري، الفحوصات، الوصفات.",
    "واجهة المختبر – قائمة الطلبات، إدخال النتائج، التحقق الثنائي.",
    "واجهة الصيدلية – الوصفات المعتمدة، الصرف، تحديث المخزون.",
    "واجهة المحاسبة – الفواتير، التسويات المالية، سند القبض.",
    "لوحة الإدارة – التقارير، الإحصائيات، إدارة المستخدمين.",
]
for s in screens:
    add_rtl_paragraph(doc, f"• {s}", indent=True)
add_diagram_placeholder(doc, "6-1", "واجهة لوحة التحكم السريرية للعيادة الخارجية ومتابعة المرضى")

make_heading(doc, "قياسات الأداء وزمن الاستجابة (Performance Benchmarking)", level=2, numbered="6-2")
add_table(doc,
    headers=["الوصف", "الحد الأقصى (ث)", "المتوسط (ث)", "العملية"],
    rows=[
        ["تحميل لوحة تحكم الاستقبال (مستخدم واحد)", "0.45", "0.28", "تحميل الصفحة الرئيسية"],
        ["البحث عن مريض بالاسم أو MRN", "0.35", "0.18", "استعلام البحث عن مريض"],
        ["حجز موعد جديد مع التحقق", "0.52", "0.30", "إنشاء موعد جديد"],
        ["استعراض الملف الطبي الكامل", "0.70", "0.42", "تحميل ملف مريض"],
        ["إنشاء فاتورة من الخدمات", "0.60", "0.35", "إصدار فاتورة"],
        ["توليد تقرير إحصائي شهري", "1.20", "0.85", "توليد التقارير"],
        ["تحميل لوحة التحكم (50 مستخدم)", "2.10", "1.50", "اختبار الحمل المتزامن"],
    ],
    caption="الجدول (6-1): مؤشرات قياس زمن الاستجابة والأداء تحت ضغط الحمل"
)
add_rtl_paragraph(doc,
    "تشير النتائج إلى أن النظام يُحقق أداءً مناسباً لبيئة المستشفى المستهدفة، مع ضرورة "
    "الأخذ بعين الاعتبار أن هذه القياسات تمت في بيئة اختبار محلية (XAMPP)، وقد تختلف النتائج "
    "في بيئة الإنتاج وفق مواصفات الخادم والشبكة."
)

make_heading(doc, "المقارنة التقييمية ومناقشة المخرجات", level=2, numbered="6-3")
add_table(doc,
    headers=["المشروع الحالي", "الأنظمة المرجعية", "معيار المقارنة"],
    rows=[
        ["أصيل وشامل (Native RTL)", "غائب أو جزئي", "دعم اللغة العربية"],
        ["كامل (طبي + مالي + مخزون)", "جزئي أو منفصل", "تكامل الوحدات"],
        ["تحقق ثنائي مُطبَّق", "غائب في معظمها", "التحقق الثنائي للمختبر"],
        ["RBAC + CSRF + PDO + Audit", "RBAC فقط في الغالب", "منظومة الأمان"],
        ["< 0.5 ثانية للعمليات العادية", "متفاوت", "زمن الاستجابة"],
        ["متوفر ومُطبَّق", "نادر في المرجعية", "سجل التدقيق"],
        ["مجاني / مفتوح المصدر", "مرتفع التكلفة (تجاري)", "التكلفة"],
    ],
    caption="الجدول (6-2): المقارنة التقييمية الشاملة مع الأنظمة المرجعية"
)

add_page_break(doc)

# ============================================================
# الفصل السابع
# ============================================================
make_heading(doc, "الفصل السابع: الخاتمة والتوصيات المستقبلية", level=1, numbered="7")
add_separator(doc)

make_heading(doc, "الاستنتاجات العامة والدروس المستفادة", level=2, numbered="7-1")
add_rtl_paragraph(doc,
    "أثبت مشروع «نظام إدارة المستشفى المتكامل (HMS)» إمكانية بناء نظام معلوماتي استشفائي متكامل "
    "وقابل للتشغيل الميداني الفعلي باستخدام تقنيات مفتوحة المصدر (PHP, MySQL, Bootstrap). "
    "وقد تحقق الفريق من خلال هذا المشروع من:"
)
conclusions = [
    "إمكانية بناء نظام متكامل يربط جميع أقسام المستشفى في منصة واحدة.",
    "أهمية تطبيق معايير الأمان متعددة الطبقات في تطبيقات الرعاية الصحية.",
    "ضرورة منع التضارب في المواعيد وصرف الأدوية برمجياً ومن مستوى قاعدة البيانات.",
    "فاعلية منهجية Agile SDLC في إدارة مشاريع برمجية معقدة ومتعددة الوحدات.",
    "أهمية سجل التدقيق والشفافية في البيانات الطبية والمالية الحساسة.",
]
for c in conclusions:
    add_rtl_paragraph(doc, f"• {c}", indent=True)

make_heading(doc, "التوصيات والمقترحات للتطوير المستقبلي", level=2, numbered="7-2")
recommendations = [
    ("تطبيق الذكاء الاصطناعي", "دمج نماذج ML للكشف المبكر عن مضاعفات المرض وتحسين قرارات التشخيص."),
    ("ربط الأجهزة الطبية (IoT)", "ربط أجهزة قياس ضغط الدم والسكر والمؤشرات الحيوية تلقائياً مع سجل المريض."),
    ("تطبيق الجوال", "تطوير تطبيق موبايل للمرضى لحجز المواعيد ومتابعة نتائج الفحوصات والوصفات."),
    ("التوسع متعدد الفروع", "دعم شبكة مستشفيات متعددة الفروع مع مزامنة البيانات المركزية."),
    ("الربط مع التأمين الصحي الوطني", "تطوير واجهة API للربط مع أنظمة التأمين الصحي الحكومية."),
    ("النسخ الاحتياطي السحابي", "دمج حل نسخ احتياطي تلقائي على السحابة (AWS S3 أو Google Cloud Storage)."),
    ("التقارير التنبؤية", "تطوير لوحة تحليلات متقدمة (BI Dashboard) لاتخاذ القرارات الإدارية."),
]
for title, desc in recommendations:
    add_rtl_paragraph(doc, f"• {title}:", bold=True)
    add_rtl_paragraph(doc, f"  {desc}", indent=True)

add_page_break(doc)

# ============================================================
# المراجع
# ============================================================
make_heading(doc, "قائمة المراجع والمصادر العلمية (References)", level=1)
add_separator(doc)
references = [
    "[1] Wager, K.A., Lee, F.W., & Glaser, J.P. (2017). Health Care Information Systems: A Practical Approach for Health Care Management (4th ed.). Jossey-Bass.",
    "[2] OpenMRS. (2023). OpenMRS Platform Documentation. https://wiki.openmrs.org/",
    "[3] Bahmni. (2023). Bahmni Hospital Information System. https://www.bahmni.org/",
    "[4] PHP Group. (2023). PHP 8.1 Official Documentation. https://www.php.net/docs.php",
    "[5] Oracle Corporation. (2023). MySQL 8.0 Reference Manual. https://dev.mysql.com/doc/",
    "[6] Bootstrap Team. (2023). Bootstrap 5 RTL Documentation. https://getbootstrap.com/docs/5.0/",
    "[7] OWASP Foundation. (2023). OWASP Top 10 Web Application Security Risks. https://owasp.org/Top10/",
    "[8] Sommerville, I. (2016). Software Engineering (10th ed.). Pearson.",
    "[9] Pressman, R.S. (2019). Software Engineering: A Practitioner's Approach (9th ed.). McGraw-Hill.",
    "[10] Health Level Seven International. (2023). HL7 FHIR Standards. https://www.hl7.org/fhir/",
]
for ref in references:
    p = add_rtl_paragraph(doc, ref, size=11)
    p.paragraph_format.space_after = Pt(4)

add_page_break(doc)

# ============================================================
# الملاحق التقنية
# ============================================================
make_heading(doc, "الملاحق التقنية للمشروع (Technical Appendices)", level=1)
add_separator(doc)

make_heading(doc, "الملحق (أ): مخطط DDL – إنشاء جداول قاعدة البيانات", level=2)
add_rtl_paragraph(doc, "فيما يلي الأوامر SQL لإنشاء الجداول الرئيسية لقاعدة البيانات:")
ddl_code = """-- ============================================
-- HMS Database DDL - جداول قاعدة البيانات
-- ============================================

CREATE TABLE patients (
    patient_id      INT AUTO_INCREMENT PRIMARY KEY,
    mrn             VARCHAR(20) UNIQUE NOT NULL,
    full_name       VARCHAR(100) NOT NULL,
    birth_date      DATE NOT NULL,
    gender          ENUM('M','F') NOT NULL,
    phone           VARCHAR(20) UNIQUE,
    blood_type      VARCHAR(5),
    allergies       TEXT,
    address         TEXT,
    created_at      DATETIME DEFAULT NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE doctors (
    doctor_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100) NOT NULL,
    specialty       VARCHAR(50),
    phone           VARCHAR(20),
    email           VARCHAR(100) UNIQUE,
    created_at      DATETIME DEFAULT NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE appointments (
    appointment_id  INT AUTO_INCREMENT PRIMARY KEY,
    patient_id      INT NOT NULL,
    doctor_id       INT NOT NULL,
    appointment_dt  DATETIME NOT NULL,
    status          ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    notes           TEXT,
    created_at      DATETIME DEFAULT NOW(),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (doctor_id)  REFERENCES doctors(doctor_id),
    UNIQUE KEY no_double_booking (doctor_id, appointment_dt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE encounters (
    encounter_id    INT AUTO_INCREMENT PRIMARY KEY,
    patient_id      INT NOT NULL,
    doctor_id       INT NOT NULL,
    encounter_date  DATE NOT NULL,
    symptoms        TEXT,
    diagnosis       TEXT,
    notes           TEXT,
    status          VARCHAR(20) DEFAULT 'open',
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
    FOREIGN KEY (doctor_id)  REFERENCES doctors(doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lab_orders (
    lab_order_id    INT AUTO_INCREMENT PRIMARY KEY,
    encounter_id    INT NOT NULL,
    test_type       VARCHAR(100) NOT NULL,
    result          TEXT,
    status          ENUM('pending','in_progress','verified') DEFAULT 'pending',
    verified_at     DATETIME,
    verified_by     INT,
    FOREIGN KEY (encounter_id) REFERENCES encounters(encounter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE medications (
    medication_id   INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    unit            VARCHAR(20),
    quantity        INT DEFAULT 0,
    batch_number    VARCHAR(50),
    expiry_date     DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    encounter_id    INT NOT NULL,
    medication_id   INT NOT NULL,
    dosage          VARCHAR(100),
    duration        VARCHAR(50),
    dispensed_status ENUM('pending','dispensed') DEFAULT 'pending',
    dispensed_at    DATETIME,
    FOREIGN KEY (encounter_id)  REFERENCES encounters(encounter_id),
    FOREIGN KEY (medication_id) REFERENCES medications(medication_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE invoices (
    invoice_id      INT AUTO_INCREMENT PRIMARY KEY,
    patient_id      INT NOT NULL,
    encounter_id    INT NOT NULL,
    total_amount    DECIMAL(10,2) NOT NULL,
    insurance_amount DECIMAL(10,2) DEFAULT 0.00,
    paid_amount     DECIMAL(10,2) DEFAULT 0.00,
    status          ENUM('unpaid','partially_paid','paid') DEFAULT 'unpaid',
    created_at      DATETIME DEFAULT NOW(),
    FOREIGN KEY (patient_id)   REFERENCES patients(patient_id),
    FOREIGN KEY (encounter_id) REFERENCES encounters(encounter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
    log_id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT,
    action          VARCHAR(100),
    table_name      VARCHAR(50),
    record_id       INT,
    old_value       TEXT,
    new_value       TEXT,
    ip_address      VARCHAR(45),
    created_at      DATETIME DEFAULT NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"""

p_code = doc.add_paragraph()
p_code.alignment = WD_ALIGN_PARAGRAPH.LEFT
run = p_code.add_run(ddl_code)
run.font.name = 'Courier New'
run.font.size = Pt(9)
p_code.paragraph_format.space_after = Pt(8)

make_heading(doc, "الملحق (ب): نماذج API Endpoints الرئيسية", level=2)
add_rtl_paragraph(doc, "يوضح الجدول التالي نماذج نقاط الواجهة البرمجية الرئيسية للنظام:")
add_table(doc,
    headers=["نموذج الاستجابة", "المعاملات", "الطريقة", "المسار (Endpoint)", "الوظيفة"],
    rows=[
        ['{token, role}', 'email, password', 'POST', '/api/auth/login', 'تسجيل الدخول'],
        ['{patients: [...]}', 'q (اسم/هاتف/MRN)', 'GET', '/api/patients/search', 'البحث عن مريض'],
        ['{patient_id, mrn}', 'بيانات المريض', 'POST', '/api/patients/create', 'إنشاء مريض جديد'],
        ['{appointment_id}', 'patient_id, doctor_id, datetime', 'POST', '/api/appointments/book', 'حجز موعد'],
        ['{encounter_id}', 'patient_id, symptoms, diagnosis', 'POST', '/api/encounters/create', 'إنشاء كشف سريري'],
        ['{lab_order_id}', 'encounter_id, test_type', 'POST', '/api/lab/order', 'طلب فحص مخبري'],
        ['{success: true}', 'lab_order_id, result', 'POST', '/api/lab/result', 'إدخال نتيجة فحص'],
        ['{invoice_id, total}', 'encounter_id', 'POST', '/api/invoices/generate', 'توليد فاتورة'],
    ],
    caption="الملحق (ب): نقاط الواجهة البرمجية الرئيسية (API Endpoints)"
)

# ============================================================
# حفظ الملف
# ============================================================
doc.save(OUTPUT_FILE)
print("\n[OK] File created successfully:")
print(f"    {OUTPUT_FILE}")
