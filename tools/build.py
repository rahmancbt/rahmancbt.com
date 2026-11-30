#!/usr/bin/env python3
"""Generates courses.html, courses/<slug>.html, contact.html, thanks.html, 404.html and gallery.html.
Run from the repo root: python3 tools/build.py"""
import os, sys, html
sys.path.insert(0, os.path.dirname(__file__))
from courses_data import GROUPS, COURSES

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
esc = html.escape

NAV = '''  <header class="top">
    <a class="brand" href="/">rahmancbt</a>
    <nav aria-label="Main">
      <a href="/"{home}>Home</a>
      <a href="/about.html"{about}>About</a>
      <a href="/courses.html"{courses}>Courses</a>
      <a href="/blog.html"{blog}>Blog</a>
      <a href="/gallery.html"{gallery}>Gallery</a>
      <a href="/contact.html"{contact}>Contact</a>
    </nav>
  </header>
'''

def nav(active):
    keys = dict(home='', about='', courses='', blog='', gallery='', contact='')
    if active in keys:
        keys[active] = ' aria-current="page"'
    return NAV.format(**keys)

def page(path, active, title, desc, body, extra_js=''):
    doc = f'''<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{esc(title)} | Rahman</title>
  <meta name="description" content="{esc(desc, quote=True)}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <a class="skip" href="#main">Skip to content</a>

{nav(active)}
  <main id="main">
{body}  </main>

  <footer class="foot">
    <p>&copy; <span id="year">2026</span> Rahman. Technology skills trainer.</p>
  </footer>

  <script src="/script.js"></script>
{extra_js}</body>
</html>
'''
    full = os.path.join(ROOT, path)
    os.makedirs(os.path.dirname(full), exist_ok=True)
    with open(full, 'w', encoding='utf-8') as f:
        f.write(doc)

group_name = dict(GROUPS)

# ---------------------------------------------------------------- courses.html
sections = ''
for gkey, gname in GROUPS:
    items = ''
    for c in COURSES:
        if c['group'] != gkey:
            continue
        items += f'''          <li>
            <a href="/courses/{c['slug']}.html">{esc(c['title'])}</a>
            <p>{esc(c['summary'])}</p>
          </li>
'''
    sections += f'''    <section class="block">
      <h2>{esc(gname)}</h2>
      <ul class="course-list">
{items}      </ul>
    </section>

'''
page('courses.html', 'courses', 'Courses',
     'Courses in networking, servers and cloud, cyber security, digital marketing, graphic design and web development.',
     f'''    <section class="page-head">
      <h1>Courses</h1>
      <p class="lead">Choose a course to see its full outline, what you will learn and how to register.</p>
    </section>

{sections}    <section class="block">
      <h2>Not sure where to start?</h2>
      <div class="split">
        <p>Tell me what you want to do, such as work in networking, run servers or build websites, and I will suggest a path.</p>
        <p><a class="btn" href="/contact.html">Ask a question</a></p>
      </div>
    </section>
''')

# --------------------------------------------------------- course detail pages
for c in COURSES:
    outcomes = ''.join(f'        <li>{esc(o)}</li>\n' for o in c['outcomes'])
    mods = ''
    for title, topics in c['modules']:
        tl = ''.join(f'            <li>{esc(t)}</li>\n' for t in topics)
        mods += f'''        <li>
          <h3>{esc(title)}</h3>
          <ul>
{tl}          </ul>
        </li>
'''
    body = f'''    <section class="page-head">
      <p class="crumb"><a class="link" href="/courses.html">All courses</a></p>
      <h1>{esc(c['title'])}</h1>
      <p class="lead">{esc(c['summary'])}</p>
      <p class="actions"><a class="btn" href="/contact.html?course={c['slug']}">Register for this course</a></p>
    </section>

    <section class="block">
      <h2>At a glance</h2>
      <dl class="facts">
        <div><dt>Subject</dt><dd>{esc(group_name[c['group']])}</dd></div>
        <div><dt>Level</dt><dd>{esc(c['level'])}</dd></div>
        <div><dt>Who it is for</dt><dd>{esc(c['who'])}</dd></div>
        <div><dt>Before you start</dt><dd>{esc(c['prereq'])}</dd></div>
        <div><dt>Certification</dt><dd>{esc(c['cert'])}</dd></div>
        <div><dt>Duration, fee and batch dates</dt><dd>Confirm these when you register. They are set by CloudBridge Technologies for each batch.</dd></div>
      </dl>
    </section>

    <section class="block">
      <h2>What you will be able to do</h2>
      <ul class="ticks">
{outcomes}      </ul>
    </section>

    <section class="block">
      <h2>Course outline</h2>
      <ol class="outline">
{mods}      </ol>
    </section>

    <section class="block">
      <h2>How the course runs</h2>
      <div class="split">
        <p>Every module includes hands-on practice, so you configure, build and fix things yourself instead of only watching. Exam and vendor programmes change over time, so check the vendor's website for the current exam code before you book.</p>
        <p><a class="btn" href="/contact.html?course={c['slug']}">Register for this course</a></p>
      </div>
    </section>
'''
    page(f"courses/{c['slug']}.html", 'courses', c['title'],
         c['summary'], body)

