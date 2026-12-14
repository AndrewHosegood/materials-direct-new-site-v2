<?php
/**
 * Materials Direct functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Materials_Direct
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function materials_direct_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on Materials Direct, use a find and replace
		* to change 'materials-direct' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'materials-direct', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'materials-direct' ),
			'action-bar-top-right' => esc_html__( 'action-bar-top-right', 'materials-direct' ),
			'manufacturing-services' => esc_html__( 'manufacturing-services', 'materials-direct' ),
			'service-sectors' => esc_html__( 'service-sectors', 'materials-direct' ),
			'useful-links' => esc_html__( 'useful-links', 'materials-direct' ),
			'page-navigation' => esc_html__( 'page-navigation', 'materials-direct' ),
			'page-not-found' => esc_html__( 'page-not-found', 'materials-direct' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'materials_direct_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	/**
	 * ADD THIS: Declare WooCommerce support
	 * This enables proper template handling, product gallery features (zoom, lightbox, slider),
	 * and ensures category/shop archives use the correct templates.
	 */
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 800,
		'product_grid'          => array(
			'default_columns' => 3,  // Matches your custom 3-column change
			'default_rows'    => 4,
			'min_columns'     => 3,
			'max_columns'     => 3,
		),
	) );


}
add_action( 'after_setup_theme', 'materials_direct_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function materials_direct_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'materials_direct_content_width', 640 );
}
add_action( 'after_setup_theme', 'materials_direct_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function materials_direct_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'materials-direct' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'materials-direct' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'materials_direct_widgets_init' );

/**
 * Enqueue scripts and styles.
 */
function materials_direct_scripts() {

	wp_enqueue_style( 'materials-direct-style', get_stylesheet_uri(), array(), _S_VERSION );
	wp_style_add_data( 'materials-direct-style', 'rtl', 'replace' );

	$js_file = get_template_directory() . '/js/scripts.js';
	$version = file_exists( $js_file ) ? filemtime( $js_file ) : '1.0';

	wp_enqueue_script(
		'materials-direct-scripts',
		get_template_directory_uri() . '/js/scripts.js',
		array(),
		$version,
		true
	);

	wp_enqueue_script( 'owl-scripts', get_template_directory_uri() . '/js/owl.carousel.min.js', array(), _S_VERSION, true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css', array(), '6.6.0' );
	wp_enqueue_style( 'owl-carousel-1', get_template_directory_uri() .'/css/owl.carousel.min.css', array(), _S_VERSION );
	wp_enqueue_style( 'owl-carousel-2', get_template_directory_uri() .'/css/owl.theme.default.min.css', array(), _S_VERSION );

	// Enqueue main.css after WooCommerce styles
	wp_enqueue_style(
		'materials-direct-main',
		get_template_directory_uri() . '/css/main.css',
		array( 'woocommerce-general' ), 
		filemtime( get_template_directory() . '/css/main.css' ), 
		'all' 
	);


}
add_action( 'wp_enqueue_scripts', 'materials_direct_scripts', 20 );



/**
 * Enqueue Font Awesome, custom admin CSS and JavaScript.
 *
 * Only load these assets on the three specified admin pages.
 */
function materials_direct_admin_assets( $hook_suffix ) {

    // Admin pages permitted to load these assets.
    $allowed_pages = array(
        'admin_page_shipment_details',
        'calendar_page_view_admin',
        'calendar_page_view_options',
        'toplevel_page_custompage',
        'calendar_page_view_superadmin',
    );

    // Stop if this is not one of our custom admin pages.
    if ( ! in_array( $hook_suffix, $allowed_pages, true ) ) {
        return;
    }

    /*
     * Font Awesome 6.6.0
     */
    wp_enqueue_style(
        'font-awesome-admin',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css',
        array(),
        '6.6.0'
    );

    /*
     * Custom admin CSS.
     */
    $css_file = get_template_directory() . '/css/admin-custom.css';

    if ( file_exists( $css_file ) ) {

        wp_enqueue_style(
            'materials-direct-admin',
            get_template_directory_uri() . '/css/admin-custom.css',
            array( 'font-awesome-admin' ),
            filemtime( $css_file )
        );

    }

    /*
     * Custom admin JavaScript.
     */
    $js_file = get_template_directory() . '/js/admin-js.js';

    if ( file_exists( $js_file ) ) {

        wp_enqueue_script(
            'materials-direct-admin',
            get_template_directory_uri() . '/js/admin-js.js',
            array( 'jquery' ),
            filemtime( $js_file ),
            true
        );

		if ('admin_page_shipment_details' === $hook_suffix && md_is_calendar_superadmin()) {

			wp_localize_script(
				'materials-direct-admin',
				'mdCalendarShipmentAssignment',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce(
						'md_calendar_shipment_assignment_nonce'
					),
				)
			);
		}

		/*
		* Section 2 and Section 3 AJAX configuration.
		*
		* Section 2:
		* Registered Calendar Operators only.
		*
		* Section 3:
		* All eligible Administrators and Shop Managers.
		*
		* Individual Section 3 operations remain protected
		* by their own server-side permission checks.
		*/
		if (
			'admin_page_shipment_details' === $hook_suffix &&
			current_user_can( 'manage_woocommerce' )
		) {

			$current_user = wp_get_current_user();

			$allowed_roles = array(
				'administrator',
				'shop_manager'
			);

			$has_allowed_role = ! empty(
				array_intersect(
					$allowed_roles,
					(array) $current_user->roles
				)
			);

			if ( $has_allowed_role ) {

				/*
				* Determine whether the current user
				* is a registered Calendar Operator.
				*/
				$is_calendar_operator = (
					1 === (int) get_user_meta(
						$current_user->ID,
						'_md_calendar_operator',
						true
					)
				);

				/*
				* Section 2 AJAX configuration.
				*
				* Retain the existing registered
				* Calendar Operator restriction.
				*/
				if ( $is_calendar_operator ) {

					wp_localize_script(
						'materials-direct-admin',
						'mdCalendarSection2',
						array(
							'ajax_url' => admin_url(
								'admin-ajax.php'
							),
							'nonce' => wp_create_nonce(
								'md_calendar_section_2_nonce'
							)
						)
					);

				}

				/*
				* Section 3 AJAX configuration.
				*
				* Available to Administrators and
				* Shop Managers regardless of their
				* Calendar Operator registration.
				*
				* This does not grant permission to
				* answer, approve, Undo or manage
				* concessions.
				*/
				wp_localize_script(
					'materials-direct-admin',
					'mdCalendarSection3',
					array(
						'ajax_url' => admin_url(
							'admin-ajax.php'
						),
						'nonce' => wp_create_nonce(
							'md_calendar_section_3_nonce'
						)
					)
				);

			}

		}		

		/*
		if ('admin_page_shipment_details' === $hook_suffix && current_user_can( 'manage_woocommerce' )) {

			$current_user = wp_get_current_user();

			if (
				array_intersect(
					array(
						'administrator',
						'shop_manager',
					),
					(array) $current_user->roles
				) &&
				1 === (int) get_user_meta(
					$current_user->ID,
					'_md_calendar_operator',
					true
				)
			) {

				wp_localize_script(
					'materials-direct-admin',
					'mdCalendarSection2',
					array(
						'ajax_url' => admin_url(
							'admin-ajax.php'
						),
						'nonce' => wp_create_nonce(
							'md_calendar_section_2_nonce'
						),
					)
				);

				wp_localize_script(
					'materials-direct-admin',
					'mdCalendarSection3',
					array(
						'ajax_url' => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce(
							'md_calendar_section_3_nonce'
						)
					)
				);

			}

		}
		*/

        if ( 'calendar_page_view_superadmin' === $hook_suffix ) {

            $current_user = wp_get_current_user();

            if (
                in_array(
                    'administrator',
                    (array) $current_user->roles,
                    true
                ) &&
                current_user_can( 'manage_options' ) &&
                md_is_calendar_superadmin()
            ) {

                wp_localize_script(
                    'materials-direct-admin',
                    'mdCalendarSuperadmin',
                    array(
                        'ajax_url' => admin_url( 'admin-ajax.php' ),
                        'nonce'    => wp_create_nonce(
                            'md_calendar_superadmin_nonce'
                        ),
                    )
                );

            }

        }

        /*
         * Operator and Machine AJAX configuration.
         *
         * Only available on the View Options page
         * to assigned Calendar Superadmins.
         */
        if (
            'calendar_page_view_options' === $hook_suffix &&
            md_is_calendar_superadmin()
        ) {

            wp_localize_script(
                'materials-direct-admin',
                'mdCalendarOperator',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'nonce'    => wp_create_nonce(
                        'md_calendar_operator_nonce'
                    ),
                )
            );

            wp_localize_script(
                'materials-direct-admin',
                'mdCalendarMachine',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'nonce'    => wp_create_nonce(
                        'md_calendar_machine_nonce'
                    ),
                )
            );

        }

    }

}

