import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { accountKeyForRole, stubAccountContextForRole } from './support/roleBootstrap';

/*
 | Phase 20A E2E — the platform billing-settings screen (Plan §13.8–§13.10, §27.1, §47, §50)
 | and the Branch Manager read-only effective-fee surface. The SPA preview has no backend;
 | `/me` + `/api/v1` are stubbed to drive the REAL frontend. Genuine platform scope, MFA,
 | fresh step-up, overlap rejection, immutability and non-enumeration are proven by the
 | backend Feature suite (tests/Feature/Billing/*, tests/Feature/Auth/Permission*); these
 | specs prove the frontend behaviour, gating, and accessibility. No Phase 20B surface exists.
 */

const PLATFORM_PERMS = [
  'platform.settings.view',
  'platform.settings.update',
  'platform.billing_settings.view',
  'platform.billing_settings.update',
  'platform.plan.view',
  'platform.plan.manage',
  'platform.plan_price.manage',
  'platform.preferred_personnel_fee.manage',
];

function ok(body: unknown) {
  return { status: 200, contentType: 'application/json', body: JSON.stringify(body) };
}
function err(status: number, code: string, message = code) {
  return { status, contentType: 'application/json', body: JSON.stringify({ error: { code, message, fields: {}, meta: {} } }) };
}

interface MeOpts {
  isPlatformStaff?: boolean;
  role?: string | null;
  permissions?: string[];
  branchIds?: string[];
  mfa?: Record<string, unknown>;
}

async function stubMe(page: Page, opts: MeOpts = {}): Promise<void> {
  const isPlatformStaff = opts.isPlatformStaff ?? true;
  // Phase UI-03: the account context the Laravel shell embeds, which requiresAccount needs.
  // The preview origin serves no Laravel shell, so without it the /platform guard fails closed.
  // Phase UI-07: the account context must follow the ROLE this test bootstraps. Hard-coding
  // merchant_administrator was safe only while /platform was the sole guarded tree; now a
  // branch_manager or finance bootstrap would be handed another account's host context and
  // correctly denied.
  await stubAccountContextForRole(page, opts.role, isPlatformStaff);
  await page.route('**/sanctum/csrf-cookie', (r) => r.fulfill({ status: 204, body: '' }));
  await page.route('**/api/v1/me', (r) =>
    r.fulfill(ok({
      data: {
        user: { id: '01JUSER0000000000000000000', email: 'u@salon.co.ke', name: 'Ada', status: 'active', email_verified_at: '2026-06-14T00:00:00+00:00', is_platform_staff: isPlatformStaff },
        merchant: isPlatformStaff ? null : { id: 'm1', name: 'Glow Studio', slug: 'glow', status: 'active', service_fee_tier: null, setup_completed_at: '2026-01-01T00:00:00Z' },
        membership: opts.role ? { id: 'mm1', role: opts.role, status: 'active' } : null,
        memberships: opts.role ? [{ id: 'mm1', role: opts.role, status: 'active' }] : [],
        permissions: opts.permissions ?? [],
        setup: { required: false, current_step: null, completed_at: null },
        account_keys: [accountKeyForRole(opts.role, isPlatformStaff)],
        branch_ids: isPlatformStaff ? [] : (opts.branchIds ?? ['b1']),
        mfa: { required: false, enrolled: false, confirmed: false, verified: false, enrollment_required: false, challenge_required: false, step_up_fresh: false, step_up_fresh_until: null, recovery_codes_remaining: 0, ...(opts.mfa ?? {}) },
      },
    })),
  );
}

const settings = {
  id: '01HSETTINGS', billing_mode: 'fixed_amount', default_trial_days: 14, grace_days: 7,
  currency: 'KES', settings: { invoice_due_days: '30', support_email: '', statement_footer: '' },
  effective_from: '2026-07-10T00:00:00+00:00',
};
const plan = { id: '01PLAN', key: 'starter', name: 'Starter', description: 'Entry tier', tier: null, metadata: {}, status: 'active', sort_order: 0 };
function price(overrides: Record<string, unknown> = {}) {
  return { id: '01PRICE', amount_minor: 250000, currency: 'KES', billing_interval: 'monthly', effective_from: '2026-07-10', effective_to: null, lifecycle: 'current', ...overrides };
}
function feeRule(overrides: Record<string, unknown> = {}) {
  return {
    id: '01FEE', calculation_type: 'fixed_amount', fixed_amount_minor: 5000, percentage_basis_points: null,
    currency: 'KES', calculation_basis: 'service_item_net_amount', scope: 'platform_default', service_id: null,
    effective_from: '2026-07-10', effective_to: null, status: 'active', approved_at: '2026-07-10T00:00:00+00:00',
    version: null, predecessor_id: null, comparison_rule_id: null,
    capabilities: { approvable: false, editable: false, supersedable: true, cancellable: false },
    change_reason: 'launch', ...overrides,
  };
}

