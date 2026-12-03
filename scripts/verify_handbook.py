import re

def verify():
    path = r"c:\xampp\htdocs\GTMS\gtms\docs\GTMS_MASTER_VISUAL_USER_GUIDE_2026.md"
    with open(path, "r", encoding="utf-8") as f:
        text = f.read()

    errors = []

    # 1. Verify all 12 Chapters
    for i in range(1, 13):
        pattern = rf"## Chapter {i}:"
        if not re.search(pattern, text):
            errors.append(f"Missing heading for Chapter {i}")
        else:
            print(f"Chapter {i}: Found")

    # 2. Check Figure captions
    figures = re.findall(r"Figure \d+\.\d+.*", text)
    print(f"Total Figure captions found: {len(figures)}")
    for fig in figures[:10]:
        print(f"  - {fig}")

    # 3. Check UI Element Reference Tables
    tables = re.findall(r"\| Callout # \| UI Element Name \|", text)
    print(f"Total UI Element Reference tables found: {len(tables)}")

    # 4. Check Callouts (> [!WARNING], > [!TIP], > [!NOTE])
    warnings = len(re.findall(r"> \[!WARNING\]", text))
    tips = len(re.findall(r"> \[!TIP\]", text))
    notes = len(re.findall(r"> \[!NOTE\]", text))
    print(f"Callouts found: WARNING={warnings}, TIP={tips}, NOTE={notes}")

    # 5. Check 'How to...' procedures
    how_tos = re.findall(r"#### How to.*|#### Step-by-Step: How to.*", text)
    print(f"Total How-to step-by-step procedures found: {len(how_tos)}")
    for ht in how_tos[:10]:
        print(f"  - {ht}")

    # 6. Check Mermaid diagram blocks
    mermaids = re.findall(r"```mermaid", text)
    print(f"Total Mermaid diagrams found: {len(mermaids)}")

    # 7. Check Route URLs against web.php
    routes_to_check = [
        "/login", "/system/version", "/dashboard", "/branch", "/roles", "/user",
        "/customers", "/customer-tracking", "/application", "/step1", "/step8",
        "/viewapplication", "/miningplan", "/newapplication", "/projectfolder",
        "/document", "/process", "/eviron", "/eviron/create", "/ec-certificate",
        "/ec-compliance", "/ppt-department", "/dgps-survey", "/drone-survey",
        "/accounts/quotations", "/accounts/payments/create", "/accounts/receipts",
        "/accounts/ledger", "/accounts/reports", "/master-pipeline"
    ]
    for r in routes_to_check:
        if r not in text:
            errors.append(f"Route {r} not mentioned in handbook!")

    if errors:
        print("\nERRORS DETECTED:")
        for e in errors:
            print("  - " + e)
    else:
        print("\nALL VERIFICATION CHECKS PASSED PERFECTLY!")

if __name__ == "__main__":
    verify()
