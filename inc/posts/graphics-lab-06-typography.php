<?php
return [
    'title'   => 'Graphics Design Lab 6: Typography ও Text – Font Pairing, Hierarchy ও Kerning',
    'cat'     => 'graphics',
    'date'    => '2026-12-10',
    'level'   => 'Intermediate',
    'time'    => '50 min lab',
    'image'   => '/images/blog/graphics/graphics-lab-06-typography.svg',
    'diagram' => false,
    'summary' => 'Design-এর ৮০% typography: serif/sans/display ধরন, font pairing (সর্বোচ্চ ২ family), visual hierarchy (size/weight/color), এবং spacing – kerning, tracking, leading ও line length – পড়তে সহজ ও সুন্দর text।',
    'lab'     => <<<'LAB'
@overview
ভালো type ছাড়া কোনো design পেশাদার দেখায় না। সঠিক font, hierarchy ও spacing পাঠকের চোখকে পথ দেখায়।

@scenario
একটা poster/post-এর text সাজাবেন: font বেছে, heading→body hierarchy বানিয়ে, spacing ঠিক করে পড়তে সহজ করবেন।

@objectives
- Font ধরন
- Font pairing
- Hierarchy
- Kerning/tracking/leading
- Line length ও alignment

@requirements
- যেকোনো design tool, কিছু ভালো font (Google Fonts – free)

@table
Term | মানে
Kerning | দুই অক্ষরের মাঝের ফাঁক
Tracking | পুরো শব্দ/লাইনের ফাঁক
Leading | লাইনের মাঝের উচ্চতা
Hierarchy | কোনটা আগে পড়া যায়

@step Font ধরন ও pairing
#purpose
সঠিক font brand-এর কণ্ঠ ঠিক করে।
#config
<figure class="lab-fig"><img src="/images/blog/graphics/graphics-lab-06-typography.svg" alt="typography pairing, hierarchy and kerning example" loading="lazy"><figcaption>Headline + subheading + body; scale ও kerning।</figcaption></figure>
ধরন:
- **Serif** (পায়া আছে): ঐতিহ্যবাহী, বিশ্বাস (Times, Merriweather)।
- **Sans-serif**: আধুনিক, পরিষ্কার (Inter, Poppins)।
- **Display/Script**: শুধু heading, অল্প।
Pairing: সর্বোচ্চ ২ family (এক heading, এক body); contrast থাকুক কিন্তু মিলুক।
#explain
২টার বেশি font = বিশৃঙ্খল। Safe pairing: Display sans (heading) + readable sans/serif (body)।
#expected
২টা মানানসই font।

@step Hierarchy
#purpose
পাঠক আগে কী পড়বে তা ঠিক করা।
#config
- **Size**: heading বড়, body ছোট (type scale: 1.25×–1.5×)।
- **Weight**: গুরুত্বপূর্ণ বোল্ড।
- **Color/contrast**: মূল গাঢ়, গৌণ হালকা।
- ক্রম: Headline → Subhead → Body → Caption।
#explain
সব সমান size হলে কোথায় তাকাবে বোঝা যায় না। Hierarchy চোখকে পথ দেখায়।
#expected
পরিষ্কার পাঠ-ক্রম।

@step Spacing: kerning/tracking/leading
#purpose
Readability ও পরিপাটি চেহারা।
#config
- **Kerning**: বড় heading-এ অসম ফাঁক (যেমন "AV", "To") হাতে ঠিক করুন।
- **Tracking**: all-caps/ছোট text-এ একটু বাড়ান; বড় heading-এ কমান।
- **Leading** (line-height): body-তে font size-এর ~1.4–1.6×।
- **Line length**: ৪৫–৭৫ অক্ষর প্রতি লাইন (পড়তে আরাম)।
#explain
Heading-এ default kerning প্রায়ই বাজে — হাতে ঠিক করুন। লম্বা লাইন (৯০+ অক্ষর) পড়া কঠিন।
#expected
আরামদায়ক, পরিপাটি text।

@step Alignment ও finishing
#purpose
শেষ পরিপাটি।
#config
- বেশিরভাগ ক্ষেত্রে **left-align** (সবচেয়ে পড়তে সহজ); center শুধু short/heading-এ।
- Justify এড়ান (অসম ফাঁক) যদি hyphenation না থাকে।
- Widow/orphan (একা শব্দ/লাইন) ঠিক করুন।
- Consistent spacing ও alignment grid।
#explain
Center-aligned বড় paragraph পড়া কঠিন। Left-align + সঠিক leading পেশাদার।
#expected
পরিপাটি, পাঠযোগ্য layout।

@verify
- সর্বোচ্চ ২ font, মানানসই।
- Heading→body hierarchy স্পষ্ট।
- Kerning/leading/line length ঠিক।

@trouble
Problem | কারণ | সমাধান
বিশৃঙ্খল | ৩+ font | ২-তে নামান
পড়া কঠিন | leading কম/লাইন লম্বা | leading ↑, line length ৪৫-৭৫
Heading-এ অসম ফাঁক | kerning | হাতে ঠিক করুন
সব সমান | hierarchy নেই | size/weight/color

@summary
Font ধরন ও pairing, hierarchy এবং kerning/tracking/leading/line length দিয়ে পড়তে সহজ ও সুন্দর typography শিখলাম — design-এর সবচেয়ে বড় অংশ।

@outcomes
- মানানসই font জুটি বাছতে পারবেন
- Hierarchy বানাতে পারবেন
- Spacing দিয়ে readability বাড়াবেন

@practice
1. Google Fonts থেকে একটা heading+body জুটি বাছুন।
2. একটা poster-এ ৪-স্তরের hierarchy বানান।
3. একটা heading-এর kerning হাতে ঠিক করুন।

@seo
description: Graphics Design Lab 6 বাংলায়: typography, font pairing, visual hierarchy, kerning, tracking, leading ও line length – পড়তে সহজ text design।
keywords: typography bangla, font pairing, hierarchy, kerning tracking leading, text design, google fonts
LAB,
];
