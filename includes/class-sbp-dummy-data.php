<?php
/**
 * Demo data fixture.
 *
 * Loads 3 sample service categories (Cleaning, Landscaping, Handyman)
 * with packages, extras, currencies, form fields and pricing.
 *
 * Usage:
 *   • Admin: Settings → General → "Load Demo Data" button (shown when no categories exist).
 *   • URL:   admin.php?sbp_load_demo=1 (with nonce) while logged in as admin.
 *   • AJAX:  wp_ajax_sbp_load_demo_data
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Dummy_Data {

    /** Required capability to load demo data. */
    const CAPABILITY = 'manage_options';

    public static function init(): void {
        add_action( 'admin_init',              [ __CLASS__, 'maybe_load_via_url' ] );
        add_action( 'wp_ajax_sbp_load_demo_data', [ __CLASS__, 'ajax_load' ] );
    }

    /** Handle ?sbp_load_demo=1 URL trigger with nonce. */
    public static function maybe_load_via_url(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) { return; }
        if ( ! isset( $_GET['sbp_load_demo'] ) || '1' !== $_GET['sbp_load_demo'] ) { return; }

        check_admin_referer( 'sbp_load_demo' );
        self::load();

        wp_safe_redirect( add_query_arg(
            [ 'page' => 'sbp-settings', 'tab' => 'service_categories', 'demo' => 'loaded' ],
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    /** AJAX handler. */
    public static function ajax_load(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'service-booking-pro' ) ], 403 );
        }
        check_ajax_referer( 'sbp_admin_nonce', 'nonce' );
        self::load();
        wp_send_json_success( [ 'message' => __( 'Demo data loaded successfully.', 'service-booking-pro' ) ] );
    }

    /** Run all demo-data inserts. */
    public static function load(): void {
        self::set_currencies();
        self::set_form_fields();
        self::set_pricing();
        self::set_summary_order();
        self::set_email_templates();
        self::set_categories();
        self::set_design();

        // Ensure general settings have a value.
        if ( ! get_option( 'sbp_admin_email' ) ) {
            update_option( 'sbp_admin_email', get_option( 'admin_email', '' ) );
        }

        // Flush active-categories transient so frontend picks up new data.
        delete_transient( 'sbp_active_categories' );
    }

    // ── Private setters ───────────────────────────────────────────

    private static function set_currencies(): void {
        update_option( 'sbp_currencies', [
            [ 'code' => 'USD', 'symbol' => '$',   'label' => 'US Dollar',    'position' => 'before', 'default' => 1 ],
            [ 'code' => 'EUR', 'symbol' => '€',   'label' => 'Euro',          'position' => 'before', 'default' => 0 ],
            [ 'code' => 'GBP', 'symbol' => '£',   'label' => 'British Pound', 'position' => 'before', 'default' => 0 ],
            [ 'code' => 'AED', 'symbol' => 'د.إ', 'label' => 'UAE Dirham',    'position' => 'after',  'default' => 0 ],
        ] );
        update_option( 'sbp_active_currency', 'USD' );
    }

    private static function set_form_fields(): void {
        update_option( 'sbp_form_fields', [
            [ 'id' => 'field_name',    'label' => 'Full Name',       'type' => 'text',     'required' => 1, 'visible' => 1, 'options' => '' ],
            [ 'id' => 'field_email',   'label' => 'Email Address',   'type' => 'email',    'required' => 1, 'visible' => 1, 'options' => '' ],
            [ 'id' => 'field_phone',   'label' => 'Phone Number',    'type' => 'phone',    'required' => 0, 'visible' => 1, 'options' => '' ],
            [ 'id' => 'field_address', 'label' => 'Address',         'type' => 'text',     'required' => 0, 'visible' => 1, 'options' => '' ],
            [ 'id' => 'field_date',    'label' => 'Preferred Date',  'type' => 'date',     'required' => 0, 'visible' => 1, 'options' => '' ],
            [ 'id' => 'field_notes',   'label' => 'Additional Notes','type' => 'textarea', 'required' => 0, 'visible' => 1, 'options' => '' ],
        ] );
    }

    private static function set_pricing(): void {
        update_option( 'sbp_pricing', [
            'show_subservice_prices' => 1,
            'show_package_prices'    => 1,
            'discount_enabled'       => 1,
            'discount_type'          => 'percentage',
            'discount_value'         => 10,
            'discount_label'         => 'Special Discount',
        ] );
        update_option( 'sbp_step1_summary_enabled', 1 );
    }

    private static function set_summary_order(): void {
        update_option( 'sbp_summary_order', [
            [ 'id' => 'packages', 'label' => 'Selected Packages', 'active' => 1 ],
            [ 'id' => 'extras',   'label' => 'Extra Services',    'active' => 1 ],
            [ 'id' => 'totals',   'label' => 'Totals',            'active' => 1 ],
        ] );
    }

    private static function set_email_templates(): void {
        update_option( 'sbp_email_client', [
            'subject' => 'Your Booking Request – {client_name}',
            'body'    => '<p>Dear {client_name},</p><p>Thank you for your booking request. Here is your summary:</p>{services}<p><strong>Total: {total}</strong></p><p>We will contact you shortly.</p>',
        ] );
        update_option( 'sbp_email_admin', [
            'subject' => 'New Booking from {client_name} ({submission_type})',
            'body'    => '<p><strong>Client:</strong> {client_name} ({client_email})</p><p><strong>Date:</strong> {date} at {time}</p>{services}<p><strong>Total: {total}</strong></p>{form_data}',
        ] );
    }

    private static function set_design(): void {
        update_option( 'sbp_design', [
            'font_name' => 'inherit', 'font_size' => 15,
            'primary_color' => '#2563eb', 'secondary_color' => '#f1f5f9',
            'accent_color' => '#10b981', 'hover_color' => '#1d4ed8',
            'text_color' => '#0f172a', 'border_color' => '#e2e8f0',
            'bg_color' => '#ffffff', 'tab_active_bg' => '#2563eb',
            'tab_active_text' => '#ffffff', 'btn_bg' => '#2563eb',
            'btn_text' => '#ffffff', 'btn_hover_bg' => '#1d4ed8',
        ] );
    }

    private static function set_categories(): void {
        SBP_Settings::save_categories( [

            /* ── CLEANING ─────────────────────────────────────────────────── */
            [
                'id' => 'cat_cleaning', 'name' => 'Cleaning Services',
                'icon' => 'fa-broom', 'active' => 1, 'show_title' => 1,
                'packages' => [
                    [ 'id' => 'pkg_clean_basic',  'name' => 'Basic Clean',   'price' => 99,  'badge' => '',           'description' => 'Regular maintenance clean',   'features' => "Vacuuming\nMopping\nDusting\nKitchen wipe-down\nBathroom sanitise", 'active' => 1 ],
                    [ 'id' => 'pkg_clean_deep',   'name' => 'Deep Clean',    'price' => 249, 'badge' => 'Popular',    'description' => 'Thorough top-to-bottom clean', 'features' => "Everything in Basic\nInside oven & fridge\nWindow tracks\nSkirting boards\nCabinet interiors", 'active' => 1 ],
                    [ 'id' => 'pkg_clean_move',   'name' => 'Move In / Out', 'price' => 349, 'badge' => 'Best Value', 'description' => 'Full property clean for moving','features' => "Everything in Deep Clean\nGarage & laundry\nAll windows inside\nBalcony / patio\nBond guarantee", 'active' => 1 ],
                ],
                'extra_groups' => [
                    [
                        'id' => 'grp_clean_rooms', 'name' => 'Additional Rooms', 'icon' => 'fa-door-open',
                        'type' => 'cat_cleaning', 'active' => 1, 'show_title' => 1,
                        'service_categories' => [
                            [ 'id' => 'sc_bedrooms', 'name' => 'Bedrooms', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_bedroom', 'name' => 'Extra Bedroom (per room)', 'price' => 35, 'type' => 'quantity' ],
                                  [ 'id' => 'ss_walkin',  'name' => 'Walk-in Wardrobe',          'price' => 25, 'type' => 'quantity' ],
                              ] ],
                            [ 'id' => 'sc_bathrooms', 'name' => 'Bathrooms', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_bathroom', 'name' => 'Extra Bathroom', 'price' => 40, 'type' => 'quantity' ],
                                  [ 'id' => 'ss_ensuite',  'name' => 'Ensuite',         'price' => 30, 'type' => 'quantity' ],
                              ] ],
                        ],
                    ],
                    [
                        'id' => 'grp_clean_addons', 'name' => 'Add-on Services', 'icon' => 'fa-star',
                        'type' => 'cat_cleaning', 'active' => 1, 'show_title' => 1,
                        'service_categories' => [
                            [ 'id' => 'sc_appliances', 'name' => 'Appliances', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_oven',       'name' => 'Oven Deep Clean',      'price' => 55, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_fridge',     'name' => 'Fridge Clean',          'price' => 35, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_dishwasher', 'name' => 'Dishwasher Clean',      'price' => 25, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_washer',     'name' => 'Washing Machine Clean', 'price' => 25, 'type' => 'checkbox' ],
                              ] ],
                            [ 'id' => 'sc_windows', 'name' => 'Windows', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_win_int',  'name' => 'Windows Interior',   'price' => 60,  'type' => 'checkbox' ],
                                  [ 'id' => 'ss_win_ext',  'name' => 'Windows Exterior',   'price' => 80,  'type' => 'checkbox' ],
                                  [ 'id' => 'ss_win_both', 'name' => 'Windows Both Sides', 'price' => 130, 'type' => 'checkbox' ],
                              ] ],
                        ],
                    ],
                ],
            ],

            /* ── LANDSCAPING ──────────────────────────────────────────────── */
            [
                'id' => 'cat_landscaping', 'name' => 'Landscaping',
                'icon' => 'fa-leaf', 'active' => 1, 'show_title' => 1,
                'packages' => [
                    [ 'id' => 'pkg_land_maint',     'name' => 'Garden Maintenance',    'price' => 150, 'badge' => '',          'description' => 'Regular garden upkeep',     'features' => "Lawn mowing\nEdging & trimming\nWeeding\nLeaf blowing\nDebris removal", 'active' => 1 ],
                    [ 'id' => 'pkg_land_transform',  'name' => 'Garden Transformation', 'price' => 599, 'badge' => 'Most Popular', 'description' => 'Complete garden makeover', 'features' => "Design consultation\nSoil preparation\nPlanting & mulching\nIrrigation check\nMaintenance plan", 'active' => 1 ],
                ],
                'extra_groups' => [
                    [
                        'id' => 'grp_land_extras', 'name' => 'Additional Services', 'icon' => 'fa-seedling',
                        'type' => 'cat_landscaping', 'active' => 1, 'show_title' => 1,
                        'service_categories' => [
                            [ 'id' => 'sc_trees', 'name' => 'Trees & Hedges', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_tree_trim', 'name' => 'Tree Trimming (per tree)', 'price' => 85,  'type' => 'quantity' ],
                                  [ 'id' => 'ss_hedge',     'name' => 'Hedge Trimming (per m)',   'price' => 15,  'type' => 'quantity' ],
                                  [ 'id' => 'ss_stump',     'name' => 'Stump Grinding',           'price' => 150, 'type' => 'checkbox' ],
                              ] ],
                            [ 'id' => 'sc_lawn', 'name' => 'Lawn Care', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_fertilise', 'name' => 'Fertilisation',     'price' => 60, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_aerate',    'name' => 'Lawn Aeration',     'price' => 80, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_turf',      'name' => 'New Turf (per m²)', 'price' => 22, 'type' => 'quantity' ],
                              ] ],
                        ],
                    ],
                ],
            ],

            /* ── HANDYMAN ─────────────────────────────────────────────────── */
            [
                'id' => 'cat_handyman', 'name' => 'Handyman',
                'icon' => 'fa-screwdriver-wrench', 'active' => 1, 'show_title' => 1,
                'packages' => [
                    [ 'id' => 'pkg_handy_half', 'name' => 'Half Day', 'price' => 199, 'badge' => '',           'description' => '4 hours skilled labour', 'features' => "Up to 4 hours on-site\nTools included\nFree quote\nSatisfaction guarantee", 'active' => 1 ],
                    [ 'id' => 'pkg_handy_full', 'name' => 'Full Day', 'price' => 379, 'badge' => 'Best Value', 'description' => '8 hours skilled labour', 'features' => "Up to 8 hours on-site\nTools included\nPriority scheduling\nDetailed job report\nSatisfaction guarantee", 'active' => 1 ],
                ],
                'extra_groups' => [
                    [
                        'id' => 'grp_handy_tasks', 'name' => 'Specific Tasks', 'icon' => 'fa-hammer',
                        'type' => 'cat_handyman', 'active' => 1, 'show_title' => 1,
                        'service_categories' => [
                            [ 'id' => 'sc_painting', 'name' => 'Painting', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_paint_room', 'name' => 'Paint a Room (per room)', 'price' => 120, 'type' => 'quantity' ],
                                  [ 'id' => 'ss_touch_up',   'name' => 'Touch-up & Patching',     'price' => 75,  'type' => 'checkbox' ],
                                  [ 'id' => 'ss_fence_paint','name' => 'Fence Painting (per m)',   'price' => 18,  'type' => 'quantity' ],
                              ] ],
                            [ 'id' => 'sc_assembly', 'name' => 'Flat-Pack Assembly', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_furniture', 'name' => 'Furniture (per piece)', 'price' => 45, 'type' => 'quantity' ],
                                  [ 'id' => 'ss_wardrobe',  'name' => 'Large Wardrobe',        'price' => 90, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_tv_mount',  'name' => 'TV Wall Mount',         'price' => 85, 'type' => 'checkbox' ],
                              ] ],
                            [ 'id' => 'sc_fixes', 'name' => 'Repairs & Fixes', 'active' => 1, 'show_title' => 1,
                              'subservices' => [
                                  [ 'id' => 'ss_door_fix',   'name' => 'Door Repair / Adjust',  'price' => 55, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_tile_grout', 'name' => 'Tile Re-grouting',      'price' => 65, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_caulk',      'name' => 'Caulking (bathroom)',   'price' => 50, 'type' => 'checkbox' ],
                                  [ 'id' => 'ss_gutter',     'name' => 'Gutter Clean (per m)', 'price' => 8,  'type' => 'quantity' ],
                              ] ],
                        ],
                    ],
                ],
            ],
        ] );
    }
}
