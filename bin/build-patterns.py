#!/usr/bin/env python3
"""
Generates the Guru Base content patterns (theme/guru-base/patterns/*.php).

Block markup must match exactly what the block editor's save() functions output,
otherwise users see "This block contains unexpected content". Generating the
markup from a handful of helpers keeps it consistent. Re-run after editing:

    python3 bin/build-patterns.py
"""
import json
import os

ROOT = os.path.join(os.path.dirname(__file__), '..', 'theme', 'guru-base', 'patterns')


def t(text):
    """Translatable, escaped text."""
    return "<?php esc_html_e( '%s', 'guru-base' ); ?>" % text.replace("'", "\\'")


def ta(text):
    """Translatable, attribute-escaped text."""
    return "<?php esc_attr_e( '%s', 'guru-base' ); ?>" % text.replace("'", "\\'")


def url(path):
    return "<?php echo esc_url( home_url( '%s' ) ); ?>" % path


def img_url(name):
    return "<?php echo esc_url( get_template_directory_uri() . '/assets/images/%s' ); ?>" % name


def attrs(d):
    return (' ' + json.dumps(d, separators=(',', ':'))) if d else ''


def sp(slug):
    return 'var:preset|spacing|%s' % slug


def spcss(slug):
    return 'var(--wp--preset--spacing--%s)' % slug


def section(inner, bg=None, text=None, gradient=None, pad='60', align='full'):
    a = {}
    if align:
        a['align'] = align
    if bg:
        a['backgroundColor'] = bg
    if text:
        a['textColor'] = text
    if gradient:
        a['gradient'] = gradient
    a['style'] = {'spacing': {'padding': {'top': sp(pad), 'bottom': sp(pad)}}}
    a['layout'] = {'type': 'constrained'}
    classes = ['wp-block-group']
    if align:
        classes.append('align' + align)
    if text:
        classes.append('has-%s-color' % text)
    if gradient:
        classes.append('has-%s-gradient-background' % gradient)
    if bg:
        classes.append('has-%s-background-color' % bg)
    if text:
        classes.append('has-text-color')
    if bg or gradient:
        classes.append('has-background')
    style = 'padding-top:%s;padding-bottom:%s' % (spcss(pad), spcss(pad))
    return '<!-- wp:group%s -->\n<div class="%s" style="%s">%s</div>\n<!-- /wp:group -->' % (
        attrs(a), ' '.join(classes), style, inner)


def group(inner, layout=None, align=None, class_name=None, gap=None):
    a = {}
    if align:
        a['align'] = align
    if class_name:
        a['className'] = class_name
    if gap:
        a['style'] = {'spacing': {'blockGap': sp(gap)}}
    a['layout'] = layout or {'type': 'constrained'}
    classes = ['wp-block-group']
    if align:
        classes.append('align' + align)
    if class_name:
        classes.append(class_name)
    return '<!-- wp:group%s -->\n<div class="%s">%s</div>\n<!-- /wp:group -->' % (attrs(a), ' '.join(classes), inner)


def heading(text, level=2, align=None, size=None, wide=False):
    a = {}
    if align:
        a['textAlign'] = align
    if level != 2:
        a['level'] = level
    if wide:
        a['align'] = 'wide'
    if size:
        a['fontSize'] = size
    classes = ['wp-block-heading']
    if align:
        classes.append('has-text-align-' + align)
    if wide:
        classes.append('alignwide')
    if size:
        classes.append('has-%s-font-size' % size)
    return '<!-- wp:heading%s -->\n<h%d class="%s">%s</h%d>\n<!-- /wp:heading -->' % (
        attrs(a), level, ' '.join(classes), text, level)


def para(text, align=None, size=None, color=None):
    a = {}
    if align:
        a['align'] = align
    if color:
        a['textColor'] = color
    if size:
        a['fontSize'] = size
    classes = []
    if align:
        classes.append('has-text-align-' + align)
    if color:
        classes.append('has-%s-color' % color)
        classes.append('has-text-color')
    if size:
        classes.append('has-%s-font-size' % size)
    cls = (' class="%s"' % ' '.join(classes)) if classes else ''
    return '<!-- wp:paragraph%s -->\n<p%s>%s</p>\n<!-- /wp:paragraph -->' % (attrs(a), cls, text)


