<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$design = SBP_Settings::get_design();
$color_fields = array(
    'primary_color'   => __( 'Primary Color', 'service-booking-pro' ),
    'secondary_color' => __( 'Secondary Color', 'service-booking-pro' ),
    'accent_color'    => __( 'Accent Color', 'service-booking-pro' ),
    'hover_color'     => __( 'Hover Color', 'service-booking-pro' ),
    'text_color'      => __( 'Text Color', 'service-booking-pro' ),
    'border_color'    => __( 'Border Color', 'service-booking-pro' ),
    'bg_color'        => __( 'Background Color', 'service-booking-pro' ),
    'tab_active_bg'   => __( 'Active Tab Background', 'service-booking-pro' ),
    'tab_active_text' => __( 'Active Tab Text', 'service-booking-pro' ),
    'btn_bg'          => __( 'Button Background', 'service-booking-pro' ),
    'btn_text'        => __( 'Button Text Color', 'service-booking-pro' ),
    'btn_hover_bg'    => __( 'Button Hover Background', 'service-booking-pro' ),
    'custom_btn_bg'   => __( 'Custom Service Button', 'service-booking-pro' ),
    'custom_btn_hover'=> __( 'Custom Service Button Hover', 'service-booking-pro' ),
);
?>
<div class="sbp-admin-section">
    <h2 class="sbp-admin-section__title">
        <i class="fas fa-palette" aria-hidden="true"></i>
        <?php esc_html_e( 'Design Settings', 'service-booking-pro' ); ?>
    </h2>

    <div class="sbp-form-grid sbp-form-grid--2">
        <div class="sbp-admin-field">
            <label class="sbp-admin-label" for="sbp_font_name">
                <?php esc_html_e( 'Font Name', 'service-booking-pro' ); ?>
            </label>
            <input type="text" id="sbp_font_name" name="font_name"
                   value="<?php echo esc_attr( $design['font_name'] ); ?>"
                   class="sbp-admin-input"
                   placeholder="<?php esc_attr_e( "e.g. 'Inter', sans-serif", 'service-booking-pro' ); ?>">
            <p class="sbp-admin-help"><?php esc_html_e( 'Enter a valid CSS font stack. Use "inherit" to use the theme font.', 'service-booking-pro' ); ?></p>
        </div>

        <div class="sbp-admin-field">
            <label class="sbp-admin-label" for="sbp_font_size">
                <?php esc_html_e( 'Font Size (px)', 'service-booking-pro' ); ?>
            </label>
            <input type="number" id="sbp_font_size" name="font_size"
                   value="<?php echo esc_attr( $design['font_size'] ); ?>"
                   class="sbp-admin-input" min="10" max="32" step="1">
        </div>
    </div>

    <h3 class="sbp-admin-sub-title"><?php esc_html_e( 'Colors', 'service-booking-pro' ); ?></h3>
    <div class="sbp-form-grid sbp-form-grid--3">
        <?php
        // Plugin default color scheme — the WP color picker "Default" button
        // resets each field to these (not to the currently saved value).
        $sbp_color_defaults = array(
            'primary_color'   => '#2563eb', 'secondary_color' => '#f1f5f9',
            'accent_color'    => '#10b981', 'hover_color'     => '#1d4ed8',
            'text_color'      => '#0f172a', 'border_color'    => '#e2e8f0',
            'bg_color'        => '#ffffff', 'tab_active_bg'   => '#2563eb',
            'tab_active_text' => '#ffffff', 'btn_bg'          => '#2563eb',
            'btn_text'        => '#ffffff', 'btn_hover_bg'    => '#1d4ed8',
            'custom_btn_bg'   => '#10b981', 'custom_btn_hover'=> '#059669',
        );
        foreach ( $color_fields as $key => $label ) : ?>
            <div class="sbp-admin-field">
                <label class="sbp-admin-label" for="sbp_<?php echo esc_attr( $key ); ?>">
                    <?php echo esc_html( $label ); ?>
                </label>
                <input type="text" id="sbp_<?php echo esc_attr( $key ); ?>"
                       name="<?php echo esc_attr( $key ); ?>"
                       value="<?php echo esc_attr( $design[ $key ] ?? '#000000' ); ?>"
                       class="sbp-admin-color-picker"
                       data-default-color="<?php echo esc_attr( $sbp_color_defaults[ $key ] ?? ( $design[ $key ] ?? '#000000' ) ); ?>">
            </div>
        <?php endforeach; ?>
    </div>
</div>
