<?php
/**
 * YSF Pages Manager & Dynamic Site Identity Tokens
 * Manages selectable general pages (About Us, Contact Us, Privacy Policy, Disclaimer,
 * Terms of Service, Cookie Policy, DMCA, Affiliate Disclosure) from YSF Profile.
 *
 * @package YSF_Crochet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve normalized website owner, email, and brand name across YSF Profile,
 * Customizer, and WordPress general settings.
 */
function ysf_get_site_identity() {
	$owner_name = trim( (string) get_theme_mod( 'ysf_author_name', '' ) );
	if ( '' === $owner_name ) {
		$owner_name = trim( (string) get_option( 'ysf_pages_owner_name', '' ) );
	}
	if ( '' === $owner_name ) {
		$welcome_title = (string) get_theme_mod( 'ysf_welcome_title', '' );
		if ( preg_match( '/Hi,\s*I[\'\x{2019}]?m\s+([^!.,\r\n]+)/iu', $welcome_title, $matches ) ) {
			$owner_name = trim( $matches[1] );
		}
	}
	if ( '' === $owner_name ) {
		$current_user = wp_get_current_user();
		if ( $current_user && ! empty( $current_user->display_name ) ) {
			$candidate = trim( $current_user->display_name );
			if ( ! in_array( strtolower( $candidate ), array( 'admin', 'administrator', 'sally' ), true ) ) {
				$owner_name = $candidate;
			}
		}
	}
	if ( '' === $owner_name ) {
		$owner_name = 'Clara';
	}

	$site_name = trim( (string) get_option( 'ysf_pages_site_name', '' ) );
	if ( '' === $site_name ) {
		$site_name = trim( (string) get_bloginfo( 'name' ) );
	}
	if ( '' === $site_name ) {
		$site_name = 'Our Website';
	}

	$contact_email = trim( (string) get_option( 'ysf_pages_contact_email', '' ) );
	if ( '' === $contact_email || ! is_email( $contact_email ) ) {
		$contact_email = trim( (string) get_option( 'admin_email', '' ) );
	}
	if ( '' === $contact_email ) {
		$host          = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$clean_host    = preg_replace( '/^www\./i', '', (string) $host );
		$contact_email = 'contact@' . ( $clean_host ?: 'example.com' );
	}

	return array(
		'owner_name'    => $owner_name,
		'site_name'     => $site_name,
		'contact_email' => $contact_email,
		'site_url'      => home_url( '/' ),
	);
}

/**
 * Dynamic shortcodes so generated pages stay synced whenever Name, Email,
 * or Website Name changes in YSF Profile.
 */
function ysf_register_identity_shortcodes() {
	add_shortcode( 'ysf_site_name', function() {
		$id = ysf_get_site_identity();
		return esc_html( $id['site_name'] );
	} );

	add_shortcode( 'ysf_owner_name', function() {
		$id = ysf_get_site_identity();
		return esc_html( $id['owner_name'] );
	} );

	add_shortcode( 'ysf_contact_email', function( $atts ) {
		$atts = shortcode_atts( array( 'link' => '1' ), $atts );
		$id   = ysf_get_site_identity();
		if ( '0' === (string) $atts['link'] ) {
			return esc_html( $id['contact_email'] );
		}
		return '<a href="mailto:' . esc_attr( $id['contact_email'] ) . '">' . esc_html( $id['contact_email'] ) . '</a>';
	} );

	add_shortcode( 'ysf_site_url', function() {
		$id = ysf_get_site_identity();
		return '<a href="' . esc_url( $id['site_url'] ) . '">' . esc_html( $id['site_url'] ) . '</a>';
	} );

	add_shortcode( 'ysf_current_year', function() {
		return esc_html( gmdate( 'Y' ) );
	} );
}
add_action( 'init', 'ysf_register_identity_shortcodes' );

/**
 * Replace identity tokens even in plain HTML contexts if shortcode tags appear inside attributes/text.
 */
function ysf_replace_identity_tokens( $content ) {
	if ( empty( $content ) || false === strpos( $content, '[ysf_' ) ) {
		return $content;
	}
	return do_shortcode( $content );
}
add_filter( 'the_content', 'ysf_replace_identity_tokens', 11 );

/**
 * Catalog of selectable general pages managed in YSF Profile.
 */