def buttons(items, justify=None):
    a = {'layout': {'type': 'flex', 'justifyContent': justify}} if justify else {}
    inner = []
    for label, href, outline in items:
        ba = {'className': 'is-style-outline'} if outline else {}
        cls = 'wp-block-button is-style-outline' if outline else 'wp-block-button'
        inner.append('<!-- wp:button%s -->\n<div class="%s"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>\n<!-- /wp:button -->' % (
            attrs(ba), cls, href, label))
    return '<!-- wp:buttons%s -->\n<div class="wp-block-buttons">%s</div>\n<!-- /wp:buttons -->' % (attrs(a), '\n\n'.join(inner))


def columns(cols, align='wide', valign=None, gap=None):
    a = {}
    if valign:
        a['verticalAlignment'] = valign
    if align:
        a['align'] = align
    if gap:
        a['style'] = {'spacing': {'blockGap': {'top': sp(gap), 'left': sp(gap)}}}
    classes = ['wp-block-columns']
    if valign:
        classes.append('are-vertically-aligned-' + valign)
    if align:
        classes.append('align' + align)
    return '<!-- wp:columns%s -->\n<div class="%s">%s</div>\n<!-- /wp:columns -->' % (
        attrs(a), ' '.join(classes), '\n\n'.join(cols))


def column(inner, valign=None, card=False, width=None):
    a = {}
    if valign:
        a['verticalAlignment'] = valign
    if width:
        a['width'] = width
    if card:
        a['className'] = 'is-style-guru-card'
    classes = ['wp-block-column']
    if valign:
        classes.append('is-vertically-aligned-' + valign)
    if card:
        classes.append('is-style-guru-card')
    style = (' style="flex-basis:%s"' % width) if width else ''
    return '<!-- wp:column%s -->\n<div class="%s"%s>%s</div>\n<!-- /wp:column -->' % (attrs(a), ' '.join(classes), style, inner)


def image(name, alt, ratio=None):
    a = {}
    if ratio:
        a['aspectRatio'] = ratio
        a['scale'] = 'cover'
    a['sizeSlug'] = 'large'
    a['linkDestination'] = 'none'
    style = (' style="aspect-ratio:%s;object-fit:cover"' % ratio) if ratio else ''
    return '<!-- wp:image%s -->\n<figure class="wp-block-image size-large"><img src="%s" alt="%s"%s/></figure>\n<!-- /wp:image -->' % (
        attrs(a), img_url(name), alt, style)


def ul(items):
    li = ''.join('<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->' % i for i in items)
    return '<!-- wp:list -->\n<ul class="wp-block-list">%s</ul>\n<!-- /wp:list -->' % li


def quote(text, cite):
    return '<!-- wp:quote -->\n<blockquote class="wp-block-quote">%s<cite>%s</cite></blockquote>\n<!-- /wp:quote -->' % (para(text), cite)


def details(summary, answer):
    return '<!-- wp:details -->\n<details class="wp-block-details"><summary>%s</summary>%s</details>\n<!-- /wp:details -->' % (summary, para(answer))


def spacer(slug='30'):
    return '<!-- wp:spacer {"height":"%s"} -->\n<div style="height:%s" aria-hidden="true" class="wp-block-spacer"></div>\n<!-- /wp:spacer -->' % (sp(slug), spcss(slug))


def intro(title, text):
    return group(heading(title, align='center') + '\n\n' + para(text, align='center', color='muted'),
                 layout={'type': 'constrained', 'contentSize': '640px'})


def write(slug, title, categories, body, description='', extra_header=''):
    header = "<?php\n/**\n * Title: %s\n * Slug: guru-base/%s\n * Categories: %s\n" % (title, slug, categories)
    if description:
        header += ' * Description: %s\n' % description
    header += extra_header
    header += ' * Viewport Width: 1400\n *\n * @package guru-base\n */\n\n?>\n'
    with open(os.path.join(ROOT, slug + '.php'), 'w') as fh:
        fh.write(header + body + '\n')


CONTACT, ABOUT = url('/contact/'), url('/about/')

# ---------------------------------------------------------------- Heroes
write('hero-centered', 'Hero: centred headline with buttons', 'guru-base, banner, featured', section(
    group(
        heading(t('A headline that says what you do'), level=1, align='center', size='xxx-large') + '\n\n' +
        para(t('One or two sentences that explain who you help and why they should choose you. Keep it short and friendly.'), align='center', size='large', color='muted') + '\n\n' +
        buttons([(t('Get in touch'), CONTACT, False), (t('Learn more'), ABOUT, True)], justify='center'),
        layout={'type': 'constrained', 'contentSize': '820px'}),
    bg='surface', pad='70'), 'Big welcome section for the top of your home page.')

