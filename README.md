# rahmancbt.com

Personal site for Rahman, technology skills trainer (networking, servers, cyber security, cloud, web development, digital marketing). Plain HTML, CSS and JavaScript, so it runs on any cPanel host with no build step.

## Files

- `index.html` is the single page.
- `style.css` holds all styling.
- `about.html`, `courses.html`, `blog.html`, `gallery.html` and `blog/` hold the inner pages.
- `gallery.js` lists the gallery photos; image files go in `gallery/`.
- `script.js` runs the traceroute reveal and sets the footer year.
- `.cpanel.yml` copies the site into `public_html` when cPanel Git Version Control deploys.

## Deploy with cPanel

1. `.cpanel.yml` copies the site files into the account's `public_html` folder.
2. In cPanel, open Git Version Control and create the repository from this repo's clone URL.
3. Open Manage, then Pull or Deploy, then Deploy HEAD Commit.

## Automatic deploy (cron)

A cPanel cron job pulls this repo every 5 minutes and runs `deploy.sh`, which copies the site into `public_html`:

```
*/5 * * * * cd /home/rahmancbt/repositories/rahmancbt && /usr/bin/git pull -q origin main && /bin/bash deploy.sh >/dev/null 2>&1
```
