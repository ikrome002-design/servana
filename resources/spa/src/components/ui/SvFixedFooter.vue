<script setup lang="ts">
/**
 * SvFixedFooter — the viewport-fixed footer on every page (Phase UI-04; ADR-024; plan §11).
 *
 * ## The obstruction contract
 *
 * A fixed element is removed from normal flow, so unless the page reserves its block size it sits
 * ON TOP of whatever is at the bottom of the scroll — the submit button on a form, the last row
 * of a table, the safe-area inset on mobile. ADR-024 calls that list a defect catalogue, not a
 * wish list.
 *
 * ONE token per breakpoint drives both this footer's height and the space the page reserves
 * (`.sv-footer-reserve` in `style.css`). Two values that can drift apart is precisely how the
 * obstruction defects appear, so there is only ever one.
 *
 * ## Link safety
 *
 * Every external link opens in a new tab with `rel="noopener noreferrer"` — a security control,
 * not styling. `SvLink` makes that structural, so it cannot be forgotten per-link.
 *
 * ## Content boundary
 *
 * UI-04 owns the component, the layout and the link contract. It owns NO content: the legal
 * routes are the ones that already exist, and the FAQ link renders ONLY when the caller supplies
 * a route. Shipping a dead FAQ link to satisfy a label is exactly what §11.4 forbids — activating
 * the real role-aware FAQ route belongs to UI-05/UI-06.
 */
import { computed, ref, watch } from 'vue';
import type { RouteLocationRaw } from 'vue-router';
import SvLink from '@/components/ui/SvLink.vue';
import SvThemeToggle from '@/components/ui/SvThemeToggle.vue';
import { PUBLIC_LEGAL_DOCS, PUBLIC_LEGAL_TITLES, publicLegalLocation } from '@/router/publicRoutes';
import type { RoleIdentity } from '@/types/roles';
import { useAuthStore } from '@/stores/authStore';

const props = withDefaults(
  defineProps<{
    /**
     * The account whose documents these are.
     *
     * Phase UI-06 made the legal routes HOST-DERIVED: the destination is `/legal/data-policy` on
     * the current host, and the server-resolved account decides which document that is. The role
     * is therefore no longer a path segment, and this prop's remaining job is to say whether there
     * is an account at all — a public surface with no resolved context has no documents to link,
     * and linking some account's would be the cross-role leak §17.1 forbids.
     */
    legalRole?: RoleIdentity | null;
    /**
     * The FAQ destination. Supplied by the public layout now that `/faq` exists; omitted (and so
     * not rendered) anywhere it does not, rather than shipped dead.
     */
    faqTo?: RouteLocationRaw | null;
  }>(),
  { legalRole: null, faqTo: null },
);

/** Citrus Labs properties. External, new tab, safe rel — enumerated by ADR-024 / plan §11.1. */
const SOCIAL_LINKS = [
  { key: 'instagram', name: 'Instagram', href: 'https://www.instagram.com/@citruske' },
  { key: 'x', name: 'X', href: 'https://x.com/LabsCitrus' },
  { key: 'facebook', name: 'Facebook', href: 'https://www.facebook.com/profile.php?id=100063778943426' },
  { key: 'youtube', name: 'YouTube', href: 'https://www.youtube.com/@citrus-labs' },
  { key: 'linkedin', name: 'LinkedIn', href: 'https://linkedin.com/company/citrus-labs' },
] as const;

const CORPORATE_SITE = 'https://citruslabs.co.ke/';

/** Verbatim from plan §11.1. Never reworded. */
const COPYRIGHT = '© 2026 Citrus Labs. All Rights Reserved.';

const auth = useAuthStore();
const footer = ref<HTMLElement | null>(null);
const showPublicLinks = computed(() => auth.sessionState === 'anonymous' || auth.sessionState === 'invalidated');
const hasPublicLinks = computed(() => showPublicLinks.value && (props.legalRole !== null || props.faqTo !== null));