write('hero-split', 'Hero: text beside an image', 'guru-base, banner, featured', section(
    columns([
        column(heading(t('Make a great first impression'), level=1, size='xx-large') + '\n\n' +
               para(t('Tell visitors in plain words what you offer. Swap the picture for a photo of your work, your team or your shop.'), size='large', color='muted') + '\n\n' +
               buttons([(t('Get started'), CONTACT, False), (t('See our work'), ABOUT, True)]), valign='center'),
        column(image('landscape.png', ta('Placeholder picture'), ratio='4/3'), valign='center'),
    ], valign='center', gap='50'), pad='60'))

write('hero-gradient', 'Hero: colourful gradient', 'guru-base, banner, featured', section(
    group(
        heading(t('Bold ideas start here'), level=1, align='center', size='xxx-large') + '\n\n' +
        para(t('A vibrant opening section using your main and accent colours.'), align='center', size='large') + '\n\n' +
        buttons([(t('Start today'), CONTACT, True)], justify='center'),
        layout={'type': 'constrained', 'contentSize': '820px'}),
    text='on-primary', gradient='primary-to-accent', pad='70'))

write('text-intro', 'Section intro: centred heading and text', 'guru-base, text', section(
    intro(t('A short section title'), t('Use this to introduce what comes next. One or two sentences is plenty.')), pad='50'))

