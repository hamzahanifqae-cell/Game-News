import { defineMarkdocConfig, nodes, Markdoc } from '@astrojs/markdoc/config';
import { adsterraBanners, adsterraBannerTag, adsterraWriteScript, AD_MEDIA } from './src/lib/adsterra.ts';

const { Tag } = Markdoc;

/**
 * Article pages render their content with `<Content inArticleAd={true} />`. For those pages only,
 * the Adsterra 300x250 tag is inserted after the 2nd top-level paragraph (and a second one after the
 * 8th in articles of 10+ paragraphs), so Adsterra's own tag
 * (inline atOptions + invoke script, unaltered) sits in the HTML where the ad appears. Legal pages
 * and app profiles are rendered without the variable and get no ad.
 *
 * Plain HTML tags are used here (not an Astro component) so the markup matches AdBanner.astro.
 */
function inArticleAdTag(unit = adsterraBanners.rectangle300x250, media) {
  const { adKey, width, height } = unit;
  // Same consent-gated writer as AdBanner.astro: the exact Adsterra tag, base64-encoded so
  // Markdoc's quote escaping cannot change it.
  const write = adsterraWriteScript(adsterraBannerTag(adKey, width, height), media);
  return new Tag('div', { class: media ? 'ad-banner in-article-ad not-prose norails-only' : 'ad-banner in-article-ad not-prose', 'data-pagefind-ignore': '' }, [
    new Tag('div', { class: 'ad-banner-inner' }, [
      new Tag('p', { class: 'ad-label' }, ['Advertisement']),
      new Tag('div', { class: 'ad-slot', style: `width:${width}px;min-height:${height}px` }, [
        new Tag('script', {}, [write]),
      ]),
    ]),
  ]);
}

export default defineMarkdocConfig({
  nodes: {
    document: {
      ...nodes.document,
      transform(node, config) {
        const children = node.transformChildren(config);
        // inArticleAds = how many 300x250 ads to place in the text: after paragraphs 2, 4, 6, ...
        // (every 2nd), and any that don't fit go at the end of the text, so the count is exact.
        const wanted = Number(config.variables?.inArticleAds ?? (config.variables?.inArticleAd ? 1 : 0));
        if (wanted > 0) {
          const paraIdx = children.map((c, i) => (c?.name === 'p' ? i : -1)).filter((i) => i >= 0);
          const spots = [];
          for (let k = 1; k < paraIdx.length && spots.length < wanted; k += 2) spots.push(paraIdx[k]);
          const extra = wanted - spots.length;
          // The first 2 show on every screen; the rest only where there are no side columns
          // (on wide screens those ads sit in the side columns instead).
          const tag = (n) => (n < 2 ? inArticleAdTag() : inArticleAdTag(undefined, AD_MEDIA.notRails));
          spots.forEach((at, n) => { spots[n] = [at, n]; });
          for (const [at, n] of spots.reverse()) children.splice(at + 1, 0, tag(n));
          for (let e = 0; e < extra; e++) children.push(tag(spots.length + e));
        }
        return new Tag('article', node.transformAttributes(config), children);
      },
    },
  },
});
