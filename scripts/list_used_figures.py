import re

content = open('scripts/build_full_user_guide_from_scratch.py', encoding='utf-8').read()
matches = re.findall(r'"image":\s*"([^"]+)"', content)
print(f"Total images referenced in user guide: {len(matches)}")
for idx, m in enumerate(matches):
    print(f"{idx+1}. {m}")
