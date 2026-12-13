import sys, docx, os

file_path = r'C:\xampp\htdocs\hms\1وثيقة_مشروع_التخرج_نظام_المستشفى_المتكامل.docx'

if not os.path.exists(file_path):
    print('ERROR: File not found:', file_path)
    sys.exit(1)

doc = docx.Document(file_path)

print('--- BEGIN DOCUMENT TEXT ---')
for i, para in enumerate(doc.paragraphs, 1):
    text = para.text.strip()
    if text:
        print(f'{i}: {text}')
print('--- END DOCUMENT TEXT ---')