add_action( 'admin_enqueue_scripts', 'materials_direct_admin_assets' );



/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}


add_action( 'wp_enqueue_scripts', function() {
    if ( function_exists( 'is_woocommerce' ) ) {
        wp_enqueue_script( 'wc-cart-fragments' );
    }
}, 20 );





/* BEGIN CUSTOM FUNCTIONS */

// DYNAMICALLY CREATE A 'COST PER CM' VALUE IN THE PRODUCT PAGE BACKEND
require_once('includes/dynamically-create-cost-per-cm.php');
// DYNAMICALLY CREATE A 'COST PER CM' VALUE IN THE PRODUCT PAGE BACKEND

// FORCE CORRECT FROM ADDRESS FOR CUSTOM EMAILS 
require_once('includes/force-correct-from-address.php');
// FORCE CORRECT FROM ADDRESS FOR CUSTOM EMAILS 

// Generate and display PPP for testing
require_once('includes/acf_global_options.php');
// Generate and display PPP for testing

// **** THEME ALGORITHM AND CORE FUNCTIONALITY ****
require_once('includes/generate_nonce_value.php'); // generate cache busting nonce value 
require_once('includes/algorithm_and_core_functionality_v3.php'); // the good stuff (the core logic)
// **** THEME ALGORITHM AND CORE FUNCTIONALITY ****

