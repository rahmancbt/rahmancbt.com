<?php
return [
    'title'   => 'Graphics Design Lab 9: Print Design – Business Card, Flyer, Bleed/Margin ও CMYK Export',
    'cat'     => 'graphics',
    'date'    => '2026-12-13',
    'level'   => 'Intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-09-print-design.svg',
    'diagram' => false,
    'summary' => 'Print-ready design: document setup (size, bleed, margin, CMYK, 300 DPI), business card ও flyer layout, bleed/safe margin-এর নিয়ম, crop mark, এবং print-ready PDF (PDF/X) export – press-এ ভুল ছাড়া ছাপা।',
    'lab'     => <<<'LAB'
@overview
Print design screen-এর চেয়ে আলাদা — bleed, margin, CMYK, resolution ভুল হলে press-এ সাদা কিনারা বা ম্লান রঙ আসে। নিয়ম জানা জরুরি।

@scenario
একটা business card ও একটা flyer বানাবেন — সঠিক bleed/margin, CMYK ও print-ready PDF সহ, যাতে press-এ নির্ভুল ছাপা হয়।

@objectives
- Print document setup
- Bleed ও safe margin
- Business card/flyer layout
- Resolution ও CMYK
- Print-ready PDF export

@requirements
- Illustrator/InDesign (বা Canva Pro print)
- Press-এর spec (bleed, size)

@table
Item | মান
Business card | 3.5 × 2 in (বা 90×55mm)
Bleed | 3mm প্রতি পাশ
Safe margin | 3-5mm ভেতরে
Resolution | 300 DPI, CMYK

@step Document setup
#purpose
শুরুতেই সঠিক mode ও মাপ।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-09-print-design.svg" alt="business card with bleed and safe margin guides, CMYK" loading="lazy"><figcaption>লাল = bleed, সবুজ = safe margin; CMYK export।</figcaption></figure>
New document → size (card/flyer), **Color mode: CMYK**, **300 DPI/PPI**, **Bleed: 3mm** প্রতি পাশ।
#explain
RGB-তে করলে print-এ রঙ ম্লান (Lab 1)। 72 DPI print করলে ঝাপসা। শুরুতেই CMYK + 300।
#expected
সঠিক print document।

@step Bleed ও safe margin
#purpose
কাটার সময় সাদা কিনারা ও লেখা কাটা এড়ানো।
#config
- **Bleed** (3mm বাইরে): background/ছবি bleed পর্যন্ত টানুন — কাটা একটু এদিক-ওদিক হলেও সাদা কিনারা আসে না।
- **Safe margin** (3-5mm ভেতরে): গুরুত্বপূর্ণ text/logo এর **ভেতরে** — কাটায় কাটা পড়বে না।
- Trim line = আসল size।
#explain
Press কাগজ একসাথে কেটে; সামান্য বিচ্যুতি স্বাভাবিক। Bleed না দিলে সাদা দাগ; margin না মানলে লেখা কাটা।
#expected
Bleed-এ background, margin-এ content।

@step Layout (card/flyer)
#purpose
পরিষ্কার, পেশাদার তথ্য বিন্যাস।
#config
- **Business card**: সামনে logo+নাম+পদবি; পেছনে যোগাযোগ (ফোন, email, address, QR)। পরিষ্কার, কম।
- **Flyer**: hook headline → সুবিধা → ছবি → CTA + যোগাযোগ। Hierarchy (Lab 6), grid।
- Brand color/font (Lab 5, 7)।
#explain
Print-এ ঠাসা তথ্য পড়া কঠিন। কম কিন্তু স্পষ্ট; QR code digital-এ নিয়ে যায়।
#expected
পরিষ্কার layout।

@step Print-ready PDF export
#purpose
Press যা চায় সেই file।
#config
- Font **outline** করুন (বা embed) — press-এ font না থাকলেও ঠিক থাকে।
- Image embedded ও 300 DPI।
- Export: **PDF** → preset **PDF/X-1a** বা **PDF/X-4**; marks: **crop marks + bleed**।
- Press-এর spec মিলিয়ে একটা proof দেখুন।
#explain
PDF/X print-এর মান; crop mark কোথায় কাটতে হবে দেখায়। Font outline না করলে press-এ font বদলে যেতে পারে।
#expected
Press-ready PDF।

@verify
- CMYK, 300 DPI, bleed আছে।
- Content safe margin-এর ভেতরে, background bleed পর্যন্ত।
- PDF/X + crop marks।

@trouble
Problem | কারণ | সমাধান
সাদা কিনারা | bleed নেই | background bleed পর্যন্ত
লেখা কাটা | margin নয় | safe margin-এর ভেতরে
রঙ ম্লান | RGB | CMYK
Font বদলে গেছে | embed/outline নেই | outline/embed

@summary
CMYK/300 DPI setup, bleed/safe margin, card/flyer layout ও PDF/X export দিয়ে press-এ নির্ভুল print-ready design বানানো শিখলাম।

@outcomes
- Print document সঠিকভাবে সেট করতে পারবেন
- Bleed ও margin মানবেন
- Print-ready PDF export করবেন

@practice
1. একটা business card (সামনে+পেছনে) bleed/margin সহ বানান।
2. একটা A5 flyer CMYK-তে ডিজাইন করুন।
3. PDF/X + crop marks দিয়ে export করুন।

@seo
description: Graphics Design Lab 9 বাংলায়: print design, bleed, safe margin, CMYK, 300 DPI, business card/flyer ও PDF/X export – press-ready design।
keywords: print design bangla, bleed margin, cmyk 300 dpi, business card, flyer design, pdf/x export
LAB,
];
