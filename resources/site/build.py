"""
Builds the project site (English and Nepali) into docs/, which GitHub Pages serves.

    python3 resources/site/build.py            # writes to docs/
    python3 resources/site/build.py some/dir   # writes somewhere else

Text lives in strings.py (landing pages) and guide.py (tax guide); layout lives here.
Styles, images and the logo are edited directly in docs/.
"""
import html, pathlib, sys
sys.path.insert(0, str(pathlib.Path(__file__).parent))
import strings, guide

OUT = pathlib.Path(sys.argv[1]) if len(sys.argv) > 1 else pathlib.Path(__file__).resolve().parents[2] / 'docs'
REPO = 'https://github.com/nirajbhusal/bijak'
SITE = 'https://nirajbhusal.github.io/bijak/'
PAGES = ['', 'features', 'compliance', 'demo', 'contribute', 'guide', 'about']
e = html.escape

ICON = {
    'coin': '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M9.5 10h4a1.5 1.5 0 0 1 0 3h-3a1.5 1.5 0 0 0 0 3h4"/>',
    'box': '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>',
    'lock': '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'bolt': '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
    'receipt': '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    'cal': '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
    'undo': '<path d="M9 7L4 12l5 5"/><path d="M4 12h10a5 5 0 0 1 0 10h-2"/>',
    'print': '<path d="M7 9V4h10v5"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M7 14h10v6H7z"/>',
    'chain': '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1"/><path d="M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>',
    'cloud': '<path d="M7 18a4 4 0 0 1 0-8 5 5 0 0 1 9.6-1.4A4.5 4.5 0 0 1 17 18z"/>',
    'table': '<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M4 10h16M4 14.5h16M10 5v14"/>',
    'globe': '<circle cx="12" cy="12" r="8"/><path d="M4 12h16M12 4c3 3 3 13 0 16M12 4c-3 3-3 13 0 16"/>',
    'shop': '<path d="M4 10l1.5-5h13L20 10M5 10v9h14v-9"/><path d="M4 10a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0A2.7 2.7 0 0 0 20 10M10 19v-5h4v5"/>',
    'db': '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v12c0 1.7 3.1 3 7 3s7-1.3 7-3V6M5 12c0 1.7 3.1 3 7 3s7-1.3 7-3"/>',
    'gov': '<path d="M3 9l9-5 9 5M5 9v9M9.5 9v9M14.5 9v9M19 9v9M3 20h18"/>',
    'x': '<path d="M6 6l12 12M18 6L6 18"/>',
    'save': '<path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
    'book': '<path d="M5 4h10a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h10M9 8h5"/>',
    'down': '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
    'check': '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'half': '<circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16z" fill="currentColor"/>',
    'dot': '<circle cx="12" cy="12" r="8"/>',
    'arrow': '<path d="M5 12h14M13 6l6 6-6 6"/>',
}


def icon(name, cls='ico'):
    return f'<svg class="{cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{ICON[name]}</svg>'


def depth(lang, page):
    return (1 if lang == 'ne' else 0) + (1 if page else 0)


def url(lang, page, to_lang, to_page, anchor=''):
    path = '../' * depth(lang, page) + ('ne/' if to_lang == 'ne' else '') + (to_page + '/' if to_page else '')
    return (path or './') + anchor


def cards(items, cls='card'):
    return '\n'.join(f'<div class="{cls}">{icon(i)}<h3>{t}</h3><p>{d}</p></div>' for i, t, d in items)


def shell(L, X, lang, page, title, desc, body):
    root = '../' * depth(lang, page)
    other = 'en' if lang == 'ne' else 'ne'
    nav = ''.join(
        f'<li><a href="{url(lang, page, lang, p)}"{" aria-current=\"page\"" if p == page else ""}>{X["nav"][p]}</a></li>' for p in PAGES)
    return f'''<!DOCTYPE html>
<html lang="{lang}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<meta name="description" content="{e(desc)}">
<meta property="og:title" content="{e(title)}">
<meta property="og:description" content="{e(desc)}">
<meta property="og:image" content="{SITE}img/dashboard.png">
<meta property="og:type" content="website">
<meta name="theme-color" content="#042f2e">
<link rel="icon" type="image/svg+xml" href="{root}logo.svg">
<link rel="stylesheet" href="{root}style.css">
<link rel="alternate" hreflang="ne" href="{SITE}ne/{page + '/' if page else ''}">
<link rel="alternate" hreflang="en" href="{SITE}{page + '/' if page else ''}">
</head>
<body>
<a class="skip" href="#main">{L['skip']}</a>
<header class="site">
  <div class="wrap">
    <a class="brand" href="{url(lang, page, lang, '')}"><img src="{root}logo.svg" width="32" height="32" alt=""><b lang="ne">बीजक</b> <span>Bijak</span></a>
    <div class="tools">
      <a class="lang" href="{url(lang, page, other, page)}" lang="{other}" hreflang="{other}">{L['other_name']}</a>
      <a class="gh" href="{REPO}">GitHub</a>
    </div>
    <nav class="main" aria-label="{L['nav_label']}"><ul>{nav}</ul></nav>
  </div>
</header>
<main id="main">
{body}
  <section class="cta">
    <div class="wrap">
      <h2>{L['final_h']}</h2>
      <p>{L['final_p']}</p>
      <div class="actions">
        <a class="btn light" href="{REPO}/issues">{L['cta_issue']}</a>
        <a class="btn outline" href="{url(lang, page, lang, 'contribute')}">{X['nav']['contribute']}</a>
      </div>
    </div>
  </section>
</main>
<footer>
  <div class="wrap">
    <span class="brand"><img src="{root}logo.svg" width="24" height="24" alt="">बीजक (Bijak) · AGPL-3.0-or-later</span>
    <span>{L['disclaimer']}</span>
    <a href="{REPO}">github.com/nirajbhusal/bijak</a>
  </div>
</footer>
</body>
</html>
'''