// Add special price button for internal salesman
require_once('includes/product-page-special-price-button.php');
require_once('includes/special-price-hide-flycart-discount.php');
// Add special price button for internal salesman

// Display the Custom Shipping Address on the cart and checkout pages
require_once('includes/display_custom_shipping_address_on_cart_and_checkout_page.php');
// Display the Custom Shipping Address on the cart and checkout pages

// Lets make sure that a product cannot be added to cart if width length and qty is empty
require_once('includes/custom-price-add-to-cart-validation.php');
// Lets make sure that a product cannot be added to cart if width length and qty is empty

// CODE FOR BYPASSING WORDPRESS BLOCK ON DXF/SVG FILES
require_once('includes/allow-svg-upload.php');
require_once('includes/allow-dxf-upload.php');
// CODE FOR BYPASSING WORDPRESS BLOCK ON DXF/SVG FILES

// Reposition product title on product page
require_once('includes/reposition-product-title-on-product-page.php');
// Reposition product title on product page

// Remove breadcrumbs from product page
require_once('includes/remove-breadcrumbs-from-product-page.php');
// Remove breadcrumbs from product page

// remove different shipping address option on checkout page
require_once('includes/checkout-remove-different-shipping-address.php');
// remove different shipping address option on checkout page

// Add discount chart to product page
require_once('includes/add-discount-chart-to-product-page.php');
// Add discount chart to product page

