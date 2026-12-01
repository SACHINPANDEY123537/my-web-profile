# Sachin Pandey — Personal Brand Website

**Technology • Creativity • Business • Innovation**

A complete, production-ready personal website. Plain HTML, CSS and JavaScript —
**no build step, no npm install, no framework, no paid services.**

---

## What's inside

```
sachin-pandey-site/
├── index.html                     ← the whole website (all 13 sections)
├── styles.css                     ← design system + layout + responsive + print
├── script.js                      ← theme, nav, animations, canvas, contact form
├── cv.html                        ← printable / downloadable CV
├── favicon.svg                    ← custom "SP" favicon
├── robots.txt                     ← search engine rules
├── sitemap.xml                    ← SEO sitemap
├── _headers                       ← security + cache headers (Cloudflare)
├── README.md                      ← this file
└── assets/
    ├── profile-placeholder.svg    ← replace with your photo
    ├── project-expense.svg        ← project screenshot placeholders
    ├── project-savings.svg
    ├── project-travel.svg
    └── project-college.svg
```

### Sections on the page

1. **Home** — name, tagline, intro, 4 CTAs, animated canvas background, portrait
2. **About Me** — personality, interests, honest positioning
3. **Education** — BCSIT, Shubhashree College, Pokhara University
4. **Technology & Programming** — 7 skills with honest level labels
5. **Creative World** — 8 creative interests as animated tiles
6. **Business & Entrepreneurship** — 8 areas + tech×business statement
7. **Projects** — 4 cards with screenshot, tech, GitHub + demo links
8. **Experience & Teamwork** — fresher positioning, no fake employment
9. **Personal Interests** — 8 interests
10. **Languages** — Nepali, English, Hindi
11. **Contact** — email, phone, WhatsApp, 6 socials, working form
12. **CV** — printable one-pager with a Download-as-PDF button
13. **Footer** — your brand line + tagline

### Built-in features

- Dark / light mode with system-preference detection and memory
- Animated particle-network background (canvas, respects reduced motion)
- Scroll progress bar, sticky glass header, active-section nav highlighting
- Scroll-reveal animations, hover micro-interactions
- Mobile-first responsive down to 320px
- SEO: meta tags, Open Graph, Twitter cards, JSON-LD `Person` schema, sitemap, robots
- Accessibility: skip link, focus rings, ARIA labels, keyboard nav, reduced-motion support
- Security headers via `_headers`

---

## 1. Run it on your laptop

**Simplest way:** double-click `index.html`. It opens in your browser and works.

**Better way** (recommended — some browsers restrict features on `file://`):

```bash
cd sachin-pandey-site
python3 -m http.server 8080
```

Then open <http://localhost:8080>.

If you have Node.js instead:

```bash
npx serve .
```

> There is nothing to install and nothing to compile. Edit a file, refresh the
> browser, see the change.

---

## 2. Edit your personal details

Everything is in **`index.html`**, in plain text. Use Ctrl+F (Cmd+F) to find these:

| What to change | Search for |
|---|---|
| Page title | `<title>` |
| Search description | `name="description"` |
| Hero intro paragraph | `class="lede"` |
| Hero quick facts | `class="hero-facts"` |
| About paragraphs | `id="about"` |
| Skill levels | `class="level` |
| Project descriptions | `class="project-card` |
| Experience cards | `id="experience"` |
| Language proficiency | `id="languages"` |
| Footer text | `class="site-footer"` |

**Colours:** open `styles.css` and change the tokens at the very top:

```css
:root {
  --blue: #3b82f6;    /* electric blue accent */
  --purple: #8b5cf6;  /* subtle purple accent */
}
```

Change those two values and the entire site — buttons, gradients, glows, icons —
re-skins automatically.

**Your domain in the SEO tags:** replace every `https://your-domain.com.np/`
in `index.html`, `robots.txt` and `sitemap.xml` once you have your domain.

---

## 3. Add your profile picture