def page_hero(kicker, h1, lede):
    return f'''  <div class="hero slim">
    <div class="wrap">
      <p class="eyebrow">{kicker}</p>
      <h1>{h1}</h1>
      <p class="lede">{lede}</p>
    </div>
  </div>'''


def notice(L):
    return f'  <div class="notice"><div class="wrap"><p><strong>{L["notice_b"]}</strong> {L["notice"]}</p></div></div>'


def flow(X):
    steps = ''.join(
        f'<li class="{cls}"><span class="bubble">{icon(i, "ico-lg")}</span><h3>{t}</h3><p>{d}</p></li>'
        for cls, i, (t, d) in zip(['', '', '', 'gov'], ['shop', 'receipt', 'db', 'gov'], X['flow']))
    return f'<ol class="flow">{steps}</ol><p class="flow-note">{icon("cloud", "ico-sm")} {X["flow_note"]}</p>'


def counts(L):
    c = {'yes': 0, 'part': 0, 'no': 0}
    for _, s, _ in L['compliance']:
        c[s] += 1
    return c


def donut(L, X):
    c = counts(L)
    total = sum(c.values())
    r, circ, offset, arcs = 54, 2 * 3.14159265 * 54, 0, ''
    for key, colour in (('yes', '#0f766e'), ('part', '#f59e0b'), ('no', '#cbd5e1')):
        length = circ * c[key] / total
        arcs += f'<circle cx="70" cy="70" r="{r}" fill="none" stroke="{colour}" stroke-width="20" stroke-dasharray="{length:.2f} {circ - length:.2f}" stroke-dashoffset="{-offset:.2f}" transform="rotate(-90 70 70)"/>'
        offset += length
    legend = ''.join(f'<li><span class="sw {k}"></span><b>{c[k]}</b> {L["st_" + k]}</li>' for k in ('yes', 'part', 'no'))
    label = X['donut_label'].format(yes=c['yes'], part=c['part'], no=c['no'], total=total)
    return f'''<div class="donut-box">
        <svg class="donut" viewBox="0 0 140 140" role="img" aria-label="{e(label)}">{arcs}<text x="70" y="68" text-anchor="middle" class="big">{c['yes']}/{total}</text><text x="70" y="86" text-anchor="middle" class="small">{L['st_yes']}</text></svg>
        <div><h3>{X['donut_h']}</h3><ul class="legend">{legend}</ul><p class="note">{X['donut_note']}</p></div>
      </div>'''


def tiles(L):
    out = ''
    for (name, status, _), ic in zip(L['compliance'][:8], ['receipt', 'undo', 'receipt', 'coin', 'box', 'coin', 'book', 'table']):
        mark = {'yes': 'check', 'part': 'half', 'no': 'dot'}[status]
        out += f'<li class="tile {status}">{icon(ic)}<span class="name">{name}</span><span class="state">{icon(mark, "ico-sm")} {L["st_" + status]}</span></li>'
    return f'<ul class="tiles">{out}</ul>'


def teaser(lang, X):
    out = ''
    for p, ic in (('features', 'bolt'), ('compliance', 'gov'), ('demo', 'down'), ('guide', 'book'), ('contribute', 'globe')):
        t, d = X['teasers'][p]
        out += f'<a class="card link" href="{url(lang, "", lang, p)}">{icon(ic)}<h3>{t} {icon("arrow", "ico-sm")}</h3><p>{d}</p></a>'
    return out


