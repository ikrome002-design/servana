import type { Router } from 'vue-router';

/** Reject ambiguous URL spellings before handing a destination to the server or router. */
export function returnPath(value: unknown): string | null {
  if (typeof value !== 'string' || value.length > 512 || /\s/.test(value)) return null;
  return /^\/(?:[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*)?(?:\?page=[1-9][0-9]{0,8})?$/.test(value)
    ? value
    : null;
}

/** UX check only. The server validates the account-specific allowlist at issue and consume. */
export function resolveReturnPath(value: unknown, router: Pick<Router, 'resolve'>): string | null {
  const path = returnPath(value);
  if (path === null) return null;

  const route = router.resolve(path);
  const publicRoute = ['home', 'public.faq', 'public.legal'].includes(String(route.name));
  const accountRoute = route.matched.some((record) => typeof record.meta.accountKey === 'string');
  return publicRoute || accountRoute || route.name === 'search' ? path : null;
}
