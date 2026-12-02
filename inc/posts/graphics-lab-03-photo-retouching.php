<?php
return [
    'title'   => 'Graphics Design Lab 3: Photo Editing ও Retouching – Adjustment, Healing, Dodge/Burn',
    'cat'     => 'graphics',
    'date'    => '2026-12-07',
    'level'   => 'Beginner to intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-03-photo-retouching.svg',
    'diagram' => false,
    'summary' => 'Photoshop-এ photo উন্নত করা: adjustment layer (exposure, contrast, levels/curves, white balance), healing/clone দিয়ে দাগ সরানো, dodge & burn দিয়ে আলো-ছায়া, এবং সততার সীমা – non-destructive, বাস্তবসম্মত retouching।',
    'lab'     => <<<'LAB'
@overview
ভালো photo editing ছবিকে পেশাদার করে — কিন্তু অতিরিক্ত করলে অবাস্তব। Adjustment layer, healing ও dodge/burn মূল হাতিয়ার।

@scenario
একটা portrait/product ছবির exposure ঠিক করে, দাগ সরিয়ে, আলো-ছায়া balance করে পেশাদার করবেন — non-destructively।

@objectives
- Adjustment layer
- Levels/Curves ও white balance
- Healing ও clone
- Dodge & burn
- সততা ও export

@requirements
- Photoshop, একটা ছবি

@table
টুল | কাজ
Adjustment layer | exposure, contrast, color (non-destructive)
Spot Healing / Healing | দাগ, blemish
Clone Stamp | অংশ copy
Dodge / Burn | আলো / ছায়া

@step Adjustment layer
#purpose
মূল ছবি নষ্ট না করে রঙ/আলো ঠিক করা।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-03-photo-retouching.svg" alt="Photoshop before and after retouching with adjustment sliders" loading="lazy"><figcaption>Before/After ও adjustment slider।</figcaption></figure>
Layers panel নিচে **Adjustment layer** icon → Brightness/Contrast, Levels, Curves, Hue/Saturation। প্রতিটা আলাদা layer, যেকোনো সময় বদল/বন্ধ।
#explain
সরাসরি Image → Adjustments স্থায়ী; **adjustment layer** non-destructive (mask-ও দেয় — শুধু অংশে প্রয়োগ)।
#expected
Non-destructive color/tone সংশোধন।

@step Levels/Curves ও white balance
#purpose
Exposure ও রঙের ভারসাম্য।
#config
- **Levels**: black/white/mid point টেনে contrast ও brightness।
- **Curves**: আরও সূক্ষ্ম নিয়ন্ত্রণ (S-curve = contrast)।
- **White balance**: Curves-এর gray eyedropper দিয়ে neutral gray-তে ক্লিক, বা Camera Raw।
#explain
Levels/Curves সবচেয়ে শক্তিশালী tonal tool। Histogram দেখে clipping (ধবধবে সাদা/কুচকুচে কালো) এড়ান।
#expected
সঠিক exposure ও রঙ।

@step Healing ও clone
#purpose
দাগ, blemish, অবাঞ্ছিত বস্তু সরানো।
#config
- **Spot Healing Brush** (J): ছোট দাগে ক্লিক — আশপাশ মিলিয়ে ঠিক করে।
- **Healing Brush**: Alt দিয়ে source নিয়ে texture মিলিয়ে।
- **Clone Stamp** (S): Alt দিয়ে source, হুবহু copy।
- নতুন খালি layer-এ "Sample All Layers" দিয়ে কাজ (non-destructive)।
#explain
Healing texture+tone মেলায় (skin, sky); Clone হুবহু copy (সরল background)। অতিরিক্ত healing plastic দেখায়।
#expected
পরিষ্কার, স্বাভাবিক ছবি।

@step Dodge/Burn ও সততা
#purpose
আলো-ছায়া দিয়ে গভীরতা, বাস্তবতা রেখে।
#config
- নতুন layer (50% gray, Soft Light blend) → নরম সাদা brush = **dodge** (আলো), কালো = **burn** (ছায়া)।
- কম opacity (10-20%), ধীরে গড়ুন।
> warn: news/documentary/product-এ বিভ্রান্তিকর manipulation নয় (রঙ/আকার বদলে ভুল ধারণা দেওয়া অসৎ)। Portrait retouch স্বাভাবিক রাখুন।
#explain
Dodge/burn দিয়ে subject-এ focus ও গভীরতা আসে। সততা: পণ্য বা ঘটনা বিকৃত করবেন না।
#expected
গভীরতা, বাস্তবসম্মত ফল।

@verify
- Adjustment সব layer-এ (non-destructive)।
- দাগ সরানো, স্বাভাবিক দেখায়।
- Before/after তুলনায় উন্নতি, অতিরিক্ত নয়।

@trouble
Problem | কারণ | সমাধান
Skin plastic | অতি healing/blur | কম, texture রাখুন
রঙ অবাস্তব | saturation বেশি | কমান, white balance
Clone-এ repeat pattern | এক source | source বদলান
Clipping | over-exposure | Levels/histogram

@summary
Adjustment layer, Levels/Curves, healing/clone ও dodge/burn দিয়ে non-destructive, বাস্তবসম্মত photo retouching এবং সততার সীমা শিখলাম।

@outcomes
- Non-destructive adjustment করতে পারবেন
- দাগ সরিয়ে স্বাভাবিক রাখবেন
- Dodge/burn দিয়ে গভীরতা আনবেন

@practice
1. একটা under-exposed ছবি Levels দিয়ে ঠিক করুন।
2. একটা portrait-এর blemish Spot Healing দিয়ে সরান (স্বাভাবিক রেখে)।
3. Dodge/burn দিয়ে subject-এ focus আনুন।

@seo
description: Graphics Design Lab 3 বাংলায়: Photoshop photo retouching, adjustment layer, Levels/Curves, healing, clone ও dodge/burn – বাস্তবসম্মত photo editing।
keywords: photo retouching bangla, photoshop adjustment layer, curves levels, healing brush, dodge burn, photo editing
LAB,
];
