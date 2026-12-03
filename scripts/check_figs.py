import re

with open('docs/GTMS_MASTER_VISUAL_USER_GUIDE_2026.md', encoding='utf-8') as f:
    text = f.read()

figs = re.findall(r'Figure\s+(\d+\.\d+)', text)
unique_figs = sorted(list(set(figs)), key=lambda x: [int(p) for p in x.split('.')])
print('Unique figures in markdown:', unique_figs)
print('Total unique figures:', len(unique_figs))