1. Save your photo as **`profile.jpg`** (square works best, ~800×800px, under 300 KB).
2. Put it in the `assets/` folder.
3. In `index.html`, find this line (around the hero section):

```html
<img src="assets/profile-placeholder.svg" alt="Portrait placeholder for Sachin Pandey" width="420" height="420" />
```

4. Change it to:

```html
<img src="assets/profile.jpg" alt="Sachin Pandey" width="420" height="420" />
```

The photo is displayed in a circular frame with a floating animation and orbiting
rings — no other changes needed.

**Project screenshots:** same idea. Replace `assets/project-expense.svg` etc. with
real screenshots (`project-expense.jpg`), and update the `src` in each
`.project-card`.

---

## 4. Add your social media URLs

Open `index.html` and search for **`sachinpandey`**. You'll find every social link
in two places: the Contact section and the footer. Your name is already filled in
as the placeholder handle — just swap in your real URLs when you have them.

| Platform | Currently | Replace with |
|---|---|---|
| Facebook | `https://facebook.com/sachinpandey` | your profile URL |
| Instagram | `https://instagram.com/sachinpandey` | your profile URL |
| LinkedIn | `https://linkedin.com/in/sachinpandey` | your profile URL |
| GitHub | `https://github.com/sachinpandey` | your profile URL |
| YouTube | `https://youtube.com/@sachinpandey` | your channel URL |
| TikTok | `https://tiktok.com/@sachinpandey` | your profile URL |
| Phone | `tel:+9779800000000` | `tel:+97798XXXXXXXX` |
| WhatsApp | `https://wa.me/9779800000000` | `https://wa.me/97798XXXXXXXX` |

**Important:** WhatsApp links use the international format with **no `+`, no
spaces, no dashes** — e.g. `https://wa.me/9779812345678`.

Once a link is real, you can also delete its `data-placeholder="..."` attribute —
that attribute is what dims the icon and shows the "placeholder" tooltip.

**Project links:** in each `.project-card`, replace the `href="#"` on the GitHub
and Live Demo links with your real repository and deployment URLs.

---

## 5. Make the contact form actually send

The form is wired to **Formspree** — free, no server, no credit card.

1. Go to <https://formspree.io> and create a free account.
2. Create a new form; it gives you an endpoint like
   `https://formspree.io/f/abcdwxyz`.
3. In `index.html`, find:

```html
action="https://formspree.io/f/YOUR_FORM_ID"
```

4. Replace `YOUR_FORM_ID` with your real ID.

That's it — the form now delivers messages to your email inbox.

**Until you do this**, the form is honest about it: it validates your input, then
opens the visitor's email app with the message pre-filled, and tells them so. It
never pretends to have sent something it didn't.

Free Formspree covers 50 submissions/month. Alternatives that work the same way:
**Basin**, **Getform**, **Web3Forms**.

---

## 6. The CV / Download button

`cv.html` is a print-optimised one-page CV built from the same information as the
site — no invented certificates, grades or employment.

- The **Download as PDF** button opens your browser's print dialog.
- Choose **Destination → Save as PDF**, then save.
- The print stylesheet handles A4 sizing, page breaks and colour.

To update it, edit `cv.html` directly. To change the CV filename, rename the file
and update the two `href="cv.html"` links in `index.html`.

---

## 7. Upload the website (free)

### Option A — Cloudflare (recommended, free, global CDN)

1. Sign in at <https://dash.cloudflare.com>.
2. Go to **Workers & Pages → Create application**.
3. Choose **Upload your static files** (or **Import a repository** if you keep the
   code on GitHub — then every push redeploys automatically).
4. Drag the **entire `sachin-pandey-site` folder** in.
5. Deploy. Your site is live at `https://<name>.<your-subdomain>.workers.dev`.

No build command, no output directory — this is already plain static files.

### Option B — Netlify (free)

1. Go to <https://app.netlify.com/drop>.
2. Drag the `sachin-pandey-site` folder onto the page.
3. Done — you get a live URL instantly.

For updates, drag the folder again, or connect a GitHub repo for automatic deploys.

