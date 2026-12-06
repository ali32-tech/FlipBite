"""usage: python3 contact.py sheet.jpg frame1.png frame2.png ...  (tiles 3 per row, labelled)"""
import sys
from PIL import Image, ImageDraw

out, files = sys.argv[1], sys.argv[2:]
first = Image.open(files[0])
portrait = first.height > first.width
cols, tw, th = (6, 360, 640) if portrait else (3, 640, 360)
rows = (len(files) + cols - 1) // cols
sheet = Image.new("RGB", (cols * tw, rows * th), (20, 20, 20))
d = ImageDraw.Draw(sheet)
for i, f in enumerate(files):
    im = Image.open(f).convert("RGB").resize((tw, th), Image.LANCZOS)
    x, y = (i % cols) * tw, (i // cols) * th
    sheet.paste(im, (x, y))
    d.rectangle([x, y, x + 130, y + 22], fill=(0, 0, 0))
    d.text((x + 6, y + 5), f.split("/")[-1].replace(".png", ""), fill=(255, 255, 255))
sheet.save(out, quality=90)
print(out)
