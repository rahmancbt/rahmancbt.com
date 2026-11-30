# rahmancbt.com

Personal site for Rahman, technology skills trainer (networking, servers, cyber security, cloud, web development, digital marketing). Plain HTML, CSS and JavaScript, so it runs on any cPanel host with no build step.

## Files

- `index.html` is the single page.
- `style.css` holds all styling.
- `script.js` runs the traceroute reveal and sets the footer year.
- `.cpanel.yml` copies the site into `public_html` when cPanel Git Version Control deploys.

## Deploy with cPanel

1. In `.cpanel.yml`, replace `CPANEL_USERNAME` with the cPanel account username.
2. In cPanel, open Git Version Control and create the repository from this repo's clone URL.
3. Open Manage, then Pull or Deploy, then Deploy HEAD Commit.