def home(L, X, lang):
    root = '../' * depth(lang, '')
    chips = ''.join(f'<li>{c}</li>' for c in L['chips'])
    stats = ''.join(f'<li><b>{n}</b><span>{t}</span></li>' for n, t in X['stats'])
    steps = '\n'.join(f'<li><span class="num">{n}</span><h3>{t}</h3><p>{d}</p></li>' for n, (t, d) in enumerate(L['steps'], 1))
    return f'''  <div class="hero" id="top">
    <div class="wrap">
      <p class="eyebrow">{L['eyebrow']}</p>
      <h1>{L['h1']}</h1>
      <p class="lede">{L['lede']}</p>
      <div class="actions">
        <a class="btn primary" href="{url(lang, '', lang, 'demo')}">{L['cta_demo']}</a>
        <a class="btn ghost" href="{REPO}">{L['cta_code']}</a>
      </div>
      <ul class="chips" aria-label="{L['chips_label']}">{chips}</ul>
      <div class="hero-shot">
        <div class="bar" aria-hidden="true"><i></i><i></i><i></i></div>
        <img src="{root}img/dashboard.png" width="1650" height="1050" alt="{e(L['hero_alt'])}">
      </div>
    </div>
  </div>
{notice(L)}
  <div class="wrap"><ul class="stats">{stats}</ul></div>
  <section>
    <div class="wrap">
      <p class="kicker">{L['why_k']}</p>
      <h2>{L['why_h']}</h2>
      <p class="intro">{L['why_p']}</p>
      <div class="grid three">{cards(L['why'])}</div>
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{X['flow_k']}</p>
      <h2>{X['flow_h']}</h2>
      <p class="intro">{X['flow_p']}</p>
      {flow(X)}
    </div>
  </section>
  <section>
    <div class="wrap">
      <p class="kicker">{L['how_k']}</p>
      <h2>{L['how_h']}</h2>
      <ol class="steps">{steps}</ol>
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{X['more_k']}</p>
      <h2>{X['more_h']}</h2>
      <div class="grid three">{teaser(lang, X)}</div>
    </div>
  </section>'''


def features(L, X, lang):
    root = '../' * depth(lang, 'features')
    shots = '\n'.join(f'''<div class="feature-row">
        <div class="feature-text"><p class="kicker">{k}</p><h3>{t}</h3><p>{d}</p></div>
        <div class="shot"><img loading="lazy" src="{root}img/{img}" width="{w}" height="{h}" alt="{e(alt)}"></div>
      </div>''' for k, t, d, img, w, h, alt in L['shots'])
    locked = ''.join(f'<li>{icon(i, "ico-sm")}<span>{t}</span></li>' for i, t in zip(['x', 'x', 'x', 'x'], X['never']))
    always = ''.join(f'<li>{icon("check", "ico-sm")}<span>{t}</span></li>' for t in X['always'])
    return f'''{page_hero(L['works_k'], X['features_h1'], L['works_p'])}
  <section>
    <div class="wrap">
      <div class="grid three">{cards(L['works'] + X['works_more'], 'card flat')}</div>
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{X['guard_k']}</p>
      <h2>{X['guard_h']}</h2>
      <p class="intro">{X['guard_p']}</p>
      <div class="versus">
        <div class="card never"><h3>{X['never_h']}</h3><ul>{locked}</ul></div>
        <div class="card always"><h3>{X['always_h']}</h3><ul>{always}</ul></div>
      </div>
    </div>
  </section>
  <section>
    <div class="wrap">
      <p class="kicker">{L['screens_k']}</p>
      <h2>{L['screens_h']}</h2>
      {shots}
      {L['screens_note']}
    </div>
  </section>'''


def compliance(L, X, lang):
    cls = {'yes': 'ok', 'part': 'part', 'no': 'no'}
    rows = '\n'.join(f'<tr><th scope="row">{n}</th><td><span class="pill {cls[s]}">{L["st_" + s]}</span></td><td>{note}</td></tr>' for n, s, note in L['compliance'])
    return f'''{page_hero(L['comp_k'], L['comp_h'], L['comp_p'])}
{notice(L)}
  <section>
    <div class="wrap">
      {donut(L, X)}
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{X['eight_k']}</p>
      <h2>{X['eight_h']}</h2>
      <p class="intro">{X['eight_p']}</p>
      {tiles(L)}
    </div>
  </section>
  <section>
    <div class="wrap">
      <p class="kicker">{X['table_k']}</p>
      <h2>{X['table_h']}</h2>
      <div class="table-wrap" tabindex="0" role="region" aria-label="{e(X['table_h'])}">
        <table>
          <thead><tr><th scope="col">{L['th_req']}</th><th scope="col">{L['th_status']}</th><th scope="col">{L['th_note']}</th></tr></thead>
          <tbody>{rows}</tbody>
        </table>
      </div>
      <p class="note">{L['comp_note']}</p>
    </div>
  </section>'''


def demo(L, X, lang):
    return f'''{page_hero(L['demo_k'], L['demo_h'], L['demo_p'])}
  <section class="dark">
    <div class="wrap">
      <div class="demo">
        <div>
          <h2 class="h3">{L['docker_h']}</h2>
          <p class="note">{L['docker_p']}</p>
<pre tabindex="0" lang="en" aria-label="{e(L['docker_h'])}"><code>git clone {REPO}
cd bijak
APP_DEMO=true docker compose up -d</code></pre>
          <p class="note">{L['docker_after']}</p>
          <details>
            <summary>{L['manual_h']}</summary>
            <p class="note">{L['manual_p']}</p>
<pre tabindex="0" lang="en" aria-label="{e(L['manual_h'])}"><code>composer install
npm install &amp;&amp; npm run build
cp .env.example .env
php artisan key:generate
<span class="c"># set your PostgreSQL details (DB_*) in .env, then:</span>
php artisan migrate
php artisan bijak:demo
php artisan serve</code></pre>
          </details>
        </div>
        <div class="login-card">
          <h2 class="h3">{L['login_h']}</h2>
          <dl class="creds">
            <dt>{L['email']}</dt><dd lang="en">demo@bijak.test</dd>
            <dt>{L['password']}</dt><dd lang="en">bijak-demo</dd>
          </dl>
          <p class="note">{L['login_note']}</p>
        </div>
      </div>
    </div>
  </section>
  <section>
    <div class="wrap">
      <p class="kicker">{X['try_k']}</p>
      <h2>{X['try_h']}</h2>
      <ol class="steps">{''.join(f'<li><span class="num">{n}</span><h3>{t}</h3><p>{d}</p></li>' for n, (t, d) in enumerate(X['try'], 1))}</ol>
    </div>
  </section>'''