# ---------------------------------------------------------------- Features & services
feature_cols = [
    (t('Easy to use'), t('Explain a key benefit in a sentence or two. Focus on what your customer gets.')),
    (t('Fast and reliable'), t('Another reason people choose you. Keep it simple and specific.')),
    (t('Friendly support'), t('Reassure visitors that you are there to help whenever they need you.')),
]
write('features-columns', 'Features: three columns', 'guru-base, featured, services', section(
    intro(t('Why people choose us'), t('Three short reasons that make you stand out.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(heading(h, level=3) + '\n\n' + para(p, color='muted')) for h, p in feature_cols], gap='50')))

service_cols = [
    (t('Service one'), t('Describe what this service includes and who it is for.'), t('From $49')),
    (t('Service two'), t('Describe what this service includes and who it is for.'), t('From $99')),
    (t('Service three'), t('Describe what this service includes and who it is for.'), t('From $149')),
]
write('services-cards', 'Services: three cards', 'guru-base, services', section(
    intro(t('What we offer'), t('A quick overview of your main services.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(heading(h, level=3) + '\n\n' + para(p, color='muted') + '\n\n' + para('<strong>%s</strong>' % price), card=True)
             for h, p, price in service_cols], gap='40'), bg='surface'))

write('about-split', 'About: image beside text', 'guru-base, about', section(
    columns([
        column(image('portrait.png', ta('Placeholder picture'), ratio='4/5'), valign='center'),
        column(heading(t('Our story')) + '\n\n' +
               para(t('Share how you started, what you care about and what makes you different. People love to know who they are dealing with.')) + '\n\n' +
               para(t('Add a second paragraph with a little more detail, or remove it if you prefer to keep things short.')) + '\n\n' +
               buttons([(t('Meet the team'), ABOUT, True)]), valign='center'),
    ], valign='center', gap='60')))

write('stats', 'Numbers: four big statistics', 'guru-base, about, featured', section(
    columns([column(heading(n, level=3, align='center', size='xx-large') + '\n\n' + para(l, align='center', color='muted'))
             for n, l in [('10+', t('Years of experience')), ('500', t('Happy customers')), ('24/7', t('Support')), ('100%', t('Satisfaction'))]]),
    pad='50'))

# ---------------------------------------------------------------- Social proof
write('testimonials', 'Testimonials: three quotes', 'guru-base, testimonials', section(
    intro(t('What our customers say'), t('Real words from real people build trust.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(quote(q, c), card=True) for q, c in [
        (t('Wonderful service from start to finish. I would recommend them to anyone.'), t('Alex, customer')),
        (t('Friendly, professional and fast. Exactly what we needed.'), t('Sam, small business owner')),
        (t('The best decision we made this year. Thank you!'), t('Jordan, happy client')),
    ]], gap='40'), bg='surface'))

write('team', 'Team: three people', 'guru-base, team, about', section(
    intro(t('Meet the team'), t('The friendly faces behind the business.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(image('avatar.png', ta('Team member photo'), ratio='1') + '\n\n' + heading(n, level=3, align='center', size='large') + '\n\n' + para(r, align='center', color='muted'))
             for n, r in [(t('Taylor Smith'), t('Founder')), (t('Morgan Lee'), t('Designer')), (t('Casey Brown'), t('Customer care'))]], gap='50')))

# ---------------------------------------------------------------- Pricing & CTA
plans = [
    (t('Starter'), '$19', [t('One project'), t('Email support'), t('Basic features')], False),
    (t('Popular'), '$49', [t('Five projects'), t('Priority support'), t('All features')], True),
    (t('Pro'), '$99', [t('Unlimited projects'), t('Phone support'), t('Everything included')], False),
]
write('pricing', 'Pricing: three plans', 'guru-base, call-to-action, services', section(
    intro(t('Simple, honest pricing'), t('Pick the plan that suits you. Change or cancel any time.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(heading(n, level=3) + '\n\n' + para('<strong>%s</strong> %s' % (p, t('per month')), size='x-large') + '\n\n' + ul(items) + '\n\n' +
                    buttons([(t('Choose plan'), CONTACT, not hi)]), card=True) for n, p, items, hi in plans], gap='40')))

write('cta-band', 'Call to action: coloured band', 'guru-base, call-to-action', section(
    group(heading(t('Ready when you are'), align='center', size='xx-large') + '\n\n' +
          para(t('Tell visitors exactly what to do next.'), align='center', size='large') + '\n\n' +
          buttons([(t('Contact us'), CONTACT, True)], justify='center'),
          layout={'type': 'constrained', 'contentSize': '720px'}),
    bg='primary', text='on-primary'))

# ---------------------------------------------------------------- Info
write('faq', 'FAQ: questions and answers', 'guru-base, text, about', section(
    group(heading(t('Frequently asked questions'), align='center') + '\n\n' + spacer('20') + '\n\n' + '\n\n'.join(details(q, a) for q, a in [
        (t('How do I get started?'), t('Simply get in touch and we will guide you through the next steps.')),
        (t('How much does it cost?'), t('Prices depend on what you need. Ask us for a free, no-obligation quote.')),
        (t('Where are you based?'), t('Add your location here, and mention if you work with people further afield.')),
        (t('Can I change my mind?'), t('Explain your refund or cancellation policy in a friendly way.')),
    ]), layout={'type': 'constrained', 'contentSize': '720px'})))

write('contact', 'Contact: details and opening hours', 'guru-base, contact', section(
    columns([
        column(heading(t('Get in touch'), level=1, size='xx-large') + '\n\n' +
               para(t('We usually reply within one working day.'), size='large', color='muted') + '\n\n' +
               para('<strong>%s</strong><br>hello@example.com' % t('Email')) + '\n\n' +
               para('<strong>%s</strong><br>+1 555 0100' % t('Phone')) + '\n\n' +
               para('<strong>%s</strong><br>%s' % (t('Address'), t('123 Main Street, Your Town')))),
        column(heading(t('Opening hours'), level=2, size='large') + '\n\n' +
               ul([t('Monday to Friday: 9am to 5pm'), t('Saturday: 10am to 2pm'), t('Sunday: closed')]), card=True),
    ], gap='60')))

menu_rows = [
    (t('Garden salad'), t('Fresh leaves, seasonal vegetables, house dressing'), '$9'),
    (t('Soup of the day'), t('Ask your server, served with warm bread'), '$7'),
    (t('Grilled fish'), t('Lemon butter, new potatoes, greens'), '$21'),
    (t('Chocolate cake'), t('Rich, moist and made in-house'), '$8'),
]


def menu_item(name, desc, price):
    return columns([column(heading(name, level=3, size='large') + '\n\n' + para(desc, color='muted'), width='80%'),
                    column(para('<strong>%s</strong>' % price, align='right', size='large'))], align=None)


write('menu-list', 'Menu: dishes and prices', 'guru-base, text, services', section(
    group(heading(t('Our menu'), align='center', size='xx-large') + '\n\n' + spacer('30') + '\n\n' +
          '\n\n'.join(menu_item(*row) for row in menu_rows), layout={'type': 'constrained', 'contentSize': '760px'})),
    'A simple food or price list. Great for restaurants, cafés and salons.')

# ---------------------------------------------------------------- Media & posts
gallery_imgs = '\n\n'.join(image(n, ta('Gallery picture')) for n in ['landscape.png', 'square.png', 'portrait.png', 'square.png', 'landscape.png', 'portrait.png'])
write('gallery', 'Gallery: six pictures', 'guru-base, gallery, portfolio', section(
    intro(t('Gallery'), t('Show off your work, products or space.')) + '\n\n' +
    '<!-- wp:gallery {"columns":3,"linkTo":"none","align":"wide"} -->\n<figure class="wp-block-gallery has-nested-images columns-3 is-cropped alignwide">%s</figure>\n<!-- /wp:gallery -->' % gallery_imgs))

write('portfolio-grid', 'Portfolio: four projects', 'guru-base, portfolio', section(
    intro(t('Selected work'), t('A few projects we are proud of.')) + '\n\n' + spacer('40') + '\n\n' +
    columns([column(image('landscape.png', ta('Project picture'), ratio='3/2') + '\n\n' + heading(t('Project name'), level=3, size='large') + '\n\n' + para(t('A short line about the project.'), color='muted')) for _ in range(2)], gap='50') + '\n\n' +
    columns([column(image('landscape.png', ta('Project picture'), ratio='3/2') + '\n\n' + heading(t('Project name'), level=3, size='large') + '\n\n' + para(t('A short line about the project.'), color='muted')) for _ in range(2)], gap='50')))

write('latest-posts', 'Latest posts: three newest', 'guru-base, posts, query', section(
    heading(t('Latest news'), wide=True) + '\n\n' +
    '<!-- wp:query {"queryId":11,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"align":"wide"} -->\n'
    '<div class="wp-block-query alignwide"><!-- wp:post-template {"style":{"spacing":{"blockGap":"var:preset|spacing|50"}},"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"16rem"}} -->\n'
    '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"3/2"} /-->\n\n'
    '<!-- wp:post-title {"isLink":true,"fontSize":"large"} /-->\n\n'
    '<!-- wp:post-excerpt {"excerptLength":20} /-->\n\n'
    '<!-- wp:post-date /-->\n'
    '<!-- /wp:post-template -->\n\n'
    '<!-- wp:query-no-results -->\n' + para(t('No posts yet. Your newest posts will appear here automatically.')) + '\n<!-- /wp:query-no-results --></div>\n'
    '<!-- /wp:query -->'))

# ---------------------------------------------------------------- Hidden helpers used by templates
HIDDEN = ' * Inserter: no\n'
write('hidden-404', 'Page not found', 'guru-base', group(
    heading(t('Page not found'), level=1) + '\n\n' +
    para(t('Sorry, we could not find that page. Try a search, or head back to the home page.'), size='large', color='muted') + '\n\n' +
    '<!-- wp:search {"label":"Search","showLabel":false,"buttonText":"Search"} /-->'), extra_header=HIDDEN)

write('hidden-no-results', 'No results', 'guru-base',
      para(t('Nothing found. Please try different words.')) + '\n\n' +
      '<!-- wp:search {"label":"Search","showLabel":false,"buttonText":"Search"} /-->', extra_header=HIDDEN)

write('hidden-post-meta', 'Post details', 'guru-base', group(
    '<!-- wp:post-date /-->\n\n<!-- wp:post-author-name {"isLink":true,"fontSize":"small"} /-->\n\n<!-- wp:post-terms {"term":"category","fontSize":"small"} /-->',
    layout={'type': 'flex', 'flexWrap': 'wrap'}, gap='30'), extra_header=HIDDEN)

write('hidden-comments', 'Comments', 'guru-base',
      '<!-- wp:comments -->\n<div class="wp-block-comments"><!-- wp:comments-title {"level":2} /-->\n\n'
      '<!-- wp:comment-template -->\n<!-- wp:comment-author-name /-->\n\n<!-- wp:comment-date /-->\n\n<!-- wp:comment-content /-->\n\n<!-- wp:comment-reply-link /-->\n<!-- /wp:comment-template -->\n\n'
      '<!-- wp:comments-pagination -->\n<!-- wp:comments-pagination-previous /-->\n\n<!-- wp:comments-pagination-numbers /-->\n\n<!-- wp:comments-pagination-next /-->\n<!-- /wp:comments-pagination -->\n\n'
      '<!-- wp:post-comments-form /--></div>\n<!-- /wp:comments -->', extra_header=HIDDEN)

print('Patterns written to', os.path.abspath(ROOT))
