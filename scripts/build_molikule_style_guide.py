import os
import re
import markdown
from playwright.sync_api import sync_playwright

def compile_markdown():
    base_dir = r"c:\xampp\htdocs\GTMS\gtms"
    p1 = os.path.join(base_dir, "docs", "molikule_style", "section_admin.md")
    p2 = os.path.join(base_dir, "docs", "molikule_style", "section_operations.md")
    p3 = os.path.join(base_dir, "docs", "molikule_style", "section_accounts.md")
    out_md = os.path.join(base_dir, "gtms_dashboard_user_guide.md")

    with open(p1, "r", encoding="utf-8") as f:
        t1 = f.read().strip()
    with open(p2, "r", encoding="utf-8") as f:
        t2 = f.read().strip()
    with open(p3, "r", encoding="utf-8") as f:
        t3 = f.read().strip()

    combined_md = f"{t1}\n\n---\n\n{t2}\n\n---\n\n{t3}\n"

    with open(out_md, "w", encoding="utf-8") as f:
        f.write(combined_md)
    print(f"Combined markdown saved to: {out_md} ({len(combined_md)} chars, {len(combined_md.splitlines())} lines)")
    return combined_md, out_md

def process_alerts_and_sidebar(md_text):
    lines = md_text.splitlines()
    new_lines = []
    
    in_alert = False
    alert_type = "note"
    alert_lines = []
    
    in_sidebar_list = False
    sidebar_items = []
    
    i = 0
    while i < len(lines):
        line = lines[i]
        stripped = line.strip()
        
        # Check for Sidebar Navigation Menu Reference
        if "## Sidebar Navigation Menu Reference" in line:
            new_lines.append(line)
            i += 1
            if i < len(lines):
                new_lines.append(lines[i]) # "Here is the mapping..."
                i += 1
            
            # Now collect list items
            sidebar_items = []
            while i < len(lines):
                curr = lines[i]
                if curr.strip().startswith("* **") or curr.strip().startswith("- **") or curr.strip().startswith("  * **"):
                    sidebar_items.append(curr.strip().lstrip("*-").strip())
                    i += 1
                elif curr.strip() == "" and i+1 < len(lines) and (lines[i+1].strip().startswith("* **") or lines[i+1].strip().startswith("  * **")):
                    i += 1
                else:
                    break
            
            # Render sidebar items as <ul class="sidebar-list">
            new_lines.append('<ul class="sidebar-list">')
            for item in sidebar_items:
                # convert markdown bold **Name**: into <strong>Name</strong>:
                item_html = re.sub(r'\*\*(.*?)\*\*', r'<strong>\1</strong>', item)
                new_lines.append(f'  <li>{item_html}</li>')
            new_lines.append('</ul>\n')
            continue
            
        # Check for GitHub-style blockquote alerts: > [!NOTE] or > [!IMPORTANT]
        alert_match = re.match(r'^>\s*\[!(NOTE|IMPORTANT|TIP|WARNING|CAUTION)\]', stripped, re.IGNORECASE)
        if alert_match:
            alert_kind = alert_match.group(1).lower()
            alert_class = "alert-important" if alert_kind in ["important", "warning", "caution"] else "alert-note"
            alert_content = []
            
            i += 1
            while i < len(lines) and lines[i].strip().startswith('>'):
                content_line = lines[i].strip().lstrip('>').strip()
                alert_content.append(content_line)
                i += 1
                
            raw_inner = " ".join(alert_content)
            # Convert basic markdown formatting inside alerts
            raw_inner = re.sub(r'\*\*(.*?)\*\*', r'<strong>\1</strong>', raw_inner)
            raw_inner = re.sub(r'\*(.*?)\*', r'<em>\1</em>', raw_inner)
            raw_inner = re.sub(r'`(.*?)`', r'<code>\1</code>', raw_inner)
            
            new_lines.append(f'<div class="alert {alert_class}">')
            new_lines.append(f'  <p>{raw_inner}</p>')
            new_lines.append('</div>\n')
            continue

        new_lines.append(line)
        i += 1
        
    return "\n".join(new_lines)