def contribute(L, X, lang):
    done = ''.join(f'<li>{x}</li>' for x in L['done'] + X['done_more'])
    todo = ''.join(f'<li>{x}</li>' for x in L['todo'])
    road = ''.join(f'<li class="{c}"><span class="when">{w}</span><h3>{t}</h3><p>{d}</p></li>' for c, (w, t, d) in zip(['past', 'past', 'past', 'now'], X['road']))
    return f'''{page_hero(L['con_k'], L['con_h'], L['con_p'])}
  <section>
    <div class="wrap">
      <div class="grid two">{cards(L['con'])}</div>
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{L['road_k']}</p>
      <h2>{L['road_h']}</h2>
      <ol class="road">{road}</ol>
      <div class="grid two">
        <div class="card"><h3>{L['done_h']}</h3><ul class="checks done">{done}</ul></div>
        <div class="card"><h3>{L['todo_h']}</h3><ul class="checks todo">{todo}</ul></div>
      </div>
    </div>
  </section>'''


def about(L, X, lang):
    A = X['about']
    facts = ''.join(f'<li><b>{n}</b><span>{t}</span></li>' for n, t in A['facts'])
    faq = ''.join(f'<details class="faq"><summary>{q}</summary><p>{a}</p></details>' for q, a in A['faq'])
    return f'''{page_hero(A['k'], A['h1'], A['lede'])}
  <section>
    <div class="wrap prose">
      <h2>{A['story_h']}</h2>
      {''.join(f'<p>{p}</p>' for p in A['story'])}
    </div>
  </section>
  <section class="alt">
    <div class="wrap">
      <p class="kicker">{A['values_k']}</p>
      <h2>{A['values_h']}</h2>
      <div class="grid four">{cards(A['values'])}</div>
    </div>
  </section>
  <section>
    <div class="wrap">
      <p class="kicker">{A['facts_k']}</p>
      <h2>{A['facts_h']}</h2>
      <ul class="stats flat">{facts}</ul>
    </div>
  </section>
  <section class="alt">
    <div class="wrap prose">
      <h2>{A['faq_h']}</h2>
      {faq}
    </div>
  </section>'''


def guide_page(G, lang):
    toc = ''.join(f'<li><a href="#{sid}">{t}</a></li>' for sid, t, _ in G['sections'])
    secs = ''.join(f'''
  <section id="{sid}"{' class="alt"' if n % 2 else ''}>
    <div class="wrap prose">
      <h2>{t}</h2>
{body.replace('{HOME}#compliance', url(lang, 'guide', lang, 'compliance'))}
    </div>
  </section>''' for n, (sid, t, body) in enumerate(G['sections']))
    return f'''{page_hero(G['eyebrow'], G['h1'], G['lede'])}
  <div class="notice"><div class="wrap"><p><strong>{G['warn_b']}</strong> {G['warn']}</p></div></div>
  <div class="wrap"><nav class="toc" aria-label="{G['toc']}"><ol>{toc}</ol></nav></div>{secs}'''


