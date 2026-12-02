<?php
return [
    'title'   => 'Graphics Design Lab 2: Photoshop Basics – Interface, Layer, Selection ও Mask',
    'cat'     => 'graphics',
    'date'    => '2026-12-06',
    'level'   => 'Beginner',
    'time'    => '50 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-02-photoshop-basics.svg',
    'diagram' => false,
    'summary' => 'Adobe Photoshop-এর ভিত্তি: interface ও panel, নতুন document, layer ও layer order, selection tool (marquee, lasso, quick selection), layer mask দিয়ে non-destructive editing এবং export – যেকোনো photo/graphic কাজের শুরু।',
    'lab'     => <<<'LAB'
@overview
Photoshop raster graphics ও photo editing-এর সবচেয়ে জনপ্রিয় software। এর layer, selection ও mask বুঝলে বাকি সব সহজ।

@scenario
একটা ছবির background বদলে, একটা subject আলাদা করে, text যোগ করে একটা social post বানাবেন — সব আলাদা layer-এ (non-destructive)।

@objectives
- Interface ও panel
- নতুন document
- Layer ও order
- Selection tool
- Layer mask ও export

@requirements
- Adobe Photoshop (বা GIMP – free বিকল্প)
- একটা ছবি

@table
Panel | কাজ
Tools | selection, brush, text
Layers | প্রতিটা উপাদান আলাদা
Properties | selected object-এর setting
History | ধাপ পিছানো

@step Interface ও নতুন document
#purpose
কোথায় কী আছে জানা।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-02-photoshop-basics.svg" alt="Photoshop interface with layers panel, selection and mask" loading="lazy"><figcaption>Toolbar (বাঁয়ে), canvas (মাঝে), Layers panel (ডানে)।</figcaption></figure>
File → New → size (web: px/72 PPI; print: mm/300 DPI, CMYK)। Toolbar বাঁয়ে, Layers/Properties ডানে। Window menu থেকে panel on/off।
#explain
শুরুতেই সঠিক size ও color mode (Lab 1)। Workspace reset: Window → Workspace → Essentials।
#expected
সঠিক document খোলা।

@step Layer
#purpose
প্রতিটা উপাদান আলাদা রাখলে আলাদা করে edit/সরানো যায়।
#config
- Layers panel-এ প্রতিটা element আলাদা layer।
- নতুন layer: Layer → New, বা panel-এর + icon।
- Order: উপরের layer নিচেরটা ঢাকে (drag করে সাজান)।
- Opacity, blend mode, lock।
#explain
সব এক layer-এ করলে পরে বদলানো কঠিন। Background, subject, text — আলাদা layer-এ রাখুন।
#expected
সংগঠিত layer গঠন।

@step Selection tool
#purpose
ছবির নির্দিষ্ট অংশ বেছে edit/আলাদা করা।
#config
- **Marquee** (M): চারকোনা/গোল select।
- **Lasso** (L): হাতে আঁকা select।
- **Quick Selection / Object Selection** (W): subject auto-select।
- Select → Subject (AI দিয়ে subject ধরে)।
- Add: Shift; Subtract: Alt।
#explain
Subject আলাদা করতে Object Selection/Select Subject দ্রুত; প্রান্ত ঠিক করতে Select and Mask।
#expected
সঠিক selection।

@step Layer mask ও export
#purpose
মুছে না ফেলে লুকানো (non-destructive)।
#config
- Subject select করে → Layers panel-এর **Add layer mask** icon → বাইরেটা লুকায় (মুছে নয়)।
- Mask-এ কালো = লুকানো, সাদা = দেখা; brush দিয়ে ঠিক করুন।
- Export: File → Export → Export As → PNG (transparency) / JPG (web) / PDF (print)।
#explain
Mask দিয়ে যেকোনো সময় ফিরিয়ে আনা যায় (eraser দিয়ে মুছলে স্থায়ী)। এটাই professional, non-destructive পদ্ধতি।
#expected
Masked subject, সঠিক export।

@verify
- Layer আলাদা আলাদা।
- Subject select ও mask করা।
- সঠিক format-এ export।

@trouble
Problem | কারণ | সমাধান
Edit পুরো ছবিতে | selection নেই | আগে select করুন
Mask উল্টো কাজ | কালো/সাদা উল্টো | mask invert (Ctrl+I)
Export-এ background সাদা | JPG | PNG দিন
Layer edit হয় না | locked | lock খুলুন

@summary
Photoshop-এর interface, layer, selection ও layer mask দিয়ে non-destructive editing ও export শিখলাম — raster graphics-এর ভিত্তি।

@outcomes
- Photoshop document ও layer সামলাতে পারবেন
- Selection ও mask করতে পারবেন
- সঠিক format-এ export করবেন

@practice
1. একটা ছবির subject আলাদা করে নতুন background দিন।
2. তিনটা layer (bg, subject, text) দিয়ে একটা post বানান।
3. PNG ও JPG দুটোতেই export করে পার্থক্য দেখুন।

@seo
description: Graphics Design Lab 2 বাংলায়: Photoshop interface, layer, selection tool, layer mask ও export – non-destructive photo editing-এর ভিত্তি।
keywords: photoshop basics bangla, layers, selection tool, layer mask, photoshop interface, photo editing
LAB,
];
