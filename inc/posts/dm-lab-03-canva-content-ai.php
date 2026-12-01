<?php
return [
    'title'   => 'Digital Marketing Lab 3: Canva, Content Creation ও AI Tools – Brand Kit, Post ও Reel Design, AI দিয়ে Caption',
    'cat'     => 'marketing',
    'date'    => '2026-10-12',
    'level'   => 'Beginner',
    'time'    => '60 min lab',
    'image'   => '/images/blog/dm-lab-03-canva-content-ai.svg',
    'summary' => 'Canva-তে brand kit (রং, font, logo), 1080×1080 post, story/reel size-এ resize, design-এর মূল নিয়ম, reel-এর গঠন, AI chat tool দিয়ে caption ও idea বানানোর ভালো prompt এবং AI ব্যবহারের সতর্কতা।',
    'lab'     => <<<'LAB'
@overview
ভালো content বানাতে designer হতে হয় না; **template + brand kit + কয়েকটা design নিয়ম** যথেষ্ট। Canva সেটা সহজ করে। আর AI tool (ChatGPT, Gemini, Canva Magic) প্রথম খসড়া দ্রুত দেয়, যেটা আপনি নিজে সম্পাদনা করবেন। এই lab-এ GreenLeaf-এর এক সপ্তাহের visual বানাব।

@scenario
Lab 2-এর calendar তৈরি, এখন design লাগবে: ২টা post, ১টা story, ১টা reel cover, সবই একই brand look-এ। মালিক চান প্রতিটা design-এ logo ও WhatsApp নম্বর থাকুক, এবং caption লিখতে কম সময় লাগুক।

@objectives
- Canva-তে brand kit
- Design size: post, story/reel, cover, ad
- Design নিয়ম: hierarchy, contrast, ফাঁকা জায়গা, এক বার্তা
- Template থেকে post বানানো ও resize
- Reel-এর গঠন ও cover
- AI দিয়ে caption, hook ও idea (prompt কাঠামো)
- Export ও file নামকরণ

@requirements
- Canva account (free যথেষ্ট; Pro-তে brand kit ও resize সহজ)
- Logo (PNG, transparent), পণ্যের নিজের ছবি
- যেকোনো AI chat tool (ChatGPT/Gemini)
- Lab 2-এর calendar

@topology
Brand kit → Post design → Reel/story → AI copy → Export & schedule।

@table
Use | Size (px) | Ratio
Facebook/Instagram post | 1080 × 1080 বা 1080 × 1350 | 1:1, 4:5
Story / Reel / TikTok | 1080 × 1920 | 9:16
Facebook cover | 851 × 315 (mobile-safe area মাঝখানে) | –
YouTube thumbnail | 1280 × 720 | 16:9
Brand colours | #14532D (green), #FACC15 (yellow), #FFFFFF | –
Fonts | Poppins ExtraBold (heading), Hind Siliguri (বাংলা body) | –

@step Brand kit তৈরি
#purpose
প্রতিবার রং/font খোঁজার বদলে এক click-এ একই look; দেখেই চেনা যায় "এটা GreenLeaf"।
#config
Canva → **Brand** (বাম menu) → Brand Kit → logo upload, ৩টা রং, heading ও body font।
<figure class="lab-fig"><img src="/images/blog/marketing/dm03-a-canva-editor.svg" alt="Canva editor with brand kit colours, fonts, an Instagram post design and download button" loading="lazy"><figcaption>Canva: Brand → রং ও font, design, Resize ও Download।</figcaption></figure>
#explain
- ২–৩টা রং যথেষ্ট: একটা প্রধান (সবুজ = প্রকৃতি/স্বাস্থ্য), একটা accent (হলুদ = CTA), একটা নিরপেক্ষ।
- বাংলা font-এ যুক্তাক্ষর ঠিক দেখায় কিনা পরীক্ষা করুন (Hind Siliguri, Noto Sans Bengali)।
#expected
Brand kit-এ logo, ৩ রং, ২ font।

@step Template থেকে প্রথম post
#purpose
Template-এর layout নিয়ে নিজের brand বসানো সবচেয়ে দ্রুত।
#config
1. **Create a design → Instagram Post (Square)**।
2. Template-এ "organic food" লিখে খুঁজে একটা পরিষ্কার layout বাছুন।
3. Brand kit-এর রং ও font প্রয়োগ (Styles)।
4. নিজের পণ্যের ছবি, heading ("Safe food for your kids"), ছোট sub-text ও CTA button।
5. কোণে logo, নিচে WhatsApp নম্বর।
Design-এর ৫ নিয়ম:
- **এক design = এক বার্তা**।
- Heading বড়, বাকিটা ছোট (hierarchy)।
- লেখা ও পেছনের রঙের contrast বেশি।
- চারপাশে ফাঁকা জায়গা রাখুন।
- Ad-এ ছবির উপর লেখা কম রাখুন (ছবি নিজেই কথা বলুক)।
#explain
Stock ছবির বদলে নিজের আসল পণ্য/farm-এর ছবি বিশ্বাস বাড়ায়, বিশেষ করে food business-এ।
#expected
Brand-অনুযায়ী ১টা post।

@step Resize: story, reel cover, cover photo
#purpose
একই design প্রতিটা জায়গার সঠিক মাপে।
#config
Canva Pro: **Resize & Magic Switch** → Instagram Story, Facebook Cover → Copy & resize। Free হলে: নতুন 1080×1920 design → আগের element copy-paste করে সাজান।
#explain
Story/reel-এ উপরে ও নিচে ~250px জায়গায় app-এর button/caption পড়ে; গুরুত্বপূর্ণ লেখা মাঝখানে রাখুন (safe zone)।
#expected
একই design ৩টা size-এ।

@step Reel-এর গঠন ও edit
#purpose
Reel-ই নতুন মানুষের কাছে পৌঁছানোর সবচেয়ে শক্তিশালী format।
#config
২৫ সেকেন্ডের reel script:
সময় | দৃশ্য | লেখা/কথা
0–3s | ঝুড়িতে তাজা সবজি, ক্লোজআপ | "আপনার সবজিতে কী আছে জানেন?"
3–12s | farm, কৃষক তুলছেন | "আমাদের farm থেকে সরাসরি"
12–20s | lab report দেখানো | "প্রতিটা batch lab-tested"
20–25s | packing ও delivery | "আজ order, কাল বাসায় – WhatsApp করুন"
Edit: Canva Video বা CapCut → 9:16, ছোট clip (২–৩ সেকেন্ড), subtitle (অনেকে শব্দ ছাড়া দেখে), শেষে logo ও CTA। Cover image Canva-তে বানান।
#explain
Trending সাউন্ড ব্যবহার করলে Meta-র অনুমোদিত library থেকে নিন; business account-এ সব গান ব্যবহারযোগ্য নয়।
#expected
১টা ২০–৩০ সেকেন্ডের reel ও cover।

@step AI দিয়ে caption ও idea
#purpose
খসড়া লেখায় সময় বাঁচানো; চূড়ান্ত লেখা আপনার।
#config
ভালো prompt-এর কাঠামো: **ভূমিকা + প্রেক্ষাপট + audience + কাজ + format + সীমা**।
<figure class="lab-fig"><img src="/images/blog/marketing/dm03-b-ai-prompt.svg" alt="AI assistant chat with a structured prompt and caption options for an organic food reel" loading="lazy"><figcaption>AI prompt: ভূমিকা, audience, tone, word limit ও CTA বলে দেওয়া; তারপর follow-up দিয়ে সংশোধন।</figcaption></figure>
আরও কাজের prompt:
<pre class="code"><code>Give me 20 reel hook ideas (max 8 words, Bangla) for an organic vegetable shop in Dhaka.
Audience: working mothers. Avoid fear-mongering and medical claims.

Turn this customer review into a 4-slide carousel outline: "…review text…"

Write 3 ad primary texts (under 125 characters) for a free delivery offer. Include one question hook.</code></pre>
#explain
- AI তথ্য ভুল দিতে পারে, স্বাস্থ্য-সংক্রান্ত দাবি ("ক্যান্সার সারায়") কখনো দেবেন না – Meta ad reject করে, আইনত ঝুঁকিও।
- Customer-এর ব্যক্তিগত তথ্য AI-তে দেবেন না।
- AI ছবি/ভিডিও (Canva Magic Media) concept-এর জন্য ভালো; food-এর আসল ছবির বদলে নয়।
#expected
সপ্তাহের ৭টা caption খসড়া, নিজে সম্পাদিত।

@step Export ও file নামকরণ
#purpose
সঠিক format-এ export এবং পরে খুঁজে পাওয়া।
#config
- Post: **PNG** (লেখা থাকলে ঝকঝকে), ছবি-ভারী হলে JPG।
- Video: MP4 1080p।
- নামকরণ: `2026-10-13_reel_farm-visit_v2.mp4`।
- Google Drive-এ মাস অনুযায়ী folder: Designs / 2026-10।
#explain
নাম ও folder নিয়ম থাকলে client বা দলের সাথে কাজ সহজ, পুরনো design আবার ব্যবহার করা যায়।
#expected
সব file সঠিক নামে Drive-এ।

@verify
- Brand kit সম্পূর্ণ।
- ১টা post, ১টা story ও ১টা reel একই brand look-এ।
- ৭টা caption AI দিয়ে খসড়া করে নিজে সম্পাদিত।
- File নামকরণ ও folder ঠিক।

@trouble
Mistake | সমস্যা | সমাধান
অনেক রং ও font | অগোছালো, brand চেনা যায় না | brand kit-এর ২–৩ রং, ২ font
ছোট লেখা অনেক | phone-এ পড়া যায় না | heading ≥ 60px, লেখা কম
Watermark-যুক্ত stock ছবি | অপেশাদার, copyright | নিজের ছবি বা Canva-র free element
AI-র লেখা হুবহু | ভুল তথ্য, যান্ত্রিক টোন | সবসময় সম্পাদনা ও fact-check
Reel-এ শুরুতেই logo | মানুষ scroll করে চলে যায় | প্রথম ৩ সেকেন্ডে hook

@summary
Canva-তে brand kit বানিয়ে template থেকে post, resize করে story ও cover, ২৫ সেকেন্ডের reel script ও edit, AI দিয়ে কাঠামোবদ্ধ prompt-এ caption এবং সঠিক export ও নামকরণ শিখলাম।

@outcomes
- Brand-সামঞ্জস্যপূর্ণ design বানাতে পারবেন
- সঠিক size-এ resize করতে পারবেন
- Reel script ও edit করতে পারবেন
- AI-কে দায়িত্বের সাথে content-এর সহকারী হিসেবে ব্যবহার করতে পারবেন

@practice
1. একটা customer review থেকে ৪-slide carousel বানান।
2. Facebook cover বানান যেটা mobile-এও কাটে না।
3. AI দিয়ে ২০টা hook বানিয়ে ৫টা বাছাই করুন ও কেন বাছলেন লিখুন।

@seo
description: Digital Marketing Lab 3 বাংলায়: Canva brand kit, Instagram post ও reel size, design নিয়ম, resize, reel script, ChatGPT ও AI tool দিয়ে caption prompt এবং AI ব্যবহারের সতর্কতা – step-by-step।
keywords: canva bangla tutorial, canva brand kit, social media design, reel script, AI caption prompt, ChatGPT for marketing, content creation course bangladesh
LAB,
];