EXTRA = {
    'en': dict(
        nav={'': 'Home', 'features': 'Features', 'compliance': 'Compliance', 'demo': 'Demo', 'contribute': 'Contribute', 'guide': 'Tax guide', 'about': 'About'},
        stats=[('Rs 0', 'monthly fee, forever'), ('20', 'types of business supported'), ('13%', 'VAT worked out for you'), ('116', 'automated tests guarding the rules')],
        flow_k='How a bill travels', flow_h='From the counter to the tax office',
        flow_p='Every bill follows the same four steps, whether the internet is up or not.',
        flow=[('At the counter', 'The shopkeeper types the items; VAT and the total are worked out.'),
              ('Bill issued', 'It gets the next number for the fiscal year and is printed.'),
              ('Locked on record', 'The database freezes it and adds it to the activity log.'),
              ('Reported to the IRD', 'The details go to the central billing system automatically.')],
        flow_note='No internet? The bill is still issued and printed. It waits in a queue and is sent when the connection returns.',
        more_k='Explore', more_h='Find what you came for',
        teasers={'features': ('Features', 'Everything Bijak does today, with screenshots.'),
                 'compliance': ('Compliance', 'A clause-by-clause check against the IRD procedure.'),
                 'demo': ('Demo', 'Run a sample cafe on your own computer in five minutes.'),
                 'guide': ('Tax guide', "PAN, VAT, do's and don'ts, and the bill prize scheme."),
                 'contribute': ('Contribute', 'What is built, what is next, and how to help.')},
        features_h1='Everything a shop counter needs, <em>built around the rules</em>',
        works_more=[('x', 'Cancel a bill properly', 'A wrong bill is cancelled with a reason and stays on record, reversed by a credit note.'),
                    ('save', 'Backups built in', 'One press or every night. A backup restores into a fresh install and is checked for tampering.'),
                    ('down', 'Export anything', 'Every report downloads as CSV, Excel, XML or PDF.'),
                    ('book', 'Manual inside the app', 'A printable user manual sits behind the Help link.'),
                    ('lock', 'Optional blockchain proof', 'Switched off by default. When on, a fingerprint of each bill is sealed on the Solana blockchain so a later change shows. Only hashes are sent.')],
        guard_k='The safety net', guard_h='What the database will never allow',
        guard_p='These rules are written into the database itself, so they hold even if the application has a bug or someone opens the database directly.',
        never_h='Never possible', never=['Editing a bill after it is issued', 'Deleting a bill or a credit note', 'Skipping or reusing a bill number', 'Changing the activity log or undoing a cancellation'],
        always_h='Always recorded', always=['Who issued each bill, and when', 'Every print, with its copy number', 'Every return and cancellation, with the reason', 'Every login, backup and delivery to the IRD'],
        donut_h='The whole checklist at a glance', donut_label='{yes} of {total} requirements built, {part} partly built, {no} not yet built',
        donut_note='Counted across every row of the table below: the eight functions in the new draft plus the standards of the 2074 procedure.',
        eight_k='The new draft', eight_h='The eight functions billing software must have',
        eight_p='The revised procedure names these eight. All eight are built.',
        table_k='Clause by clause', table_h='The full checklist',
        try_k='Once it is running', try_h='Three things to try in the demo',
        try_=None,
        done_more=['Bill cancellation, backups, exports and a user manual', 'Debit notes, payments received and made, purchases and the purchase book', 'TDS certificates and delivery challans', 'Saved items and customers, users and roles, receipt-printer layout', 'User manual in Nepali', 'Stock tracking, Nepali screens, Nepali text in PDFs, UBL export, installer script'],
        road=[('Done', 'The compliance core', 'Invoices, credit notes, locked records, gapless numbers and the activity log.'),
              ('Done', 'The 2074 standards', 'Reports, exports, cancellation, backups and the user manual.'),
              ('Done', 'All eight functions', 'Debit notes, payments, purchases, TDS certificates and challans, plus users and saved lists.'),
              ('Next', 'Testing with the IRD and listing', 'A run on the IRD test server, then the listing application.')],
    ),
    'ne': dict(
        nav={'': 'गृहपृष्ठ', 'features': 'सुविधा', 'compliance': 'नियम पालना', 'demo': 'डेमो', 'contribute': 'योगदान', 'guide': 'कर मार्गदर्शन', 'about': 'हाम्रो बारेमा'},
        stats=[('रु ०', 'मासिक शुल्क, सधैँका लागि'), ('२०', 'किसिमका व्यवसायका लागि'), ('१३%', 'भ्याट आफैँ हिसाब हुन्छ'), ('११६', 'स्वचालित परीक्षणले नियम जाँच्छन्')],
        flow_k='बिलको यात्रा', flow_h='काउन्टरदेखि कर कार्यालयसम्म',
        flow_p='इन्टरनेट भए पनि नभए पनि हरेक बिल यिनै चार चरण पार गर्छ।',
        flow=[('काउन्टरमा', 'पसलेले सामान टाइप गर्छन्; भ्याट र जम्मा रकम आफैँ हिसाब हुन्छ।'),
              ('बिल जारी', 'आर्थिक वर्षको अर्को नम्बर पाउँछ र प्रिन्ट हुन्छ।'),
              ('रेकर्डमा लक', 'डाटाबेसले यसलाई फेर्न नमिल्ने बनाउँछ र गतिविधि लगमा थप्छ।'),
              ('विभागमा विवरण', 'विवरण स्वचालित रूपमा केन्द्रीय बीजक प्रणालीमा पुग्छ।')],
        flow_note='इन्टरनेट छैन? बिल तैपनि जारी र प्रिन्ट हुन्छ। यो लाइनमा बस्छ र इन्टरनेट आएपछि पठाइन्छ।',
        more_k='थप हेर्नुहोस्', more_h='तपाईंले खोजेको कुरा यहाँ छ',
        teasers={'features': ('सुविधा', 'बीजकले अहिले गर्ने सबै काम, स्क्रिनसहित।'),
                 'compliance': ('नियम पालना', 'विभागको कार्यविधिसँग दफा-दफा भिडाइएको।'),
                 'demo': ('डेमो', 'पाँच मिनेटमा आफ्नै कम्प्युटरमा नमुना क्याफे चलाउनुहोस्।'),
                 'guide': ('कर मार्गदर्शन', 'PAN, भ्याट, गर्नुपर्ने र गर्न नहुने, र बिल पुरस्कार योजना।'),
                 'contribute': ('योगदान', 'के बन्यो, अब के बन्छ, र कसरी सघाउने।')},
        features_h1='पसलको काउन्टरलाई चाहिने सबै कुरा, <em>नियमलाई आधार मानेर</em>',
        works_more=[('x', 'बिल विधिवत् रद्द', 'गलत बिल कारण जनाएर रद्द हुन्छ, रेकर्डमै रहन्छ, र क्रेडिट नोटले उल्ट्याउँछ।'),
                    ('save', 'ब्याकअप सँगै', 'एक थिचाइमा वा हरेक राति। ब्याकअप नयाँ इन्स्टलमा फर्काउन मिल्छ र छेडछाड जाँचिन्छ।'),
                    ('down', 'जे पनि निर्यात', 'हरेक प्रतिवेदन CSV, Excel, XML वा PDF मा डाउनलोड हुन्छ।'),
                    ('book', 'सफ्टवेयरभित्रै निर्देशिका', 'हेल्प लिंकमा छाप्न मिल्ने प्रयोगकर्ता निर्देशिका छ।'),
                    ('lock', 'ऐच्छिक ब्लकचेन प्रमाण', 'सुरुमा बन्द हुन्छ। खोलेपछि हरेक बिलको फिंगरप्रिन्ट सोलाना ब्लकचेनमा छाप लाग्छ, र पछि फेरिएमा देखिन्छ। ह्यास मात्र पठाइन्छ।')],
        guard_k='सुरक्षा कवच', guard_h='डाटाबेसले कहिल्यै नदिने कुरा',
        guard_p='यी नियम डाटाबेसमै लेखिएका छन्। त्यसैले एप्लिकेसनमा त्रुटि भए पनि वा कसैले डाटाबेस सिधै खोले पनि यी कायम रहन्छन्।',
        never_h='कहिल्यै सम्भव छैन', never=['जारी भइसकेको बिल सच्याउन', 'बिल वा क्रेडिट नोट मेटाउन', 'बिल नम्बर छुटाउन वा दोहोर्‍याउन', 'गतिविधि लग फेर्न वा रद्द गरिएको बिल फर्काउन'],
        always_h='सधैँ रेकर्ड हुन्छ', always=['हरेक बिल कसले र कहिले जारी गर्‍यो', 'हरेक प्रिन्ट, प्रतिलिपि नम्बरसहित', 'हरेक फिर्ता र रद्द, कारणसहित', 'हरेक लगइन, ब्याकअप र विभागमा पठाएको विवरण'],
        donut_h='सम्पूर्ण सूची एकै नजरमा', donut_label='{total} मध्ये {yes} आवश्यकता बनिसकेका, {part} आंशिक, {no} बाँकी',
        donut_note='तलको तालिकाका सबै लहर गनिएका छन्: नयाँ मस्यौदाका आठ काम र २०७४ को कार्यविधिका मापदण्ड।',
        eight_k='नयाँ मस्यौदा', eight_h='बिलिङ सफ्टवेयरमा हुनुपर्ने आठ काम',
        eight_p='परिमार्जित कार्यविधिले यी आठ काम तोकेको छ। आठै वटा बनिसकेका छन्।',
        table_k='दफा-दफा', table_h='पूरा सूची',
        try_k='चलेपछि', try_h='डेमोमा गरेर हेर्ने तीन कुरा',
        done_more=['बिल रद्द, ब्याकअप, निर्यात र प्रयोगकर्ता निर्देशिका', 'डेबिट नोट, भुक्तानी प्राप्ति र भुक्तानी, खरिद र खरिद खाता', 'करकट्टी प्रमाणपत्र र चलान', 'सामान र ग्राहकको सूची, प्रयोगकर्ता र भूमिका, रसिद प्रिन्टरको ढाँचा', 'नेपालीमा प्रयोगकर्ता निर्देशिका', 'मौज्दातको हिसाब, नेपाली स्क्रिन, PDF मा नेपाली अक्षर, UBL निर्यात, इन्स्टलर स्क्रिप्ट'],
        road=[('सकियो', 'नियम पालनाको जग', 'बीजक, क्रेडिट नोट, फेर्न नमिल्ने रेकर्ड, नछुट्ने नम्बर र गतिविधि लग।'),
              ('सकियो', '२०७४ का मापदण्ड', 'प्रतिवेदन, निर्यात, बिल रद्द, ब्याकअप र प्रयोगकर्ता निर्देशिका।'),
              ('सकियो', 'आठै वटा काम', 'डेबिट नोट, भुक्तानी, खरिद, करकट्टी प्रमाणपत्र र चलान, साथै प्रयोगकर्ता र सूची।'),
              ('अब', 'विभागसँग परीक्षण र सूचीकरण', 'विभागको परीक्षण सर्भरमा चलाउने, अनि सूचीकरणको निवेदन।')],
    ),
}
EXTRA['en']['try'] = [('Issue a bill', 'Press “+ New bill”, add two items and watch the VAT and total update.'),
                      ('Print it twice', 'The second print is marked “Copy of Original (1)”.'),
                      ('Try to break the rules', 'Return more than was sold, or cancel a bill twice. Bijak refuses.')]
