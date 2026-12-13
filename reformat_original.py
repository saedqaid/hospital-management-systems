# -*- coding: utf-8 -*-
"""
reformat_original.py
=====================
يقرأ الملف الأصلي فقرة بفقرة ويُعيد تنسيقه
مع الحفاظ على كل المحتوى دون حذف أي شيء.
"""

import glob, os, re, sys
from docx import Document
from docx.shared import Pt, RGBColor, Cm
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

# ───────────────────────────────────────────────
# مسارات
# ───────────────────────────────────────────────
HMS_DIR   = r"C:\xampp\htdocs\hms"
src_files = [f for f in glob.glob(os.path.join(HMS_DIR, "*.docx"))
             if not os.path.basename(f).startswith("~")]
SOURCE    = max(src_files, key=os.path.getsize)
OUTPUT    = os.path.join(HMS_DIR, "HMS_Original_Reformatted.docx")

print("[*] Reading:", SOURCE)
src_doc = Document(SOURCE)

# ───────────────────────────────────────────────
# أنماط التعرف على مستوى العنوان
# ───────────────────────────────────────────────
H1_PATTERNS = [
    r'^الفصل\s+(الأول|الثاني|الثالث|الرابع|الخامس|السادس|السابع)',
    r'^الملاحق\s+الفنية',
    r'^قائمة\s+المراجع',
    r'^فهرس\s+المحتويات',
    r'^قائمة\s+الأشكال',
    r'^قائمة\s+الجداول',
    r'^الملخص$',
    r'^بِسْمِ\s+اللَّهِ',
    r'^إقرار\s+وتفويض',
    r'^الإهداء$',
    r'^شكر\s+وتقدير',
    r'^شهادة\s+المشرف',
    r'^قرار\s+لجنة',
]

H2_PATTERNS = [
    r'^\d[\-\.]\d+\s+',           # 1-1 أو 1.1 عنوان
    r'^[٣-٧][\-\.]\d+\s+',
    r'^الملحق\s+\([أبجدهو]\)',
]

H3_PATTERNS = [
    r'^\d[\-\.]\d+[\-\.]\d+\s+',  # 1-1-1
    r'^[٣-٧][\-\.]\d+[\-\.]\d+\s+',
    r'^\d\.\s+',                    # 1. عنوان
    r'^(أولاً|ثانياً|ثالثاً|رابعاً):\s+',
]

BULLET_PATTERNS = [
    r'^•\s+',
    r'^[-–]\s+',
    r'^\*\s+',
    r'^·\s+',
]

FIGURE_PATTERNS = [r'^الشكل\s+\(', r'^شكل\s+\(']
TABLE_CAPTION   = [r'^الجدول\s+\(', r'^جدول\s+\(']

def match_any(text, patterns):
    for p in patterns:
        if re.match(p, text.strip()):
            return True
    return False

def is_heading1(text):
    return match_any(text, H1_PATTERNS)

def is_heading2(text):
    return match_any(text, H2_PATTERNS)

def is_heading3(text):
    return match_any(text, H3_PATTERNS)

def is_bullet(text):
    return match_any(text, BULLET_PATTERNS)

def is_figure_caption(text):
    return match_any(text, FIGURE_PATTERNS)

def is_table_caption(text):
    return match_any(text, TABLE_CAPTION)

# ───────────────────────────────────────────────
# دوال تنسيق
# ───────────────────────────────────────────────
def apply_rtl(p):
    pPr = p._p.get_or_add_pPr()
    # bidi
    bidi = pPr.find(qn('w:bidi'))
    if bidi is None:
        bidi = OxmlElement('w:bidi')
        pPr.insert(0, bidi)
    bidi.set(qn('w:val'), '1')
    # jc right
    jc = pPr.find(qn('w:jc'))
    if jc is None:
        jc = OxmlElement('w:jc')
        pPr.append(jc)
    jc.set(qn('w:val'), 'right')

