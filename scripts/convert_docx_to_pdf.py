import os
import win32com.client

def convert_to_pdf(docx_path, pdf_path):
    abs_docx = os.path.abspath(docx_path)
    abs_pdf = os.path.abspath(pdf_path)
    
    print(f"Opening Word to convert {abs_docx} -> {abs_pdf}...")
    word = win32com.client.Dispatch('Word.Application')
    word.Visible = False
    
    try:
        doc = word.Documents.Open(abs_docx)
        # wdFormatPDF = 17
        doc.SaveAs(abs_pdf, FileFormat=17)
        doc.Close()
        print(f"Successfully generated PDF: {abs_pdf} (size: {os.path.getsize(abs_pdf)} bytes)")
    finally:
        word.Quit()

if __name__ == '__main__':
    convert_to_pdf('GTMS_User_Guide_2026.docx', 'GTMS_User_Guide_2026.pdf')