def build_html(md_text):
    processed_md = process_alerts_and_sidebar(md_text)
    
    # Convert markdown to HTML
    html_body = markdown.markdown(processed_md, extensions=['tables', 'fenced_code', 'toc'])
    
    # Mark numbered H2 headings with class="section-header" for print page-breaks
    html_body = re.sub(r'<h2>(\d+\..*?)</h2>', r'<h2 class="section-header">\1</h2>', html_body)

    html_template = f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GTMS Enterprise Admin Portal - Complete User Guide</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
  
  @page {{
    size: A4;
    margin: 20mm 15mm 20mm 15mm;
  }}
  
  *, *:before, *:after {{
    box-sizing: border-box;
  }}

  body {{
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    color: #2D3748;
    line-height: 1.6;
    font-size: 13px;
    background: #ffffff;
    margin: 0;
    padding: 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }}
  
  h1 {{
    font-size: 23px;
    font-weight: 700;
    color: #0F1E4D;
    border-bottom: 3px solid #0284C7;
    padding-bottom: 12px;
    margin-top: 0;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }}
  
  h2 {{
    font-size: 16px;
    font-weight: 600;
    color: #0F1E4D;
    margin-top: 26px;
    margin-bottom: 14px;
    padding-bottom: 6px;
    border-bottom: 1.5px solid #E2E8F0;
    page-break-after: avoid;
  }}
  
  .section-header {{
    page-break-before: auto;
    break-before: auto;
    page-break-after: avoid;
    break-after: avoid;
  }}
  
  h3 {{
    font-size: 14px;
    font-weight: 600;
    color: #1E293B;
    margin-top: 18px;
    margin-bottom: 8px;
    page-break-after: avoid;
  }}

  h4 {{
    font-size: 13px;
    font-weight: 600;
    color: #0284C7;
    margin-top: 14px;
    margin-bottom: 6px;
    page-break-after: avoid;
  }}
  
  p {{
    margin-top: 0;
    margin-bottom: 11px;
    color: #4A5568;
    text-align: justify;
  }}
  
  ul, ol {{
    margin-top: 0;
    margin-bottom: 14px;
    padding-left: 22px;
  }}
  
  li {{
    margin-bottom: 5px;
    color: #4A5568;
  }}
  
  li strong {{
    color: #1A202C;
  }}

  code {{
    font-family: 'Consolas', 'Courier New', monospace;
    font-size: 11.5px;
    background: #F1F5F9;
    color: #0F1E4D;
    padding: 2px 5px;
    border-radius: 3px;
    border: 1px solid #E2E8F0;
  }}
  
  /* Tables */
  table {{
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
    margin-bottom: 18px;
    font-size: 12px;
    page-break-inside: avoid;
  }}
  
  th, td {{
    border: 1px solid #CBD5E0;
    padding: 7px 10px;
    text-align: left;
    vertical-align: top;
  }}
  
  th {{
    background-color: #0F1E4D;
    color: #FFFFFF;
    font-weight: 600;
  }}
  
  tr:nth-child(even) {{
    background-color: #F8FAFC;
  }}

  tr:nth-child(odd) {{
    background-color: #FFFFFF;
  }}
  
  hr {{
    border: 0;
    height: 1px;
    background: #E2E8F0;
    margin: 22px 0;
  }}
  
  /* Alert Box Styles */
  .alert {{
    padding: 10px 14px;
    margin: 14px 0;
    border-left: 4px solid;
    border-radius: 4px;
    font-size: 12.5px;
    page-break-inside: avoid;
  }}
  
  .alert p {{
    margin: 0;
  }}

  .alert-important {{
    border-left-color: #E53E3E;
    background-color: #FFF5F5;
    color: #9B2C2C;
  }}
  
  .alert-important strong {{
    color: #742A2A;
  }}

  .alert-note {{
    border-left-color: #0284C7;
    background-color: #F0F9FF;
    color: #0369A1;
  }}

  .alert-note strong {{
    color: #075985;
  }}

  /* Sidebar reference table */
  ul.sidebar-list {{
    list-style: none;
    padding-left: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 22px;
    page-break-inside: avoid;
  }}
  
  ul.sidebar-list li {{
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-left: 3px solid #0284C7;
    padding: 7px 10px;
    border-radius: 4px;
    margin-bottom: 0;
    font-size: 12px;
    line-height: 1.45;
  }}

  ul.sidebar-list li strong {{
    color: #0F1E4D;
  }}

  @media print {{
    body {{
      font-size: 12px;
    }}
    .section-header {{
      page-break-before: auto;
      break-before: auto;
      page-break-after: avoid;
      break-after: avoid;
    }}
    h1, h2, h3, h4 {{
      page-break-after: avoid;
      break-after: avoid;
    }}
    table, .alert, ul.sidebar-list {{
      page-break-inside: avoid;
      break-inside: avoid;
    }}
  }}
</style>
</head>
<body>

{html_body}

</body>
</html>"""

    out_html = os.path.join(r"c:\xampp\htdocs\GTMS\gtms", "gtms_dashboard_user_guide.html")
    with open(out_html, "w", encoding="utf-8") as f:
        f.write(html_template)
    print(f"HTML document saved to: {out_html} ({len(html_template)} bytes)")
    return html_template, out_html

def convert_html_to_pdf(html_path, out_pdf_path):
    print("Launching Playwright to render PDF...")
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page()
        
        file_url = f"file:///{os.path.abspath(html_path).replace(os.sep, '/')}"
        print(f"Loading {file_url} in browser...")
        page.goto(file_url, wait_until="networkidle")
        
        # Ensure all web fonts are loaded
        page.evaluate("document.fonts.ready")
        
        print("Rendering A4 PDF with exact margins, headers & footers...")
        header_template = '''
            <div style="font-family: 'Inter', sans-serif; font-size: 8pt; color: #718096; width: 100%; text-align: right; padding-right: 15mm;">
                GTMS Enterprise Portal — Complete User Guide (2026)
            </div>
        '''
        footer_template = '''
            <div style="font-family: 'Inter', sans-serif; font-size: 8pt; color: #718096; width: 100%; text-align: center;">
                Page <span class="pageNumber"></span> of <span class="totalPages"></span>
            </div>
        '''
        
        page.pdf(
            path=out_pdf_path,
            format="A4",
            print_background=True,
            display_header_footer=True,
            header_template=header_template,
            footer_template=footer_template,
            margin={
                "top": "20mm",
                "bottom": "20mm",
                "left": "15mm",
                "right": "15mm"
            }
        )
        browser.close()
    
    file_size = os.path.getsize(out_pdf_path)
    print(f"SUCCESS! PDF rendered: {out_pdf_path} ({file_size} bytes, {file_size / (1024*1024):.2f} MB)")

def main():
    print("=== Step 1: Compiling Markdown ===")
    combined_md, out_md = compile_markdown()
    
    print("\n=== Step 2: Building HTML Document ===")
    html_content, out_html = build_html(combined_md)
    
    print("\n=== Step 3: Converting HTML to PDF ===")
    out_pdf = os.path.join(r"c:\xampp\htdocs\GTMS\gtms", "gtms_dashboard_user_guide.pdf")
    convert_html_to_pdf(out_html, out_pdf)
    
    print("\n=== ALL COMPLETE ===")

if __name__ == "__main__":
    main()
