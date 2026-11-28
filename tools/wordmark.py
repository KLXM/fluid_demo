import sys
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.varLib import instancer
from fontTools.pens.boundsPen import BoundsPen

def run(font, text, size, x0, base):
    gs = font.getGlyphSet(); cmap = font.getBestCmap(); upm = font['head'].unitsPerEm
    s = size / upm; x = x0; paths = []
    for ch in text:
        if ch == ' ':
            x += font['hmtx'][cmap[32]][0] * s; continue
        g = cmap[ord(ch)]
        pen = SVGPathPen(gs, ntos=lambda v: ('%.1f' % v).rstrip('0').rstrip('.'))
        gs[g].draw(TransformPen(pen, (s, 0, 0, -s, x, base)))
        bp = BoundsPen(gs); gs[g].draw(TransformPen(bp, (s, 0, 0, -s, x, base)))
        if bp.bounds: B.append(bp.bounds)
        paths.append(pen.getCommands())
        x += font['hmtx'][g][0] * s
    return ' '.join(paths), x

B = []
script = TTFont(sys.argv[1])
inter = instancer.instantiateVariableFont(TTFont(sys.argv[2]), {'wght': 800})
out = sys.argv[3]
H = 64; base = 48
DROP = 52  # drop icon height, left of the script
d1, x1 = run(script, 'fluid', 58, DROP * 0.72 + 6, base)
d2, x2 = run(inter, 'plus', 40, x1 + 8, base)
style = '<style>.f{fill:#C2410C}.p{fill:#1F1A17}@media (prefers-color-scheme:dark){.f{fill:#FB923C}.p{fill:#F7F2EC}}</style>'
def svg(bounds, body, label):
    x0 = min(b[0] for b in bounds) - 2; y0 = min(b[1] for b in bounds) - 2; x1_ = max(b[2] for b in bounds) + 2; y1_ = max(b[3] for b in bounds) + 2
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0:.1f} {y0:.1f} {x1_ - x0:.1f} {y1_ - y0:.1f}" role="img" aria-label="{label}"><title>{label}</title>{style}{body}</svg>\n'
n1 = 5  # glyphs of 'fluid'
import re, os
icon = open(os.path.join(out, 'fluid-icon.svg')).read()
inner = re.search(r'<svg[^>]*>(.*)</svg>', icon, re.S).group(1).replace('id="f"', 'id="fd"').replace('url(#f)', 'url(#fd)')
k = DROP / 64
drop = f'<g transform="translate({-k * 9:.2f} {base - DROP + 2:.2f}) scale({k:.4f})">{inner}</g>'
B.append((-k * 9 + k * 11, base - DROP + 2, -k * 9 + k * 53, base + 2))
themes = {'': style,
    '-light': '<style>.f{fill:#C2410C}.p{fill:#1F1A17}</style>',
    '-dark': '<style>.f{fill:#FB923C}.p{fill:#F7F2EC}</style>'}
for suffix, st in themes.items():
    style = st
    open(out + f'/fluid-wordmark{suffix}.svg', 'w').write(svg(B[:n1] + B[-1:], drop + f'<path class="f" d="{d1}"/>', 'fluid'))
    open(out + f'/fluid-plus-wordmark{suffix}.svg', 'w').write(svg(B, drop + f'<path class="f" d="{d1}"/><path class="p" d="{d2}"/>', 'fluid plus'))
