/* Draws the 1200×630 preview cards that appear when a page is shared, into assets/images/share/.
 * Run after changing a title, subtitle, name or portrait:  node scripts/build-share-cards.cjs
 * Requires Playwright. XUVERSE_BROWSER can point to an installed Chrome.
 */
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '..');
const output = path.join(root, 'assets', 'images', 'share');
const read = name => JSON.parse(fs.readFileSync(path.join(root, 'content', name + '.json'), 'utf8'));
const published = name => read(name).filter(item => (item.publication_status || 'published') === 'published');
const escape = text => String(text || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const inline = (file, type) => `data:${type};base64,${fs.readFileSync(path.join(root, file)).toString('base64')}`;

const site = read('site');
const copy = read('copy');
const picture = file => file ? inline(file, 'image/' + path.extname(file).slice(1).replace('jpg', 'jpeg')) : '';

const cards = [
    { name: 'site', title: copy.name, line: site.headline + ', ' + copy.location.split(',')[0], image: picture(site.portrait), square: true, big: true },
    ...published('projects').map(item => ({ name: 'projects-' + item.slug, title: item.title, line: item.summary, image: picture(item.image) })),
    ...published('articles').map(item => ({ name: 'articles-' + item.slug, title: item.title, line: item.subtitle, image: '' }))
];

const page = card => `<!DOCTYPE html><meta charset="utf-8"><style>
@font-face { font-family: Display; src: url(${inline('assets/fonts/instrument-serif-v5-latin.woff2', 'font/woff2')}); }
@font-face { font-family: Sans; font-weight: 400 800; src: url(${inline('assets/fonts/manrope-v23-latin.woff2', 'font/woff2')}); }
* { box-sizing: border-box; margin: 0; }
body { width: 1200px; height: 630px; padding: 64px 72px; display: grid; grid-template-rows: auto 1fr; color: #f1e9e4;
    background: radial-gradient(circle at 88% 8%, rgba(229,65,45,.42), rgba(122,26,16,.2) 34%, transparent 62%) #0b0808; font: 500 30px/1.4 Sans; }
.brand { display: flex; align-items: center; gap: 16px; font-weight: 700; }
.brand::before { content: ''; width: 16px; height: 16px; border-radius: 50%; background: #e5412d; }
.brand span { margin-left: auto; color: #c9bab1; font-weight: 500; }
main { display: grid; grid-template-columns: ${card.image ? (card.square ? '1fr 330px' : '1fr 480px') : '1fr'}; gap: 56px; align-items: end; }
h1 { font: 400 ${card.big ? 190 : card.image ? 88 : card.title.length > 20 ? 124 : 168}px/.92 Display; letter-spacing: -.02em; text-wrap: balance; }
p { margin-top: 28px; max-width: 26em; color: #c9bab1; text-wrap: balance; }
img { display: block; width: 100%; aspect-ratio: ${card.square ? '1' : '16 / 10'}; object-fit: cover; }
</style><div class="brand">${escape(site.site_title)}${card.big ? '' : `<span>${escape(copy.name)}</span>`}</div>
<main><div><h1>${escape(card.title)}</h1><p>${escape(card.line)}</p></div>${card.image ? `<img src="${card.image}">` : ''}</main>`;

(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch(process.env.XUVERSE_BROWSER ? { executablePath: process.env.XUVERSE_BROWSER } : {});
    const tab = await browser.newPage({ viewport: { width: 1200, height: 630 } });
    for (const card of cards) {
        await tab.setContent(page(card));
        await tab.evaluate(() => document.fonts.ready);
        await tab.screenshot({ path: path.join(output, card.name + '.jpg'), type: 'jpeg', quality: 86 });
        console.log('Drew ' + card.name);
    }
    await browser.close();
})();
