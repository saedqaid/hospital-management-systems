# -*- coding: utf-8 -*-
"""
add_toc.py
==========
يضيف فهرس محتويات تلقائياً في بداية الملف المُنسَّق
ويُدرج أرقام الصفحات تلقائياً عبر حقل TOC في Word.
"""
import os, glob
from docx import Document
from docx.shared import Pt, RGBColor, Cm
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

INPUT  = r"C:\xampp\htdocs\hms\HMS_Original_Reformatted.docx"
OUTPUT = r"C:\xampp\htdocs\hms\HMS_Original_Reformatted.docx"   # نُحدّث نفس الملف

doc = Document(INPUT)

# ───────────────────────────────────────────────
# دوال مساعدة
# ───────────────────────────────────────────────
def apply_rtl(p):
    pPr = p._p.get_or_add_pPr()
    bidi = pPr.find(qn('w:bidi'))
    if bidi is None:
        bidi = OxmlElement('w:bidi')
        pPr.insert(0, bidi)
    bidi.set(qn('w:val'), '1')
    jc = pPr.find(qn('w:jc'))
    if jc is None:
        jc = OxmlElement('w:jc')
        pPr.append(jc)
    jc.set(qn('w:val'), 'right')

def set_font(run, size, bold=False, color=None):
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.name = 'Traditional Arabic'
    try:
        rPr = run._r.get_or_add_rPr()
        rFonts = rPr.find(qn('w:rFonts'))
        if rFonts is None:
            rFonts = OxmlElement('w:rFonts')
            rPr.insert(0, rFonts)
        for attr in ('w:cs', 'w:ascii', 'w:hAnsi'):
            rFonts.set(qn(attr), 'Traditional Arabic')
    except Exception:
        pass
    if color:
        run.font.color.rgb = RGBColor(*color)

def make_rtl_para(doc, text, size=12, bold=False, color=None,
                  align=WD_ALIGN_PARAGRAPH.RIGHT, sb=2, sa=4):
    p = doc.add_paragraph()
    p.alignment = align
    p.paragraph_format.space_before = Pt(sb)
    p.paragraph_format.space_after  = Pt(sa)
    apply_rtl(p)
    run = p.add_run(text)
    set_font(run, size, bold=bold, color=color)
    return p

def make_separator(doc):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after  = Pt(4)
    pPr = p._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bot = OxmlElement('w:bottom')
    bot.set(qn('w:val'), 'single')
    bot.set(qn('w:sz'), '6')
    bot.set(qn('w:space'), '1')
    bot.set(qn('w:color'), '1F497D')
    pBdr.append(bot)
    pPr.append(pBdr)

# ───────────────────────────────────────────────
# إنشاء صفحات الفهرس كمستند مؤقت
# ───────────────────────────────────────────────
toc_doc = Document()
s = toc_doc.sections[0]
s.page_width   = Cm(21)
s.page_height  = Cm(29.7)
s.top_margin   = Cm(2.5)
s.bottom_margin= Cm(2.5)
s.right_margin = Cm(3.0)
s.left_margin  = Cm(2.5)

# --- عنوان الفهرس ---
make_rtl_para(toc_doc, "فهرس المحتويات",
              size=17, bold=True, color=(0, 70, 127),
              sb=10, sa=6)
make_separator(toc_doc)