### Option C — GitHub Pages (free)

1. Push the folder to a GitHub repository.
2. **Settings → Pages → Source: Deploy from a branch → `main` / `root`**.
3. Your site appears at `https://<username>.github.io/<repo>/`.

> Note: `_headers` only takes effect on Cloudflare. On Netlify, create a
> `_headers` file in the same format (Netlify supports it natively) or add headers
> in `netlify.toml`. On GitHub Pages, headers can't be customised.

---

## 8. Connect your .com.np domain

A `.com.np` domain must be registered through a Nepali registrar (`.np` domains are
administered by Mercantile Communications). Once you own the domain:

**Step 1 — Add the domain to Cloudflare**
1. In the Cloudflare dashboard, click **Add a domain**.
2. Enter `yourname.com.np` and select the **Free** plan.
3. Cloudflare gives you two nameservers, e.g. `ada.ns.cloudflare.com` and
   `bob.ns.cloudflare.com`.

**Step 2 — Point the domain at Cloudflare**
1. Log in to the registrar where you registered the `.com.np` domain.
2. Find the **nameserver / DNS settings** for the domain.
3. Replace the existing nameservers with the two Cloudflare gave you.
4. Save. Propagation usually takes a few minutes, up to 24 hours.

**Step 3 — Attach the domain to your site**
1. Open your site in **Workers & Pages**.
2. Go to the **Domains** (or **Custom domains**) tab.
3. Click **Add domain**, enter `yourname.com.np` (and `www.yourname.com.np`).
4. Cloudflare creates the DNS record for you — accept it.

**Step 4 — Update your SEO tags**
Replace `https://your-domain.com.np/` with your real domain in `index.html`,
`robots.txt` and `sitemap.xml`, then redeploy.

---

## 9. Activate HTTPS

**Nothing to do — it's automatic.** When your domain is on Cloudflare:

1. A free **Universal SSL** certificate is issued automatically (usually within
   minutes of the domain going active).
2. Go to **SSL/TLS → Overview** and set the mode to **Full (strict)**.
3. Go to **SSL/TLS → Edge Certificates** and turn on:
   - **Always Use HTTPS** — redirects all `http://` traffic to `https://`
   - **Automatic HTTPS Rewrites** — fixes mixed-content links
   - **HSTS** (optional, only after you're sure HTTPS works everywhere)

On Netlify, HTTPS is also automatic via Let's Encrypt — enable **Force HTTPS** in
**Domain settings**.

---

## Honest notes about this build

- **No invented content.** There are no fake certificates, grades, employers,
  achievements, testimonials or project links. Every unknown is a clearly marked
  placeholder.
- **Skill levels are self-assessments.** They're labelled *Comfortable*,
  *Developing* and *Learning* — deliberately not "expert". Adjust them in
  `index.html` if your own assessment differs.
- **Language proficiency** (Native / Fluent) is editable in `#languages`.
- **The contact form does not silently fail.** Until you add a Formspree ID it
  tells the visitor it's falling back to email.
- **Placeholder links are visibly marked** — dimmed icons and tooltips. Social
  handles use your name (`sachinpandey`) so nothing looks unfinished; swap in the
  real URLs whenever you're ready.

---

## Customisation cheat-sheet

| I want to… | Do this |
|---|---|
| Change the accent colour | `styles.css` → `--blue` / `--purple` |
| Change fonts | `styles.css` → `--font` |
| Add a new section | Copy any `<section class="section">` block in `index.html` |
| Add a project | Copy one `<article class="project-card">` block |
| Add a creative tile | Copy one `<article class="creative-tile">` and change `tile-1`…`tile-8` |
| Remove a section | Delete the `<section>` and its nav link |
| Change the favicon | Replace `favicon.svg` |
| Add analytics | Paste your snippet before `</body>` in `index.html` |
| Make the CV dark-mode | Not needed — it's print-optimised on purpose |

---

**Sachin Pandey | Technology • Creativity • Business • Innovation**
*Designed to Learn. Inspired to Create. Driven to Innovate.*