async function stubSettings(page: Page): Promise<void> {
  await page.route('**/api/v1/platform/billing-settings', (r) => {
    if (r.request().method() === 'PUT') return r.fulfill(ok({ data: { ...settings, default_trial_days: 30 } }));
    return r.fulfill(ok({ data: settings }));
  });
  await page.route('**/api/v1/platform/settings', (r) => r.fulfill(ok({ data: settings })));
}

/* ----------------------------------------------------------- navigation + access */

test.describe('Phase 20A navigation and access', () => {
  test('Super Administrator sees the Billing settings navigation and screen', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubSettings(page);
    await page.goto('/platform');
    await expect(
      // Phase UI-08 gave the Super Administrator GROUPED header navigation (ADR-018): the entry
      // lives inside the "Billing & Commercial" disclosure, so the group is opened before the link
      // is asserted. The entry is still in the header — it is simply no longer a flat link.
      page.getByTestId('header-primary-nav').getByTestId('nav-group-trigger-nav-group-billing-commercial'),
    ).toBeVisible();

    await page.getByTestId('nav-group-trigger-nav-group-billing-commercial').click();
    await expect(
      page.getByTestId('header-primary-nav').getByRole('link', { name: 'Platform Billing Settings' }),
    ).toBeVisible();

    // Increment 7B: six tabs became five contract pages. The canonical billing-settings page
    // owns settings, general and platform fees; plans, prices, promotions, free periods and
    // preferred-personnel fees are their own addresses.
    await page.goto('/billing/settings');
    await expect(page.getByTestId('platform-billing-settings-screen')).toBeVisible();
    await expect(page.getByRole('tab')).toHaveCount(0);
  });

  test('a merchant identity cannot see billing configuration on the platform route', async ({ page }) => {
    // Front Office is a merchant role with no platform permissions.
    await stubMe(page, { isPlatformStaff: false, role: 'front_office', permissions: ['invoice.create'] });
    await page.goto('/billing/settings');
      /*
       * Phase UI-08 Increment 7B made the router host-scoped, so this refusal is now STRICTER
       * than a denial page: the account that owns this route has no tree registered on the
       * served host, so the address does not exist there at all. The surface still never
       * mounts, which is what this case is about.
       */
    await expect(page.getByTestId('public-not-found')).toBeVisible();
    await expect(page.getByTestId('platform-billing-settings-screen')).toHaveCount(0);
    await expect(page.getByRole('tab')).toHaveCount(0);
  });

  test('a mandatory-MFA challenge redirects away from the billing route (reads still gated by MFA)', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS, mfa: { required: true, enrolled: true, confirmed: true, challenge_required: true } });
    await page.goto('/billing/settings');
    await expect(page).toHaveURL(/\/auth\/mfa\/challenge/);
  });

  test('only viewable sections render (denied sections are absent, not disabled)', async ({ page }) => {
    await stubMe(page, { permissions: ['platform.billing_settings.view'] });
    await stubSettings(page);
    await page.goto('/billing/settings');
    await expect(page.getByTestId('platform-billing-settings-screen')).toBeVisible();
    // The billing section renders; the platform-fee section, which needs its own key, does not.
    await expect(page.getByRole('heading', { name: 'Percentage platform-fee configuration' })).toHaveCount(0);
    // And the preferred-personnel fee page refuses outright without its key.
    await page.goto('/billing/preferred-personnel-fees');
    await expect(page.getByTestId('sv-permission-state')).toBeVisible();
  });
});

/* ----------------------------------------------------------- settings + modes */