EXTRA['ne']['try'] = [('बिल काट्नुहोस्', '“+ New bill” थिच्नुहोस्, दुई सामान थप्नुहोस् र भ्याट तथा जम्मा रकम फेरिएको हेर्नुहोस्।'),
                      ('दुई पटक प्रिन्ट गर्नुहोस्', 'दोस्रो प्रिन्टमा “Copy of Original (1)” लेखिन्छ।'),
                      ('नियम तोड्न खोज्नुहोस्', 'बेचेको भन्दा बढी फिर्ता गर्नुहोस् वा एउटै बिल दुई पटक रद्द गर्नुहोस्। बीजकले मान्दैन।')]

EXTRA['en']['about'] = dict(
    k='About', h1='A billing tool that belongs to <em>the shops that use it</em>',
    lede='Bijak is a free, open-source e-billing project from Nepal. Nobody sells it, and nobody can take it away from the people who run it.',
    story_h='Why Bijak exists',
    story=['Nepal’s tax rules ask more and more businesses to issue bills from software that the Inland Revenue Department has listed, and to report those bills to its central system. For a large company that is a line in the budget. For a kirana shop, a tea stall or a small pharmacy, a yearly software fee is one more cost of simply following the law.',
           'Bijak started in 2026 to remove that cost. बीजक is the Nepali word for an invoice, and the project is exactly that: the invoice, the records behind it and the reports the tax office asks for, built in the open so anyone can read how it works, run it on their own computer and improve it.',
           'It is maintained by <a href="https://github.com/nirajbhusal">Niraj Bhusal</a>, a developer in Nepal, with help from anyone who wants to contribute. It is not a company, it has no investors, and it is not connected to the Inland Revenue Department.'],
    values_k='What we hold to', values_h='Four promises',
    values=[('coin', 'Free, and it stays free', 'The AGPL-3.0 licence means the code, and every improved version of it that someone offers as a service, stays open.'),
            ('lock', 'The rules come first', 'Bills that cannot be edited, numbers that cannot skip and a log that cannot be rewritten are enforced by the database, not by good intentions.'),
            ('box', 'Your records are yours', 'Bijak runs on your computer or your server. There is no account with us and we never see your data.'),
            ('check', 'Honest about what works', 'The compliance page says “built” only for things that are working and tested, and it lists what is missing.')],
    facts_k='The project today', facts_h='Bijak in numbers',
    facts=[('8 of 8', 'required billing functions built'), ('116', 'automated tests'), ('2', 'languages on this site'), ('0', 'businesses using it for real bills yet')],
    faq_h='Common questions',
    faq=[('Can I use Bijak for my real bills today?', 'Not yet. Software must be listed by the Inland Revenue Department before its bills count, and Bijak has not been listed. You can try it with the demo.'),
         ('Who pays for it?', 'Nobody. It is built in spare time. If you run it yourself, your only cost is the computer or hosting.'),
         ('Is Bijak part of the government?', 'No. It is an independent community project. It follows the published e-billing procedure but has no official status.'),
         ('How can I help?', 'Test it and report problems, check the tax rules if you are an accountant, improve the Nepali wording, or write code. The Contribute page explains how.'),
         ('How do I get in touch?', f'Open an issue on <a href="{REPO}/issues">GitHub</a>. That keeps questions and answers public for the next person.')],
)
EXTRA['ne']['about'] = dict(
    k='हाम्रो बारेमा', h1='प्रयोग गर्ने <em>पसलकै आफ्नो</em> बिलिङ सफ्टवेयर',
    lede='बीजक नेपालमा बनेको निःशुल्क र खुला स्रोतको विद्युतीय बिलिङ परियोजना हो। यसलाई कसैले बेच्दैन, र चलाउनेबाट कसैले खोस्न सक्दैन।',
    story_h='बीजक किन बन्यो',
    story=['नेपालको कर नियमले झन् धेरै व्यवसायलाई आन्तरिक राजस्व विभागमा सूचीकृत सफ्टवेयरबाट बिल जारी गर्न र ती बिलको विवरण केन्द्रीय प्रणालीमा पठाउन भन्छ। ठूलो कम्पनीका लागि यो बजेटको एउटा शीर्षक मात्र हो। किराना पसल, चिया पसल वा सानो फार्मेसीका लागि भने वार्षिक सफ्टवेयर शुल्क कानुन पालना गर्नकै लागि थपिएको खर्च हो।',
           'त्यही खर्च हटाउन २०२६ मा बीजक सुरु भयो। बीजक भनेकै बिल हो, र यो परियोजना पनि त्यही हो: बिल, त्यसका रेकर्ड र कर कार्यालयले माग्ने प्रतिवेदन। यो खुला रूपमा बनेको छ, त्यसैले जो कोहीले यसले कसरी काम गर्छ भनेर पढ्न, आफ्नै कम्प्युटरमा चलाउन र सुधार्न सक्छ।',
           'यसको रेखदेख नेपालका डेभलपर <a href="https://github.com/nirajbhusal">निरज भुसाल</a>ले गर्छन्, र योगदान गर्न चाहने जो कोहीको सहयोग लिइन्छ। यो कम्पनी होइन, यसमा लगानीकर्ता छैनन्, र यो आन्तरिक राजस्व विभागसँग आबद्ध छैन।'],
    values_k='हाम्रा आधार', values_h='चार प्रतिबद्धता',
    values=[('coin', 'निःशुल्क, र सधैँ निःशुल्क', 'AGPL-3.0 इजाजतपत्रका कारण यो कोड, र कसैले सेवाका रूपमा दिने यसको सुधारिएको संस्करण पनि, खुला नै रहन्छ।'),
            ('lock', 'नियम पहिले', 'सच्याउन नमिल्ने बिल, नछुट्ने नम्बर र फेर्न नमिल्ने लग डाटाबेसले नै लागू गर्छ।'),
            ('box', 'रेकर्ड तपाईंकै', 'बीजक तपाईंकै कम्प्युटर वा सर्भरमा चल्छ। हामीसँग खाता खोल्नु पर्दैन र तपाईंको डाटा हामी कहिल्यै देख्दैनौँ।'),
            ('check', 'के चल्छ भन्नेमा इमानदार', 'नियम पालना पृष्ठमा चलेको र परीक्षण भएको कुरालाई मात्र “बनेको” भनिएको छ, र के बाँकी छ त्यो पनि लेखिएको छ।')],
    facts_k='अहिलेको अवस्था', facts_h='अङ्कमा बीजक',
    facts=[('८ मध्ये ८', 'अनिवार्य बिलिङ काम बनिसकेका'), ('११६', 'स्वचालित परीक्षण'), ('२', 'भाषामा यो साइट'), ('०', 'व्यवसायले अहिलेसम्म वास्तविक बिलमा प्रयोग गरेका')],
    faq_h='धेरै सोधिने प्रश्न',
    faq=[('के म आजै बीजकबाट वास्तविक बिल काट्न सक्छु?', 'अहिले सक्नुहुन्न। बिल मान्य हुन सफ्टवेयर आन्तरिक राजस्व विभागमा सूचीकृत हुनुपर्छ, र बीजक सूचीकृत भएको छैन। डेमोबाट चलाएर हेर्न सक्नुहुन्छ।'),
         ('यसको खर्च कसले बेहोर्छ?', 'कसैले पनि होइन। यो फुर्सदको समयमा बनेको हो। आफैँ चलाउँदा कम्प्युटर वा होस्टिङको खर्च मात्र लाग्छ।'),
         ('के बीजक सरकारको हो?', 'होइन। यो स्वतन्त्र सामुदायिक परियोजना हो। यसले प्रकाशित विद्युतीय बिलिङ कार्यविधि पछ्याउँछ तर यसको कुनै आधिकारिक हैसियत छैन।'),
         ('म कसरी सघाउन सक्छु?', 'चलाएर समस्या बताउनुहोस्, लेखापाल हुनुहुन्छ भने कर नियम जाँच्नुहोस्, नेपाली शब्द सुधार्नुहोस्, वा कोड लेख्नुहोस्। योगदान पृष्ठमा तरिका छ।'),
         ('सम्पर्क कसरी गर्ने?', f'<a href="{REPO}/issues">GitHub</a> मा issue खोल्नुहोस्। यसले प्रश्न र उत्तर अरूका लागि पनि सार्वजनिक राख्छ।')],
)

