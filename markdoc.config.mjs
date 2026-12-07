import { defineMarkdocConfig, nodes, Markdoc } from '@astrojs/markdoc/config';
import { adsterraBanners, adsterraBannerTag, adsterraWriteScript, IN_ARTICLE_SECOND } from './src/lib/adsterra.ts';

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
function inArticleAdTag(unit = adsterraBanners.rectangle300x250) {
  const { adKey, width, height } = unit;
  // Same consent-gated writer as AdBanner.astro: the exact Adsterra tag, base64-encoded so
  // Markdoc's quote escaping cannot change it.
  const write = adsterraWriteScript(adsterraBannerTag(adKey, width, height));
  return new Tag('div', { class: 'ad-banner in-article-ad not-prose', 'data-pagefind-ignore': '' }, [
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
        if (config.variables?.inArticleAd) {
          // First ad after the 2nd paragraph; a second one after the 8th, only in longer articles
          // (at least 10 paragraphs), so the two are always well apart.
          const paraIdx = children.map((c, i) => (c?.name === 'p' ? i : -1)).filter((i) => i >= 0);
          if (paraIdx.length >= 10) children.splice(paraIdx[7] + 1, 0, inArticleAdTag(IN_ARTICLE_SECOND));
          const first = paraIdx.length >= 2 ? paraIdx[1] : -1;
          children.splice(first >= 0 ? first + 1 : children.length, 0, inArticleAdTag());
        }
        return new Tag('article', node.transformAttributes(config), children);
      },
    },
  },
});
