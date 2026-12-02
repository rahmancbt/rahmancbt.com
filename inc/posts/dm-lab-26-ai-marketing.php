<?php
return [
    'title'   => 'Digital Marketing Lab 26: AI Marketing Workflow – Prompt, Content at Scale ও Human Guardrails',
    'cat'     => 'marketing',
    'date'    => '2026-12-02',
    'level'   => 'Beginner to intermediate',
    'time'    => '55 min lab',
    'image'   => '/images/blog/dm-lab-26-ai-marketing.svg',
    'summary' => 'AI (ChatGPT/Claude জাতীয় tool) দিয়ে marketing দ্রুত করা: ভালো prompt গঠন (role, goal, context, format), এক মাসের content calendar/caption/ad copy/image idea তৈরি, একটা AI tool stack, এবং কোথায় মানুষ অবশ্যই যাচাই করবে – গতি বাড়ানো, দায়িত্ব নয়।',
    'lab'     => <<<'LAB'
@overview
AI marketer-কে প্রতিস্থাপন করে না, **দ্রুত** করে – idea, draft, variation, summary। কিন্তু সিদ্ধান্ত, সত্যতা ও brand voice মানুষের দায়িত্ব।

ভালো AI use | খারাপ AI use
idea, outline, draft | যাচাই ছাড়া publish
variation, summary | নকল review/data
rephrase, translate | client-এর গোপন data public tool-এ

> warn: AI-র তথ্য ভুল হতে পারে ("hallucination")। সংখ্যা, claim, আইনি কথা সবসময় যাচাই করুন। Client-এর ব্যক্তিগত/গোপন data public AI-তে দেবেন না।

@scenario
GreenLeaf-এর জন্য এক মাসের social content দরকার, কিন্তু সময় কম। আপনি AI দিয়ে draft বানিয়ে মানুষ হিসেবে ঠিক করে publish করবেন।

@objectives
- ভালো prompt গঠন
- Content at scale (calendar, caption, ad)
- Image/idea generation
- AI tool stack
- Human guardrails

@requirements
- একটা AI chat tool
- Brand info (persona, voice – Lab 1)
- যাচাই করার সময়

@topology
Good prompt → ideas/drafts → human edit (facts, brand) → publish → faster output।

@table
Task | AI করে | মানুষ করে
Ideas/outline | brainstorm | বাছাই
Copy draft | first draft | tone/fact edit
Images | concept | brand/accuracy
Analysis | summary | সংখ্যা যাচাই

@step ভালো prompt
#purpose
Prompt যত স্পষ্ট, output তত কাজের।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm26-a-ai-workflow.svg" alt="AI prompt for a month of social content" loading="lazy"><figcaption>Prompt-এ role + goal + context + format দিলে ব্যবহারযোগ্য output।</figcaption></figure>
Prompt কাঠামো: **Role** (তুমি একজন social strategist) + **Goal** (৪ সপ্তাহের calendar) + **Context** (organic food, Dhaka, persona) + **Format** (hook, caption বাংলা+English, visual idea)।
#explain
"Write a post" দুর্বল; role/goal/context/format দিলে AI নির্দিষ্ট, brand-মিল output দেয়।
#expected
একটা পূর্ণ, পুনর্ব্যবহারযোগ্য prompt।

@step Content at scale
#purpose
এক prompt থেকে অনেক content draft।
#config
AI দিয়ে: ৪-সপ্তাহের calendar, প্রতিটির caption (bilingual), ৫টা ad hook (Lab 20), email draft (Lab 10), reel script (Lab 21)।
#explain
AI-কে iteratively বলুন ("আরও hook-ভিত্তিক করো", "ছোট করো")। এটা first draft – শেষ কথা নয়।
#expected
এক মাসের draft content।

@step AI tool stack ও guardrails
#purpose
কোথায় AI, কোথায় মানুষ – স্পষ্ট হওয়া।
#config
<figure class="lab-fig"><img src="/images/blog/marketing/dm26-b-ai-stack.svg" alt="AI marketing tool stack and human check guardrails" loading="lazy"><figcaption>প্রতিটি task-এ AI-র ভূমিকা ও মানুষের যাচাই।</figcaption></figure>
- Copy: AI draft → মানুষ tone+fact।
- Image: AI concept → brand/accuracy যাচাই।
- Analysis: AI summary → সংখ্যা যাচাই।
- **কখনো না**: নকল review/data, যাচাই-ছাড়া claim, client গোপন data public tool-এ।
#explain
AI = গতি, বিচার নয়। সত্যতা ও brand-এর দায় আপনার – এই সীমা পরিষ্কার রাখুন।
#expected
একটা stack + guardrail তালিকা।

@verify
- একটা পূর্ণ prompt (role/goal/context/format)।
- AI-generated draft content (edited)।
- Tool stack + কী মানুষ যাচাই করবে – তালিকা।
- কোনো যাচাই-ছাড়া claim publish হয়নি।

@trouble
Mistake | সমস্যা | সমাধান
অস্পষ্ট prompt | generic output | role/goal/context/format
যাচাই ছাড়া publish | ভুল/robotic | মানুষ edit
Generic voice | brand হারায় | persona/voice দিন
গোপন data public-এ | গোপনীয়তা ভঙ্গ | sensitive বাদ

@summary
ভালো prompt, content at scale, AI tool stack ও human guardrails শিখলাম – AI দিয়ে দ্রুত কাজ করা, কিন্তু সত্যতা ও brand voice-এ মানুষের নিয়ন্ত্রণ রেখে।

@outcomes
- কার্যকর prompt লিখতে পারবেন
- AI দিয়ে content দ্রুত বানাবেন
- কোথায় মানুষ যাচাই করবে জানবেন

@practice
1. একটা পূর্ণ content-calendar prompt লিখুন।
2. AI-র একটা caption নিয়ে brand voice-এ edit করুন।
3. আপনার AI "কখনো না" তালিকা বানান।

@seo
description: Digital Marketing Lab 26 বাংলায়: AI marketing workflow, ভালো prompt (role/goal/context/format), content at scale, AI tool stack ও human guardrails – দায়িত্বশীল AI ব্যবহার।
keywords: ai marketing bangla, chatgpt marketing prompt, ai content, prompt engineering, ai tool stack, marketing automation ai
LAB,
];