function ysf_get_pages_catalog() {
	return array(
		'about-us'             => array(
			'slug'         => 'about-us',
			'title'        => 'About Us',
			'footer_label' => 'About',
			'template'     => 'page-about-us.php',
			'description'  => 'General story & website introduction featuring your Name, Website Name, and Contact Email.',
		),
		'contact-us'           => array(
			'slug'         => 'contact-us',
			'title'        => 'Contact Us',
			'footer_label' => 'Contact',
			'template'     => 'page-contact-us.php',
			'description'  => 'Includes working contact form plus direct email link.',
		),
		'privacy-policy'       => array(
			'slug'         => 'privacy-policy',
			'title'        => 'Privacy Policy',
			'footer_label' => 'Privacy Policy',
			'template'     => '',
			'description'  => 'General GDPR, AdSense cookies, analytics, and data protection policy.',
		),
		'disclaimer'           => array(
			'slug'         => 'disclaimer',
			'title'        => 'Disclaimer',
			'footer_label' => 'Disclaimer',
			'template'     => '',
			'description'  => 'General informational content & external links disclaimer.',
		),
		'terms-of-service'     => array(
			'slug'         => 'terms-of-service',
			'title'        => 'Terms & Conditions',
			'footer_label' => 'Terms',
			'template'     => '',
			'description'  => 'Standard terms of use, intellectual property, and liability limits.',
		),
		'cookie-policy'        => array(
			'slug'         => 'cookie-policy',
			'title'        => 'Cookie Policy',
			'footer_label' => 'Cookie Policy',
			'template'     => '',
			'description'  => 'Explains essential, analytics, and advertising cookies clearly.',
		),
		'dmca-policy'          => array(
			'slug'         => 'dmca-policy',
			'title'        => 'DMCA & Copyright Policy',
			'footer_label' => 'DMCA',
			'template'     => '',
			'description'  => 'Copyright ownership & DMCA takedown notice contact procedure.',
		),
		'affiliate-disclosure' => array(
			'slug'         => 'affiliate-disclosure',
			'title'        => 'Affiliate Disclosure',
			'footer_label' => 'Affiliate Disclosure',
			'template'     => '',
			'description'  => 'FTC-compliant disclosure for affiliate links and recommendations.',
		),
	);
}

/**
 * Default selected pages before the user saves custom selections.
 */
function ysf_get_selected_page_slugs() {
	$saved = get_option( 'ysf_selected_pages', null );
	if ( null === $saved || ! is_array( $saved ) ) {
		return array( 'about-us', 'contact-us', 'privacy-policy', 'disclaimer' );
	}
	return array_values( array_filter( array_map( 'sanitize_key', $saved ) ) );
}

/**
 * General, niche-agnostic HTML templates with dynamic identity tokens.
 */
