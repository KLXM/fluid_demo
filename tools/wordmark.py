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

import os
B = []
script = TTFont(sys.argv[1])
inter = instancer.instantiateVariableFont(TTFont(sys.argv[2]), {'wght': 800})
out = sys.argv[3]
SKEW = float(os.environ.get('SKEW', '12'))   # slant of the drop in degrees, like the script
GAP = float(os.environ.get('GAP', '11'))     # space between drop and „f“
SIZE = float(os.environ.get('SIZE', '1.3'))  # drop height relative to the „f“ above the baseline
H = 64; base = 48
# measure the „f“: the drop is exactly as tall as the „f“ above the baseline
run(script, 'f', 58, 0, base)
f_top = B[0][1]; B.clear()
h = (base - f_top) * SIZE
k = h / 58                 # drop path in fluid-icon.svg: y 3.5 … 61.5, x 11 … 53
dw = 42 * k
d1, x1 = run(script, 'fluid', 58, dw + GAP, base)
d2, x2 = run(inter, 'plus', 40, x1 + 8, base)
style = '<style>.f{fill:#C2410C}.p{fill:#1F1A17}@media (prefers-color-scheme:dark){.f{fill:#FB923C}.p{fill:#F7F2EC}}</style>'
def svg(bounds, body, label):
    x0 = min(b[0] for b in bounds) - 2; y0 = min(b[1] for b in bounds) - 2; x1_ = max(b[2] for b in bounds) + 2; y1_ = max(b[3] for b in bounds) + 2
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0:.1f} {y0:.1f} {x1_ - x0:.1f} {y1_ - y0:.1f}" role="img" aria-label="{label}"><title>{label}</title>{style}{body}</svg>\n'
n1 = 5  # glyphs of 'fluid'
import re
icon = open(os.path.join(out, 'fluid-icon.svg')).read()
inner = re.search(r'<svg[^>]*>(.*)</svg>', icon, re.S).group(1).replace('id="f"', 'id="fd"').replace('url(#f)', 'url(#fd)')
import math
t = math.tan(math.radians(SKEW))
# drop: bottom on the baseline, top at the top of the „f“, slanted around its bottom like the script
drop = (f'<g transform="translate({dw / 2:.2f} {base:.2f}) skewX({-SKEW:.1f}) translate({-dw / 2:.2f} {-base:.2f}) '
        f'translate({-11 * k:.2f} {base - 61.5 * k:.2f}) scale({k:.4f})">{inner}</g>')
B.append((0, base - h - 1, dw + t * h, base + 1))
# fluid: orange; fluid plus: blue (the blue of NativeCSS) – same shape, one family
ORANGE = ('#C2410C', '#FB923C', ('#FDBA74', '#F97316', '#C2410C'))
BLUE = ('#1D5FD0', '#7CB0FF', ('#9CC4FF', '#3B82F6', '#1D4ED8'))
INK = ('#1F1A17', '#F7F2EC')
def colored(inner, stops):
    for a, b in zip(('#FDBA74', '#F97316', '#C2410C'), stops):
        inner = inner.replace(a, b)
    return inner
for name, color, body in (('fluid', ORANGE, lambda dr: dr + f'<path class="f" d="{d1}"/>'), ('fluid-plus', BLUE, lambda dr: dr + f'<path class="f" d="{d1}"/><path class="p" d="{d2}"/>')):
    dr = colored(drop, color[2]).replace('id="fd"', f'id="fd-{name}"').replace('url(#fd)', f'url(#fd-{name})')
    themes = {'': f'<style>.f{{fill:{color[0]}}}.p{{fill:{INK[0]}}}@media (prefers-color-scheme:dark){{.f{{fill:{color[1]}}}.p{{fill:{INK[1]}}}}}</style>',
        '-light': f'<style>.f{{fill:{color[0]}}}.p{{fill:{INK[0]}}}</style>',
        '-dark': f'<style>.f{{fill:{color[1]}}}.p{{fill:{INK[1]}}}</style>'}
    bounds = B if name == 'fluid-plus' else B[:n1] + B[-1:]
    for suffix, st in themes.items():
        style = st
        open(out + f'/{name}-wordmark{suffix}.svg', 'w').write(svg(bounds, body(dr), name.replace('-', ' ')))
# icon of fluid plus: the drop in blue
open(out + '/fluid-plus-icon.svg', 'w').write(colored(icon, BLUE[2]).replace('aria-label="fluid"', 'aria-label="fluid plus"'))
