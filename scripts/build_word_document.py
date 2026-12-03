import os
import re
import docx
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import qn, nsdecls

# Palette
NAVY = RGBColor(15, 30, 77)       # #0F1E4D
BLUE = RGBColor(2, 132, 199)      # #0284C7
ORANGE = RGBColor(230, 126, 34)   # #E67E22
DARK_TEXT = RGBColor(30, 41, 59)  # #1E293B
MUTED = RGBColor(100, 116, 139)   # #64748B

FIGURE_MAP = {
    '1.1': 'figure_1_1_login.png',
    '2.1': 'figure_2_1_dashboard.png',
    '3.1': 'figure_3_1_branch_directory.png',
    '3.2': 'figure_3_3_roles_directory.png',
    '3.3': 'figure_3_4_users_directory.png',
    '4.1': 'figure_4_1_customers_directory.png',
    '4.2': 'figure_4_2_customer_tracking.png',
    '5.1': 'figure_5_1_lease_directory.png',
    '5.2': 'figure_5_2_lease_step1.png',
    '5.3': '13_lease_step2.png',
    '5.4': '14_lease_step3.png',
    '5.5': '15_lease_step4.png',
    '5.6': '16_lease_step5.png',
    '5.7': '17_lease_step6.png',
    '5.8': '18_lease_step7.png',
    '5.9': '19_lease_step8.png',
    '5.10': 'figure_5_10_lease_dossier.png',
    '6.1': 'figure_6_1_mining_directory.png',
    '6.2': '22_mining_step1.png',
    '6.3': '22_mining_step2.png',
    '6.4': 'figure_6_11_projectfolder_index.png',
    '6.5': 'figure_6_13_document_checklist.png',
    '6.6': '26_mining_process_directory.png',
    '6.7': 'figure_6_15_mining_process_stepper.png',
    '6.8': 'figure_8_1_ppt_directory.png',
    '6.9': '34_ppt_step1.png',
    '6.10': '35_ppt_dossier.png',
    '7.1': 'figure_7_1_environment_directory.png',
    '7.2': '29_environment_create.png',
    '7.3': '30_environment_dossier.png',
    '7.4': 'figure_7_4_ec_certificate.png',
    '7.5': 'figure_7_5_ec_compliance.png',
    '8.1': 'figure_8_1_ppt_directory.png',
    '8.2': '34_ppt_step1.png',
    '8.3': '35_ppt_dossier.png',
    '9.1': 'figure_9_1_dgps_directory.png',
    '9.2': '37_dgps_step1.png',
    '9.3': '38_dgps_dossier.png',
    '10.1': 'figure_10_1_drone_directory.png',
    '10.2': '40_drone_step1.png',
    '10.3': '41_drone_dossier.png',
    '11.1': 'figure_11_1_accounts_quotations.png',
    '11.2': 'figure_11_3_accounts_payment_collect.png',
    '11.3': 'figure_11_4_accounts_receipts.png',
    '11.4': 'figure_11_5_accounts_ledger.png',
    '11.5': 'figure_11_6_accounts_reports.png',
    '12.1': 'figure_12_1_master_pipeline.png',
    '12.2': 'figure_12_2_master_pipeline_timeline.png',
}

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>')
    tcPr.append(shd)

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = parse_xml(f'''
        <w:tcMar {nsdecls("w")}>
            <w:top w:w="{top}" w:type="dxa"/>
            <w:bottom w:w="{bottom}" w:type="dxa"/>
            <w:left w:w="{left}" w:type="dxa"/>
            <w:right w:w="{right}" w:type="dxa"/>
        </w:tcMar>
    ''')
    tcPr.append(tcMar)