# ---------------------------------------------------------------- contact.html
opts = '        <option value="">Choose a course</option>\n'
for gkey, gname in GROUPS:
    opts += f'        <optgroup label="{esc(gname, quote=True)}">\n'
    for c in COURSES:
        if c['group'] == gkey:
            opts += f'          <option value="{c["slug"]}">{esc(c["title"])}</option>\n'
    opts += '        </optgroup>\n'
opts += '        <option value="not-sure">Not sure yet</option>\n'

page('contact.html', 'contact', 'Register or contact',
     'Register for a course or send a question to Rahman at CloudBridge Technologies.',
     f'''    <section class="page-head">
      <h1>Register or ask a question</h1>
      <p class="lead">Fill in the form and I will contact you about the next batch, the fee and how to join. Fields marked with an asterisk are required.</p>
    </section>

    <section class="block">
      <h2>Registration form</h2>
      <div>
        <p id="form-error" class="notice" role="alert" hidden></p>
        <form class="form" action="/register.php" method="post">
          <div class="field">
            <label for="name">Full name *</label>
            <input id="name" name="name" type="text" autocomplete="name" required maxlength="100">
          </div>
          <div class="field">
            <label for="phone">Phone or WhatsApp number *</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel">
          </div>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="120">
          </div>
          <div class="field">
            <label for="course">Course</label>
            <select id="course" name="course">
{opts}            </select>
          </div>
          <div class="field">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="5" maxlength="2000"></textarea>
          </div>
          <div class="trap" aria-hidden="true">
            <label for="website">Leave this field empty</label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
          </div>
          <input type="hidden" name="opened" id="opened" value="">
          <button class="btn" type="submit">Send registration</button>
        </form>
      </div>
    </section>

    <section class="block">
      <h2>Class details</h2>
      <div class="split">
        <p>Schedules, fees and enrolment for CloudBridge Technologies classes are also listed on the training site.</p>
        <p><a class="link" href="https://trainingcbt.com/">Visit trainingcbt.com</a></p>
      </div>
    </section>
''', '  <script src="/contact.js"></script>\n')

page('thanks.html', 'contact', 'Thank you',
     'Your registration was received.',
     '''    <section class="page-head">
      <h1>Thank you, your registration was received</h1>
      <p class="lead">I will contact you on the phone number or email you gave. If you need to add something, send the form again.</p>
      <p class="actions"><a class="btn" href="/courses.html">Back to courses</a><a class="link" href="/">Home</a></p>
    </section>
''')

page('404.html', '', 'Page not found',
     'This page could not be found.',
     '''    <section class="page-head">
      <h1>This page could not be found</h1>
      <p class="lead">The link may be old or mistyped. Try the courses list or go back to the home page.</p>
      <p class="actions"><a class="btn" href="/courses.html">See courses</a><a class="link" href="/">Home</a></p>
    </section>
''')

page('gallery.html', 'gallery', 'Gallery',
     'Photos from classes and training sessions.',
     '''    <section class="page-head">
      <h1>Gallery</h1>
      <p class="lead">Moments from classes, labs and training sessions.</p>
    </section>

    <section class="block">
      <h2>Photos</h2>
      <div>
        <p id="gallery-empty" class="empty">No photos yet. Photos from classes will appear here soon.</p>
        <ul id="gallery-grid" class="gallery" hidden></ul>
      </div>
    </section>
''', '  <script src="/gallery.js"></script>\n')

print('built', len(COURSES), 'courses')
