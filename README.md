# rahmancbt.com

Personal site for Rahman, technology skills trainer. PHP pages with shared includes, no build step.

## Structure

- `index.php`, `about.php`, `courses.php`, `course.php`, `blog.php`, `post.php`, `gallery.php`, `contact.php`, `thanks.php`, `404.php` are the pages.
- `includes/` holds the shared header, footer and helper functions.
- `data/courses.json`, `data/groups.json`, `data/posts.json` hold the course catalogue and blog posts. Edit these to change content.
- `register.php` handles the registration form (emails the owner and saves to `registrations/` outside `public_html`).
- `img/` holds the artwork. `tools/make_assets.py` regenerates it.
- `gallery/` holds gallery photos. Upload an image there and it appears on the Gallery page. Delete the `demo-*.svg` files when real photos are added.

## Automatic deploy (cron)

A cPanel cron job pulls this repo every 5 minutes and runs `deploy.sh`, which copies the site into `public_html`:

```
*/5 * * * * cd /home/rahmancbt/repositories/rahmancbt && /usr/bin/git pull -q origin main && /bin/bash deploy.sh >/dev/null 2>&1
```