def add_callout(doc, text, alert_type="NOTE"):
    border_color = "E67E22" if alert_type in ["WARNING", "CAUTION"] else "0284C7"
    bg_color = "FFFBEB" if alert_type in ["WARNING", "CAUTION"] else "F0F9FF"
    
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    
    cell = table.cell(0, 0)
    cell.width = Inches(6.8)
    set_cell_background(cell, bg_color)
    set_cell_margins(cell, top=120, bottom=120, left=200, right=160)
    
    tcPr = cell._tc.get_or_add_tcPr()
    borders = parse_xml(f'''
        <w:tcBorders {nsdecls("w")}>
            <w:top w:val="none"/>
            <w:left w:val="single" w:sz="36" w:space="0" w:color="{border_color}"/>
            <w:bottom w:val="none"/>
            <w:right w:val="none"/>
        </w:tcBorders>
    ''')
    tcPr.append(borders)
    
    p = cell.paragraphs[0]
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after = Pt(2)
    p.paragraph_format.line_spacing = 1.15
    
    run_badge = p.add_run(f"[{alert_type}] ")
    run_badge.font.bold = True
    run_badge.font.name = 'Arial'
    run_badge.font.size = Pt(9.5)
    run_badge.font.color.rgb = ORANGE if alert_type in ["WARNING", "CAUTION"] else BLUE
    
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(9.5)
    run_text.font.color.rgb = DARK_TEXT

    # Add spacing after table
    sp = doc.add_paragraph()
    sp.paragraph_format.space_before = Pt(0)
    sp.paragraph_format.space_after = Pt(4)

def format_table(table):
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    for r_idx, row in enumerate(table.rows):
        is_header = (r_idx == 0)
        for c_idx, cell in enumerate(row.cells):
            set_cell_margins(cell, top=90, bottom=90, left=130, right=130)
            if is_header:
                set_cell_background(cell, "0F1E4D")
                for p in cell.paragraphs:
                    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
                    for run in p.runs:
                        run.font.bold = True
                        run.font.name = 'Arial'
                        run.font.size = Pt(9)
                        run.font.color.rgb = RGBColor(255, 255, 255)
            else:
                bg = "F8FAFC" if r_idx % 2 == 1 else "FFFFFF"
                set_cell_background(cell, bg)
                for p in cell.paragraphs:
                    for run in p.runs:
                        run.font.name = 'Arial'
                        run.font.size = Pt(9)
                        run.font.color.rgb = DARK_TEXT
            
            # Subtle cell border
            tcPr = cell._tc.get_or_add_tcPr()
            b = parse_xml(f'''
                <w:tcBorders {nsdecls("w")}>
                    <w:top w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
                    <w:bottom w:val="single" w:sz="4" w:space="0" w:color="E2E8F0"/>
                    <w:left w:val="none"/>
                    <w:right w:val="none"/>
                </w:tcBorders>
            ''')
            tcPr.append(b)

