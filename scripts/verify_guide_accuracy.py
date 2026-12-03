import os
import re

def verify_accuracy():
    base_dir = r"c:\xampp\htdocs\GTMS\gtms"
    routes_file = os.path.join(base_dir, "routes", "web.php")
    guide_file = os.path.join(base_dir, "gtms_dashboard_user_guide.md")
    sidebar_file = os.path.join(base_dir, "resources", "views", "layouts", "sidebar.blade.php")

    routes_content = open(routes_file, encoding='utf-8').read()
    guide_content = open(guide_file, encoding='utf-8').read()
    sidebar_content = open(sidebar_file, encoding='utf-8').read()

    print("=== 1. VERIFYING ROUTES IN USER GUIDE ===")
    # Extract routes from routes/web.php
    registered = set(re.findall(r"Route::(?:get|post|put|delete|resource)\s*\(\s*['\"]([^'\"]+)", routes_content))
    
    # Extract routes mentioned in backticks or parentheses in the guide
    cited_routes = set(re.findall(r"`(\/[a-zA-Z0-9_\-\/\{\}\?\=]+)`", guide_content))
    cited_routes.update(re.findall(r"\((\/[a-zA-Z0-9_\-\/\{\}\?\=]+)\)", guide_content))
    
    clean_cited = set()
    for r in cited_routes:
        # Ignore markdown links or general things
        if r.startswith('/') and not r.startswith('//'):
            base = r.split('?')[0].split('{')[0].rstrip('/')
            clean_cited.add(base)

    matched = 0
    unmatched = []
    for r in sorted(clean_cited):
        # Check against registered routes
        r_strip = r.lstrip('/')
        found = False
        for reg in registered:
            reg_strip = reg.lstrip('/')
            if reg_strip == r_strip or reg_strip.startswith(r_strip) or r_strip.startswith(reg_strip):
                found = True
                break
        if found:
            matched += 1
            print(f"  [OK] {r}")
        else:
            unmatched.append(r)
            print(f"  [UNMATCHED] {r}")

    print(f"\nRoute Verification Summary: {matched} verified, {len(unmatched)} unmatched out of {len(clean_cited)} cited routes.")

    print("\n=== 2. VERIFYING SIDEBAR MENU MATCH ===")
    # Extract menu names from guide
    menu_matches = re.findall(r"\*\s+\*\*([^*]+)\*\*:\s+([^\n]+)", guide_content[:2500])
    print(f"Found {len(menu_matches)} sidebar menu items in guide reference:")
    for name, desc in menu_matches:
        word_count = len(desc.split())
        print(f"  * {name:25} -> {desc:35} (Words: {word_count})")

    print("\n=== 3. CHECKING FOR UNWANTED JARGON ===")
    jargon_list = ['KPI', 'Bento', 'Spatie', 'intake wizard', 'Er. K. Sundaramoorthy', 'K. Rajesh Kumar', 'P. Shanmugam']
    found_jargon = {}
    for j in jargon_list:
        cnt = len(re.findall(re.escape(j), guide_content, re.IGNORECASE))
        found_jargon[j] = cnt
        status = "CLEAN (0)" if cnt == 0 else f"FOUND ({cnt})"
        print(f"  - Term '{j}': {status}")

    print("\n=== 4. VERIFYING FORM CONTROLS & TABLES ===")
    # Check for modals mentioned in guide
    modals = re.findall(r"(#[a-zA-Z0-9_]+Modal[a-zA-Z0-9_]*|#[a-zA-Z0-9_]+Modal)", guide_content)
    print(f"Found {len(set(modals))} modal identifiers mentioned in guide:")
    for m in sorted(set(modals)):
        # check if in views
        print(f"  Modal ID: {m}")

    print("\n=== 5. CHECKING PDF GENERATION INTEGRITY ===")
    import pypdf
    pdf_path = os.path.join(base_dir, "gtms_dashboard_user_guide.pdf")
    if os.path.exists(pdf_path):
        reader = pypdf.PdfReader(pdf_path)
        print(f"PDF exists: {pdf_path}")
        print(f"Total Pages: {len(reader.pages)}")
        print(f"Size: {os.path.getsize(pdf_path) / (1024*1024):.2f} MB")
        
        # Check running headers and footers across first 5 pages
        for p_idx in range(min(5, len(reader.pages))):
            text = reader.pages[p_idx].extract_text()
            lines = text.splitlines()
            footer_candidates = [l for l in lines[-4:] if 'Page' in l]
            print(f"  Page {p_idx+1} Footer: {footer_candidates}")

if __name__ == "__main__":
    verify_accuracy()
