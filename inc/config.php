<?php
// Site settings. Fill in the blanks and every page updates.
// Anything left empty ('') is simply hidden on the site.

$SITE = [
    'brand'         => 'MD Abdur Rahman Sumon',
    'name'          => 'MD Abdur Rahman Sumon',
    'tagline_short' => 'IT Professional & Certified Trainer',   // shown under the name in the header
    'tagline'       => 'IT Professional | Cloud | Networking | Server | Cybersecurity | Digital Marketing | Trainer-CBTA',
    'email'         => '',   // hidden on the site
    'phone'         => '01886-275274',   // call & WhatsApp
    'phone2'        => '',   // second number, optional
    'whatsapp'      => '8801886275274',   // digits only with country code
    'address'       => 'Agargaon, Sher-e-Bangla Nagar, Dhaka-1207',
    'google_verify' => 'iCr7pvs5vysrbS08aSEmnt-qck72N2nGgRZrY1JiX6Y',   // Google Search Console verification
    // Default meta keywords used on pages that don't set their own.
    'keywords'      => [
        'MD Abdur Rahman Sumon', 'rahmancbt', 'IT trainer Dhaka', 'IT training Bangladesh',
        'networking course Dhaka', 'CCNA training', 'CCNP training', 'MikroTik training', 'MTCNA',
        'Windows Server course', 'Linux RHCSA', 'AWS cloud training', 'cyber security course',
        'ethical hacking', 'CCTV training', 'IT support', 'web development course',
        'digital marketing course', 'graphics design course', 'NSDA CBT&A', 'certified IT trainer',
    ],
    'training_site' => '',   // optional link to a training centre website
    'facebook'      => 'https://www.facebook.com/rahmancbt1/',     // Facebook page
    'facebook_profile' => 'https://www.facebook.com/rahmanec315',  // personal Facebook profile
    'youtube'       => '',
    'linkedin'      => '',
];

// Picture used for each subject area. Replace the files in /images/demo
// with real photos (same name) or point these at new files.
$GROUP_IMAGES = [
    'networking' => '/images/demo/networking.svg',
    'servers'    => '/images/demo/cloud.svg',
    'security'   => '/images/demo/security.svg',
    'digital'    => '/images/demo/web.svg',
];

// Optional picture for a single course. Courses not listed use their subject picture.
$COURSE_IMAGES = [
    'graphic-design' => '/images/demo/design.svg',
    'linux-server'   => '/images/demo/lab.svg',
    'redhat-rhcsa'   => '/images/blog/rhcsa/rhcsa-course.svg',
];

// Short line under each subject on the home page.
$GROUP_BLURBS = [
    'networking' => 'Cisco, MikroTik, Juniper, Palo Alto and FortiGate: build, secure and fix real networks.',
    'servers'    => 'Windows Server, Linux, virtualization, AWS, Google Cloud and Azure.',
    'security'   => 'Protect networks and systems, then learn to test them the way attackers do.',
    'digital'    => 'Websites, graphic design and digital marketing that gets a business found.',
];
