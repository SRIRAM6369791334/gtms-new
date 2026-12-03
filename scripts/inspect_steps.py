import re

def inspect():
    for step in range(1, 9):
        filename = f"resources/views/pages/lease_application/createstep{step}.blade.php"
        content = open(filename, encoding="utf-8").read()
        
        # Title
        title_m = re.search(r"@section\('title',\s*'([^']+)'\)", content)
        title = title_m.group(1) if title_m else "No title"
        
        # Step header text
        step_header = re.findall(r'<span class="[^"]*badge[^"]*">([^<]+)</span>', content)
        
        # Card headings
        headings = re.findall(r'<h[3-6][^>]*>([^<]+)</h[3-6]>', content)
        
        # Input names
        names = set(re.findall(r'name=["\']([^"\']+)["\']', content))
        clean_names = sorted([n for n in names if not n.startswith('_') and n not in ['save_action']])
        
        print(f"=== STEP {step}: {title} ===")
        print(f"  Headings: {[h.strip() for h in headings if h.strip()][:5]}")
        print(f"  Field Names: {clean_names}")
        print()

if __name__ == "__main__":
    inspect()