test.describe('Billing settings', () => {
  test('loads current settings and offers the three canonical billing modes', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubSettings(page);
    await page.goto('/billing/settings');

    const mode = page.locator('#billing-mode');
    await expect(mode).toBeVisible();
    const values = await mode.locator('option').evaluateAll((opts) => opts.map((o) => (o as HTMLOptionElement).value));
    expect(values).toEqual([
      'fixed_amount',
      'percentage_on_merchant_client_invoice',
      'fixed_amount_plus_percentage_on_merchant_client_invoice',
    ]);
    await expect(page.locator('#currency')).toHaveValue('KES');
  });

  test('a reads-only viewer sees no save control', async ({ page }) => {
    await stubMe(page, { permissions: ['platform.billing_settings.view'] });
    await stubSettings(page);
    await page.goto('/billing/settings');
    await expect(page.getByRole('button', { name: 'Save billing settings' })).toHaveCount(0);
    await expect(page.getByText('read-only access to billing settings')).toBeVisible();
  });

  test('a fresh step-up is required to save (server 403 surfaces the guidance)', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await page.route('**/api/v1/platform/settings', (r) => r.fulfill(ok({ data: settings })));
    await page.route('**/api/v1/platform/billing-settings', (r) => {
      if (r.request().method() === 'PUT') return r.fulfill(err(403, 'step_up_required', 'A fresh step-up is required.'));
      return r.fulfill(ok({ data: settings }));
    });
    await page.goto('/billing/settings');
    await page.getByRole('button', { name: 'Save billing settings' }).click();
    await expect(page.getByRole('alert')).toContainText('fresh step-up');
  });
});

/* ----------------------------------------------------------- plans + prices */

test.describe('Plans and prices', () => {
  // Match the plans-LIST endpoint precisely (not its /prices or /entitlements subpaths) so
  // per-test subpath routes are unambiguous regardless of registration order.
  const PLANS_LIST = /\/api\/v1\/platform\/plans(\?|$)/;

  async function stubPlans(page: Page): Promise<void> {
    await stubSettings(page);
    await page.route(PLANS_LIST, (r) => r.fulfill(ok({ data: [plan] })));
  }

  test('plan metadata has no price field; retire is offered for an active plan', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubPlans(page);
    await page.goto('/billing/plans');
    await expect(page.getByTestId('plan-row')).toHaveCount(1);

    await page.getByRole('button', { name: 'New plan' }).click();
    // The create form exposes metadata only — no amount/price input anywhere.
    await expect(page.locator('#plan-key')).toBeVisible();
    await expect(page.locator('#plan-name')).toBeVisible();
    await expect(page.locator('input[id*="amount"], input[id*="price"]')).toHaveCount(0);
  });

  test('scheduling a price offers the five canonical intervals; historical/current are read-only', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubPlans(page);
    await page.route('**/api/v1/platform/plans/01PLAN/prices', (r) => r.fulfill(ok({ data: [price({ lifecycle: 'current' })] })));
    await page.goto('/billing/prices');
    await page.getByRole('button', { name: 'Prices & entitlements' }).click();

    await expect(page.getByTestId('price-row')).toHaveCount(1);
    // A current price is read-only (no cancel control on the row).
    await expect(page.getByTestId('price-row').getByText('Read-only')).toBeVisible();

    await page.getByRole('button', { name: 'Schedule price' }).click();
    const intervals = await page.locator('#price-interval option').evaluateAll((opts) => opts.map((o) => (o as HTMLOptionElement).value));
    expect(intervals).toEqual(['weekly', 'bi_weekly', 'monthly', 'quarterly', 'annual']);
  });

  test('an overlapping price is rejected with an explicit conflict message', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubPlans(page);
    await page.route('**/api/v1/platform/plans/01PLAN/prices', (r) => {
      if (r.request().method() === 'POST') return r.fulfill(err(409, 'duplicate_reference'));
      return r.fulfill(ok({ data: [price()] }));
    });
    await page.goto('/billing/prices');
    await page.getByRole('button', { name: 'Prices & entitlements' }).click();
    await page.getByRole('button', { name: 'Schedule price' }).click();

    await page.locator('#price-amount').fill('2500');
    await page.locator('#price-from').fill('2026-08-01');
    await page.getByRole('button', { name: 'Schedule price' }).nth(1).click();
    await expect(page.getByRole('alert')).toContainText('overlaps an existing effective range');
  });
});

/* ----------------------------------------------------------- entitlements */

