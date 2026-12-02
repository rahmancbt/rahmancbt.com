<?php
return [
    'title'   => 'Graphics Design Lab 7: Color Theory ও Palette – Wheel, Harmony ও Brand Color',
    'cat'     => 'graphics',
    'date'    => '2026-12-11',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-07-color-theory.svg',
    'diagram' => false,
    'summary' => 'রঙের বিজ্ঞান ও ব্যবহার: color wheel ও primary/secondary, harmony (complementary, analogous, triadic), hue/saturation/value, রঙের মনস্তত্ত্ব, এবং একটা brand palette (৬০-৩০-১০ নিয়ম সহ) + contrast/accessibility তৈরি।',
    'lab'     => <<<'LAB'
@overview
রঙ অনুভূতি তৈরি করে ও মনোযোগ পরিচালনা করে। এলোমেলো রঙ design নষ্ট করে; নিয়ম মেনে বাছলে পেশাদার।

@scenario
একটা brand-এর জন্য একটা color palette বানাবেন: wheel ও harmony বুঝে, মনস্তত্ত্ব বিবেচনা করে, ৬০-৩০-১০ নিয়মে সাজিয়ে।

@objectives
- Color wheel
- Harmony
- Hue/Saturation/Value
- রঙের মনস্তত্ত্ব
- Brand palette ও contrast

@requirements
- যেকোনো design tool, একটা color tool (Adobe Color / Coolors – free)

@table
Harmony | মানে
Complementary | বিপরীত (contrast, নজরকাড়া)
Analogous | পাশাপাশি (শান্ত, মিল)
Triadic | তিন সমদূরত্ব (প্রাণবন্ত, ভারসাম্য)
Monochrome | এক hue-র shade

@step Color wheel ও harmony
#purpose
রঙ কীভাবে মেলে তা বোঝা।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-07-color-theory.svg" alt="color wheel, harmony types and brand palette" loading="lazy"><figcaption>Color wheel, harmony ও brand palette।</figcaption></figure>
- Wheel: primary (RYB/RGB) → secondary → tertiary।
- **Complementary**: বিপরীত (নীল-কমলা) — শক্তিশালী contrast।
- **Analogous**: পাশাপাশি — সুরেলা, শান্ত।
- **Triadic**: তিন সমদূরত্ব — ভারসাম্যপূর্ণ প্রাণবন্ত।
#explain
Adobe Color/Coolors-এ একটা base রঙ দিয়ে harmony auto বের করা যায়। শুরুতে এগুলো নিরাপদ।
#expected
একটা harmony নির্বাচন।

@step Hue/Saturation/Value
#purpose
এক রঙের নানা রূপ (shade/tint) দিয়ে গভীরতা।
#config
- **Hue**: রঙটা কী (লাল/নীল)।
- **Saturation**: কতটা তীব্র (ধূসর→কড়া)।
- **Value/Brightness**: আলো-অন্ধকার (shade/tint)।
- এক hue-র কয়েকটা tint/shade = monochrome palette।
#explain
শুধু hue নয়, saturation/value দিয়ে contrast ও গভীরতা আসে। সব রঙ full saturation দিলে চোখ ক্লান্ত হয়।
#expected
Shade/tint সহ রঙ।

@step রঙের মনস্তত্ত্ব
#purpose
রঙ অনুভূতি বহন করে — brand-এর সাথে মেলানো।
#config
রঙ | সাধারণ অনুভূতি
নীল | বিশ্বাস, পেশাদার (tech, bank)
সবুজ | প্রকৃতি, স্বাস্থ্য, টাকা
লাল | শক্তি, জরুরি, ক্ষুধা
হলুদ/কমলা | প্রফুল্ল, সস্তা নয়-দামি ভারসাম্য
কালো | বিলাস, আধুনিক
#explain
সংস্কৃতিভেদে অর্থ বদলায়; তবু শিল্প-অনুযায়ী প্রত্যাশা থাকে (bank নীল, organic সবুজ)। Brand-এর ব্যক্তিত্বের সাথে মেলান।
#expected
Brand-উপযুক্ত রঙ।

@step Brand palette ও contrast
#purpose
ব্যবহারযোগ্য, accessible palette।
#config
- **৬০-৩০-১০ নিয়ম**: ৬০% প্রধান (neutral/base), ৩০% secondary, ১০% accent (CTA)।
- Neutral (সাদা/ধূসর/কালো) + ১-২ brand রঙ + accent।
- **Contrast/accessibility**: text ও background-এর contrast ratio ≥ 4.5:1 (WCAG) — tool দিয়ে যাচাই।
- Hex code নথিভুক্ত করুন (brand kit – Lab 10)।
#explain
৬০-৩০-১০ ভারসাম্য দেয় (সব উজ্জ্বল = বিশৃঙ্খল)। কম contrast text পড়া যায় না (accessibility ব্যর্থ)।
#expected
সুষম, accessible palette।

@verify
- একটা harmony-ভিত্তিক palette।
- Neutral + brand + accent (৬০-৩০-১০)।
- Text contrast যথেষ্ট।

@trouble
Problem | কারণ | সমাধান
বিশৃঙ্খল | অনেক পূর্ণ-saturation | ৬০-৩০-১০, neutral
Text পড়া যায় না | কম contrast | contrast checker ≥ 4.5:1
Brand-এর সাথে মেলে না | মনস্তত্ত্ব উপেক্ষা | industry/ব্যক্তিত্ব
Print-এ বদলায় | RGB | CMYK যাচাই (Lab 1)

@summary
Color wheel, harmony, HSV, রঙের মনস্তত্ত্ব ও ৬০-৩০-১০ brand palette (contrast সহ) দিয়ে পেশাদার, অর্থপূর্ণ রঙ ব্যবহার শিখলাম।

@outcomes
- Harmony দিয়ে রঙ মেলাতে পারবেন
- Brand-উপযুক্ত palette বানাবেন
- Contrast/accessibility যাচাই করবেন

@practice
1. Coolors-এ একটা base রঙ দিয়ে ৩ ধরনের harmony বের করুন।
2. একটা brand-এর জন্য ৬০-৩০-১০ palette বানান।
3. text/background contrast ratio যাচাই করুন।

@seo
description: Graphics Design Lab 7 বাংলায়: color theory, color wheel, harmony, HSV, রঙের মনস্তত্ত্ব ও ৬০-৩০-১০ brand palette with contrast – রঙের ব্যবহার।
keywords: color theory bangla, color wheel, color harmony, 60-30-10 rule, brand palette, color contrast
LAB,
];
