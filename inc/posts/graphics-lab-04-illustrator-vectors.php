<?php
return [
    'title'   => 'Graphics Design Lab 4: Illustrator ও Vector Basics – Shape, Pen Tool ও Pathfinder',
    'cat'     => 'graphics',
    'date'    => '2026-12-08',
    'level'   => 'Beginner to intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-04-illustrator-vectors.svg',
    'diagram' => false,
    'summary' => 'Adobe Illustrator-এ vector graphics: artboard, shape tool, pen tool ও anchor/handle দিয়ে path আঁকা, Pathfinder দিয়ে shape মেলানো/কাটা, fill/stroke ও color, এবং SVG/PDF export – scalable icon ও artwork।',
    'lab'     => <<<'LAB'
@overview
Vector graphics (logo, icon, illustration) যত বড় করুন তত পরিষ্কার। Illustrator এর প্রধান tool। Pen tool ও Pathfinder আয়ত্ত করলে যেকোনো আকৃতি বানানো যায়।

@scenario
একটা artboard-এ shape ও pen tool দিয়ে একটা simple icon আঁকবেন, Pathfinder দিয়ে পরিমার্জন করে vector হিসেবে export করবেন।

@objectives
- Artboard ও document
- Shape tool
- Pen tool ও anchor
- Pathfinder
- Fill/stroke ও export

@requirements
- Adobe Illustrator (বা Inkscape – free)

@table
টুল | কাজ
Shape (M/L) | rectangle, ellipse, polygon
Pen (P) | custom path, anchor
Pathfinder | unite, minus, intersect
Selection (V) | সরানো, resize

@step Artboard ও shape
#purpose
Vector document ও মৌলিক আকৃতি।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-04-illustrator-vectors.svg" alt="Illustrator pen tool path with anchors and pathfinder shapes" loading="lazy"><figcaption>Pen tool path (anchor + handle) ও Pathfinder।</figcaption></figure>
File → New (artboard size, RGB web / CMYK print)। Rectangle (M), Ellipse (L), Polygon — drag করে আঁকুন; Shift = সমানুপাত।
#explain
সরল icon প্রায়ই basic shape মিলিয়েই হয়। Smart Guides (View) দিয়ে align সহজ।
#expected
Artboard ও shape।

@step Pen tool ও anchor
#purpose
যেকোনো custom আকৃতি আঁকা — vector-এর মূল দক্ষতা।
#config
- **Pen (P)**: ক্লিক = সোজা anchor; ক্লিক-টেনে = বাঁকা (handle)।
- Anchor point = path-এর বিন্দু; handle = বাঁকের নিয়ন্ত্রণ।
- Direct Selection (A): একটা anchor/handle সরানো।
- Path বন্ধ করতে শুরুর anchor-এ ক্লিক।
#explain
Pen tool প্রথমে কঠিন — অনুশীলনই চাবি। কম anchor দিয়ে মসৃণ curve (বেশি anchor = এবড়োখেবড়ো)।
#expected
Custom path আঁকা।

@step Pathfinder
#purpose
কয়েকটা shape মিলিয়ে/কেটে জটিল আকৃতি।
#config
Window → **Pathfinder**:
- **Unite**: জোড়া লাগায়।
- **Minus Front**: উপরেরটা দিয়ে নিচেরটা কাটে।
- **Intersect**: শুধু common অংশ।
- **Divide**: overlap-এ টুকরো করে।
#explain
দুটো circle + Minus = chat/moon shape। Pathfinder দিয়ে basic shape থেকেই জটিল icon দ্রুত বানানো যায়।
#expected
মিলিত/কাটা shape।

@step Fill/stroke ও export
#purpose
রঙ দেওয়া ও scalable export।
#config
- **Fill** (ভেতর) ও **Stroke** (রেখা) — color, width, dashed।
- Swatches/Color panel; brand color (Lab 7)।
- Export: File → Export → **SVG** (web, scalable), **PDF** (print), PNG (raster দরকার হলে)। Logo: Save As AI (source)।
#explain
Vector-এর সুবিধা: SVG যেকোনো size-এ পরিষ্কার ও ছোট file। Stroke-কে "Outline Stroke" করলে scale-এ পুরুত্ব ঠিক থাকে।
#expected
রঙিন, export-ready vector।

@verify
- Shape ও pen path আঁকা।
- Pathfinder দিয়ে পরিমার্জন।
- SVG/PDF export পরিষ্কার (zoom করে দেখুন)।

@trouble
Problem | কারণ | সমাধান
Path এবড়োখেবড়ো | বেশি anchor | কম anchor, handle smooth
Pathfinder কাজ করে না | shape select নেই | দুটোই select
Zoom-এ ঝাপসা | raster paste | সব vector রাখুন
Export ভারী | অপ্রয়োজনীয় path | simplify, cleanup

@summary
Illustrator-এ artboard, shape, pen tool, Pathfinder, fill/stroke ও SVG/PDF export দিয়ে scalable vector graphics বানানো শিখলাম।

@outcomes
- Shape ও pen দিয়ে vector আঁকতে পারবেন
- Pathfinder দিয়ে আকৃতি বানাবেন
- SVG/PDF-তে export করবেন

@practice
1. Basic shape + Pathfinder দিয়ে একটা simple icon বানান।
2. Pen tool দিয়ে একটা curved shape আঁকুন।
3. SVG export করে browser-এ zoom করে পরিষ্কার কিনা দেখুন।

@seo
description: Graphics Design Lab 4 বাংলায়: Illustrator vector, shape tool, pen tool, anchor, Pathfinder, fill/stroke ও SVG/PDF export – scalable graphics।
keywords: illustrator basics bangla, pen tool, pathfinder, vector graphics, svg export, anchor points
LAB,
];
