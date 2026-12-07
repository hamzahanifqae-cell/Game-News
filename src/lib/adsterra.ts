/**
 * Adsterra ad units for gamenews.online. Keys and script URLs are copied exactly from the
 * Adsterra publisher dashboard; do not edit them by hand.
 */
export const ADSTERRA_BANNER_SRC = 'https://bauval.org/22/';

export const adsterraBanners = {
  rectangle300x250: { adKey: '81ef00acec5f2ca29511c1e20baf73c2', width: 300, height: 250 },
  leaderboard728x90: { adKey: '413bf59883af0d7558cecc6c92de9f51', width: 728, height: 90 },
  banner468x60: { adKey: '1d774ed4f30734de0240d5a23b164b82', width: 468, height: 60 },
  skyscraper160x300: { adKey: '2a5d66d6a0c4ab04c8bb1096009bbe1a', width: 160, height: 300 },
  mobile320x50: { adKey: '3a7f7915e0554ad378be5703366157e2', width: 320, height: 50 },
  skyscraper160x600: { adKey: '4fcafad22c758c511b79356003cd99ef', width: 160, height: 600 },
} as const;

type Unit = { adKey: string; width: number; height: number };
const b = adsterraBanners;

/**
 * Extra placements across the site (one named slot each). They reuse the existing units of the
 * same size for now; create a separate unit per slot in the Adsterra dashboard and paste its key
 * here to track each placement on its own.
 */
/* articleEnd, blogInFeed, blogBottom, pcRequirementsMid and appTop sit in a column beside a sidebar that is narrower than
   728px on some screens, so they use 468x60 (a cut-off ad hides part of the advertiser's banner). */
export const adPlacements: Record<string, { desktop: Unit; mobile: Unit }> = {
  homeMid: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  homeBottom: { desktop: b.rectangle300x250, mobile: b.rectangle300x250 },
  listInFeed: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  blogInFeed: { desktop: b.banner468x60, mobile: b.rectangle300x250 },
  categoryInFeed: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  gamesInFeed: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  articleEnd: { desktop: b.banner468x60, mobile: b.rectangle300x250 },
  appTop: { desktop: b.banner468x60, mobile: b.rectangle300x250 },
  appBottom: { desktop: b.rectangle300x250, mobile: b.rectangle300x250 },
  pcRequirementsMid: { desktop: b.banner468x60, mobile: b.rectangle300x250 },
  gamesTop: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  categoryBottom: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  listBottom: { desktop: b.leaderboard728x90, mobile: b.rectangle300x250 },
  blogBottom: { desktop: b.banner468x60, mobile: b.rectangle300x250 },
};

/** Second in-article 300x250, placed after the 8th paragraph of articles with 10+ paragraphs. */
export const IN_ARTICLE_SECOND = b.rectangle300x250;

export const ADSTERRA_NATIVE_KEY = '8a06355af567ff3c8b9f69df4cde6094';
export const ADSTERRA_NATIVE_SRC = `https://bauval.org/21/${ADSTERRA_NATIVE_KEY}`;
export const ADSTERRA_SOCIAL_BAR_SRC = 'https://bauval.org/14/06f205a60c274329d77187c6598a975a';
export const ADSTERRA_POPUNDER_SRC = 'https://abscloud.org/1/017f788aaa300a445c2e5f48e98f83ca';

/** Breakpoints used by the placements (match Tailwind md and lg). */
export const AD_MEDIA = {
  /* 1024-1279px screens tall enough for side rails use the phone-size banners (300x250, 320x50),
     because the narrowed page has no room for 728x90. */
  desktop: '(min-width: 768px) and (max-width: 1023.98px), (min-width: 1024px) and (max-height: 719.98px), (min-width: 1280px)',
  mobile: '(max-width: 767.98px), (min-width: 1024px) and (max-width: 1279.98px) and (min-height: 720px)',
  wide: '(min-width: 1024px)',
  /** Side rails need room beside the 1152px content column, and height for the whole 600px unit. */
  rails: '(min-width: 1024px) and (min-height: 720px)',
  /** Desktop/tablet screens WITHOUT side columns; filler ads there move into the side columns otherwise. */
  noRails: '(min-width: 768px) and (max-width: 1023.98px), (min-width: 1024px) and (max-height: 719.98px)',
  /** Phones only. */
  phone: '(max-width: 767.98px)',
  /** Anything without side columns (phones, tablets, short screens). */
  notRails: '(max-width: 1023.98px), (max-height: 719.98px)',
} as const;

