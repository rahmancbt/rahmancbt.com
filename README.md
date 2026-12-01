# rahmancbt.com

Personal site for Rahman, technology skills trainer (networking, servers, cyber security, cloud, web development, digital marketing). Built in PHP, so it runs on any cPanel host with no build step.

## Where to change things

| What | File |
| --- | --- |
| Phone, WhatsApp, email, address, social links | `inc/config.php` |
| Home page slider (pictures, titles, buttons) | `inc/slides.php` |
| Courses (titles, outlines, outcomes) | `inc/courses.php` |
| Blog posts | `inc/posts.php` |
| Pictures for each subject or course | `inc/config.php` (`$GROUP_IMAGES`, `$COURSE_IMAGES`) |
| Design (colours, fonts, layout) | `assets/css/style.css` |

Fields left empty in `inc/config.php` (for example `phone` or `whatsapp`) are hidden on the site. Setting `whatsapp` also shows a floating WhatsApp button.

## Pictures

The pictures in `images/demo/` are demo illustrations. To use real photos, upload a photo with the same name (or any name, and update the path in `inc/config.php` or `inc/slides.php`). Wide photos (16:9) work best.

Gallery: upload `.jpg`, `.png` or `.webp` photos to the `gallery/` folder on the server. They appear on the Gallery page automatically, newest first, and replace the demo pictures. The file name becomes the caption, so `ccna-lab-day.jpg` shows as "ccna lab day".

## Pages and addresses

`.htaccess` gives clean addresses: `/about`, `/courses`, `/courses/cisco-ccna`, `/blog`, `/blog/read-a-traceroute`, `/gallery`, `/contact`. Old `.html` addresses redirect to the new ones.

- `index.php` home page with slider
- `about.php`, `courses.php`, `course.php` (one template for every course), `blog.php`, `post.php`, `gallery.php`, `contact.php`, `thanks.php`, `404.php`
- `inc/layout.php` shared header, footer, menu and helpers
- `register.php` receives the registration form, saves it to `registrations/registrations.csv` outside `public_html` and emails `rahman@rahmancbt.com`

## Blog posts

Each post is one file in `inc/posts/` (the file name becomes the address, e.g. `/blog/ccna-lab-01-basic-device-setup-ssh`).
Copy an existing file, change the title, category (`cat`), date, summary and body, and it appears on the blog automatically.
Categories are listed in `inc/posts.php`.

Commands that type themselves out are written inside a terminal block:

```
[[term title="R1 - basic setup"]]
R1(config)# hostname R1
lines without a prompt are shown as output
[[/term]]
```

Lab diagrams are drawn by `tools/make_blog_images.py` (run `python3 tools/make_blog_images.py`) into `images/blog/`.
You can also replace any diagram with a real photo and point the post's `image` at it.

## Preview locally

```
php -S localhost:8000 tools/dev-router.php
```

## Deploy with cPanel

`.cpanel.yml` runs `deploy.sh`, which copies the site into `public_html` and removes the old static `.html` pages.

A cPanel cron job can pull and deploy every 5 minutes:

```
*/5 * * * * cd /home/rahmancbt/repositories/rahmancbt && /usr/bin/git pull -q origin main && /bin/bash deploy.sh >/dev/null 2>&1
```
