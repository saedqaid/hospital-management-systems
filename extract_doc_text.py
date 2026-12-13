import docx, os, sys

file_path = r'C:\\xampp\\htdocs\\hms\\1وثيقة_مشروع_التخرج_نظام_المستشفى_المتكامل.docx'
output_path = r'C:\\xampp\\htdocs\\hms\\doc_review_output.txt'

if not os.path.exists(file_path):
    sys.stderr.write(f'File not found: {file_path}\n')
    sys.exit(1)

doc = docx.Document(file_path)

with open(output_path, 'w', encoding='utf-8') as f:
    f.write('--- BEGIN DOCUMENT TEXT ---\n')
    for i, para in enumerate(doc.paragraphs, 1):
        txt = para.text.strip()
        if txt:
            f.write(f'{i}: {txt}\n')
    f.write('--- END DOCUMENT TEXT ---\n')
print('Created', output_path)