// Inject custom css in header for is_single_product
require_once('includes/inject-custom-css-in-head-for-issingleproduct.php');
// Inject custom css in header for is_single_product

// Add dab terms to checkout 
require_once('includes/add-dap-terms-to-checkout.php');
// Add dab terms to checkout

// Prevent duplicate orders merging in the cart
require_once('includes/prevent-duplicate-order-merge.php');
// Prevent duplicate orders merging in the cart

// Related products styling
require_once('includes/related-products-styling.php');
// Related products styling

// Custom product page tabs
require_once('includes/custom-product-tabs.php');
// Custom product page tabs

// Display stock availability on product page based on stock status
require_once('includes/display-stock-availability.php');
// Display stock availability on product page based on stock status

// conditionally show/hide product price based on single product
require_once('includes/conditionally-hide-price.php');
// conditionally show/hide product price based on single product

// Rename listed items on thankyou page
require_once('includes/rename-listed-items-on-thankyou-page.php');
// Rename listed items on thankyou page

// Cart fragments functionality for cart quantity icon in header
require_once('includes/cart-fragments-functionality-for-cart-icon.php');
// Cart fragments functionality for cart quantity icon in header

// Show stock sheet size on product page
require_once('includes/show-stock-sheet-size-on-product-page.php');
// Show stock sheet size on product page

// change the shop grid to 3 columns
require_once('includes/change-shop-grid-to-3-columns.php');
// change the shop grid to 3 columns

// validation for product width and length - (to be deleted)
require_once('includes/validation-for-product-width-and-length.php');
// validation for product width and length - (to be deleted)

// Fix for VAT exclusion on checkout page if country is not GB
require_once('includes/ensure-vat-is-not-included-on-checkout-page.php');
// Fix for VAT exclusion on checkout page if country is not GB

// Add additional custom PO and VAT input fields to checkout form
require_once('includes/add-po-and-vat-fields-to-checkout-form.php');
// Add additional custom PO and VAT input fields to checkout form

// conditionally display delivery options modal and button on product page
require_once('includes/delivery-options-modal-and-button.php');
// conditionally display delivery options modal and button on product page

// add creditor user role
require_once('includes/add-creditor-user-role.php');
// add creditor user role

// hide the 'despatch within' select menu on the product page
require_once('includes/hide-despatch-within-if-credit-account.php');
// hide the 'despatch within' select menu on the product page

/* display scheduled shipments discount rates table on product page */
require_once('includes/display-shipment-discount-rates-on-product-page.php');
/* display scheduled shipments discount rates table on product page */

/* display PDF and DXF information correctly on cart and checkout page */
require_once('includes/display-pdf-dxf-on-cart-checkout-page.php');
/* display PDF and DXF information correctly on cart and checkout page */

/* Style up product name on checkout page */
require_once('includes/style-up-product-name-on-checkout-page.php');
/* Style up product name on checkout page */

/* remove product title from shop/category page */
require_once('includes/remove-product-title-from-shop-page.php');
/* remove product title from shop/category page */

/* Add mask div wrapper to shop/category page */
require_once('includes/add-mask-div-wrapper-to-shop-page.php');
/* Add mask div wrapper to shop/category page */

// Shop page styling
require_once('includes/shop-page-styling.php');
// Shop page styling

/* shop/category page additional content */
require_once('includes/shop-page-additional-content.php');
/* shop/category page additional content */

/* Sheet size validation and stock sheet logic */
require_once('includes/sheets-size-validation-and-stock-sheet-logic.php');
/* Sheet size validation and stock sheet logic */

/* enqueue javascript for home onscroll counter  */
require_once('includes/home-onscroll-counter.php');
/* enqueue javascript for home onscroll counter  */

/* Replace product page woocommerce gallery image with static image  */
require_once('includes/custom-product-page-featured-image.php');
/* Replace product page woocommerce gallery image with static image  */

/* Remove h1 heading from the my-accounts page */
require_once('includes/remove-heading-from-my-accounts-page.php');
/* Remove h1 heading from the my-accounts page */