/**
 * Inline JavaScript that writes an Adsterra tag into the page at this exact spot, unchanged,
 * but only when the visitor has not rejected advertising cookies (see ConsentBanner.astro,
 * which sets window.gnAdsAllowed in the <head>) and, if given, the media query matches.
 *
 * The tag HTML is passed base64-encoded so it needs no quote escaping (Markdoc escapes quotes,
 * and a literal "</script>" would end the surrounding script). document.write keeps Adsterra's
 * requirement that its scripts run where the ad appears, in page order.
 */
/**
 * Loads an Adsterra script that does not read `atOptions` (Social Bar, Popunder) without making the
 * page wait for it: the same script URL, added as an async script so it downloads alongside the
 * page instead of queuing behind the banner tags. Skipped if the visitor rejected advertising cookies.
 */
export function adsterraAsyncScript(src: string): string {
  return `if (window.gnAdsAllowed !== false) { var s = document.createElement('script'); s.async = true; s.setAttribute('data-cfasync', 'false'); s.src = ${JSON.stringify(src)}; (document.body || document.documentElement).appendChild(s); }`;
}

export function adsterraWriteScript(tagHtml: string, media?: string, fitBesideContent = false): string {
  const encoded = Buffer.from(tagHtml, 'utf8').toString('base64');
  const mediaCheck = media && media !== 'all' ? ` && window.matchMedia(\`${media}\`).matches` : '';
  // Side-column ads load only if they fit beside the page content (window.gnRailFits, BaseLayout).
  const fitCheck = fitBesideContent ? ' && (!window.gnRailFits || window.gnRailFits(document.currentScript))' : '';
  return `if (window.gnAdsAllowed !== false${mediaCheck}${fitCheck}) { document.write(atob(\`${encoded}\`)); }`;
}

/** Adsterra's banner tag exactly as the dashboard gives it. */
export function adsterraBannerTag(adKey: string, width: number, height: number): string {
  return `<script>
  atOptions = {
    'key' : '${adKey}',
    'format' : 'iframe',
    'height' : ${height},
    'width' : ${width},
    'params' : {}
  };
</script>
<script data-cfasync="false" src="${ADSTERRA_BANNER_SRC}${adKey}"></script>`;
}

/** Ads per page the site aims for, counted separately on desktop and on phones. */
export const AD_TARGET = 25;

/**
 * Ads the layout itself shows on every ad-eligible page: Social Bar, Popunder and the header banner
 * on both screens, plus the footer 468x60 on desktop only.
 */
export const LAYOUT_ADS = { desktop: 4, mobile: 3 } as const;

/** How many more ads a page needs to reach AD_TARGET, given the ads it already shows. */
export function adsToFill(own: { desktop: number; mobile: number }) {
  return {
    desktop: Math.max(0, AD_TARGET - LAYOUT_ADS.desktop - own.desktop),
    mobile: Math.max(0, AD_TARGET - LAYOUT_ADS.mobile - own.mobile),
  };
}

/** Banner sizes used in turn for filler slots, so a run of ads is not one size repeated. */
export const FILL_DESKTOP = [adsterraBanners.leaderboard728x90, adsterraBanners.rectangle300x250, adsterraBanners.banner468x60] as const;
/** For a run inside a column narrower than 728px (beside a sidebar): 468x60 in place of 728x90. */
export const FILL_NARROW = [adsterraBanners.banner468x60, adsterraBanners.rectangle300x250] as const;
export const FILL_MOBILE = [adsterraBanners.rectangle300x250, adsterraBanners.mobile320x50] as const;

/** Splits a top-up into `parts` groups (earlier groups get the extra), to place ads between sections. */
export function splitFill(fill: { desktop: number; mobile: number }, parts: number) {
  return Array.from({ length: parts }, (_, i) => ({
    desktop: Math.floor(fill.desktop / parts) + (i < fill.desktop % parts ? 1 : 0),
    mobile: Math.floor(fill.mobile / parts) + (i < fill.mobile % parts ? 1 : 0),
  }));
}