def set_run_font(run, size, bold=False, color=None, italic=False):
    run.font.size   = Pt(size)
    run.font.bold   = bold
    run.font.italic = italic
    run.font.name   = 'Traditional Arabic'
    try:
        rPr = run._r.get_or_add_rPr()
        rFonts = rPr.find(qn('w:rFonts'))
        if rFonts is None:
            rFonts = OxmlElement('w:rFonts')
            rPr.insert(0, rFonts)
        rFonts.set(qn('w:cs'), 'Traditional Arabic')
        rFonts.set(qn('w:ascii'), 'Traditional Arabic')
        rFonts.set(qn('w:hAnsi'), 'Traditional Arabic')
    except Exception:
        pass
    if color:
        run.font.color.rgb = RGBColor(*color)

def add_shading(cell, hex_color):
    tc   = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd  = OxmlElement('w:shd')
    shd.set(qn('w:val'),   'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'),  hex_color)
    tcPr.append(shd)

def format_paragraph(p, text, level, space_before=0, space_after=4,
                     indent_left=0, color=None, bold=False, size=12,
                     align=WD_ALIGN_PARAGRAPH.RIGHT, italic=False):
    p.clear()
    p.alignment = align
    p.paragraph_format.space_before = Pt(space_before)
    p.paragraph_format.space_after  = Pt(space_after)
    if indent_left:
        p.paragraph_format.left_indent = Cm(indent_left)
    apply_rtl(p)
    run = p.add_run(text)
    set_run_font(run, size, bold=bold, color=color, italic=italic)

# ───────────────────────────────────────────────
# بناء المستند الجديد
# ───────────────────────────────────────────────
new_doc = Document()

# إعداد الصفحة A4 RTL
section = new_doc.sections[0]
section.page_width  = Cm(21)
section.page_height = Cm(29.7)
section.top_margin    = Cm(2.5)
section.bottom_margin = Cm(2.5)
section.right_margin  = Cm(3.0)
section.left_margin   = Cm(2.5)

# إضافة separator بعد عنوان رئيسي
def add_separator_line(doc):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after  = Pt(2)
    pPr = p._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bottom = OxmlElement('w:bottom')
    bottom.set(qn('w:val'),   'single')
    bottom.set(qn('w:sz'),    '6')
    bottom.set(qn('w:space'), '1')
    bottom.set(qn('w:color'), '1F497D')
    pBdr.append(bottom)
    pPr.append(pBdr)

# صفحة الغلاف من الأصل
def copy_cover_from_src():
    """نستخرج فقرات الغلاف من الملف الأصلي (أول 20 فقرة تقريباً)"""
    cover_texts = []
    for p in src_doc.paragraphs[:25]:
        t = p.text.strip()
        if t:
            cover_texts.append(t)
        if 'الملخص' in t:
            break
    return cover_texts

cover = copy_cover_from_src()

# ───────────────────────────────────────────────
# نسخ ومعالجة كل فقرات الملف الأصلي
# ───────────────────────────────────────────────

# الفصول التي تحتاج فاصل صفحة بعدها
PAGE_BREAK_AFTER = [
    'قرار لجنة المناقشة والحكم',
    'فهرس المحتويات',
    'قائمة الأشكال والمخططات',
    'قائمة الجداول',
]

skip_next_blank = False
prev_was_h1 = False
para_count = 0

for src_p in src_doc.paragraphs:
    text = src_p.text.strip()

    # تخطي الفقرات الفارغة المتتالية
    if not text:
        if skip_next_blank:
            continue
        skip_next_blank = True
        new_doc.add_paragraph()
        continue
    skip_next_blank = False

    # ─── تحديد مستوى الفقرة ───
    if is_heading1(text):
        # فاصل صفحة قبل الفصل الجديد (ليس في البداية)
        if para_count > 0:
            new_doc.add_page_break()

        p = new_doc.add_paragraph()
        format_paragraph(p, text, 1,
                         size=17, bold=True,
                         color=(0, 70, 127),
                         space_before=10, space_after=6)
        add_separator_line(new_doc)
        prev_was_h1 = True

        # فاصل صفحة بعد بعض الأقسام
        for kw in PAGE_BREAK_AFTER:
            if kw in text:
                break

    elif is_heading2(text):
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 2,
                         size=14, bold=True,
                         color=(0, 112, 192),
                         space_before=8, space_after=4)
        prev_was_h1 = False

    elif is_heading3(text):
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 3,
                         size=13, bold=True,
                         color=(31, 73, 125),
                         space_before=6, space_after=3)
        prev_was_h1 = False

    elif is_figure_caption(text):
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 0,
                         size=11, bold=True,
                         color=(192, 0, 0),
                         align=WD_ALIGN_PARAGRAPH.CENTER,
                         space_before=6, space_after=6)

    elif is_table_caption(text):
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 0,
                         size=11, bold=True,
                         color=(0, 70, 127),
                         align=WD_ALIGN_PARAGRAPH.CENTER,
                         space_before=6, space_after=4)

    elif is_bullet(text):
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 0,
                         size=12, bold=False,
                         color=None,
                         indent_left=0.5,
                         space_before=2, space_after=2)

    else:
        # فقرة عادية
        p = new_doc.add_paragraph()
        format_paragraph(p, text, 0,
                         size=12, bold=False,
                         space_before=2, space_after=4)

    para_count += 1

