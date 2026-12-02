<?php
// Home page slider. Add, remove or reorder slides here.
// 'image' can be any file in /images. Wide pictures (16:9 or 16:10) look best.

$SLIDES = [
    [
        'image'   => '/gallery/networking-training-batch-in-the-lab.jpg',
        'photo'   => true,   // a real photo: centred and darkened more than the drawings
        'eyebrow' => 'Certified IT trainer · 18+ years',
        'title'   => 'Learn IT from a certified trainer with real-world experience.',
        'text'    => 'Hands-on training in networking, servers, cloud and cyber security on real equipment, with preparation for Cisco, CompTIA, Fortinet, Microsoft and NSDA certification.',
        'button'  => ['Explore courses', '/courses'],
        'link'    => ['Meet your trainer', '/about'],
    ],
    [
        'image'   => '/images/demo/networking.svg',
        'eyebrow' => 'Networking',
        'title'   => 'Build and fix real networks, from your first cable to CCNA.',
        'text'    => 'Hands-on Cisco, MikroTik, Juniper and firewall courses with live lab equipment every class.',
        'button'  => ['See networking courses', '/courses#networking'],
        'link'    => ['Register now', '/contact'],
    ],
    [
        'image'   => '/images/demo/cloud.svg',
        'eyebrow' => 'Servers and cloud',
        'title'   => 'Run servers and launch them in the cloud.',
        'text'    => 'Windows Server, Linux, virtualization, AWS, Google Cloud and Azure, taught on real machines.',
        'button'  => ['See server and cloud courses', '/courses#servers'],
        'link'    => ['Register now', '/contact'],
    ],
    [
        'image'   => '/images/demo/security.svg',
        'eyebrow' => 'Cyber security',
        'title'   => 'Learn to protect systems, and to test them like an attacker.',
        'text'    => 'From security fundamentals to ethical hacking and penetration testing in a safe lab.',
        'button'  => ['See security courses', '/courses#security'],
        'link'    => ['Register now', '/contact'],
    ],
    [
        'image'   => '/images/demo/web.svg',
        'eyebrow' => 'Web, design and marketing',
        'title'   => 'Build websites and get a business found online.',
        'text'    => 'Web development, graphic design and digital marketing with projects you can show employers.',
        'button'  => ['See digital courses', '/courses#digital'],
        'link'    => ['Register now', '/contact'],
    ],
];
