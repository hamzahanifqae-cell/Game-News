<?php
/**
 * Adsterra units for gamenews.online. Keys and script URLs are copied exactly from the Astro site
 * (src/lib/adsterra.ts), which copied them from the Adsterra dashboard; do not edit them by hand.
 *
 * Every banner is written with Adsterra's own tag, unchanged, by a one-line script that runs only
 * when the visitor has not rejected advertising cookies (window.gnAdsAllowed) and the screen size
 * matches. Adsterra's terms forbid altering the tag or hiding a loaded ad.
 */

if (!defined('ABSPATH')) {
	exit;
}

const GN_ADSTERRA_BANNER_SRC = 'https://bauval.org/22/';
const GN_ADSTERRA_NATIVE_KEY = '8a06355af567ff3c8b9f69df4cde6094';
const GN_ADSTERRA_SOCIAL_BAR_SRC = 'https://bauval.org/14/06f205a60c274329d77187c6598a975a';
const GN_ADSTERRA_POPUNDER_SRC = 'https://abscloud.org/1/017f788aaa300a445c2e5f48e98f83ca';

const GN_AD_MEDIA = [
	'desktop' => '(min-width: 768px)',
	'mobile'  => '(max-width: 767.98px)',
	'wide'    => '(min-width: 1024px)',
	'all'     => 'all',
];

function gn_ad_units(): array {
	return [
		'rectangle300x250'  => ['81ef00acec5f2ca29511c1e20baf73c2', 300, 250],
		'leaderboard728x90' => ['413bf59883af0d7558cecc6c92de9f51', 728, 90],
		'banner468x60'      => ['1d774ed4f30734de0240d5a23b164b82', 468, 60],
		'skyscraper160x300' => ['2a5d66d6a0c4ab04c8bb1096009bbe1a', 160, 300],
		'mobile320x50'      => ['3a7f7915e0554ad378be5703366157e2', 320, 50],
		'skyscraper160x600' => ['4fcafad22c758c511b79356003cd99ef', 160, 600],
	];
}

/** Adsterra's banner tag exactly as the dashboard gives it. */
function gn_ad_banner_tag(string $key, int $width, int $height): string {
	return "<script>\n  atOptions = {\n    'key' : '{$key}',\n    'format' : 'iframe',\n    'height' : {$height},\n    'width' : {$width},\n    'params' : {}\n  };\n</script>\n<script data-cfasync=\"false\" src=\"" . GN_ADSTERRA_BANNER_SRC . $key . '"></script>';
}

function gn_ad_write_script(string $tag_html, string $media = 'all'): string {
	$check = $media !== 'all' ? ' && window.matchMedia(`' . $media . '`).matches' : '';
	return 'if (window.gnAdsAllowed !== false' . $check . ') { document.write(atob(`' . base64_encode($tag_html) . '`)); }';
}

function gn_ad_async_script(string $src): string {
	return "if (window.gnAdsAllowed !== false) { var s = document.createElement('script'); s.async = true; s.setAttribute('data-cfasync', 'false'); s.src = " . wp_json_encode($src, JSON_UNESCAPED_SLASHES) . '; (document.body || document.documentElement).appendChild(s); }';
}

/** One banner, same markup as AdBanner.astro (scope data-astro-cid-xvp3rfvg). */
function gn_ad_banner(string $unit, string $media = 'all', string $class = ''): string {
	[$key, $width, $height] = gn_ad_units()[$unit];
	$cid = 'data-astro-cid-xvp3rfvg';
	return sprintf(
		'<div class="ad-banner %1$s" data-pagefind-ignore %2$s><div class="ad-banner-inner" %2$s><p class="ad-label" %2$s>Advertisement</p><div class="ad-slot" style="width:%3$dpx;min-height:%4$dpx" %2$s><script>%5$s</script></div></div></div>',
		esc_attr($class),
		$cid,
		$width,
		$height,
		gn_ad_write_script(gn_ad_banner_tag($key, $width, $height), GN_AD_MEDIA[$media] ?? $media)
	);
}

/** In-article 300x250, inserted after the 2nd top-level paragraph of single articles. */
function gn_in_article_ad(): string {
	[$key, $width, $height] = gn_ad_units()['rectangle300x250'];
	return sprintf(
		'<div class="ad-banner in-article-ad not-prose" data-pagefind-ignore=""><div class="ad-banner-inner"><p class="ad-label">Advertisement</p><div class="ad-slot" style="width:%dpx;min-height:%dpx"><script>%s</script></div></div></div>',
		$width,
		$height,
		gn_ad_write_script(gn_ad_banner_tag($key, $width, $height))
	);
}

add_filter('the_content', function (string $content): string {
	if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
		return $content;
	}
	// Count top-level paragraphs only (not paragraphs inside lists, quotes or tables).
	$depth = 0;
	$count = 0;
	$offset = 0;
	$length = strlen($content);
	while ($offset < $length && preg_match('#<(/?)(p|ul|ol|blockquote|table|figure|div)\b[^>]*>#i', $content, $m, PREG_OFFSET_CAPTURE, $offset)) {
		$tag = strtolower($m[2][0]);
		$closing = $m[1][0] === '/';
		$offset = $m[0][1] + strlen($m[0][0]);
		if ($tag === 'p') {
			if ($closing && $depth === 0 && ++$count === 2) {
				return substr($content, 0, $offset) . gn_in_article_ad() . substr($content, $offset);
			}
			continue;
		}
		$depth += $closing ? -1 : 1;
		$depth = max(0, $depth);
	}
	return $content . gn_in_article_ad();
}, 20);

function gn_native_ad(): string {
	$tag = '<script async fetchpriority="high" data-cfasync="false" src="https://bauval.org/21/' . GN_ADSTERRA_NATIVE_KEY . '"></script>';
	return '<div class="native-ad mt-10" data-pagefind-ignore><p class="mb-1 text-center text-[11px] uppercase tracking-[.06em] text-[#8a8f98]">Advertisement</p><script>' . gn_ad_write_script($tag) . '</script><div id="container-' . GN_ADSTERRA_NATIVE_KEY . '"></div></div>';
}