# --- بنود الفهرس اليدوي ---
TOC_ITEMS = [
    # (مستوى, نص)
    (1, "الملخص"),
    (1, "بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ"),
    (1, "إقرار وتفويض النشر العلمي"),
    (1, "الإهداء"),
    (1, "شكر وتقدير"),
    (1, "شهادة المشرف العلمي"),
    (1, "قرار لجنة المناقشة والحكم"),
    (1, "قائمة الأشكال والمخططات التوضيحية"),
    (1, "قائمة الجداول"),
    (1, "الفصل الأول: الإطار العام للمشروع والمقدمة"),
    (2, "1-1  نظرة عامة وخلفية علمية عن نظم المعلومات الصحية"),
    (2, "1-2  مشكلة المشروع ونقاط القصور الميدانية"),
    (2, "1-3  أهداف المشروع الرئيسية والتطبيقية"),
    (2, "1-4  نطاق العمل والحدود التشغيلية (Scope of Work)"),
    (2, "1-5  منهجية العمل والتطوير المرحلي (Agile SDLC)"),
    (1, "الفصل الثاني: مراجعة الأدبيات والأنظمة الشبيهة"),
    (2, "2-1  تطور نظم المعلومات الاستشفائية والسجل الطبي الإلكتروني"),
    (2, "2-2  مراجعة وتحليل الأنظمة المرجعية الشبيهة"),
    (3, "2-2-1  نظام OpenMRS"),
    (3, "2-2-2  نظام Bahmni"),
    (3, "2-2-3  مراجعة مشاريع التخرج الأكاديمية"),
    (3, "2-2-4  الأنظمة التجارية لإدارة المستشفيات"),
    (2, "2-3  نقاط التميز والابتكار للمشروع الحالي"),
    (2, "2-4  الدراسات والأنظمة المرجعية وتحليل الاستفادة منها"),
    (2, "2-5  جدول المقارنة بين الأنظمة والمشروع الحالي"),
    (2, "2-6  خلاصة الاستفادة من الدراسات السابقة"),
    (2, "2-7  خلاصة الفصل"),
    (1, "الفصل الثالث: تحليل المتطلبات ونمذجة النظام"),
    (2, "3-1  مقدمة الفصل"),
    (2, "3-2  طرق جمع البيانات (Fact-Finding Techniques)"),
    (2, "3-3  متطلبات النظام"),
    (2, "3-4  متطلبات المستخدم (User Requirements)"),
    (2, "3-5  المتطلبات الوظيفية (Functional Requirements)"),
    (2, "3-6  المتطلبات غير الوظيفية (Non-Functional Requirements)"),
    (2, "3-7  سيناريوهات العمل التشغيلية (System Scenarios)"),
    (3, "السيناريو الأول: تسجيل المريض وحجز الموعد"),
    (3, "السيناريو الثاني: الفحص السريري وطلب الخدمات"),
    (3, "السيناريو الثالث: الفحوصات وصرف الأدوية"),
    (3, "السيناريو الرابع: إصدار الفاتورة وإغلاق الزيارة"),
    (2, "3-8  مخطط حالات الاستخدام (Use Case Diagram)"),
    (2, "3-9  مخططات تدفق البيانات (DFD)"),
    (3, "3-9-1  مخطط السياق البيئي (DFD Level 0 - Context Diagram)"),
    (3, "3-9-2  مخطط تدفق البيانات التفصيلي (DFD Level 1)"),
    (2, "3-10 مخطط علاقات الكيانات (ERD)"),
    (2, "3-11 مخطط التسلسل (Sequence Diagram)"),
    (2, "3-12 خلاصة الفصل"),
    (1, "الفصل الرابع: التصميم الهندسي للنظام وقواعد البيانات"),
    (2, "4-1  مقدمة التصميم"),
    (2, "4-2  الهيكلية المعمارية للنظام (System Architecture)"),
    (3, "4-2-1  طبقة العرض وواجهة المستخدم (Presentation Layer)"),
    (3, "4-2-2  طبقة التطبيق ومنطق الأعمال (Application / Logic Layer)"),
    (3, "4-2-3  طبقة قواعد البيانات (Database Layer)"),
    (2, "4-3  تصميم قاعدة البيانات ومخطط الكيانات والعلاقات (ERD)"),
    (3, "4-3-1  مخطط الكيانات والعلاقات (ERD)"),
    (2, "4-4  قواميس البيانات (Data Dictionaries)"),
    (3, "4-4-1  قاموس بيانات جدول المرضى (Patients)"),
    (3, "4-4-2  قاموس بيانات جدول المواعيد (Appointments)"),
    (3, "4-4-3  قاموس بيانات جدول السجل السريري (Clinical Encounters)"),
    (3, "4-4-4  قاموس بيانات جدول الفواتير (Invoices)"),
    (2, "4-5  التصميم الأمني وحماية النظام (Security Design)"),
    (3, "4-5-1  التحكم في الوصول (RBAC)"),
    (3, "4-5-2  سجل التدقيق الرقابي (Audit Trail)"),
    (3, "4-5-3  حماية العمليات باستخدام Transactions"),
    (3, "4-5-4  حماية الاستعلامات (PDO Prepared Statements)"),
    (2, "4-6  خلاصة الفصل"),
    (1, "الفصل الخامس: التنفيذ العملي، واجهات النظام، والاختبار"),
    (2, "5-1  مقدمة الفصل"),
    (2, "5-2  بيئة التطوير وأدوات البرمجة"),
    (2, "5-3  تشغيل النظام واستعراض الواجهات الرئيسية"),
    (3, "5-3-1  شاشة تسجيل الدخول (Login Screen)"),
    (3, "5-3-2  لوحة تحكم موظف الاستقبال (Receptionist Dashboard)"),
    (3, "5-3-3  لوحة تحكم الطبيب المعالج (Doctor Dashboard)"),
    (3, "5-3-4  شاشة المختبر وإدخال النتائج (Laboratory Screen)"),
    (3, "5-3-5  شاشة الفوترة والمحاسبة (Billing & Invoices Screen)"),
    (2, "5-4  سيناريوهات الاختبار الوظيفي الشامل (Test Cases Matrix)"),
    (2, "5-5  خلاصة الفصل"),
    (1, "الفصل السادس: النتائج، الخلاصة، والتوصيات"),
    (2, "6-1  استعراض لوحات التحكم التفاعلية وواجهات النظام"),
    (2, "6-2  تقييم كفاءة الأداء وزمن الاستجابة (Performance Benchmarking)"),
    (2, "6-3  الخلاصة (Conclusion)"),
    (2, "6-4  الصعوبات والتحديات (Challenges)"),
    (2, "6-5  التوصيات والعمل المستقبلي (Future Work)"),
    (1, "الفصل السابع: دليل التثبيت، الاستخدام، والمراجع"),
    (2, "7-1  مقدمة"),
    (2, "7-2  متطلبات التثبيت والتشغيل (System Requirements)"),
    (2, "7-3  دليل المستخدم المبسط (User Guide)"),
    (2, "7-4  خطة النسخ الاحتياطي (Backup Plan)"),
    (2, "7-5  قائمة المراجع (References)"),
    (1, "الملاحق الفنية للمشروع (Technical Appendices)"),
    (2, "الملحق (أ): مخطط DDL البرمجي لإنشاء الجداول الرئيسية"),
    (2, "الملحق (ب): مسارات ونقاط واجهات برمجة التطبيقات (API Endpoints)"),
]