# ───────────────────────────────────────────────
# نسخ الجداول الأصلية مع تنسيقها
# ───────────────────────────────────────────────
print("[*] Copying and formatting tables...")

# نحتاج أن ننسّق الجداول الموجودة في الملف الجديد
# لكن الجداول في الأصل - نسخها معقدة، سنعيد تنسيق الجداول الموجودة

# نفتح مستند جديد آخر ونبني فيه الجداول + النصوص بالترتيب الصحيح
# الطريقة الأسهل: إعادة بناء المستند بترتيب صحيح مع الجداول

final_doc = Document()
section2 = final_doc.sections[0]
section2.page_width   = Cm(21)
section2.page_height  = Cm(29.7)
section2.top_margin   = Cm(2.5)
section2.bottom_margin= Cm(2.5)
section2.right_margin = Cm(3.0)
section2.left_margin  = Cm(2.5)

def add_rtl_para(doc, text, size=12, bold=False, color=None,
                 align=WD_ALIGN_PARAGRAPH.RIGHT,
                 space_b=2, space_a=4, indent=0.0, italic=False):
    p = doc.add_paragraph()
    p.alignment = align
    p.paragraph_format.space_before = Pt(space_b)
    p.paragraph_format.space_after  = Pt(space_a)
    if indent:
        p.paragraph_format.left_indent = Cm(indent)
    apply_rtl(p)
    run = p.add_run(text)
    set_run_font(run, size, bold=bold, color=color, italic=italic)
    return p

def add_h1(doc, text):
    doc.add_page_break() if hasattr(add_h1, '_called') else None
    add_h1._called = True
    p = add_rtl_para(doc, text, size=17, bold=True,
                     color=(0, 70, 127), space_b=10, space_a=6)
    # separator
    sp = doc.add_paragraph()
    sp.paragraph_format.space_before = Pt(2)
    sp.paragraph_format.space_after  = Pt(4)
    pPr = sp._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bot = OxmlElement('w:bottom')
    bot.set(qn('w:val'), 'single'); bot.set(qn('w:sz'), '6')
    bot.set(qn('w:space'), '1');    bot.set(qn('w:color'), '1F497D')
    pBdr.append(bot); pPr.append(pBdr)
    return p

def add_h2(doc, text):
    return add_rtl_para(doc, text, size=14, bold=True,
                        color=(0, 112, 192), space_b=8, space_a=4)

def add_h3(doc, text):
    return add_rtl_para(doc, text, size=13, bold=True,
                        color=(31, 73, 125), space_b=6, space_a=3)

def add_body(doc, text, indent=0.0):
    return add_rtl_para(doc, text, size=12, space_b=2, space_a=4, indent=indent)

def add_bullet(doc, text):
    return add_rtl_para(doc, text, size=12, space_b=2, space_a=2, indent=0.5)

def add_fig_cap(doc, text):
    return add_rtl_para(doc, text, size=11, bold=True,
                        color=(192, 0, 0),
                        align=WD_ALIGN_PARAGRAPH.CENTER,
                        space_b=6, space_a=6)

def add_tbl_cap(doc, text):
    return add_rtl_para(doc, text, size=11, bold=True,
                        color=(0, 70, 127),
                        align=WD_ALIGN_PARAGRAPH.CENTER,
                        space_b=4, space_a=4)