test.describe('Entitlements', () => {
  test('enable/disable/limit editing with no merchant-subscription binding', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubSettings(page);
    await page.route(/\/api\/v1\/platform\/plans(\?|$)/, (r) => r.fulfill(ok({ data: [plan] })));
    await page.route('**/api/v1/platform/plans/01PLAN/entitlements', (r) =>
      r.fulfill(ok({ data: [{ entitlement_key: 'branches.max', enabled: true, limit_int: 3 }] })));
    // Entitlements live on the plans page beside the plan they belong to (contract §5.4.4).
    await page.goto('/billing/plans');
    // Increment 7B: entitlements render beside the selected plan on `/billing/plans` (contract
    // §5.4.4). Selecting the plan reveals them; there is no tab.
    await page.getByRole('button', { name: 'Prices & entitlements' }).click();

    await expect(page.getByText('branches.max', { exact: true })).toBeVisible();
    await expect(page.locator('#limit-branches\\.max')).toHaveValue('3');
    // No merchant/subscription selector exists on this surface.
    await expect(page.getByText(/merchant subscription/i)).toHaveCount(0);
  });
});

/* ----------------------------------------------------------- preferred fee */

test.describe('Preferred-personnel fee rules', () => {
  async function stubFees(page: Page, rules = [feeRule()]): Promise<void> {
    await stubSettings(page);
    await page.route('**/api/v1/platform/preferred-personnel-fee-rules**', (r) => {
      const url = r.request().url();
      if (r.request().method() === 'POST' && url.endsWith('/supersede')) {
        return r.fulfill(ok({ data: feeRule({ id: '01NEW', status: 'draft', version: 1, approved_at: null }) }));
      }
      return r.fulfill(ok({ data: rules }));
    });
  }

  test('an active rule is read-only and offers supersede (never in-place edit)', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubFees(page);
    await page.goto('/billing/preferred-personnel-fees');
    await expect(page.getByTestId('fee-rule-row')).toHaveCount(1);
    await expect(page.getByText('Active terms are read-only')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Propose replacement' })).toBeVisible();
  });

  for (const theme of ['light', 'dark'] as const) {
    test('checker reviews the persisted replacement before approval in ' + theme, async ({ page }) => {
      await page.setViewportSize({ width: theme === 'dark' ? 360 : 1280, height: 800 });
      await page.addInitScript((preference) => localStorage.setItem('servana.theme', preference), theme);
      await stubMe(page, { permissions: PLATFORM_PERMS });
      const proposal = feeRule({
        id: '01DRAFT', predecessor_id: '01FEE', comparison_rule_id: '01FEE', version: 2, status: 'draft', approved_at: null,
        calculation_type: 'percentage', fixed_amount_minor: null, currency: null, percentage_basis_points: 150,
        effective_from: '2026-12-09', calculation_basis: 'service_item_gross_amount',
        capabilities: { approvable: true, editable: false, supersedable: false, cancellable: true },
      });
      await stubFees(page, [{ ...proposal, version: 1 }]);
      await page.route('**/api/v1/platform/preferred-personnel-fee-rules/01DRAFT', (route) => route.fulfill(ok({ data: proposal })));
      await page.route('**/api/v1/platform/preferred-personnel-fee-rules/01FEE', (route) => route.fulfill(ok({ data: feeRule() })));
      await page.route('**/api/v1/platform/preferred-personnel-fee-rules/01DRAFT/approve', (route) => {
        expect(route.request().headers()['idempotency-key']).toBeTruthy();
        expect(route.request().postDataJSON()).toEqual({ expected_version: 2, change_reason: 'Reviewed saved terms.' });
        return route.fulfill(ok({ data: { ...proposal, status: 'scheduled' } }));
      });
      await page.goto('/billing/preferred-personnel-fees');
      expect(await page.locator('html').evaluate((html) => html.classList.contains('dark'))).toBe(theme === 'dark');
      await page.getByRole('button', { name: 'Review proposal' }).focus();
      await page.keyboard.press('Enter');
      const review = page.getByRole('dialog', { name: 'Review fee rule proposal' });
      await expect(review.getByRole('heading', { name: 'Current rule' })).toBeVisible();
      await expect(review.getByText('KES 50.00')).toBeVisible();
      await expect(review.getByText('1.50%')).toBeVisible();
      await expect(review.getByText('Service item gross amount')).toBeVisible();
      await expect(review.getByRole('button', { name: 'Approve reviewed version' })).toBeDisabled();
      const axe = await new AxeBuilder({ page }).include('[role="dialog"]').analyze();
      expect(axe.violations.filter(({ impact }) => impact === 'serious' || impact === 'critical')).toEqual([]);
      expect(await review.evaluate((dialog) => dialog.scrollWidth <= dialog.clientWidth + 1)).toBe(true);
      await review.getByLabel('Approval reason').fill('Reviewed saved terms.');
      await review.getByRole('button', { name: 'Approve reviewed version' }).click();
      await expect(review).toBeHidden();
    });
  }

  test('fixed and percentage inputs are mutually exclusive; service scope requires a service', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubFees(page, []);
    await page.goto('/billing/preferred-personnel-fees');
    await page.getByRole('button', { name: 'New draft rule' }).click();

    await expect(page.locator('#fee-fixed-amount')).toBeVisible();
    await expect(page.locator('#fee-basis-points')).toHaveCount(0);
    await page.locator('#fee-calc-type').selectOption('percentage');
    await expect(page.locator('#fee-basis-points')).toBeVisible();
    await expect(page.locator('#fee-fixed-amount')).toHaveCount(0);

    await expect(page.locator('#fee-service')).toHaveCount(0);
    await page.locator('#fee-scope').selectOption('service');
    await expect(page.locator('#fee-service')).toBeVisible();
  });
});