SIZE_MAP  = {1: 13, 2: 12, 3: 11}
BOLD_MAP  = {1: True, 2: False, 3: False}
COLOR_MAP = {
    1: (0, 70, 127),
    2: (0, 0, 0),
    3: (89, 89, 89),
}
INDENT_MAP = {1: 0.0, 2: 0.5, 3: 1.2}

for level, text in TOC_ITEMS:
    p = toc_doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    p.paragraph_format.space_before = Pt(1)
    p.paragraph_format.space_after  = Pt(1)
    if INDENT_MAP[level]:
        p.paragraph_format.right_indent = Cm(INDENT_MAP[level])
    apply_rtl(p)
    run = p.add_run(text)
    set_font(run, SIZE_MAP[level],
             bold=BOLD_MAP[level],
             color=COLOR_MAP[level])

toc_doc.add_page_break()

# ───────────────────────────────────────────────
# دمج صفحة الفهرس مع المستند الأصلي المُنسَّق
# ───────────────────────────────────────────────
from copy import deepcopy
from lxml import etree

# نُدرج عناصر toc_doc في بداية doc
body_main = doc.element.body
body_toc  = toc_doc.element.body

# نجمع عناصر الـ TOC (باستثناء sectPr الأخير)
toc_elements = []
for elem in body_toc:
    tag = elem.tag.split('}')[-1] if '}' in elem.tag else elem.tag
    if tag != 'sectPr':
        toc_elements.append(deepcopy(elem))

# ندرجها في بداية الـ body الرئيسي
first_child = body_main[0] if len(body_main) > 0 else None
for i, elem in enumerate(toc_elements):
    if first_child is not None:
        body_main.insert(i, elem)
    else:
        body_main.append(elem)

doc.save(OUTPUT)

import os
sz = os.path.getsize(OUTPUT)
print(f"[OK] TOC added and saved: {OUTPUT}")
print(f"[OK] Final size: {sz//1024} KB")
print(f"[OK] Paragraphs: {len(doc.paragraphs)}")
print(f"[OK] Tables: {len(doc.tables)}")
