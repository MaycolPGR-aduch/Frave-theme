import { expect, test } from '@playwright/test';
import { collectPageErrors, expectNoPhpErrors } from './helpers.js';

// The link in the bio of Instagram and TikTok (page-templates/enlaces.php).
const LINKS = '/?pagename=enlaces';
const EVENT = /frave-peru(\/|%2F)v1(\/|%2F)evento/;

test.describe('página de enlaces', () => {
  test('muestra los últimos artículos y las secciones, sin el menú ni el pie de la web', async ({ page }) => {
    const errors = collectPageErrors(page);
    await page.goto(LINKS);
    await expectNoPhpErrors(page);
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('.site-header, .site-footer, .whatsapp-widget')).toHaveCount(0);
    expect(await page.locator('.links-item').count()).toBeGreaterThan(0);
    for (const name of ['Fragancias', 'Sabores', 'Envases', 'Colecciones', 'Catálogo']) {
      await expect(page.locator('.links-grid').getByRole('link', { name, exact: true })).toBeVisible();
    }
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(241, 230, 216)');
    expect(errors).toEqual([]);
  });

  test('sus botones llevan a páginas que existen', async ({ page, request }) => {
    await page.goto(LINKS);
    const urls = await page.locator('.links-item, .links-tile').evaluateAll((links) => links.map((link) => link.href));
    for (const url of urls) expect((await request.get(url)).status(), url).toBe(200);
  });

  test('no sale en los buscadores ni en el mapa del sitio', async ({ page, request }) => {
    await page.goto(LINKS);
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    const id = (await page.locator('body').getAttribute('class')).match(/page-id-(\d+)/)[1];
    const sitemap = await (await request.get('/?sitemap=posts&sitemap-subtype=page')).text();
    expect(sitemap).toContain('<loc>');
    expect(sitemap).not.toMatch(new RegExp(`/enlaces/<|page_id=${id}<`));
  });

  test('cabe en un celular pequeño', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 640 });
    await page.goto(LINKS);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  });

  test('cuenta visitas, botones y WhatsApp con la red de origen', async ({ page, context }) => {
    await context.route(/wa\.me|whatsapp\.com/, (route) => route.abort());
    const events = [];
    await page.route(EVENT, async (route) => {
      const response = await route.fetch();
      events.push({ ...JSON.parse(route.request().postData() || '{}'), status: response.status() });
      await route.fulfill({ response });
    });
    await page.goto(`${LINKS}&utm_source=instagram`);
    await expect.poll(() => events.length).toBe(1);
    expect(events[0]).toMatchObject({ type: 'links_view', source: 'instagram', status: 204 });

    await page.evaluate(() => document.addEventListener('click', (event) => event.preventDefault()));
    const tile = page.locator('.links-tile').first();
    await tile.click();
    await expect.poll(() => events.length).toBe(2);
    expect(events[1]).toMatchObject({ type: 'link', source: 'instagram', page: await tile.evaluate((link) => link.href), status: 204 });

    const whatsapp = page.locator('[data-frave-whatsapp="enlaces"]');
    if (await whatsapp.count()) {
      await whatsapp.click();
      await expect.poll(() => events.length).toBe(3);
      expect(events[2]).toMatchObject({ type: 'whatsapp', source: 'enlaces-instagram', status: 204 });
    }
  });
});
