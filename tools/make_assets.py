#!/usr/bin/env python3
"""Generates the site's original SVG artwork into img/. Run from repo root: python3 tools/make_assets.py"""
import os, json, sys
sys.path.insert(0, os.path.dirname(__file__))
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
def w(path, s):
    full = os.path.join(ROOT, path); os.makedirs(os.path.dirname(full), exist_ok=True)
    open(full, 'w', encoding='utf-8').write(s)

# ---------------------------------------------------------------- hero art
NET = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 440" role="img" aria-label="">
<defs><radialGradient id="g" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#7fb2ff" stop-opacity=".55"/><stop offset="1" stop-color="#7fb2ff" stop-opacity="0"/></radialGradient></defs>
<circle cx="280" cy="220" r="210" fill="url(#g)"/>
<g stroke="#9cc4ff" stroke-width="3" stroke-linecap="round" fill="none" opacity=".75">
<path d="M280 220 L120 95"/><path d="M280 220 L455 85"/><path d="M280 220 L85 310"/><path d="M280 220 L480 325"/><path d="M280 220 L280 385"/>
<path d="M120 95 L455 85" stroke-dasharray="2 10"/><path d="M85 310 L280 385 L480 325" stroke-dasharray="2 10"/></g>
<g fill="#fff">
<rect x="218" y="185" width="124" height="70" rx="14" opacity=".97"/>
<g fill="#1e6bff"><circle cx="244" cy="238" r="5"/><circle cx="262" cy="238" r="5"/><circle cx="280" cy="238" r="5"/><circle cx="298" cy="238" r="5"/><circle cx="316" cy="238" r="5"/></g>
<g stroke="#1e6bff" stroke-width="5" stroke-linecap="round" fill="none"><path d="M248 214h44m-10-10 10 10-10 10"/><path d="M312 214h-0"/></g>
<!-- laptop -->
<g opacity=".95"><rect x="82" y="64" width="76" height="50" rx="7"/><path d="M70 120h100l-8 12H78z"/></g>
<!-- server -->
<g opacity=".95"><rect x="418" y="46" width="74" height="26" rx="6"/><rect x="418" y="76" width="74" height="26" rx="6"/><rect x="418" y="106" width="74" height="26" rx="6"/></g>
<g fill="#12b5a6"><circle cx="432" cy="59" r="4"/><circle cx="432" cy="89" r="4"/><circle cx="432" cy="119" r="4"/></g>
<!-- laptop 2 -->
<g opacity=".95"><rect x="48" y="282" width="76" height="50" rx="7"/><path d="M36 338h100l-8 12H44z"/></g>
<!-- firewall -->
<g opacity=".95"><rect x="442" y="296" width="80" height="58" rx="8"/></g>
<g stroke="#e8553b" stroke-width="3"><path d="M442 315h80M442 335h80M470 296v19M498 315v20M470 335v19"/></g>
<!-- cloud node -->
<g opacity=".95"><circle cx="262" cy="386" r="16"/><circle cx="284" cy="378" r="20"/><circle cx="306" cy="388" r="15"/><rect x="250" y="388" width="68" height="14" rx="7"/></g>
</g>
<g fill="#ffb020"><circle cx="200" cy="160" r="6"/><circle cx="372" cy="152" r="6"/><circle cx="170" cy="270" r="6"/><circle cx="388" cy="278" r="6"/></g>
</svg>'''
CLOUD = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 440" role="img" aria-label="">
<defs><radialGradient id="g" cx="50%" cy="35%" r="60%"><stop offset="0" stop-color="#7ff0e3" stop-opacity=".5"/><stop offset="1" stop-color="#7ff0e3" stop-opacity="0"/></radialGradient></defs>
<circle cx="280" cy="170" r="220" fill="url(#g)"/>
<g fill="#fff" opacity=".97"><circle cx="220" cy="160" r="52"/><circle cx="290" cy="124" r="72"/><circle cx="366" cy="162" r="56"/><rect x="170" y="160" width="252" height="58" rx="29"/></g>
<g stroke="#1e6bff" stroke-width="6" stroke-linecap="round" fill="none"><path d="M250 178h58m-12-12 12 12-12 12"/></g>
<g stroke="#bff6ee" stroke-width="3" stroke-dasharray="3 9" stroke-linecap="round"><path d="M150 330V250Q150 232 170 232H260"/><path d="M280 330V232"/><path d="M410 330V250Q410 232 390 232H300"/></g>
<g>
<g fill="#fff" opacity=".96"><rect x="104" y="330" width="92" height="22" rx="5"/><rect x="104" y="356" width="92" height="22" rx="5"/><rect x="104" y="382" width="92" height="22" rx="5"/></g>
<g fill="#fff" opacity=".96"><rect x="234" y="330" width="92" height="22" rx="5"/><rect x="234" y="356" width="92" height="22" rx="5"/><rect x="234" y="382" width="92" height="22" rx="5"/></g>
<g fill="#fff" opacity=".96"><rect x="364" y="330" width="92" height="22" rx="5"/><rect x="364" y="356" width="92" height="22" rx="5"/><rect x="364" y="382" width="92" height="22" rx="5"/></g>
<g fill="#12b5a6"><circle cx="118" cy="341" r="4"/><circle cx="118" cy="367" r="4"/><circle cx="118" cy="393" r="4"/><circle cx="248" cy="341" r="4"/><circle cx="248" cy="367" r="4"/><circle cx="248" cy="393" r="4"/><circle cx="378" cy="341" r="4"/><circle cx="378" cy="367" r="4"/><circle cx="378" cy="393" r="4"/></g>
<g fill="#ffb020"><circle cx="134" cy="341" r="3"/><circle cx="264" cy="367" r="3"/><circle cx="394" cy="393" r="3"/></g>
</g></svg>'''
SEC = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 440" role="img" aria-label="">
<defs><linearGradient id="s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#d9d2ff"/></linearGradient></defs>
<g fill="none" stroke="#b9a8ff" stroke-width="2" opacity=".55"><circle cx="280" cy="220" r="120"/><circle cx="280" cy="220" r="165" stroke-dasharray="4 10"/><circle cx="280" cy="220" r="205"/></g>
<path d="M280 60 L405 108 V212 C405 296 348 354 280 386 C212 354 155 296 155 212 V108 Z" fill="url(#s)"/>
<path d="M280 60 L405 108 V212 C405 296 348 354 280 386 Z" fill="#6a3fe0" opacity=".08"/>
<rect x="232" y="212" width="96" height="76" rx="12" fill="#2a1b6b"/>
<path d="M251 212v-24a29 29 0 0 1 58 0v24" fill="none" stroke="#2a1b6b" stroke-width="12" stroke-linecap="round"/>
<circle cx="280" cy="244" r="10" fill="#ffb020"/><rect x="276" y="248" width="8" height="22" rx="4" fill="#ffb020"/>
<g fill="#12b5a6"><circle cx="110" cy="130" r="7"/><circle cx="460" cy="320" r="7"/><circle cx="92" cy="300" r="5"/><circle cx="470" cy="130" r="5"/></g>
<g stroke="#b9a8ff" stroke-width="2" opacity=".7"><path d="M110 130L155 150"/><path d="M460 320L400 300"/><path d="M92 300L158 280"/><path d="M470 130L405 150"/></g>
</svg>'''
MKT = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 440" role="img" aria-label="">
<rect x="80" y="70" width="400" height="280" rx="18" fill="#fff" opacity=".97"/>
<path d="M80 88a18 18 0 0 1 18-18h364a18 18 0 0 1 18 18v28H80z" fill="#ffd9cf"/>
<g fill="#e8553b"><circle cx="106" cy="93" r="6"/></g><g fill="#ffb020"><circle cx="126" cy="93" r="6"/></g><g fill="#12b5a6"><circle cx="146" cy="93" r="6"/></g>
<g><rect x="120" y="250" width="44" height="70" rx="6" fill="#ffb7a3"/><rect x="184" y="220" width="44" height="100" rx="6" fill="#ff8f70"/><rect x="248" y="190" width="44" height="130" rx="6" fill="#f2603b"/><rect x="312" y="165" width="44" height="155" rx="6" fill="#d6452f"/><rect x="376" y="140" width="44" height="180" rx="6" fill="#8e2455"/></g>
<path d="M118 232 L210 196 L270 170 L334 142 L408 110" fill="none" stroke="#12b5a6" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M388 108h26v26" fill="none" stroke="#12b5a6" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
<g><rect x="40" y="300" width="124" height="62" rx="31" fill="#ffb020"/><path d="M78 362l-6 24 26-22z" fill="#ffb020"/><path d="M82 331c10-14 28-14 38 0-10 14-28 14-38 0z" fill="#fff"/></g>
<g><circle cx="468" cy="330" r="46" fill="#8e2455"/><path d="M468 352c-26-16-26-38-8-40 8-1 8 4 8 4s0-5 8-4c18 2 18 24-8 40z" fill="#fff"/></g>
<g><circle cx="500" cy="64" r="14" fill="#12b5a6"/><circle cx="526" cy="92" r="9" fill="#ffb020"/><circle cx="478" cy="30" r="8" fill="#fff" opacity=".8"/></g>
</svg>'''
for n, s in (('network', NET), ('cloud', CLOUD), ('security', SEC), ('marketing', MKT)):
    w(f'img/hero-{n}.svg', s)