for lang, L, G in (('en', strings.EN, guide.en()), ('ne', strings.NE, guide.ne())):
    X = EXTRA[lang]
    brand = 'Bijak (बीजक)' if lang == 'en' else 'बीजक (Bijak)'
    bodies = {
        '': (L['title'], L['desc'], home(L, X, lang)),
        'features': (f"{X['nav']['features']} — {brand}", L['works_p'], features(L, X, lang)),
        'compliance': (f"{X['nav']['compliance']} — {brand}", L['comp_p'], compliance(L, X, lang)),
        'demo': (f"{X['nav']['demo']} — {brand}", L['demo_p'], demo(L, X, lang)),
        'contribute': (f"{X['nav']['contribute']} — {brand}", L['con_p'], contribute(L, X, lang)),
        'guide': (G['title'], G['desc'], guide_page(G, lang)),
        'about': (f"{X['nav']['about']} — {brand}", X['about']['lede'], about(L, X, lang)),
    }
    for page, (title, desc, body) in bodies.items():
        folder = OUT / ('ne' if lang == 'ne' else '') / page
        folder.mkdir(parents=True, exist_ok=True)
        (folder / 'index.html').write_text(shell(L, X, lang, page, title, desc, body), encoding='utf-8')
print('built', len(PAGES) * 2, 'pages')