def fmt_table(doc, tbl):
    """تنسيق جدول موجود: رأس أزرق، صفوف متناوبة، خط عربي"""
    from docx.enum.table import WD_TABLE_ALIGNMENT
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    for r_i, row in enumerate(tbl.rows):
        for cell in row.cells:
            for p in cell.paragraphs:
                apply_rtl(p)
                p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
                for run in p.runs:
                    set_run_font(run, 11, bold=(r_i == 0), color=(255,255,255) if r_i==0 else None)
            if r_i == 0:
                add_shading(cell, '1F497D')
            elif r_i % 2 == 0:
                add_shading(cell, 'DEEAF1')
            else:
                add_shading(cell, 'FFFFFF')

# ───────────────────────────────────────────────
# المرور الرئيسي: بناء المستند النهائي
# ───────────────────────────────────────────────
print("[*] Building final document...")

# نُتتبع الكيانات (فقرات + جداول) بالترتيب
from docx.oxml.ns import nsmap
from lxml import etree

body = src_doc.element.body
elements = list(body)

# خريطة: كل فقرة في الأصل -> نصها
para_map = {}
for p in src_doc.paragraphs:
    para_map[id(p._element)] = p

tbl_map = {}
for t in src_doc.tables:
    tbl_map[id(t._element)] = t

first_page_break = False

for elem in elements:
    tag = elem.tag.split('}')[-1] if '}' in elem.tag else elem.tag

    if tag == 'p':
        p_obj = para_map.get(id(elem))
        if p_obj is None:
            continue
        text = p_obj.text.strip()
        if not text:
            final_doc.add_paragraph()
            continue

        if is_heading1(text):
            add_h1(final_doc, text)
        elif is_heading2(text):
            add_h2(final_doc, text)
        elif is_heading3(text):
            add_h3(final_doc, text)
        elif is_figure_caption(text):
            add_fig_cap(final_doc, text)
        elif is_table_caption(text):
            add_tbl_cap(final_doc, text)
        elif is_bullet(text):
            add_bullet(final_doc, text)
        else:
            add_body(final_doc, text)

    elif tag == 'tbl':
        t_obj = tbl_map.get(id(elem))
        if t_obj is None:
            continue
        # نسخ الجدول إلى المستند الجديد
        new_tbl_elem = t_obj._element.__deepcopy__(None)
        final_doc.element.body.append(new_tbl_elem)
        # الآن نُنسّق آخر جدول أُضيف
        last_tbl = final_doc.tables[-1]
        fmt_table(final_doc, last_tbl)
        final_doc.add_paragraph()  # مسافة بعد الجدول

# ───────────────────────────────────────────────
# إضافة ترويسة وتذييل
# ───────────────────────────────────────────────
from docx.oxml import OxmlElement as OE
from docx.opc.constants import RELATIONSHIP_TYPE as RT

def add_header_footer(doc):
    for section in doc.sections:
        # تذييل بسيط
        footer = section.footer
        fp = footer.paragraphs[0] if footer.paragraphs else footer.add_paragraph()
        fp.clear()
        fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
        apply_rtl(fp)
        run = fp.add_run('نظام إدارة المستشفى المتكامل (HMS) – جامعة العلوم والتكنولوجيا – صنعاء')
        set_run_font(run, 9, color=(128, 128, 128), italic=True)
        # رقم الصفحة
        fp2 = footer.add_paragraph()
        fp2.alignment = WD_ALIGN_PARAGRAPH.CENTER
        apply_rtl(fp2)
        fld = OE('w:fldChar')
        fld.set(qn('w:fldCharType'), 'begin')
        fp2._p.append(fld)
        instrText = OE('w:instrText')
        instrText.text = 'PAGE'
        fp2._p.append(instrText)
        fld2 = OE('w:fldChar')
        fld2.set(qn('w:fldCharType'), 'end')
        fp2._p.append(fld2)

add_header_footer(final_doc)

# ───────────────────────────────────────────────
# حفظ الملف النهائي
# ───────────────────────────────────────────────
final_doc.save(OUTPUT)
size_kb = os.path.getsize(OUTPUT) / 1024
print(f"\n[OK] Done! Saved to: {OUTPUT}")
print(f"[OK] Size: {size_kb:.1f} KB")
print(f"[OK] Paragraphs: {len(final_doc.paragraphs)}")
print(f"[OK] Tables: {len(final_doc.tables)}")