# ---------------------------------------------------------------- logo mark and avatar
w('img/logo.svg', '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#1e6bff"/><path d="M10 33V26a14 14 0 0 1 28 0v7" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/><circle cx="10" cy="35" r="3.5" fill="#ffb020"/><circle cx="38" cy="35" r="3.5" fill="#ffb020"/><circle cx="24" cy="26" r="3.5" fill="#fff"/></svg>''')
w('img/favicon.svg', open(os.path.join(ROOT,'img/logo.svg')).read())
w('img/avatar-demo.svg', '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><defs><linearGradient id="b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b1e3a"/><stop offset="1" stop-color="#1e6bff"/></linearGradient></defs><rect width="400" height="400" fill="url(#b)"/><circle cx="200" cy="150" r="70" fill="#dbe7ff"/><path d="M60 400c0-88 62-140 140-140s140 52 140 140z" fill="#dbe7ff"/><text x="200" y="372" text-anchor="middle" font-family="sans-serif" font-size="16" fill="#0b1e3a" font-weight="700">Demo photo. Replace with yours.</text></svg>''')

# ---------------------------------------------------------------- course thumbnails
GRAD = {'networking': ('#0b3a8f', '#1e6bff'), 'servers': ('#0a5c6b', '#12b5a6'),
        'security': ('#2a1b6b', '#6a3fe0'), 'digital': ('#8e2455', '#e8553b')}