// Load stock quantity dynamically on page load with ajax
//require_once('includes/remove-category-shop-sorting-menu.php'); // removed this function which hides default woocommerce sorting
// Load stock quantity dynamically on page load with ajax 

/* Display custom banner on my-accounts page */
require_once('includes/my-accounts-page-custom-banner.php');
/* Display custom banner on my-accounts page */

/* Add logic for calculating COFC fees on cart page */
require_once('includes/cofc-logic-for-cart-page-new.php');
/* Add logic for calculating COFC fees on cart page */

/* Add view products link and need help link to product page */
require_once('includes/add-view-product-details-link-and-need-help-link.php');
/* Add view products link and need help link to product page */

/* Add download datasheet button on product page */
require_once('includes/add-download-datasheet-product-page.php');
/* Add download datasheet button on product page */

/* add custom id to woocoomerce default tabs on product page */
require_once('includes/add-custom-id-to-tabs-on-product-page.php');
/* add custom id to woocoomerce default tabs on product page */

/* Remove paynow buttons on thankyou page */
require_once('includes/remove-paynow-buttons-on-thankyou-page.php');
/* Remove paynow buttons on thankyou page */

/* Disable width length and quantity when generate price is clicked for credit account user */
require_once('includes/disable-width-length-qty-credit-account.php');
/* Disable width length and quantity when generate price is clicked for credit account user */

/* Favourite heart system for news page */
require_once('includes/news-page-favourite-heart-system.php');
/* Favourite heart system for news page */

/* Show or hide product rolls tab based on ACF value */
require_once('includes/show-hide-product-rolls-tab.php');
/* Show or hide product rolls tab based on ACF value */

/* Display one shipment/scheduled shipment buttons on product page */
require_once('includes/product-page-one-shipment-schedule-shipments-buttons.php');
/* Display one shipment/scheduled shipment buttons on product page */

/* Toggle show/hide credit account related links in header */
require_once('includes/show-hide-credit-account-links-in-header.php');
/* Toggle show/hide credit account related links in header */

/* Custom voucher discount */
/* I need to test that this works correctly */
require_once('includes/custom-voucher-system-new.php');
/* Custom voucher discount */

/* Email Template CSS Styling */
require_once('includes/email-template-css-styling.php');
/* Email Template CSS Styling */

/* Remove get the app from emails */
require_once('includes/remove-get-the-app-from-emails.php');
/* Remove get the app from emails */

// Filter 'TM' symbols from emails
require_once('includes/filter_tm_symbols_from_emails.php');
// Filter 'TM' symbols from emails

// Popular Products Carousel
require_once('includes/popular-products-carousel.php');
// Popular Products Carousel

// style up meta labels on thankyou page and admin orders page
require_once('includes/meta-labels-admin-orders-and-thankyou-page-new.php');
// style up meta labels on thankyou page and admin orders page

// Fetch the currency from the API
require_once('includes/currency-fetch.php');
// Fetch the currency from the API

/* Add currency switcher and subtitle to product page */
require_once('includes/add-currency-switcher-to-product-page.php');
/* Add currency switcher and subtitle to product page */

// Fetch the currency from the API
require_once('includes/add-currency-switcher-to-cart.php');
// Fetch the currency from the API

// Currency switcher session logic
require_once('includes/currency-switcher-session-logic.php');
// Currency switcher session logic

// Import duty notice in cart
require_once('includes/import-duty-notice-cart.php');
// Import duty notice in cart

// Fix header admin bar styling when logged in
require_once('includes/fix-header-for-admin-bar.php');
// Fix header admin bar styling when logged in

// Add loqate javacript to head on product page
require_once('includes/add-loqate-javascript-to-head.php');
// Add loqate javacript to head on product page

// Add markeplace price action button to the dashboard
require_once('includes/google-marketplace-price.php');
// Add markeplace price action button to the dashboard