def build_guide_docx():
    print("Initializing document...")
    doc = Document()
    
    # Configure page geometry (Letter / A4 with 0.75in margins)
    section = doc.sections[0]
    section.top_margin = Inches(0.75)
    section.bottom_margin = Inches(0.75)
    section.left_margin = Inches(0.75)
    section.right_margin = Inches(0.75)
    section.page_width = Inches(8.5)
    section.page_height = Inches(11.0)
    
    # Configure header & footer
    header = section.header
    hp = header.paragraphs[0]
    hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    hrun = hp.add_run("GTMS Enterprise 2026 — Master Statutory Operations Manual")
    hrun.font.name = 'Arial'
    hrun.font.size = Pt(8)
    hrun.font.color.rgb = MUTED
    
    footer = section.footer
    fp = footer.paragraphs[0]
    fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
    frun = fp.add_run("Confidential — Official Statutory Operations Standard | Tamil Nadu Minor Mineral Concessions (TNMIR 1959)")
    frun.font.name = 'Arial'
    frun.font.size = Pt(8)
    frun.font.color.rgb = MUTED

    # ================= COVER PAGE =================
    cover_title_p = doc.add_paragraph()
    cover_title_p.paragraph_format.space_before = Pt(40)
    cover_title_p.paragraph_format.space_after = Pt(4)
    run_super = cover_title_p.add_run("GEOSPATIAL TENANCY & MINERAL SUITE\n")
    run_super.font.name = 'Arial'
    run_super.font.size = Pt(13)
    run_super.font.bold = True
    run_super.font.color.rgb = BLUE
    
    run_title = cover_title_p.add_run("GTMS ENTERPRISE 2026")
    run_title.font.name = 'Arial'
    run_title.font.size = Pt(30)
    run_title.font.bold = True
    run_title.font.color.rgb = NAVY
    
    sub_p = doc.add_paragraph()
    sub_p.paragraph_format.space_before = Pt(4)
    sub_p.paragraph_format.space_after = Pt(28)
    run_sub = sub_p.add_run("Master Visual User Guide & Statutory Operations Field Manual\n")
    run_sub.font.name = 'Arial'
    run_sub.font.size = Pt(15)
    run_sub.font.bold = True
    run_sub.font.color.rgb = ORANGE
    
    run_sub_desc = sub_p.add_run("Complete End-to-End Operational Manual Covering All 12 Statutory Departments, 239 Routes, 55 Visual Process Guides, and Accounting Workflows.")
    run_sub_desc.font.name = 'Arial'
    run_sub_desc.font.size = Pt(11)
    run_sub_desc.font.italic = True
    run_sub_desc.font.color.rgb = DARK_TEXT

    # Meta Table on Cover
    meta_table = doc.add_table(rows=6, cols=2)
    meta_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    meta_data = [
        ("Document Identification", "GTMS-DOC-UG-2026-V1.0.4"),
        ("Official Standard", "v1.0.4 Enterprise Visual Edition (2026)"),
        ("Regulatory Mandates", "TNMIR 1959, MMDR Act 1957, EIA 2006 (MoEFCC/SEIAA/SEAC), DGCA 2021, GST"),
        ("System Architecture", "Laravel 11 / PHP 8.2+ / MySQL / Spatie RBAC / DataTables Pro / Chart.js"),
        ("Target Roles", "Admin, AD Mines, Scrutiny Officers, RQPs, DGPS Surveyors, Drone Pilots, Accounts"),
        ("Live Verification Audit", "November 2026 — 100% Codebase, Route & Blade Synchronized")
    ]
    for idx, (k, v) in enumerate(meta_data):
        row = meta_table.rows[idx]
        row.cells[0].width = Inches(2.2)
        row.cells[1].width = Inches(4.6)
        
        pk = row.cells[0].paragraphs[0]
        pk.paragraph_format.space_after = Pt(3)
        rk = pk.add_run(k)
        rk.font.name = 'Arial'
        rk.font.bold = True
        rk.font.size = Pt(9.5)
        rk.font.color.rgb = NAVY
        
        pv = row.cells[1].paragraphs[0]
        pv.paragraph_format.space_after = Pt(3)
        rv = pv.add_run(v)
        rv.font.name = 'Arial'
        rv.font.size = Pt(9.5)
        rv.font.color.rgb = DARK_TEXT
        
        set_cell_background(row.cells[0], "F1F5F9")
        set_cell_background(row.cells[1], "FFFFFF")
        set_cell_margins(row.cells[0], top=80, bottom=80, left=120, right=120)
        set_cell_margins(row.cells[1], top=80, bottom=80, left=120, right=120)

    doc.add_page_break()

    # Read markdown content
    with open('docs/GTMS_MASTER_VISUAL_USER_GUIDE_2026.md', encoding='utf-8') as f:
        md_text = f.read()

    lines = md_text.split('\n')
    
    in_code_block = False
    in_table = False
    table_rows_buffer = []
    
    print("Parsing markdown content into Word document...")
    
    i = 0
    total_lines = len(lines)
    embedded_count = 0

    while i < total_lines:
        line = lines[i]
        stripped = line.strip()
        
        # Handle code blocks
        if stripped.startswith('```'):
            in_code_block = not in_code_block
            i += 1
            continue
        if in_code_block:
            # We skip raw code blocks
            i += 1
            continue
            
        # Handle Markdown Tables
        if stripped.startswith('|') and stripped.endswith('|'):
            table_rows_buffer.append(stripped)
            i += 1
            # Check if table continues
            while i < total_lines and lines[i].strip().startswith('|') and lines[i].strip().endswith('|'):
                table_rows_buffer.append(lines[i].strip())
                i += 1
            
            # Parse table
            if len(table_rows_buffer) >= 2:
                # Filter out delimiter line
                data_lines = [r for r in table_rows_buffer if not re.match(r'^\|\s*:?---', r)]
                
                rows_data = []
                for r in data_lines:
                    cols = [c.strip() for c in r.split('|')[1:-1]]
                    rows_data.append(cols)
                    
                if rows_data:
                    num_cols = len(rows_data[0])
                    doc_table = doc.add_table(rows=len(rows_data), cols=num_cols)
                    doc_table.alignment = WD_TABLE_ALIGNMENT.CENTER
                    
                    for r_idx, row in enumerate(rows_data):
                        for c_idx, val in enumerate(row):
                            if c_idx < num_cols:
                                cell = doc_table.cell(r_idx, c_idx)
                                p = cell.paragraphs[0]
                                p.paragraph_format.space_before = Pt(1)
                                p.paragraph_format.space_after = Pt(2)
                                p.paragraph_format.line_spacing = 1.05
                                
                                # Clean bold markdown from value
                                clean_val = re.sub(r'\*\*(.*?)\*\*', r'\1', val)
                                clean_val = re.sub(r'`(.*?)`', r'\1', clean_val)
                                
                                run = p.add_run(clean_val)
                                run.font.name = 'Arial'
                                run.font.size = Pt(8.5)
                    
                    format_table(doc_table)
                    sp = doc.add_paragraph()
                    sp.paragraph_format.space_after = Pt(4)
            
            table_rows_buffer = []
            continue

        # Handle Alerts (> [!NOTE], > [!WARNING], > [!IMPORTANT], > [!TIP])
        if stripped.startswith('> [!'):
            alert_match = re.match(r'> \[!(NOTE|WARNING|IMPORTANT|TIP|CAUTION)\]\s*(.*)', stripped)
            if alert_match:
                alert_type = alert_match.group(1)
                first_text = alert_match.group(2)
                alert_lines = [first_text] if first_text else []
                i += 1
                while i < total_lines and lines[i].strip().startswith('>'):
                    text_inside = lines[i].strip().lstrip('>').strip()
                    if text_inside:
                        alert_lines.append(text_inside)
                    i += 1
                full_alert_text = " ".join(alert_lines)
                add_callout(doc, full_alert_text, alert_type)
                continue

        # Handle Headings
        if stripped.startswith('# '):
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(22)
            p.paragraph_format.space_after = Pt(8)
            p.paragraph_format.keep_with_next = True
            run = p.add_run(stripped[2:])
            run.font.name = 'Arial'
            run.font.size = Pt(20)
            run.font.bold = True
            run.font.color.rgb = NAVY
            i += 1
            continue

        if stripped.startswith('## '):
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(16)
            p.paragraph_format.space_after = Pt(6)
            p.paragraph_format.keep_with_next = True
            run = p.add_run(stripped[3:])
            run.font.name = 'Arial'
            run.font.size = Pt(15)
            run.font.bold = True
            run.font.color.rgb = NAVY
            i += 1
            continue

        if stripped.startswith('### '):
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(12)
            p.paragraph_format.space_after = Pt(4)
            p.paragraph_format.keep_with_next = True
            run = p.add_run(stripped[4:])
            run.font.name = 'Arial'
            run.font.size = Pt(12)
            run.font.bold = True
            run.font.color.rgb = BLUE
            i += 1
            continue

        if stripped.startswith('#### '):
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(8)
            p.paragraph_format.space_after = Pt(2)
            p.paragraph_format.keep_with_next = True
            run = p.add_run(stripped[5:])
            run.font.name = 'Arial'
            run.font.size = Pt(10.5)
            run.font.bold = True
            run.font.color.rgb = DARK_TEXT
            i += 1
            continue

        # Check for Figure Captions (e.g. *Figure 1.1 — ...* or Figure 1.1 — ...)
        fig_match = re.search(r'Figure\s+(\d+\.\d+)', stripped)
        if fig_match and ('Figure' in stripped) and len(stripped) < 180:
            fig_num = fig_match.group(1)
            img_filename = FIGURE_MAP.get(fig_num)
            
            # Embed image if available
            if img_filename:
                img_path = os.path.join('docs/images/final_figures', img_filename)
                if os.path.exists(img_path):
                    ip = doc.add_paragraph()
                    ip.alignment = WD_ALIGN_PARAGRAPH.CENTER
                    ip.paragraph_format.space_before = Pt(10)
                    ip.paragraph_format.space_after = Pt(4)
                    ip.paragraph_format.keep_with_next = True
                    try:
                        doc.add_picture(img_path, width=Inches(6.8))
                        doc.paragraphs[-1].alignment = WD_ALIGN_PARAGRAPH.CENTER
                        embedded_count += 1
                    except Exception as e:
                        print(f"Error embedding {img_path}: {e}")

            # Add centered caption
            cp = doc.add_paragraph()
            cp.alignment = WD_ALIGN_PARAGRAPH.CENTER
            cp.paragraph_format.space_before = Pt(3)
            cp.paragraph_format.space_after = Pt(12)
            clean_caption = stripped.replace('*', '').replace('`', '')
            crun = cp.add_run(clean_caption)
            crun.font.name = 'Arial'
            crun.font.size = Pt(9.5)
            crun.font.italic = True
            crun.font.color.rgb = MUTED
            
            i += 1
            continue

        # Handle Bulleted Lists
        if stripped.startswith('* ') or stripped.startswith('- '):
            p = doc.add_paragraph(style='List Bullet')
            p.paragraph_format.space_before = Pt(1)
            p.paragraph_format.space_after = Pt(2)
            p.paragraph_format.line_spacing = 1.15
            
            content = stripped[2:]
            parts = re.split(r'(\*\*.*?\*\*|`.*?`)', content)
            for part in parts:
                if part.startswith('**') and part.endswith('**'):
                    r = p.add_run(part[2:-2])
                    r.font.bold = True
                    r.font.color.rgb = DARK_TEXT
                elif part.startswith('`') and part.endswith('`'):
                    r = p.add_run(part[1:-1])
                    r.font.name = 'Consolas'
                    r.font.size = Pt(9)
                    r.font.color.rgb = NAVY
                else:
                    r = p.add_run(part)
                    r.font.color.rgb = DARK_TEXT
                r.font.name = 'Arial'
                if not part.startswith('`'):
                    r.font.size = Pt(9.5)
            i += 1
            continue

        # Handle Numbered Lists
        num_match = re.match(r'^(\d+)\.\s+(.*)', stripped)
        if num_match:
            p = doc.add_paragraph(style='List Number')
            p.paragraph_format.space_before = Pt(1)
            p.paragraph_format.space_after = Pt(2)
            p.paragraph_format.line_spacing = 1.15
            
            content = num_match.group(2)
            parts = re.split(r'(\*\*.*?\*\*|`.*?`)', content)
            for part in parts:
                if part.startswith('**') and part.endswith('**'):
                    r = p.add_run(part[2:-2])
                    r.font.bold = True
                    r.font.color.rgb = DARK_TEXT
                elif part.startswith('`') and part.endswith('`'):
                    r = p.add_run(part[1:-1])
                    r.font.name = 'Consolas'
                    r.font.size = Pt(9)
                    r.font.color.rgb = NAVY
                else:
                    r = p.add_run(part)
                    r.font.color.rgb = DARK_TEXT
                r.font.name = 'Arial'
                if not part.startswith('`'):
                    r.font.size = Pt(9.5)
            i += 1
            continue

        # Skip horizontal rules
        if stripped in ['---', '***', '___']:
            i += 1
            continue

        # Regular Paragraph
        if stripped:
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(2)
            p.paragraph_format.space_after = Pt(4)
            p.paragraph_format.line_spacing = 1.15
            
            parts = re.split(r'(\*\*.*?\*\*|`.*?`|\*.*?\*)', stripped)
            for part in parts:
                if part.startswith('**') and part.endswith('**'):
                    r = p.add_run(part[2:-2])
                    r.font.bold = True
                    r.font.color.rgb = DARK_TEXT
                elif part.startswith('*') and part.endswith('*'):
                    r = p.add_run(part[1:-1])
                    r.font.italic = True
                    r.font.color.rgb = DARK_TEXT
                elif part.startswith('`') and part.endswith('`'):
                    r = p.add_run(part[1:-1])
                    r.font.name = 'Consolas'
                    r.font.size = Pt(9)
                    r.font.color.rgb = NAVY
                else:
                    r = p.add_run(part)
                    r.font.color.rgb = DARK_TEXT
                r.font.name = 'Arial'
                if not part.startswith('`'):
                    r.font.size = Pt(9.5)

        i += 1

    out_file = 'GTMS_User_Guide_2026.docx'
    print(f"Saving final Word document to {out_file} (Embedded {embedded_count} images)...")
    doc.save(out_file)
    file_size_mb = os.path.getsize(out_file) / (1024 * 1024)
    print(f"SUCCESS! {out_file} generated! Size: {file_size_mb:.2f} MB ({embedded_count} Figures embedded)")

if __name__ == '__main__':
    build_guide_docx()