function ysf_get_general_page_content( $slug ) {
	$updated_date = gmdate( 'F j, Y' );

	switch ( $slug ) {
		case 'about-us':
			return <<<HTML
<p>Welcome to <strong>[ysf_site_name]</strong> ([ysf_site_url])!</p>
<p>Hi, I'm <strong>[ysf_owner_name]</strong>, the creator and editor behind <strong>[ysf_site_name]</strong>. I started this website to share helpful, well-researched guides, practical ideas, and everyday inspiration in a clear and approachable way.</p>
<h3>Our Mission</h3>
<p>At <strong>[ysf_site_name]</strong>, our goal is simple: to create reliable, easy-to-follow content that saves you time, sparks creativity, and helps you get real value from every article you read.</p>
<h3>Why Trust [ysf_site_name]?</h3>
<ul>
<li><strong>Carefully Curated Guides:</strong> Every article is written and reviewed with clarity and usefulness in mind.</li>
<li><strong>Reader-First Approach:</strong> We keep things straightforward, honest, and easy to navigate.</li>
<li><strong>Continuous Updates:</strong> We regularly refresh our content to stay helpful and relevant.</li>
</ul>
<h3>Get in Touch</h3>
<p>Have a question, suggestion, or collaboration inquiry? I would love to hear from you! You can reach me directly at [ysf_contact_email].</p>
<p>Thank you for visiting <strong>[ysf_site_name]</strong>!</p>
HTML;

		case 'contact-us':
			return <<<HTML
<p>We love hearing from our readers! Whether you have a question about an article, feedback to share, a correction, or a partnership inquiry, feel free to get in touch with <strong>[ysf_owner_name]</strong> and the team at <strong>[ysf_site_name]</strong>.</p>
<p><strong>Website:</strong> [ysf_site_name] ([ysf_site_url])<br>
<strong>Contact Person:</strong> [ysf_owner_name]<br>
<strong>Direct Email:</strong> [ysf_contact_email]</p>
<p>You can send us a message using the form below, and we will do our best to respond within 24&ndash;48 business hours.</p>
HTML;

		case 'privacy-policy':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p>At <strong>[ysf_site_name]</strong>, accessible from [ysf_site_url], one of our main priorities is the privacy of our visitors. This Privacy Policy document explains the types of information that are collected and recorded by <strong>[ysf_site_name]</strong> and how we use it.</p>
<p>If you have additional questions or require more information about our Privacy Policy, do not hesitate to contact <strong>[ysf_owner_name]</strong> at [ysf_contact_email].</p>
<h2>1. Information We Collect</h2>
<p>When you visit or interact with <strong>[ysf_site_name]</strong>, we may collect information you voluntarily provide to us (such as your name and email address when submitting our contact form or leaving a comment) as well as standard non-personally identifying log data.</p>
<h2>2. Log Files</h2>
<p><strong>[ysf_site_name]</strong> follows a standard procedure of using log files. These files log visitors when they visit websites. The information collected includes internet protocol (IP) addresses, browser type, Internet Service Provider (ISP), date and time stamp, referring/exit pages, and possibly the number of clicks. This information is not linked to anything personally identifiable and is used for analyzing trends, administering the site, and gathering demographic information.</p>
<h2>3. Cookies and Web Beacons</h2>
<p>Like many websites, <strong>[ysf_site_name]</strong> uses cookies to store information including visitors' preferences and the pages on the website that the visitor accessed or visited. This information helps us optimize user experience by customizing our content based on visitors' browser type and other preferences.</p>
<h2>4. Google DoubleClick DART Cookie &amp; Advertising Partners</h2>
<p>Third-party ad servers or ad networks (including Google AdSense) may use technologies like cookies, JavaScript, or Web Beacons in their respective advertisements and links that appear on <strong>[ysf_site_name]</strong>. They automatically receive your IP address when this occurs. These technologies are used to measure the effectiveness of advertising campaigns and personalize advertising content.</p>
<p>Note that <strong>[ysf_site_name]</strong> has no access to or control over cookies used by third-party advertisers. You can manage or disable cookies through your individual browser options or via Google's Ads Settings.</p>
<h2>5. GDPR &amp; CCPA Data Protection Rights</h2>
<p>Depending on your region (such as the European Economic Area under GDPR or California under CCPA), you have the right to request access to, correction of, or deletion of personal data we hold about you. To exercise any of these rights, please email us at [ysf_contact_email].</p>
<h2>6. Children's Information</h2>
<p><strong>[ysf_site_name]</strong> does not knowingly collect any Personal Identifiable Information from children under the age of 13. If you believe your child provided this kind of information on our website, please contact us immediately at [ysf_contact_email] and we will promptly remove it.</p>
<h2>7. Consent &amp; Updates</h2>
<p>By using our website, you hereby consent to our Privacy Policy and agree to its terms. Any changes made to this document will be posted on this page.</p>
HTML;

		case 'disclaimer':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p>All the information published on <strong>[ysf_site_name]</strong> ([ysf_site_url]) is published in good faith and for general informational and educational purposes only.</p>
<h2>1. Accuracy &amp; Completeness</h2>
<p><strong>[ysf_owner_name]</strong> and <strong>[ysf_site_name]</strong> do not make any warranties regarding the completeness, reliability, or accuracy of this information. Any action you take upon the information you find on this website is strictly at your own risk, and <strong>[ysf_site_name]</strong> will not be liable for any losses or damages in connection with the use of our website.</p>
<h2>2. No Professional Advice</h2>
<p>The content available on <strong>[ysf_site_name]</strong> does not constitute legal, financial, medical, or certified professional advice. Always consult a qualified professional before making important decisions based on general online articles.</p>
<h2>3. External Links</h2>
<p>From our website, you may visit other external websites by following hyperlinks. While we strive to provide only quality links to useful and ethical websites, we have no control over the content and nature of those external sites. Site owners and content may change without notice.</p>
<h2>4. Contact</h2>
<p>If you require any more information or have any questions about our site's disclaimer, please feel free to contact <strong>[ysf_owner_name]</strong> at [ysf_contact_email].</p>
HTML;

		case 'terms-of-service':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p>Welcome to <strong>[ysf_site_name]</strong>! By accessing this website at [ysf_site_url], you agree to be bound by these Terms &amp; Conditions. If you do not agree with any part of these terms, please discontinue use of <strong>[ysf_site_name]</strong>.</p>
<h2>1. Intellectual Property</h2>
<p>Unless otherwise stated, <strong>[ysf_owner_name]</strong> / <strong>[ysf_site_name]</strong> owns the intellectual property rights for all original text, guides, and layout published on this website. You may view and print pages for personal, non-commercial use only. Republishing, selling, or redistributing full content without written permission is prohibited.</p>
<h2>2. Acceptable Use</h2>
<p>You agree not to use <strong>[ysf_site_name]</strong> in any way that causes damage to the website, impairs accessibility, or involves unlawful, fraudulent, or automated scraping activities.</p>
<h2>3. User Comments &amp; Submissions</h2>
<p>Parts of this website may allow users to post comments or send inquiries. <strong>[ysf_site_name]</strong> reserves the right to monitor and remove any comments deemed inappropriate, offensive, spam, or in breach of these Terms.</p>
<h2>4. Limitation of Liability</h2>
<p>In no event shall <strong>[ysf_owner_name]</strong> or <strong>[ysf_site_name]</strong> be held liable for anything arising out of or in any way connected with your use of this website.</p>
<h2>5. Governing Law &amp; Contact</h2>
<p>We reserve the right to revise these Terms at any time. Questions about these Terms &amp; Conditions may be sent to [ysf_contact_email].</p>
HTML;

		case 'cookie-policy':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p>This Cookie Policy explains how <strong>[ysf_site_name]</strong> ([ysf_site_url]) uses cookies and similar technologies when you visit our website.</p>
<h2>What Are Cookies?</h2>
<p>Cookies are small text files stored on your browser or device by websites you visit. They help websites function properly, remember your preferences, and understand how visitors interact with pages.</p>
<h2>Types of Cookies We Use</h2>
<ul>
<li><strong>Essential Cookies:</strong> Necessary for core site navigation, security, and form submissions.</li>
<li><strong>Preference Cookies:</strong> Remember choices you make to give you a smoother browsing experience.</li>
<li><strong>Analytics Cookies:</strong> Help us understand visitor traffic and popular pages in aggregated form.</li>
<li><strong>Advertising Cookies:</strong> Used by advertising partners (if enabled) to serve relevant ads and limit ad repetition.</li>
</ul>
<h2>Managing Cookies</h2>
<p>You can restrict, block, or delete cookies at any time through your web browser settings. Disabling some cookies may affect how certain features work on the site.</p>
<h2>Contact</h2>
<p>If you have questions about our Cookie Policy, contact <strong>[ysf_owner_name]</strong> at [ysf_contact_email].</p>
HTML;

		case 'dmca-policy':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p><strong>[ysf_site_name]</strong> ([ysf_site_url]) respects the intellectual property rights of creators, photographers, and publishers worldwide and expects users to do the same.</p>
<h2>Filing a Copyright / DMCA Notice</h2>
<p>If you believe any material published on <strong>[ysf_site_name]</strong> infringes upon a copyright that you own or represent, please send a written notice to <strong>[ysf_owner_name]</strong> at [ysf_contact_email] containing the following details:</p>
<ol>
<li>Identification of the copyrighted work claimed to have been infringed.</li>
<li>Exact URL(s) on [ysf_site_url] where the material in question appears.</li>
<li>Your contact information (name, organization if applicable, and email address).</li>
<li>A good-faith statement that the disputed use is not authorized by the copyright owner, its agent, or the law.</li>
<li>A statement under penalty of perjury that the information in your notice is accurate and that you are authorized to act on the copyright owner's behalf.</li>
</ol>
<p>Upon receiving a valid notice, we will review and promptly remove or credit the requested material.</p>
HTML;

		case 'affiliate-disclosure':
			return <<<HTML
<p><em>Last updated: {$updated_date}</em></p>
<p>Transparency with our readers is a top priority at <strong>[ysf_site_name]</strong> ([ysf_site_url]).</p>
<h2>Affiliate Links &amp; Recommendations</h2>
<p>Some articles and resource pages on <strong>[ysf_site_name]</strong> may contain affiliate links. If you click on one of these links and make a purchase, <strong>[ysf_owner_name]</strong> / <strong>[ysf_site_name]</strong> may earn a small commission at <strong>no extra cost to you</strong>.</p>
<h2>Editorial Integrity</h2>
<p>We only recommend products, tools, and resources that we genuinely believe are useful to our audience. Any affiliate commission helps support the hosting, research, and maintenance costs required to keep content on <strong>[ysf_site_name]</strong> free for everyone.</p>
<h2>Questions</h2>
<p>If you have any questions regarding our affiliate relationships, please email us at [ysf_contact_email].</p>
HTML;
	}

	return '';
}