BADGE = {'cisco-ccna': 'CCNA', 'cisco-ccnp-enterprise': 'CCNP', 'mikrotik-mtcna': 'MTCNA', 'juniper-junos': 'JNCIA',
         'palo-alto-pcnsa': 'PCNSA', 'fortinet-fortigate': 'FCP', 'windows-server': 'Windows', 'linux-server': 'Linux',
         'server-virtualization': 'VM', 'aws-cloud': 'AWS', 'google-cloud': 'GCP', 'microsoft-azure': 'Azure',
         'cyber-security-fundamentals': 'Security', 'ethical-hacking': 'CEH', 'digital-marketing': 'SEO',
         'graphic-design': 'Design', 'web-development': '&lt;/&gt;'}
courses = json.load(open(os.path.join(ROOT, 'data/courses.json')))
for c in courses:
    a, b = GRAD[c['group']]
    badge = BADGE.get(c['slug'], c['title'][:6])
    size = 64 if len(badge) <= 4 else 52 if len(badge) <= 6 else 42
    w(f"img/thumbs/{c['slug']}.svg", f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></linearGradient></defs><rect width="400" height="240" fill="url(#g)"/><g fill="#fff" opacity=".08"><circle cx="350" cy="30" r="90"/><circle cx="40" cy="230" r="70"/></g><g fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="2"><path d="M0 190h400M0 200h400" stroke-dasharray="2 10"/></g><text x="200" y="136" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="{size}" fill="#fff">{badge}</text></svg>''')

# ---------------------------------------------------------------- demo gallery photos
SCENES = [
 ('demo-networking-lab', '#0b3a8f', '#1e6bff', '<rect x="150" y="300" width="500" height="26" rx="8" fill="#fff" opacity=".9"/><rect x="190" y="200" width="150" height="100" rx="8" fill="#fff"/><rect x="460" y="230" width="150" height="70" rx="8" fill="#fff"/><g fill="#12b5a6"><circle cx="480" cy="250" r="5"/><circle cx="500" cy="250" r="5"/><circle cx="520" cy="250" r="5"/></g><path d="M340 250H460" stroke="#ffb020" stroke-width="5"/>'),
 ('demo-classroom', '#0a5c6b', '#12b5a6', '<g fill="#fff" opacity=".92"><rect x="110" y="330" width="130" height="18" rx="5"/><rect x="335" y="330" width="130" height="18" rx="5"/><rect x="560" y="330" width="130" height="18" rx="5"/><rect x="130" y="270" width="90" height="60" rx="6"/><rect x="355" y="270" width="90" height="60" rx="6"/><rect x="580" y="270" width="90" height="60" rx="6"/></g><rect x="200" y="90" width="400" height="120" rx="8" fill="#fff" opacity=".95"/><path d="M230 180l60-50 50 30 70-60 70 40 80-30" stroke="#1e6bff" stroke-width="6" fill="none" stroke-linecap="round"/>'),
 ('demo-server-room', '#2a1b6b', '#6a3fe0', '<g fill="#fff" opacity=".94"><rect x="150" y="110" width="130" height="270" rx="8"/><rect x="335" y="110" width="130" height="270" rx="8"/><rect x="520" y="110" width="130" height="270" rx="8"/></g><g fill="#2a1b6b" opacity=".18"><rect x="162" y="130" width="106" height="28" rx="4"/><rect x="162" y="170" width="106" height="28" rx="4"/><rect x="162" y="210" width="106" height="28" rx="4"/><rect x="347" y="130" width="106" height="28" rx="4"/><rect x="347" y="170" width="106" height="28" rx="4"/><rect x="532" y="130" width="106" height="28" rx="4"/></g><g fill="#12b5a6"><circle cx="176" cy="144" r="4"/><circle cx="176" cy="184" r="4"/><circle cx="361" cy="144" r="4"/></g>'),
 ('demo-web-class', '#8e2455', '#e8553b', '<rect x="200" y="110" width="400" height="250" rx="14" fill="#fff" opacity=".96"/><rect x="200" y="110" width="400" height="34" rx="14" fill="#ffd9cf"/><rect x="226" y="170" width="170" height="14" rx="7" fill="#e8553b"/><rect x="226" y="198" width="260" height="10" rx="5" fill="#cbb"/><rect x="226" y="218" width="230" height="10" rx="5" fill="#cbb"/><rect x="226" y="254" width="110" height="36" rx="10" fill="#1e6bff"/><rect x="430" y="250" width="140" height="90" rx="10" fill="#12b5a6" opacity=".85"/>'),
 ('demo-certificate-day', '#7a4a00', '#ffb020', '<rect x="190" y="110" width="420" height="290" rx="10" fill="#fff"/><rect x="210" y="130" width="380" height="250" rx="6" fill="none" stroke="#ffb020" stroke-width="4"/><rect x="290" y="180" width="220" height="16" rx="8" fill="#0b1e3a"/><rect x="320" y="214" width="160" height="10" rx="5" fill="#9ab"/><circle cx="400" cy="300" r="32" fill="#ffb020"/><path d="M386 336l-10 40 24-12 24 12-10-40" fill="#e8553b"/>'),
 ('demo-team-workshop', '#0b3a8f', '#12b5a6', '<g fill="#fff"><circle cx="260" cy="210" r="34"/><circle cx="400" cy="190" r="38"/><circle cx="540" cy="210" r="34"/><path d="M200 330a60 60 0 0 1 120 0z"/><path d="M335 330a65 65 0 0 1 130 0z"/><path d="M480 330a60 60 0 0 1 120 0z"/></g><rect x="170" y="340" width="460" height="22" rx="8" fill="#fff" opacity=".9"/>'),
]
for name, a, b, shapes in SCENES:
    w(f'gallery/{name}.svg', f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 520"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></linearGradient></defs><rect width="800" height="520" fill="url(#g)"/><g fill="#fff" opacity=".07"><circle cx="720" cy="60" r="140"/><circle cx="60" cy="480" r="110"/></g>{shapes}<rect x="24" y="470" width="190" height="30" rx="15" fill="#000" opacity=".35"/><text x="119" y="490" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="14" fill="#fff">Demo photo. Replace me.</text></svg>''')
print('assets done')