watch(showPublicLinks, (show) => {
  if (!show && footer.value?.querySelector('[data-testid="sv-footer-public-links"]')?.contains(document.activeElement)) {
    footer.value.querySelector<HTMLElement>('[data-testid="sv-footer-corporate"]')?.focus();
  }
});

/** The three legal documents, at the canonical role-free paths on the current host. */
const legalLinks = computed(() => {
  if (!showPublicLinks.value || props.legalRole === null) {
    return [];
  }

  return PUBLIC_LEGAL_DOCS.map((doc) => ({
    key: doc,
    label: PUBLIC_LEGAL_TITLES[doc],
    to: publicLegalLocation(doc) as RouteLocationRaw,
  }));
});
</script>

<template>
  <footer
    ref="footer"
    class="sv-fixed-footer"
    data-testid="sv-fixed-footer"
    :data-public-links="hasPublicLinks ? 'visible' : 'hidden'"
    :data-session-state="auth.sessionState"
  >
    <div
      class="mx-auto flex h-full max-w-sv-content flex-col justify-center gap-1 py-1.5 md:flex-row md:items-center md:justify-between md:gap-4 md:py-2"
    >
      <!--
        Row one: identity and legal.

        UI16-FOOTER-001: on a 360px phone this row wrapped freely into three lines, so the footer
        grew to 125px while the page reserved the 88px mobile token — the bottom ~37px of EVERY
        mobile page sat under the footer. Mobile now breaks deterministically: the copyright on its
        own line, then the links on at most two, at a compact size; tablet and desktop keep the one
        inline row. The mobile token is sized to that worst case, so the reserve covers it.
      -->
      <div
        class="flex gap-y-0.5 text-[0.6875rem] leading-4 md:flex-row md:flex-wrap md:items-center md:gap-x-4 md:gap-y-1 md:text-xs"
        :class="hasPublicLinks ? 'flex-col' : 'flex-row flex-wrap items-center gap-x-3'"
      >
        <span data-testid="sv-footer-copyright">{{ COPYRIGHT }}</span>

        <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 md:contents">
          <SvLink
            :href="CORPORATE_SITE"
            new-tab
            variant="quiet"
            class="min-h-sv-touch"
            data-testid="sv-footer-corporate"
          >
            Citrus Labs
          </SvLink>

          <nav
            v-if="showPublicLinks && (legalLinks.length || faqTo !== null)"
            aria-label="Legal and support"
            data-testid="sv-footer-public-links"
            class="flex flex-wrap items-center gap-x-3"
          >
            <SvLink
              v-for="link in legalLinks"
              :key="link.key"
              :to="link.to"
              variant="quiet"
              class="min-h-sv-touch"
              :data-testid="`sv-footer-${link.key}`"
            >
              {{ link.label }}
            </SvLink>
            <SvLink
              v-if="faqTo !== null"
              :to="faqTo"
              variant="quiet"
              class="min-h-sv-touch min-w-sv-touch justify-center"
              data-testid="sv-footer-faq"
            >
              FAQ
            </SvLink>
          </nav>
          <button
            v-if="auth.sessionState === 'error'"
            type="button"
            class="sv-focus-ring min-h-sv-touch rounded-control text-sv-link underline"
            @click="auth.bootstrap()"
          >
            Retry session check
          </button>
        </div>
      </div>

      <!-- Row two: social and the theme control. -->
      <div class="flex flex-wrap items-center justify-between gap-1 md:justify-start">
        <SvLink
          v-for="social in SOCIAL_LINKS"
          :key="social.key"
          :href="social.href"
          new-tab
          variant="quiet"
          :show-external-icon="false"
          class="min-h-sv-touch min-w-sv-touch justify-center text-[0.6875rem] md:text-xs"
          :data-testid="`sv-footer-${social.key}`"
        >
          <!-- Named in text, so the control is identifiable to a screen reader and at a glance. -->
          {{ social.name }}
        </SvLink>

        <SvThemeToggle />
      </div>
    </div>
  </footer>
</template>