/**
 * Find an existing WordPress page matching one of our managed slugs.
 */
function ysf_find_managed_page( $slug ) {
	$saved_ids = get_option( 'ysf_generated_page_ids', array() );
	if ( is_array( $saved_ids ) && ! empty( $saved_ids[ $slug ] ) ) {
		$post = get_post( absint( $saved_ids[ $slug ] ) );
		if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
			return $post;
		}
	}

	$by_path = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $by_path && 'trash' !== $by_path->post_status ) {
		return $by_path;
	}

	return null;
}

/**
 * Create / publish selected pages and sync page visibility options.
 */
function ysf_sync_selected_pages( $selected_slugs, $overwrite_existing = false ) {
	$catalog       = ysf_get_pages_catalog();
	$clean_slugs   = array();
	foreach ( (array) $selected_slugs as $slug ) {
		$slug = sanitize_key( $slug );
		if ( isset( $catalog[ $slug ] ) ) {
			$clean_slugs[] = $slug;
		}
	}
	$clean_slugs = array_values( array_unique( $clean_slugs ) );

	update_option( 'ysf_selected_pages', $clean_slugs );

	$page_ids = get_option( 'ysf_generated_page_ids', array() );
	if ( ! is_array( $page_ids ) ) {
		$page_ids = array();
	}

	$created = 0;
	$updated = 0;

	foreach ( $clean_slugs as $slug ) {
		$meta     = $catalog[ $slug ];
		$content  = ysf_get_general_page_content( $slug );
		$existing = ysf_find_managed_page( $slug );

		if ( $existing ) {
			$post_update = array(
				'ID'          => $existing->ID,
				'post_status' => 'publish',
			);
			if ( $overwrite_existing || '' === trim( (string) $existing->post_content ) ) {
				$post_update['post_content'] = $content;
			}
			wp_update_post( $post_update );

			if ( ! empty( $meta['template'] ) ) {
				update_post_meta( $existing->ID, '_wp_page_template', $meta['template'] );
			}
			$page_ids[ $slug ] = $existing->ID;
			$updated++;
		} else {
			$new_id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_title'   => $meta['title'],
				'post_name'    => $meta['slug'],
				'post_content' => $content,
				'post_status'  => 'publish',
			) );
			if ( $new_id && ! is_wp_error( $new_id ) ) {
				if ( ! empty( $meta['template'] ) ) {
					update_post_meta( $new_id, '_wp_page_template', $meta['template'] );
				}
				$page_ids[ $slug ] = (int) $new_id;
				$created++;
			}
		}

		if ( 'privacy-policy' === $slug && ! empty( $page_ids[ $slug ] ) ) {
			update_option( 'wp_page_for_privacy_policy', (int) $page_ids[ $slug ] );
		}
	}

	update_option( 'ysf_generated_page_ids', $page_ids );

	return array(
		'selected' => $clean_slugs,
		'created'  => $created,
		'updated'  => $updated,
	);
}

/**
 * Build dynamic footer links strictly from selected pages.
 */
function ysf_get_footer_page_links() {
	$catalog  = ysf_get_pages_catalog();
	$selected = ysf_get_selected_page_slugs();
	$links    = array();

	foreach ( $selected as $slug ) {
		if ( ! isset( $catalog[ $slug ] ) ) {
			continue;
		}
		$page = ysf_find_managed_page( $slug );
		$url  = $page ? get_permalink( $page->ID ) : home_url( '/' . $slug . '/' );
		$links[] = array(
			'slug'  => $slug,
			'label' => $catalog[ $slug ]['footer_label'],
			'url'   => $url,
		);
	}

	return $links;
}