// Custom Ivory Search
require_once('includes/custom-ivory-search-v3.php');
// Custom Ivory Search

// Capture Cart Contents
require_once('includes/capture_cart_v9.php');
// Capture Cart Contents

// Get the roll length value and inject a div element into the rolls tab field
require_once('includes/rolls-tab-inject-rolls-length-data.php');
// Get the roll length value and inject a div element into the rolls tab field

// Conditionally add styling to woccommerce notice if is_scheduled exists
require_once('includes/conditionally-add-styling-if-is-schedule-exists.php');
// Conditionally add styling to woccommerce notice if is_scheduled exists

// Helper function to convert currency shipping totals on cart/checkout
require_once('includes/convert_shipping_currency_on_cart_checkout.php'); 
// Helper function to convert currency shipping totals on cart/checkout

// Display ajax stock quantity on product page
require_once('includes/display-ajax-stock-quantity-on-product-page.php');
// Display ajax stock quantity on product page

// Move and fix mobile menu position when user is logged in as administrator
require_once('includes/move-and-fix-mobile-menu-administrator.php');
// Move and fix mobile menu position when user is logged in as administrator

// Enqueue javascript 'Credit Account Processing' for admin orders page
require_once('includes/admin-credit-account-users.php');
// Enqueue javascript 'Credit Account Processing' for admin orders page

// Cart page shipping output helper function
/* This replaces wc_cart_totals_shipping_html() in cart-totals.php template */
require_once('includes/shipping-totals-helper-function.php');
// Cart page shipping output helper function

// Control number of products displayed on the shop page
require_once('includes/number-of-products-on-shop-page.php');
// Control number of products displayed on the shop page

// Clear address button on product page
require_once('includes/clear_address_button_on_product_page.php');
// Clear address button on product page

// Custom shop page select menu filter
require_once('includes/custom-shop-page-select-filter.php');
// Custom shop page select menu filter

// Apply 5% voucher discount to single orders when on backorder
require_once('includes/apply_5_percent_voucher_discount_to_singles.php');
// Apply 5% voucher discount to single orders when on backorder

// Remove weights from invoice PDF that is generated by plugin
require_once('includes/remove-weights-from-invoice-pdf-plugin.php');
// Remove weights from invoice PDF that is generated by plugin

// change the shipping label on the cart and checkout page
require_once('includes/change-shipping-label-on-checkout-page.php');
// change the shipping label on the cart and checkout page

// Change the cross sells heading on the cart and checkout page
require_once('includes/change-cross-sells-heading-on-cart-page.php');
// Change the cross sells heading on the cart and checkout page

// Custom oversize surcharge notice on cart page
require_once('includes/custom_oversize_surcharge_notice.php');
// Custom oversize surcharge notice on cart page

// Home page technical bulletin newsletter signup
require_once('includes/newsletter-signup-modal.php');
// Home page technical bulletin newsletter signup

// Display Company Name on checkout page
require_once('includes/display_company_name_on_checkout.php');
// Display Company Name on checkout page

// force woocommerce to display the country on the thankyou page and orders page when country is UK
add_filter( 'woocommerce_formatted_address_force_country_display', '__return_true');
// force woocommerce to display the country on the thankyou page and orders page when country is UK

// Diagnotic results for failed price generation
require_once('includes/md-price-error-diagnostics.php');
// Diagnotic results for failed price generation

/* TEMPORARILY REMOVE LOAD TEXTDOMAIN WARNING THAT ARE FLOODING MY LOGS */
//require_once('includes/remove_load_textdomain_logs.php');
/* TEMPORARILY REMOVE LOAD TEXTDOMAIN WARNING THAT ARE FLOODING MY LOGS */


// change price in schema.org json file 
/* NEED TO SWITCH THIS ON DURING GO LIVE PROCESS */
//require_once('includes/update_price_in_schema_json_file.php');
// change price in schema.org json file 



// Tell Bing and Google NOT to index my staging site
add_action('send_headers', function () {
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
});
// Tell Bing and Google NOT to index my staging site