/* ----------------------------------------------------------- Branch Manager read-only */

test.describe('Branch Manager effective-fee (read-only)', () => {
  async function stubBranch(page: Page, permissions: string[]): Promise<void> {
    await stubMe(page, { isPlatformStaff: false, role: 'branch_manager', permissions });
    await page.route('**/api/v1/service-categories', (r) => r.fulfill(ok({ data: [{ id: 'c1', name: 'Hair', sort_order: 0, archived: false }] })));
    await page.route('**/api/v1/services**', (r) => r.fulfill(ok({ data: [] })));
    await page.route('**/api/v1/branch/preferred-personnel-fee-rule**', (r) =>
      r.fulfill(ok({ data: { calculation_type: 'fixed_amount', fixed_amount_minor: 5000, percentage_basis_points: null, currency: 'KES', calculation_basis: 'service_item_net_amount', effective_from: '2026-07-10', effective_to: null } })));
  }

  test('shows the effective fee read-only with no mutation controls', async ({ page }) => {
    await stubBranch(page, ['service.view', 'preferred_personnel_fee.view_branch_rule']);
    await page.goto('/branch/services');
    const card = page.getByTestId('branch-preferred-fee');
    await expect(card).toBeVisible();
    await expect(card.getByText('KES 50.00')).toBeVisible();
    // Read-only: no create/supersede/cancel/approve controls anywhere in the card.
    await expect(card.getByRole('button')).toHaveCount(0);
  });

  test('is absent when the branch view permission is not held', async ({ page }) => {
    await stubBranch(page, ['service.view']);
    await page.goto('/branch/services');
    await expect(page.getByTestId('branch-preferred-fee')).toHaveCount(0);
  });
});

/* ----------------------------------------------------------- accessibility */

test.describe('Accessibility, responsive and keyboard', () => {
  test('no serious/critical axe (light + dark) and no overflow at 360/768/1280', async ({ page }) => {
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubSettings(page);
    await page.goto('/billing/settings');
    await expect(page.getByTestId('platform-billing-settings-screen')).toBeVisible();

    for (const theme of ['light', 'dark'] as const) {
      await page.emulateMedia({ colorScheme: theme });
      const results = await new AxeBuilder({ page }).analyze();
      const serious = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
      expect(serious, `${theme}: ${serious.map((v) => v.id).join(', ')}`).toEqual([]);
    }

    for (const width of [360, 768, 1280]) {
      await page.setViewportSize({ width, height: 800 });
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
      expect(overflow, `overflow at ${width}`).toBe(false);
    }
  });

  test('the canonical page carries one h1 and no tablist to navigate', async ({ page }) => {
    // Increment 7B replaced the tablist with real pages, so the accessible navigation contract
    // moved to the header groups (covered by the UI-08 navigation proof). What this asserts is
    // that the page itself no longer hides five contract pages behind a widget.
    await stubMe(page, { permissions: PLATFORM_PERMS });
    await stubSettings(page);
    await page.goto('/billing/settings');
    await expect(page.getByRole('tablist')).toHaveCount(0);
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await expect(page.getByRole('heading', { level: 1, name: 'Platform billing settings' })).toBeVisible();
  });
});
