# python scripts/sheet.py out.jpg cols width prefix f1,f2,...
import sys
from PIL import Image, ImageDraw
out, cols, w, pre, fr = sys.argv[1], int(sys.argv[2]), int(sys.argv[3]), sys.argv[4], sys.argv[5].split(",")
ims = [Image.open(f"{pre}{f}.jpg") for f in fr]; h = w * 16 // 9; rows = -(-len(ims) // cols)
S = Image.new("RGB", (cols * w, rows * h))
for i, im in enumerate(ims):
    S.paste(im.resize((w, h), Image.LANCZOS), (i % cols * w, i // cols * h)); ImageDraw.Draw(S).text((i % cols * w + 5, i // cols * h + 4), fr[i], fill="red")
S.save(out, quality=88)
