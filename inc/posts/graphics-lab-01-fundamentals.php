<?php
return [
    'title'   => 'Graphics Design Lab 1: Fundamentals – Raster vs Vector, Resolution, RGB/CMYK ও File Format',
    'cat'     => 'graphics',
    'date'    => '2026-12-05',
    'level'   => 'Beginner',
    'time'    => '40 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-01-fundamentals.svg',
    'diagram' => false,
    'summary' => 'Graphics design শুরুর আগে যা অবশ্যই জানা দরকার: raster (pixel) vs vector (path)-এর পার্থক্য, resolution ও DPI, RGB (screen) vs CMYK (print) color mode, এবং কোন কাজে কোন file format (JPG, PNG, SVG, PDF, AI, PSD)।',
    'lab'     => <<<'LAB'
@overview
সব design software শেখার আগে কিছু মৌলিক ধারণা দরকার — না হলে ছবি ঝাপসা হয়, রঙ print-এ বদলে যায়, বা ভুল format-এ file দেওয়া হয়।

@scenario
আপনি একটা design কাজ শুরু করছেন। প্রথমেই ঠিক করতে হবে: raster না vector, কত resolution, RGB না CMYK, এবং কোন format-এ দেবেন।

@objectives
- Raster vs vector
- Resolution ও DPI
- RGB vs CMYK
- File format
- কোন কাজে কী

@requirements
- একটা computer, যেকোনো design tool (Photoshop/Illustrator/Canva/GIMP/Inkscape)

@topology
ধারণা → সঠিক tool ও setting বাছাই → সঠিক format-এ export।

@table
বিষয় | Raster | Vector
তৈরি | pixel (ছবি) | path/math (আকৃতি)
Zoom | বড় করলে ঝাপসা | যত বড় তত পরিষ্কার
Tool | Photoshop, GIMP | Illustrator, Inkscape
ব্যবহার | photo, edit | logo, icon, print

@step Raster vs Vector
#purpose
ভুল type বাছলে ছবি ঝাপসা বা ভারী হয়।
#config
- **Raster**: pixel দিয়ে তৈরি (photo)। বড় করলে pixel দেখা যায় (ঝাপসা)। Photoshop/GIMP।
- **Vector**: গাণিতিক path/shape। যত বড় করুন, তত পরিষ্কার। Logo/icon-এর জন্য আদর্শ। Illustrator/Inkscape।
#explain
Logo সবসময় vector-এ বানান (billboard থেকে business card — সব size-এ পরিষ্কার)। Photo edit raster-এ।
#expected
কোন কাজে কোনটা বোঝা।

@step Resolution ও DPI
#purpose
Print-এ ঝাপসা ছবি এড়ানো।
#config
- **Resolution**: কত pixel (1920×1080)।
- **DPI/PPI**: প্রতি inch-এ কত dot/pixel।
  - Screen/web: **72 PPI** যথেষ্ট।
  - Print: **300 DPI** লাগে (নইলে ঝাপসা)।
- ছোট ছবি বড় করলে quality বাড়ে না — শুরুতেই সঠিক size নিন।
#explain
Web-এর ছবি (72 PPI) print করলে ঝাপসা হয়; print-এর জন্য 300 DPI-তে কাজ শুরু করুন।
#expected
সঠিক resolution-এ কাজ।

@step RGB vs CMYK
#purpose
Screen ও print-এ রঙ মেলানো।
#config
- **RGB** (Red, Green, Blue): আলো — screen, web, social media।
- **CMYK** (Cyan, Magenta, Yellow, Black): কালি — print।
- RGB-তে বানানো উজ্জ্বল রঙ print-এ (CMYK) কিছুটা ম্লান হতে পারে।
#explain
Print কাজ শুরু থেকেই CMYK mode-এ করুন; web/social RGB-তে। শেষে ভুল mode-এ দিলে রঙ বদলে যায়।
#expected
সঠিক color mode।

@step File format
#purpose
প্রতিটা কাজের জন্য সঠিক format।
#config
Format | ব্যবহার
JPG | photo, web (ছোট, কিন্তু quality কমে)
PNG | transparency, logo on web, screenshot
SVG | vector web (icon, logo — scalable)
PDF | print, document (vector + CMYK)
AI / PSD | editable source (Illustrator / Photoshop)
#explain
Client-কে সবসময় editable source (AI/PSD) + final (PNG/PDF) দিন। Logo: SVG + PNG + PDF। Transparency লাগলে PNG (JPG-তে transparency নেই)।
#expected
সঠিক format-এ delivery।

@verify
- Raster ও vector-এর পার্থক্য বলতে পারেন।
- Web (72) vs print (300) resolution জানেন।
- RGB vs CMYK কখন বোঝেন।
- প্রতিটা format-এর ব্যবহার জানেন।

@trouble
Problem | কারণ | সমাধান
Print ঝাপসা | 72 PPI / raster logo | 300 DPI, vector logo
রঙ print-এ বদলায় | RGB-তে print | CMYK-তে কাজ
Logo background সাদা | JPG | PNG/SVG (transparency)
File বিশাল | raster PDF | vector, compress

@summary
Raster vs vector, resolution/DPI, RGB vs CMYK ও file format শিখলাম — এই ভিত্তি ছাড়া যেকোনো design tool-এ ভুল হয়।

@outcomes
- সঠিক raster/vector tool বাছতে পারবেন
- Web ও print-এর সঠিক setting দেবেন
- সঠিক format-এ export করবেন

@practice
1. একটা logo-র জন্য raster না vector — ব্যাখ্যা করুন।
2. একটা web banner ও একটা business card-এর resolution/color mode ঠিক করুন।
3. তিন ধরনের file format কখন লাগে লিখুন।

@seo
description: Graphics Design Lab 1 বাংলায়: raster vs vector, resolution/DPI, RGB vs CMYK ও file format (JPG/PNG/SVG/PDF/AI/PSD) – graphics design-এর ভিত্তি।
keywords: graphics design bangla, raster vs vector, rgb cmyk, dpi resolution, file format, design fundamentals
LAB,
];
