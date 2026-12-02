<?php
return [
    'title'   => 'IT Support Lab 10: Printer Setup – USB, Network ও Shared Printer (Windows)',
    'cat'     => 'itsupport',
    'date'    => '2026-12-01',
    'level'   => 'Beginner',
    'time'    => '45 min lab',
    'image'   => '/images/blog/it/it-lab-10-printer.svg',
    'diagram' => false,
    'summary' => 'Printer তিনভাবে যোগ করা – USB (driver সহ), network/Wi-Fi printer (IP দিয়ে) এবং একটা PC-র printer অন্য PC-তে share; test page, default printer ও মৌলিক সমস্যা।',
    'lab'     => <<<'LAB'
@overview
অফিসে printer সবচেয়ে বেশি support-call তৈরি করে। USB, network ও shared printer – তিনভাবে যোগ করা জানলে বেশিরভাগ কাজ হয়ে যায়।

@scenario
একটা অফিসে: একটা USB printer সরাসরি লাগানো, একটা Wi-Fi printer সবার জন্য network-এ, এবং একটা PC-র printer অন্যদের সাথে share।

@objectives
- USB printer + driver
- Network/Wi-Fi printer (IP)
- Shared printer
- Test page ও default
- মৌলিক সমস্যা

@requirements
- Windows PC
- একটা printer (USB বা network)
- Driver (নির্মাতার সাইট)

@topology
USB সরাসরি | Wi-Fi printer router-এ, সব PC IP দিয়ে | Host PC share → client connect। (উপরের ছবি)

@table
ধরন | যোগ করা
USB | plug → auto / driver install
Network | Settings → Add → printer IP
Shared | host share → `\\PC\printer`

@step USB printer
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-10-printer.svg" alt="printer setup USB network shared diagram" loading="lazy"><figcaption>Printer যোগের তিন পথ।</figcaption></figure>
1. নির্মাতার সাইট থেকে model-এর driver নামান।
2. Printer USB-তে লাগান, চালু করুন।
3. Driver installer চালান → auto শনাক্ত।
4. Settings → Bluetooth & devices → Printers → **test page**।
#explain
সবসময় নির্মাতার সঠিক driver (HP, Canon, Epson)। Windows-এর generic driver কাজ করলেও সব feature পাবেন না।
#expected
USB printer print করে।

@step Network/Wi-Fi printer
#config
<figure class="lab-fig"><img src="/images/blog/it/it-lab-10-add-printer.svg" alt="add printer by TCP/IP address wizard" loading="lazy"><figcaption>Add printer → TCP/IP → printer-এর IP।</figcaption></figure>
1. Printer-কে Wi-Fi/LAN-এ যুক্ত করুন (panel থেকে), IP নোট করুন (Network report)।
2. Settings → Printers → **Add device** → "The printer I want isn't listed" → **Add using IP address** → printer-এর IP।
3. Driver বেছে install → test page।
#explain
Network printer-এ **static/reserved IP** দিন (DHCP-তে বদলালে সবার connection ভাঙে)। সব PC একই IP দিয়ে যোগ করে।
#expected
সব PC network printer-এ print করে।

@step Shared printer
#config
Host PC-তে: Settings → ঐ printer → Printer properties → **Sharing** → Share → নাম দিন।
Network discovery ও file/printer sharing On।
Client PC-তে: `\\HOSTPC\PrinterName` খুলে connect, বা Add printer → browse।
#explain
Shared printer-এ host PC চালু থাকতে হবে। ছোট অফিসে চলে; বড় অফিসে print server (Windows Server) ভালো।
#expected
Client PC host-এর printer-এ print করে।

@step Default ও test
#config
Settings → Printers → ঐ printer → Set as default।
যেকোনো document → Print → printer বাছাই → Print।
#explain
"Let Windows manage my default" বন্ধ করলে আপনার বাছাই করা default থাকে।
#expected
Default printer সেট, print হয়।

@verify
- তিন ধরনেই test page আসে।
- Default printer ঠিক।
- Client PC shared printer-এ print করে।

@trouble
Problem | Fix
Printer offline | cable/Wi-Fi, power, restart spooler
Driver নেই | নির্মাতার সাইট, সঠিক model ও OS bit
Network printer পাওয়া যায় না | IP ঠিক?, একই subnet, ping
Shared দেখায় না | host চালু, sharing on, firewall

@summary
USB, network ও shared তিনভাবে printer যোগ করে test page, default ও মৌলিক সমস্যা দেখলাম – অফিসের সবচেয়ে সাধারণ support কাজ।

@outcomes
- যেকোনো printer যোগ করতে পারবেন
- Network printer IP দিয়ে setup করবেন
- Printer share করতে পারবেন

@practice
1. একটা printer static IP দিয়ে দুই PC-তে যোগ করুন।
2. Spooler service restart করে stuck print ঠিক করুন।
3. পরের lab: Print/scan troubleshooting।

@seo
description: IT Support Lab 10 বাংলায়: USB, network ও shared printer setup, IP দিয়ে add, test page ও default printer – অফিস printer install।
keywords: printer setup bangla, network printer IP, shared printer windows, add printer, printer driver, IT support lab
LAB,
];