add_filter( 'wpo_wcpdf_hidden_order_itemmeta', function( $hidden_meta ) {

    $hidden_meta[] = 'cost_per_part';
    $hidden_meta[] = 'Cost Per Part';

    return $hidden_meta;

});

/* Force emails to use sequential order number */
add_filter( 'woocommerce_email_order_number', function( $order_number, $order ) {
    if ( is_a( $order, 'WC_Order' ) ) {
        return $order->get_order_number();
    }
    return $order_number;
}, 10, 2 );
/* Force emails to use sequential order number */

/* remove the 'Mine' drilldowb filter from Admin/Orders */
add_filter( 'views_edit-shop_order', function( $views ) {
    unset( $views['mine'] );
    return $views;
} );
/* remove the 'Mine' drilldowb filter from Admin/Orders */



// Temp function to inject a #ccp hidden field into the single product only

/* This will make single products cost_per_part value work with the calender */

add_action('woocommerce_before_add_to_cart_button', 'add_custom_price_hidden_field', 25);

function add_custom_price_hidden_field() {
    global $product;
    
    if (!$product || !is_a($product, 'WC_Product')) {
        return;
    }
    
    $show_hidden_field = get_field('is_product_single', $product->get_id());
    
    if (!$show_hidden_field) {
        return;
    }
    
    $price = $product->get_price(); 
    
    echo '<input type="hidden" id="cpp_single" name="cost_per_part" value="' . esc_attr($price) . '">';
}

// Temp function to inject a #ccp hidden field into the single product only







/* END CUSTOM FUNCTIONS */

/* DELIVERY OPTIONS FUNCTIONS */

add_action('wp_mail_failed', function($wp_error) {

    error_log(
        '[ORDER ACK] wp_mail_failed: ' .
        $wp_error->get_error_message() .
        ' | Data: ' .
        print_r($wp_error->get_error_data(), true)
    );

});

require_once('includes/send-admin-confirmation-email-for-credit-account-order.php'); // send woocommerce admin confirmation email for a delivery options order
require_once('includes/send-customer-confirmation-email-for-credit-account-order.php'); // send woocommerce customer confirmation email for a delivery options order
require_once('includes/dedicated-delivery-options-order-acknowledgement-email.php'); // set up a custom email class for delivery options emails
require_once('includes/add_split_schedule_status_to_woocommerce_orders.php');
/* Calendar V2 */
require_once('admin-includes/split_schedule_calendar_dp.php');
require_once('admin-includes/split_schedule_admin_dp.php');
require_once('admin-includes/split_schedule_admin_detail_dp.php');
require_once('admin-includes/split_schedule_admin_options_dp.php');
require_once('admin-includes/split_schedule_superadmin_dp.php');
require_once('admin-includes/superadmin_ajax_handler.php'); // Ajax handlers for superadmin and options
require_once('admin-includes/superadmin_checker.php'); // check if logged in user is superadmin
require_once('admin-includes/machine-service-reminders.php'); // cron task for sending serevice email reminders 42 days before due date
require_once('admin-includes/calendar-shipment-workflow-functions.php');
/* End Calendar V2 */
require_once('includes/admin-email-split-schedule-data-v5.php');
require_once('includes/enqueue-ajax-for-calendar-admin.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-new.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-merged-dates.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-single.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-multiple.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-select-shipments.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-tracking-number.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-tracking-url.php'); // Enqueue ajax for calendar admin *
require_once('includes/ajax-for-calendar-admin-pdf-date.php'); // Enqueue ajax for pdf date *
require_once('includes/ajax-for-calendar-admin-item-delete.php'); // Enqueue ajax for calendar item delete *
require_once('includes/show-final-dispatch-action.php'); // Enqueue ajax for calendar admin *

require_once('includes/split_schedule_add_to_calendar_v3_dp.php'); // changed from v2 to v3

