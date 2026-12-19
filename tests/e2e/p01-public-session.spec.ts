import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { ROLES, stubBootstrap } from './support/roleBootstrap';

const publicPaths = ['/legal/data-policy', '/legal/privacy-policy', '/legal/terms-of-service', '/faq'];

for (const role of ROLES) {
  test(`${role.identity}: authenticated public documents remain accessible without footer links`, async ({ page }) => {
    await stubBootstrap(page, role);

    for (const path of publicPaths) {
      await page.goto(path);
      const document = path === '/faq'
        ? page.locator(`[data-faq-account-key="${role.identity}"]`)
        : page.locator(`[data-legal-account-key="${role.identity}"]`);
      await expect(document).toBeVisible();
      await expect(page.getByTestId('sv-footer-public-links')).toHaveCount(0);
      await expect(page.getByTestId('theme-toggle')).toBeVisible();
    }
  });
}

test('FE-08: footer responds to the current session at every supported viewport', async ({ page }, testInfo) => {
  const role = ROLES.find((entry) => entry.identity === 'merchant_administrator')!;
  await stubBootstrap(page, role);
  await page.route('**/api/v1/auth/preferences', (route) => route.fulfill({ status: 200, json: {} }));
  await page.goto('/legal/privacy-policy');
  await expect(page.getByTestId('sv-legal-document')).toBeVisible();

  async function checkLayout(allowFooterScroll = false): Promise<void> {
    const layout = await page.evaluate(async () => {
      // A viewport resize is asynchronous. Measure the rendered media-query/layout result,
      // particularly when returning from the short-height fallback to a normal viewport.
      await new Promise<void>((resolve) => requestAnimationFrame(() => resolve()));
      const reserve = document.querySelector<HTMLElement>('.sv-footer-reserve')!;
      const footer = document.querySelector<HTMLElement>('.sv-fixed-footer')!;
      window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' });
      await new Promise<void>((resolve) => requestAnimationFrame(() => resolve()));
      return {
        viewportWidth: window.innerWidth,
        viewportHeight: window.innerHeight,
        shortViewport: window.matchMedia('(max-height: 32rem)').matches,
        reserved: parseFloat(getComputedStyle(reserve).paddingBottom),
        footerHeight: footer.getBoundingClientRect().height,
        footerScrollHeight: footer.scrollHeight,
        footerClientHeight: footer.clientHeight,
        controlBottom: document.querySelector('[data-testid="public-legal-back"]')!.getBoundingClientRect().bottom,
        footerTop: footer.getBoundingClientRect().top,
        horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
      };
    });
    expect(layout.horizontalOverflow).toBe(false);
    expect(layout.reserved).toBeGreaterThanOrEqual(layout.footerHeight - 1);
    expect(layout.shortViewport).toBe(allowFooterScroll);
    if (!allowFooterScroll) {
      expect(layout.footerScrollHeight, `footer at ${layout.viewportWidth}×${layout.viewportHeight}`).toBeLessThanOrEqual(layout.footerClientHeight + 1);
    }
    expect(layout.controlBottom).toBeLessThanOrEqual(layout.footerTop + 1);
  }

  for (const theme of ['light', 'dark']) {
    if (theme === 'dark') await page.getByTestId('theme-toggle').click();
    for (const width of [360, 768, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      await checkLayout();
      await expect(page.getByTestId('sv-footer-public-links')).toHaveCount(0);
      await page.getByTestId('sv-fixed-footer').screenshot({ path: testInfo.outputPath(`authenticated-${theme}-${width}.png`) });
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    // Match the existing UI-16 200%-zoom equivalent CSS viewport and short-height fallback.
    await page.setViewportSize({ width: 640, height: 400 });
    await checkLayout(true);
    await expect(page.getByTestId('theme-toggle')).toBeVisible();
    expect((await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze()).violations).toEqual([]);
  }

  // The browser returning to a tab rechecks the real store. The captured API response is
  // a fixture, while the mounted footer and session transition are actual application code.
  await page.route('**/api/v1/me', (route) => route.fulfill({
    status: 401,
    json: { error: { code: 'unauthenticated', message: 'Unauthenticated.', fields: {}, meta: {} } },
  }));
  await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
  await expect(page.getByTestId('sv-footer-public-links').getByRole('link')).toHaveCount(4);
  for (const theme of ['dark', 'light']) {
    if (theme === 'light') await page.getByTestId('theme-toggle').click();
    for (const width of [360, 768, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      await checkLayout();
      await page.getByTestId('sv-fixed-footer').screenshot({ path: testInfo.outputPath(`anonymous-${theme}-${width}.png`) });
    }
    await page.setViewportSize({ width: 640, height: 400 });
    await checkLayout(true);
    for (const path of publicPaths) {
      const link = page.locator(`footer a[href="${path}"]`);
      await link.focus();
      await expect(link).toBeFocused();
    }
    expect((await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze()).violations).toEqual([]);
  }
  for (const path of publicPaths) {
    await expect(page.locator(`footer a[href="${path}"]`)).toHaveCount(1);
  }
});