require_once('includes/payment-gateway-disable-items-for-credit-account-v2.php'); // disable payment gateway options if logged in as credit account user
require_once('includes/add-credit-account-fund-status-to-product-page.php'); // display credit account fund details on product page
require_once('includes/send-credit-arrears-emails.php'); // send an email if the customers runs out of credit
require_once('includes/clear_wc_sessions_when_user_vists_product_page.php'); // Clear the WC Sessions when a user first vists the product page
require_once('includes/enqueue-jquery-datepicker-calendar.php'); // enqueue jquary datepicker for calendar backend
/* END DELIVERY OPTIONS FUNCTIONS */








// This filter forces WooCommerce to always think the customer does not have a saved shipping address
// Forces customers to re-enter shipping details on every order, even when logged in
// Need to test that this is ok to use long term
add_filter( 'woocommerce_customer_has_shipping_address', '__return_false' );




add_action('admin_init', function () {

    if (
        isset($_GET['page']) &&
        $_GET['page'] === 'shipment_details'
    ) {
        error_log(
            'SHIPMENT DETAILS DIAGNOSTIC: ' .
            'User ID = ' . get_current_user_id() .
            ' | manage_woocommerce = ' .
            (current_user_can('manage_woocommerce') ? 'YES' : 'NO') .
            ' | manage_options = ' .
            (current_user_can('manage_options') ? 'YES' : 'NO')
        );
    }

});




// Temp function to clean up capture carts
// run http://localhost:8888/?run_capture_cleanup

/*
add_action('init', function() {

    if (current_user_can('administrator') && isset($_GET['run_capture_cleanup'])) {

        cleanup_expired_capture_carts();

        die('Capture cart cleanup executed.');

    }

});
*/





/*
add_action('woocommerce_thankyou', 'show_order_object_on_thankyou_page', 20);

function show_order_object_on_thankyou_page($order_id) {
    if (!$order_id) {
        return;
    }

    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    echo '<h2>Order Object Debug</h2>';
    echo '<pre>';
    print_r($order);
    echo '</pre>';
}
*/





/* TEMPORARY FUNCTIONS */

//Display order object on thankyou page
//require_once('includes/display-order-object-on-thankyou-page.php');
//Display order object on thankyou page

//Temporary - display acf is_single_product on product page
//require_once('includes/display-is-single-product-on-product-page.php');
//Temporary - display acf is_single_product on product page

/* TEMPORARY FUNCTIONS */






/*
add_action('woocommerce_checkout_order_processed', 'save_session_shipping_to_user_profile', 10, 3);

function save_session_shipping_to_user_profile($order_id, $posted_data, $order) {

    $user_id = $order->get_user_id();

    if (!$user_id) {
        return;
    }

    $shipping = WC()->session->get('custom_shipping_address');

    if (empty($shipping) || !is_array($shipping)) {
        return;
    }

    // Use ISO code directly
    $country_code = sanitize_text_field($shipping['country']);

    update_user_meta($user_id, 'shipping_address_1', sanitize_text_field($shipping['street_address']));
    update_user_meta($user_id, 'shipping_address_2', sanitize_text_field($shipping['address_line2']));
    update_user_meta($user_id, 'shipping_city', sanitize_text_field($shipping['city']));
    update_user_meta($user_id, 'shipping_state', sanitize_text_field($shipping['county_state']));
    update_user_meta($user_id, 'shipping_postcode', sanitize_text_field($shipping['zip_postal']));
    update_user_meta($user_id, 'shipping_country', $country_code);
}
*/

/*
function md_get_gravity_form_field($serialized_data, $field_id) {

    if (empty($serialized_data)) {
        return '';
    }

    $data = maybe_unserialize($serialized_data);

    if ( !is_array($data) || empty($data['_gravity_form_lead']) || !is_array($data['_gravity_form_lead']) ) {
        return '';
    }

    return isset($data['_gravity_form_lead'][$field_id]) ? $data['_gravity_form_lead'][$field_id] : '';
}
*/